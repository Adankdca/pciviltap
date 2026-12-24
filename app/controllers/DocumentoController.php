<?php
/**
 * PANEL · Documentos DDSR: administrar el explorador que se publica en el portal.
 * Crear, renombrar y quitar carpetas (sin límite de niveles); subir, renombrar y quitar archivos.
 * Lo usan el director (y revisor) de la DDSR, el administrador y a quien el administrador le dé acceso.
 */
class DocumentoController extends Controller
{
    private Documento $docs;
    private array $u;
    private int $dirId;

    public function __construct()
    {
        $this->requiereRoles(['revisor', 'director', 'admin']);
        $this->u = usuario_actual();
        if (!puede_atender(DocumentoPublicoController::DIRECCION, $this->u)) {
            $this->redirigir(inicio_panel($this->u));
        }
        $this->docs = new Documento();
        $this->dirId = (int) $this->docs->direccionId(DocumentoPublicoController::DIRECCION);
    }

    /** Explorador: ?c=carpeta (sin c = carpetas principales) */
    public function index(): void
    {
        $arbol = $this->docs->arbol($this->dirId);
        $id = (int) ($_GET['c'] ?? 0);
        $actual = $arbol[$id] ?? null;
        $this->vista('documentos/panel', [
            'activo' => 'ddsr/documentos', 'titulo' => 'Documentos DDSR',
            'arbol' => $arbol, 'actual' => $actual, 'migas' => Documento::ruta($arbol, $actual ? $id : null),
            'hijas' => $actual ? $actual['hijas'] : Documento::raices($arbol),
            'archivos' => $actual ? $this->docs->archivos($id) : [],
            'limite' => $this->limiteSubida(),
            'scripts' => ['js/dae.js', 'js/documentos_panel.js', 'js/arbol_tooltip.js'],
        ], 'panel');
    }

    /** POST: crea una carpeta (dentro de 'padre') o la renombra ('id') */
    public function guardarCarpeta(): void
    {
        $this->post();
        $id = (int) ($_POST['id'] ?? 0);
        $padre = (int) ($_POST['padre'] ?? 0) ?: null;
        if ($id) {
            $c = $this->carpetaPropia($id);
            $padre = $c['padre_id'] !== null ? (int) $c['padre_id'] : null;
        } elseif ($padre) {
            $this->carpetaPropia($padre);
        }
        [$nuevo, $errores] = $this->docs->guardarCarpeta($this->dirId, $padre, (string) ($_POST['nombre'] ?? ''),
                                                         (string) ($_POST['descripcion'] ?? ''), (int) $this->u['id'], $id ?: null);
        if ($errores) {
            flash('danger', implode(' ', $errores));
            $this->redirigir('ddsr/documentos', array_filter(['c' => $id ?: $padre]) + ['#' => 'explorador']);
        }
        flash('success', $id ? 'Carpeta actualizada.' : 'Carpeta creada.');
        $this->redirigir('ddsr/documentos', ['c' => $nuevo, '#' => 'explorador']);
    }

    /** POST: quita una carpeta vacía */
    public function quitarCarpeta(): void
    {
        $this->post();
        $c = $this->carpetaPropia((int) ($_POST['id'] ?? 0));
        $error = $this->docs->quitarCarpeta((int) $c['id']);
        flash($error ? 'danger' : 'success', $error ?? 'Carpeta quitada.');
        $this->redirigir('ddsr/documentos', ($error ? ['c' => $c['id']] : array_filter(['c' => $c['padre_id']])) + ['#' => 'explorador']);
    }

