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
        // Los trámites son de la DIAR (o de quien el administrador le dio acceso): los demás van a su propio módulo
        $u = usuario_actual();
        if (!puede_atender('DIAR', $u)) {
            $this->redirigir(inicio_panel($u));
        }
        $this->tramites = new Tramite();
    }

    /** Trámites que esperan al solicitante (el siguiente paso es suyo) */
    private const EN_ESPERA = ['registrado', 'con_observaciones', 'evidencias_pendientes', 'pago_observado'];

    /** Pestañas de la página Trámites: clave => [título, descripción] */
    public const VISTAS = [
        'atender' => ['Por atender', 'Seguimientos pendientes del área, del más antiguo al más reciente.'],
        'espera'  => ['En espera del solicitante', 'El siguiente paso es del solicitante: corregir, subir evidencias o un nuevo comprobante.'],
        'todos'   => ['Todos los trámites', 'Consulta general de trámites registrados.'],
    ];

    /**
     * Página Trámites, con pestañas (?vista=):
     *   atender = seguimientos pendientes del área (lo que antes era la Bandeja)
     *   espera  = en espera del solicitante
     *   todos   = todos, con filtro por estatus
     */
    public function bandeja(): void
    {
        $u = usuario_actual();
        $vista = isset(self::VISTAS[$_GET['vista'] ?? '']) ? $_GET['vista'] : 'atender';
        $texto = trim($_GET['q'] ?? '');
        $filtro = $vista === 'todos' ? (string) ($_GET['estatus'] ?? '') : '';
        $deVista = [
            'atender' => self::POR_ATENDER[$u['rol']] ?? [],
            'espera'  => self::EN_ESPERA,
            'todos'   => isset(Tramite::ESTATUS[$filtro]) ? [$filtro] : [],
        ];
        $conteo = $this->tramites->conteoPorEstatus();
        $suma = fn(array $est) => array_sum(array_intersect_key($conteo, array_flip($est)));
        $this->recordarLista($vista, ['q' => $texto, 'estatus' => $filtro]);

        $this->vista('panel/bandeja', [
            'activo'   => 'panel',
            'titulo'   => 'Trámites',
            'pestana'  => $vista,                // ("vista" choca con el nombre de la plantilla en Controller::vista)
            'cuentas'  => ['atender' => $suma($deVista['atender']), 'espera' => $suma(self::EN_ESPERA), 'todos' => array_sum($conteo)],
            'lista'    => $this->tramites->listar($deVista[$vista], $texto, $vista === 'todos' ? 500 : 200),
            'conteo'   => $conteo,
            'texto'    => $texto,
            'filtro'   => $filtro,
            'ruta'     => 'panel',
            'subtitulo'=> self::VISTAS[$vista][1],
            'agenda'   => $vista === 'atender' ? $this->tramites->proximasVisitas() : [],
        ], 'panel');
    }

    /** Ruta anterior "Todos los trámites": ahora es una pestaña de Trámites */
    public function todos(): void
    {
        $this->redirigir('panel', array_filter(['vista' => 'todos', 'q' => $_GET['q'] ?? '', 'estatus' => $_GET['estatus'] ?? '']));
    }

    /** Guarda en la sesión la última lista consultada (y sus filtros) para el botón "Volver" del detalle */
    private function recordarLista(string $vista, array $params): void
    {
        $_SESSION['diar_lista'] = ['vista' => $vista, 'params' => array_filter(['vista' => $vista] + $params, fn($v) => $v !== '' && $v !== null)];
    }

    /** Detalle del trámite con sus acciones */
    public function ver(): void
    {
        $t = $this->tramiteDelRequest();
        $u = usuario_actual();
        // "Volver" regresa a la lista desde donde se abrió (Bandeja o Todos los trámites), con sus filtros
        $lista = $_SESSION['diar_lista'] ?? ['vista' => 'atender', 'params' => []];
        $vistaTxt = ['atender' => 'Volver a por atender', 'espera' => 'Volver a en espera del solicitante', 'todos' => 'Volver a todos los trámites'];

        $this->vista('panel/ver', [
            'activo'     => 'panel',
            'volver'     => [url('panel', $lista['params']), $vistaTxt[$lista['vista'] ?? 'atender'] ?? 'Volver a trámites'],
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

        // Al concluir se puede adjuntar el documento digital (opcional): se valida ANTES de cambiar el estatus
        $doc = $accion === 'concluir' ? ($_FILES['documento_digital'] ?? null) : null;
        $hayDoc = $doc && ($doc['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        if ($hayDoc && ($error = $this->validarDocumento($doc))) {
            $_SESSION['errores_accion'] = [$error];
            $this->redirigir('panel/ver', ['id' => $t['id']]);
        }

        $errores = $this->tramites->ejecutarAccion($t, $accion, $u, $_POST);
        if ($errores) {
            $_SESSION['errores_accion'] = $errores;
        } else {
            Bitacora::registrar($u['id'], 'tramite.' . $accion, $t['folio']);
            $mensaje = (Tramite::ACCIONES[$accion]['etiqueta'] ?? 'Acción') . ': listo.';
            if ($hayDoc) {
                $error = $this->guardarDocumento($this->tramites->porId((int) $t['id']), $doc, (int) $u['id']);
                $mensaje .= $error ? ' El documento digital no se guardó: ' . $error . ' Puedes subirlo desde Acciones.' : ' Se adjuntó el documento digital.';
            }
            flash($hayDoc && $error ? 'warning' : 'success', $mensaje);
        }
        $this->redirigir('panel/ver', ['id' => $t['id']]);
    }

    /** POST: subir o reemplazar el documento digital de un trámite ya concluido */
    public function documento(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirigir('panel');
        }
        verificar_csrf();
        $t = $this->tramiteDelRequest();
        $u = usuario_actual();
        if ($t['estatus'] !== 'concluido' || !in_array($u['rol'], ['revisor', 'director', 'admin'], true)) {
            flash('danger', 'El documento digital solo se adjunta a trámites concluidos.');
            $this->redirigir('panel/ver', ['id' => $t['id']]);
        }
        $f = $_FILES['documento_digital'] ?? null;
        $error = $this->validarDocumento($f) ?? $this->guardarDocumento($t, $f, (int) $u['id']);
        if ($error) {
            flash('danger', $error);
        } else {
            flash('success', 'Documento digital guardado. El solicitante ya puede descargarlo.');
        }
        $this->redirigir('panel/ver', ['id' => $t['id']]);
    }

    /** Valida el documento digital (PDF o imagen); devuelve el mensaje de error o null */
    private function validarDocumento(?array $f): ?string
    {
        if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return 'Selecciona el archivo del documento.';
        }
        if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $f['size'] > MAX_UPLOAD_MB * 1024 * 1024) {
            return 'El documento es demasiado grande. El máximo es ' . MAX_UPLOAD_MB . ' MB.';
        }
        if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            return 'El documento no se recibió correctamente. Intenta de nuevo.';
        }
        if (!in_array(strtolower(pathinfo($f['name'], PATHINFO_EXTENSION)), Tramite::EXT_DOCUMENTO, true)) {
            return 'El documento debe ser PDF, JPG o PNG.';
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if (!in_array($mime, ['application/pdf', 'image/jpeg', 'image/png'], true)) {
            return 'El archivo no es un PDF o una imagen válida.';
        }
        return null;
    }

    /** Guarda el documento en storage/expedientes/<id>/ y lo registra; devuelve el error o null */
    private function guardarDocumento(array $t, array $f, int $uid): ?string
    {
        $carpeta = STORAGE_PATH . '/expedientes/' . (int) $t['id'];
        if (!is_dir($carpeta) && !mkdir($carpeta, 0775, true)) {
            return 'No se pudo preparar la carpeta del trámite.';
        }
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        $nombre = date('Ymd_His') . '_doc_' . bin2hex(random_bytes(6)) . '.' . $ext;
        if (!move_uploaded_file($f['tmp_name'], $carpeta . '/' . $nombre)) {
            return 'No se pudo guardar el archivo.';
        }
        $version = $this->tramites->guardarDocumentoEmitido($t, [
            'archivo'         => (int) $t['id'] . '/' . $nombre,
            'nombre_original' => mb_substr(basename($f['name']), 0, 250),
            'mime'            => (new finfo(FILEINFO_MIME_TYPE))->file($carpeta . '/' . $nombre),
            'tamano'          => (int) $f['size'],
        ], $uid);
        Bitacora::registrar($uid, 'tramite.documento', $t['folio'] . ' · v' . $version);
        return null;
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
