<?php
/**
 * PANEL INTERNO del personal: bandeja de trámites, detalle, acciones y descarga de archivos.
 * Todo requiere sesión (revisor, director o administrador).
 */
class PanelController extends Controller
{
    /** Qué estatus ve cada rol en su bandeja "por atender" */
    private const POR_ATENDER = [
        'revisor'  => ['enviado', 'en_revision', 'evidencias_enviadas', 'validado', 'pago_enviado', 'pago_validado', 'autorizado'],
        'director' => ['validado', 'enviado', 'en_revision', 'evidencias_enviadas', 'pago_enviado', 'pago_validado', 'autorizado'],
        'admin'    => ['enviado', 'en_revision', 'evidencias_enviadas', 'validado', 'pago_enviado', 'pago_validado', 'autorizado'],
    ];

    private Tramite $tramites;

    public function __construct()
    {
        $this->requiereRoles(['revisor', 'director', 'admin']);
        // Los trámites son de la DIAR: otra dirección va a su propio módulo
        $u = usuario_actual();
        if ($u['rol'] !== 'admin' && $u['direccion'] !== 'DIAR') {
            $this->redirigir(inicio_panel($u));
        }
        $this->tramites = new Tramite();
    }

    /** Bandeja: trámites que requieren atención del rol */
    public function bandeja(): void
    {
        $u = usuario_actual();
        $texto = trim($_GET['q'] ?? '');
        $estatus = self::POR_ATENDER[$u['rol']] ?? [];

        $this->vista('panel/bandeja', [
            'activo'   => 'panel',
            'titulo'   => 'Bandeja de trámites',
            'lista'    => $this->tramites->listar($estatus, $texto),
            'conteo'   => $this->tramites->conteoPorEstatus(),
            'texto'    => $texto,
            'filtro'   => null,
            'ruta'     => 'panel',
            'subtitulo'=> 'Trámites que requieren atención, del más antiguo al más reciente.',
            'agenda'   => $this->tramites->proximasVisitas(),
        ], 'panel');
    }

    /** Todos los trámites, con filtro por estatus */
    public function todos(): void
    {
        $texto = trim($_GET['q'] ?? '');
        $filtro = $_GET['estatus'] ?? '';
        $estatus = isset(Tramite::ESTATUS[$filtro]) ? [$filtro] : [];

        $this->vista('panel/bandeja', [
            'activo'   => 'panel/todos',
            'titulo'   => 'Todos los trámites',
            'lista'    => $this->tramites->listar($estatus, $texto, 500),
            'conteo'   => $this->tramites->conteoPorEstatus(),
            'texto'    => $texto,
            'filtro'   => $filtro,
            'ruta'     => 'panel/todos',
            'subtitulo'=> 'Consulta general de trámites registrados.',
        ], 'panel');
    }

    /** Detalle del trámite con sus acciones */
    public function ver(): void
    {
        $t = $this->tramiteDelRequest();
        $u = usuario_actual();

        $this->vista('panel/ver', [
            'activo'     => 'panel',
            'titulo'     => 'Trámite ' . $t['folio'],
            'tramite'    => $t,
            'pasos'      => Tramite::pasos($t),
            'archivos'   => $this->tramites->archivos((int) $t['id']),
            'historial'  => $this->tramites->seguimientoCompleto((int) $t['id']),
            'acciones'   => Tramite::accionesDisponibles($t, $u['rol']),
            'requisitos' => (new TramiteTipo())->requisitos((int) $t['tramite_tipo_id']),
            'visitas'    => (int) $t['requiere_visita'] === 1 ? $this->tramites->visitas((int) $t['id']) : [],
            'inspectores'=> $this->tramites->personalActivo(),
            'errores'    => $_SESSION['errores_accion'] ?? [],
            'scripts'    => ['js/panel.js'],
        ], 'panel');
        unset($_SESSION['errores_accion']);
    }

    /** POST: ejecuta una acción (tomar, observar, validar, autorizar, ...) */
    public function accion(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirigir('panel');
        }
        verificar_csrf();
        $t = $this->tramiteDelRequest();
        $u = usuario_actual();
        $accion = $_POST['accion'] ?? '';

        $errores = $this->tramites->ejecutarAccion($t, $accion, $u, $_POST);
        if ($errores) {
            $_SESSION['errores_accion'] = $errores;
        } else {
            Bitacora::registrar($u['id'], 'tramite.' . $accion, $t['folio']);
            flash('success', (Tramite::ACCIONES[$accion]['etiqueta'] ?? 'Acción') . ': listo.');
        }
        $this->redirigir('panel/ver', ['id' => $t['id']]);
    }

    /** Descarga un archivo del trámite (solo personal con sesión) */
    public function descargar(): void
    {
        $a = $this->tramites->archivo((int) ($_GET['id'] ?? 0));
        $ruta = $a ? realpath(STORAGE_PATH . '/expedientes/' . $a['archivo']) : false;
        $base = realpath(STORAGE_PATH . '/expedientes');

        // realpath + comparación del prefijo: impide salir de la carpeta con "../"
        if (!$a || !$ruta || !$base || strpos($ruta, $base) !== 0 || !is_file($ruta)) {
            http_response_code(404);
            exit('Archivo no encontrado.');
        }
        Bitacora::registrar(usuario_actual()['id'], 'archivo.descargar', 'tramite ' . $a['tramite_id'] . ' · ' . $a['nombre_original']);

        $nombre = preg_replace('/[^\w.\- ]+/u', '_', $a['nombre_original']);
        header('Content-Type: ' . ($a['mime'] ?: 'application/octet-stream'));
        header('Content-Length: ' . filesize($ruta));
        $enLinea = !empty($_GET['ver']) && preg_match('#^(image/(jpeg|png)|application/pdf)$#', (string) $a['mime']);
        header('Content-Disposition: ' . ($enLinea ? 'inline' : 'attachment') . '; filename="' . $nombre . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($ruta);
        exit;
    }

    private function tramiteDelRequest(): array
    {
        $id = (int) ($_GET['id'] ?? ($_POST['id'] ?? 0));
        $t = $id ? $this->tramites->porId($id) : null;
        if (!$t) {
            flash('danger', 'El trámite no existe.');
            $this->redirigir('panel');
        }
        return $t;
    }
}