    /** POST: sube uno o varios archivos a la carpeta 'c' */
    public function subir(): void
    {
        // Si el envío rebasa post_max_size, PHP descarta todo el formulario (también el token)
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            flash('danger', 'El envío supera el límite del servidor (' . ini_get('post_max_size') . '). Sube menos archivos a la vez o pide que se aumente post_max_size en php.ini.');
            $this->volver(array_filter(['c' => (int) ($_GET['c'] ?? 0)]));
        }
        $this->post();
        $c = $this->carpetaPropia((int) ($_POST['c'] ?? 0));
        $lista = archivos_multiples($_FILES['archivos'] ?? null);
        if (!$lista) {
            flash('warning', 'Selecciona al menos un archivo.');
            $this->volver(['c' => $c['id']]);
        }
        $ok = 0;
        $fallas = [];
        foreach ($lista as $f) {
            $r = subir_archivo($f, 'documentos/' . $c['id'], Documento::TIPOS, 'doc_', Documento::MAX_MB);
            if (is_string($r)) { $fallas[] = $f['name'] . ': ' . $r; continue; }
            $this->docs->agregarArchivo((int) $c['id'], [$r[0], $r[1], $r[2], (int) filesize(STORAGE_PATH . '/' . $r[0])], (int) $this->u['id']);
            $ok++;
        }
        $msg = $ok ? ($ok === 1 ? 'Se subió 1 archivo.' : "Se subieron $ok archivos.") : '';
        if ($fallas) $msg .= ($msg ? ' ' : '') . 'No se pudieron subir: ' . implode(' · ', $fallas);
        flash($fallas ? ($ok ? 'warning' : 'danger') : 'success', $msg);   // un solo aviso: flash() guarda uno
        $this->volver(['c' => $c['id']]);
    }

    /** POST: renombra un archivo (el nombre que se muestra; el de descarga se conserva) */
    public function renombrarArchivo(): void
    {
        $this->post();
        $a = $this->archivoPropio((int) ($_POST['id'] ?? 0));
        $error = $this->docs->renombrarArchivo((int) $a['id'], (string) ($_POST['nombre'] ?? ''));
        flash($error ? 'danger' : 'success', $error ?? 'Nombre actualizado.');
        $this->redirigir('ddsr/documentos', ['c' => $a['carpeta_id'], '#' => 'explorador']);
    }

    /** POST: quita un archivo (y lo borra del servidor) */
    public function quitarArchivo(): void
    {
        $this->post();
        $a = $this->archivoPropio((int) ($_POST['id'] ?? 0));
        $this->docs->quitarArchivo($a);
        flash('success', 'Archivo quitado: ' . $a['nombre'] . '.');
        $this->redirigir('ddsr/documentos', ['c' => $a['carpeta_id'], '#' => 'explorador']);
    }

    // ------------------------------------------------------------------

    /**
     * Regresa a la carpeta. Si la subida vino con la barra de avance (XMLHttpRequest), responde la URL en JSON
     * para que el navegador vaya ahí y el aviso (flash) se muestre en esa carga, no en la petición oculta.
     */
    private function volver(array $params): void
    {
        $params += ['#' => 'explorador'];
        if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest') {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['url' => url('ddsr/documentos', $params)]);
            exit;
        }
        $this->redirigir('ddsr/documentos', $params);
    }

    private function post(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirigir('ddsr/documentos');
        verificar_csrf();
    }

    private function carpetaPropia(int $id): array
    {
        $c = $this->docs->carpeta($id);
        if (!$c || (int) $c['direccion_id'] !== $this->dirId) {
            flash('warning', 'No se encontró la carpeta.');
            $this->redirigir('ddsr/documentos');
        }
        return $c;
    }

    private function archivoPropio(int $id): array
    {
        $a = $this->docs->archivo($id);
        if (!$a || (int) $a['direccion_id'] !== $this->dirId) {
            flash('warning', 'No se encontró el archivo.');
            $this->redirigir('ddsr/documentos');
        }
        return $a;
    }

    /** Lo que realmente acepta el servidor por archivo y por envío (php.ini manda sobre Documento::MAX_MB) */
    private function limiteSubida(): array
    {
        $mb = function (string $v): float {
            $n = (float) $v;
            $u = strtoupper(substr(trim($v), -1));
            return $u === 'G' ? $n * 1024 : ($u === 'K' ? $n / 1024 : ($u === 'M' ? $n : $n / 1048576));
        };
        $archivo = min(Documento::MAX_MB, $mb((string) ini_get('upload_max_filesize')));
        return ['archivo' => $archivo, 'envio' => $mb((string) ini_get('post_max_size')), 'cantidad' => (int) ini_get('max_file_uploads')];
    }
}
