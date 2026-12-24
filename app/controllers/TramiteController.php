<?php
/**
 * Trámites en línea del SOLICITANTE (sin cuenta).
 *   Paso 1  tramite/nuevo       → datos + tipo → folio y clave
 *   Paso 2  tramite/ver         → subir el expediente (un solo archivo)
 *           tramite/consulta    → entrar después con folio + clave
 * El acceso a un trámite se guarda en la sesión: $_SESSION['tramites'][folio] = true
 */
class TramiteController extends Controller
{
    /** Evidencias fotográficas: formatos y número máximo de archivos por entrega */
    private const EXT_EVIDENCIAS = ['jpg', 'jpeg', 'png', 'pdf'];
    private const MAX_EVIDENCIAS = 10;

    private Tramite $tramites;
    private TramiteTipo $tipos;

    public function __construct()
    {
        $this->tramites = new Tramite();
        $this->tipos    = new TramiteTipo();
    }

    // =================================================================
    //  PASO 1: registro
    // =================================================================

    public function nuevo(): void
    {
        $datos = [
            'tramite_tipo_id' => $_GET['tipo'] ?? '', 'sol_tipo_persona' => 'fisica', 'sol_nombre' => '',
            'sol_razon_social' => '', 'sol_rfc' => '', 'sol_telefono' => '', 'sol_correo' => '',
            'nombre_evento_establecimiento' => '', 'domicilio' => '', 'colonia' => '',
            'fecha_evento' => '', 'aforo' => '', 'num_empleados' => '', 'comentarios_solicitante' => '',
        ];
        $errores = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verificar_csrf();
            foreach ($datos as $campo => $v) {
                $datos[$campo] = trim((string) ($_POST[$campo] ?? ''));
            }
            $datos['sol_rfc'] = strtoupper($datos['sol_rfc']);

            $tipo = ctype_digit($datos['tramite_tipo_id']) ? $this->tipos->obtener((int) $datos['tramite_tipo_id']) : null;
            // Los campos que no aplican al tipo de trámite se descartan (quedan vacíos en la base)
            $modo = $tipo ? TramiteTipo::modoRegistro($tipo) : '';
            if (!in_array($modo, ['evento', 'servicio'], true)) { $datos['fecha_evento'] = ''; $datos['aforo'] = ''; }
            if ($modo !== 'empresa') { $datos['num_empleados'] = ''; }

            $errores = $this->validarRegistro($datos, $tipo);

            if (!$errores) {
                $r = $this->tramites->registrar($datos, $tipo);
                $_SESSION['tramites'][$r['folio']] = true;          // ya puede ver su trámite
                $_SESSION['clave_recien_generada'] = $r['clave'];    // se muestra UNA sola vez
                $this->redirigir('tramite/registrado', ['folio' => $r['folio']]);
            }
        }

        $this->vista('tramite/nuevo', [
            'activo'     => 'tramites',
            'titulo'     => 'Iniciar trámite',
            'datos'      => $datos,
            'errores'    => $errores,
            'grupos'     => $this->tipos->activosPorCategoria(),
            'requisitos' => $this->tipos->requisitosDeTodos(),
            'scripts'    => ['js/tramite.js'],
        ]);
    }

    private function validarRegistro(array $d, ?array $tipo): array
    {
        $e = [];
        if (!$tipo)                                   $e[] = 'Elige el tipo de trámite.';
        if (!in_array($d['sol_tipo_persona'], ['fisica', 'moral'], true)) $e[] = 'Tipo de persona no válido.';
        if ($d['sol_nombre'] === '')                  $e[] = 'Escribe el nombre del solicitante.';
        if ($d['sol_tipo_persona'] === 'moral' && $d['sol_razon_social'] === '') $e[] = 'Escribe la razón social.';
        if ($d['sol_rfc'] !== '' && !preg_match('/^[A-ZÑ&]{3,4}\d{6}[A-Z0-9]{3}$/', $d['sol_rfc'])) $e[] = 'El RFC no tiene un formato válido.';
        if (!preg_match('/^\d{10}$/', $d['sol_telefono'])) $e[] = 'El teléfono debe tener 10 dígitos.';
        if (!filter_var($d['sol_correo'], FILTER_VALIDATE_EMAIL)) $e[] = 'Escribe un correo electrónico válido.';
        $modo = $tipo ? TramiteTipo::modoRegistro($tipo) : 'evento';
        $txt  = TramiteTipo::etiquetas($modo);
        if ($d['nombre_evento_establecimiento'] === '') $e[] = 'Escribe el ' . mb_strtolower($txt['nombre']) . '.';
        if ($d['domicilio'] === '')                   $e[] = 'Escribe el domicilio.';
        if (!$tipo) return $e;

        // Eventos y servicios: fecha y número de personas obligatorios
        if (in_array($modo, ['evento', 'servicio'], true)) {
            $fecha = DateTime::createFromFormat('!Y-m-d', $d['fecha_evento']);
            $dias  = $modo === 'evento' ? (int) $tipo['dias_anticipacion'] : 0;   // servicios: sin plazo definido
            $minima = (new DateTime('today'))->modify("+$dias days");
            if (!$fecha) {
                $e[] = 'Indica la ' . mb_strtolower($txt['fecha']) . '.';
            } elseif ($fecha < $minima) {
                $e[] = $dias > 0
                    ? "El trámite debe solicitarse con al menos $dias días de anticipación (fecha mínima: " . $minima->format('d/m/Y') . ').'
                    : 'La fecha no puede ser anterior a hoy.';
            }
            if (!ctype_digit($d['aforo']) || (int) $d['aforo'] < 1) {
                $e[] = ($modo === 'evento' ? 'Indica el aforo' : 'Indica el número de personas') . ' (un número mayor a 0).';
            }
        }

        // Dictamen de cumplimiento: empleados obligatorios y dentro del rango del tipo (E13: 1 a 4, E4A: 5 o más)
        if ($modo === 'empresa') {
            [$min, $max] = TramiteTipo::RANGO_EMPLEADOS[$tipo['clave']] ?? [1, null];
            $n = ctype_digit($d['num_empleados']) ? (int) $d['num_empleados'] : 0;
            if ($n < 1) {
                $e[] = 'Indica el número de empleados (un número mayor a 0).';
            } elseif ($n < $min || ($max !== null && $n > $max)) {
                $e[] = 'Este trámite es para empresas ' . ($max === null ? "de $min o más empleados" : "de $min a $max empleados")
                     . ". Con $n empleados elige el otro tipo de empresa.";
            }
        }
        return $e;
    }

    /** Pantalla que muestra folio y clave recién generados (la clave solo se ve aquí) */
    public function registrado(): void
    {
        $tramite = $this->tramiteConAcceso();
        $clave = $_SESSION['clave_recien_generada'] ?? null;
        unset($_SESSION['clave_recien_generada']);

        $this->vista('tramite/registrado', [
            'activo'  => 'tramites',
            'titulo'  => 'Trámite registrado',
            'tramite' => $tramite,
            'clave'   => $clave,
            'pasos'   => Tramite::pasos($tramite),
        ]);
    }

    // =================================================================
    //  Consulta con folio + clave
    // =================================================================

    public function consulta(): void
    {
        $error = null;
        $folio = strtoupper(trim($_POST['folio'] ?? ($_GET['folio'] ?? '')));

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verificar_csrf();

            // Freno simple contra intentos repetidos: 5 errores = esperar 10 minutos
            $intentos = $_SESSION['consulta_intentos'] ?? ['n' => 0, 'hasta' => 0];
            if ($intentos['hasta'] > time()) {
                $error = 'Demasiados intentos. Espera unos minutos y vuelve a intentarlo.';
            } else {
                $clave = strtoupper(trim($_POST['clave'] ?? ''));
                // Los folios DAE-... son servicios de la Dirección de Administración de la Emergencia
                if (str_starts_with($folio, 'DAE-') && ($s = (new Servicio())->verificarAcceso($folio, $clave))) {
                    unset($_SESSION['consulta_intentos']);
                    session_regenerate_id(true);
                    $_SESSION['servicios'][$s['folio']] = true;
                    $this->redirigir('servicios/ver', ['folio' => $s['folio']]);
                }
                // Los folios DRR-... son capacitaciones y comités de la Dirección de Reducción de Riesgos
                if (str_starts_with($folio, 'DRR-') && ($s = (new Reduccion())->verificarAcceso($folio, $clave))) {
                    unset($_SESSION['consulta_intentos']);
                    session_regenerate_id(true);
                    $_SESSION['drr'][$s['folio']] = true;
                    $this->redirigir('reduccion/ver', ['folio' => $s['folio']]);
                }
                $t = $this->tramites->verificarAcceso($folio, $clave);
                if ($t) {
                    unset($_SESSION['consulta_intentos']);
                    session_regenerate_id(true);
                    $_SESSION['tramites'][$t['folio']] = true;
                    $this->redirigir('tramite/ver', ['folio' => $t['folio']]);
                }
                $intentos['n']++;
                if ($intentos['n'] >= 5) {
                    $intentos = ['n' => 0, 'hasta' => time() + 600];
                }
                $_SESSION['consulta_intentos'] = $intentos;
                $error = 'El folio o la clave de acceso no son correctos.';
            }
        }

        $this->vista('tramite/consulta', [
            'activo' => 'tramites',
            'titulo' => 'Consultar mi trámite',
            'folio'  => $folio,
            'error'  => $error,
        ]);
    }

    // =================================================================
    //  PASO 2 en adelante: seguimiento y expediente
    // =================================================================

    public function ver(): void
    {
        $tramite = $this->tramiteConAcceso();

        $this->vista('tramite/ver', [
            'activo'      => 'tramites',
            'titulo'      => 'Mi trámite ' . $tramite['folio'],
            'tramite'     => $tramite,
            'pasos'       => Tramite::pasos($tramite),
            'requisitos'  => $this->tipos->requisitos((int) $tramite['tramite_tipo_id']),
            'expediente'  => $this->tramites->expedienteVigente((int) $tramite['id']),
            'historial'   => $this->tramites->seguimientoPublico((int) $tramite['id']),
            'observacion' => in_array($tramite['estatus'], ['con_observaciones', 'pago_observado', 'rechazado', 'evidencias_pendientes'], true)
                               ? $this->tramites->ultimaObservacion((int) $tramite['id'], $tramite['estatus']) : null,
            'puedeSubir'  => in_array($tramite['estatus'], Tramite::PUEDE_SUBIR_EXPEDIENTE, true),
            'puedePagar'  => (int) $tramite['requiere_pago'] === 1
                               && in_array($tramite['estatus'], Tramite::PUEDE_SUBIR_PAGO, true),
            'comprobante' => $this->tramites->archivoVigente((int) $tramite['id'], 'comprobante_pago'),
            'visitas'     => (int) $tramite['requiere_visita'] === 1 ? $this->tramites->visitas((int) $tramite['id']) : [],
            'evidencias'  => $this->tramites->evidenciasVigentes((int) $tramite['id']),
            'puedeEvidencias' => in_array($tramite['estatus'], Tramite::PUEDE_SUBIR_EVIDENCIAS, true),
            'facValores'  => Facturacion::valoresFormulario((new Facturacion())->obtener('tramite', (int) $tramite['id']), [
                                 'persona' => $tramite['sol_tipo_persona'] === 'moral' ? 'moral' : ($tramite['sol_tipo_persona'] === 'fisica' ? 'fisica' : ''),
                                 'rfc' => (string) $tramite['sol_rfc'], 'razon_social' => (string) ($tramite['sol_razon_social'] ?: $tramite['sol_nombre'])]),
            'facEditable' => $this->facturaEditable($tramite),
            'documento'   => $tramite['estatus'] === 'concluido'
                               ? $this->tramites->archivoVigente((int) $tramite['id'], 'documento_emitido') : null,
        ]);
    }

    /** GET: el solicitante descarga (o ve con &ver=1) el documento digital que emitió la DIAR */
    public function documento(): void
    {
        $tramite = $this->tramiteConAcceso();
        $a = $tramite['estatus'] === 'concluido'
            ? $this->tramites->archivoVigente((int) $tramite['id'], 'documento_emitido') : null;
        $ruta = $a ? realpath(STORAGE_PATH . '/expedientes/' . $a['archivo']) : false;
        $base = realpath(STORAGE_PATH . '/expedientes');
        if (!$a || !$ruta || !$base || strpos($ruta, $base) !== 0 || !is_file($ruta)) {
            http_response_code(404);
            exit('Documento no disponible.');
        }
        $ext = strtolower(pathinfo($a['archivo'], PATHINFO_EXTENSION));
        $nombre = ucfirst(str_replace(['ó', ' '], ['o', '_'], Tramite::nombreDocumento($tramite))) . '_' . $tramite['folio'] . '.' . $ext;
        header('Content-Type: ' . $a['mime']);
        header('Content-Length: ' . filesize($ruta));
        header('Content-Disposition: ' . (!empty($_GET['ver']) ? 'inline' : 'attachment') . '; filename="' . $nombre . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($ruta);
        exit;
    }

    /**
     * POST: evidencias fotográficas del cumplimiento de las observaciones de la visita.
     * Acepta varios archivos (fotos o PDF) en una sola entrega.
     */
    public function subirEvidencias(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirigir('tramite/consulta');
        }
        verificar_csrf();
        $tramite = $this->tramiteConAcceso();
        $volver = ['folio' => $tramite['folio']];
        if (!in_array($tramite['estatus'], Tramite::PUEDE_SUBIR_EVIDENCIAS, true)) {
            flash('danger', 'En este momento no se pueden enviar evidencias.');
            $this->redirigir('tramite/ver', $volver);
        }

        // $_FILES con varios archivos viene "por columnas": name[0], name[1]... Se reacomoda por archivo.
        $f = $_FILES['evidencias'] ?? null;
        $lista = [];
        if ($f && is_array($f['name'])) {
            foreach ($f['name'] as $i => $nombre) {
                if ($f['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
                $lista[] = ['name' => $nombre, 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
            }
        }
        $error = null;
        if (!$lista) {
            $error = 'Selecciona al menos una foto o archivo de evidencia.';
        } elseif (count($lista) > self::MAX_EVIDENCIAS) {
            $error = 'Puedes enviar como máximo ' . self::MAX_EVIDENCIAS . ' archivos por entrega.';
        } elseif (array_sum(array_column($lista, 'size')) > MAX_UPLOAD_MB * 1048576) {
            $error = 'Entre todos los archivos superan los ' . MAX_UPLOAD_MB . ' MB permitidos. Reduce el tamaño de las fotos.';
        }
        foreach ($lista as $archivo) {
            $error = $error ?? $this->validarArchivo($archivo, self::EXT_EVIDENCIAS);
        }
        if ($error) {
            flash('danger', $error);
            $this->redirigir('tramite/ver', $volver);
        }

        $carpeta = STORAGE_PATH . '/expedientes/' . (int) $tramite['id'];
        if (!is_dir($carpeta) && !mkdir($carpeta, 0775, true)) {
            flash('danger', 'No se pudo preparar la carpeta del trámite. Intenta más tarde.');
            $this->redirigir('tramite/ver', $volver);
        }
        $guardados = [];
        foreach ($lista as $archivo) {
            $ext = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
            $nombre = date('Ymd_His') . '_ev_' . bin2hex(random_bytes(6)) . '.' . $ext;
            if (!move_uploaded_file($archivo['tmp_name'], $carpeta . '/' . $nombre)) {
                flash('danger', 'No se pudo guardar uno de los archivos. Intenta de nuevo.');
                $this->redirigir('tramite/ver', $volver);
            }
            $guardados[] = [
                'archivo'         => (int) $tramite['id'] . '/' . $nombre,
                'nombre_original' => mb_substr(basename($archivo['name']), 0, 250),
                'mime'            => (new finfo(FILEINFO_MIME_TYPE))->file($carpeta . '/' . $nombre) ?: 'application/octet-stream',
                'tamano'          => (int) $archivo['size'],
            ];
        }
        $this->tramites->guardarEvidencias($tramite, $guardados);
        flash('success', 'Evidencias enviadas. La DIAR las revisará.');
        $this->redirigir('tramite/ver', $volver);
    }

    /** POST: recibe el archivo del expediente (paso 2) */
    public function subir(): void
    {
        $this->recibirArchivo('expediente', Tramite::PUEDE_SUBIR_EXPEDIENTE, 'guardarExpediente',
            'Expediente enviado. Tu trámite pasó a revisión.');
    }

    /** POST: recibe el comprobante de pago */
    public function subirPago(): void
    {
        $this->recibirArchivo('comprobante', Tramite::PUEDE_SUBIR_PAGO, 'guardarComprobantePago',
            'Comprobante enviado. Se validará tu pago.');
    }

    /**
     * Flujo común para recibir un archivo del solicitante:
     * valida estatus y archivo, lo guarda con nombre seguro en storage/ y llama al modelo.
     */
    private function recibirArchivo(string $campo, array $estatusPermitidos, string $metodoModelo, string $mensajeOk): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirigir('tramite/consulta');
        }
        verificar_csrf();
        $tramite = $this->tramiteConAcceso();
        $volver = ['folio' => $tramite['folio']];

        if (!in_array($tramite['estatus'], $estatusPermitidos, true)) {
            flash('danger', 'En este momento no se puede enviar ese archivo.');
            $this->redirigir('tramite/ver', $volver);
        }

        $f = $_FILES[$campo] ?? null;
        if ($error = $this->validarArchivo($f)) {
            flash('danger', $error);
            $this->redirigir('tramite/ver', $volver);
        }

        // Nombre seguro: nunca se usa el nombre original en disco
        $ext     = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        $carpeta = STORAGE_PATH . '/expedientes/' . (int) $tramite['id'];
        if (!is_dir($carpeta) && !mkdir($carpeta, 0775, true)) {
            flash('danger', 'No se pudo preparar la carpeta del trámite. Intenta más tarde.');
            $this->redirigir('tramite/ver', $volver);
        }
        $nombre = date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        if (!move_uploaded_file($f['tmp_name'], $carpeta . '/' . $nombre)) {
            flash('danger', 'No se pudo guardar el archivo. Intenta de nuevo.');
            $this->redirigir('tramite/ver', $volver);
        }

        $this->tramites->$metodoModelo($tramite, [
            'archivo'         => (int) $tramite['id'] . '/' . $nombre,
            'nombre_original' => mb_substr(basename($f['name']), 0, 250),
            'mime'            => (new finfo(FILEINFO_MIME_TYPE))->file($carpeta . '/' . $nombre) ?: 'application/octet-stream',
            'tamano'          => (int) $f['size'],
        ]);

        flash('success', $mensajeOk);
        $this->redirigir('tramite/ver', $volver);
    }

    /** Valida el archivo subido; devuelve el mensaje de error o null */
    private function validarArchivo(?array $f, array $extensiones = EXTENSIONES_PERMITIDAS): ?string
    {
        if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return 'Selecciona el archivo que vas a enviar.';
        }
        if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            return 'El archivo es demasiado grande. El máximo es ' . MAX_UPLOAD_MB . ' MB.';
        }
        if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            return 'El archivo no se recibió correctamente. Intenta de nuevo.';
        }
        if ($f['size'] > MAX_UPLOAD_MB * 1024 * 1024) {
            return 'El archivo es demasiado grande. El máximo es ' . MAX_UPLOAD_MB . ' MB.';
        }
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $extensiones, true)) {
            return 'Formato no permitido (' . basename($f['name']) . '). Usa: ' . strtoupper(implode(', ', $extensiones)) . '.';
        }
        return null;
    }

    /** Cierra el acceso a los trámites consultados en esta sesión */
    public function salir(): void
    {
        unset($_SESSION['tramites']);
        flash('success', 'Cerraste la consulta de tu trámite.');
        $this->redirigir('tramite/consulta');
    }

    /** Estatus en los que el solicitante todavía puede cambiar sus datos de factura (antes de que se valide el pago) */
    private function facturaEditable(array $t): bool
    {
        return (int) $t['requiere_pago'] === 1 && $t['pago_monto'] !== null
            && in_array($t['estatus'], array_merge(Tramite::PUEDE_SUBIR_PAGO, ['pago_enviado']), true);
    }

    /** POST: guarda "Requiere factura" y lleva a la orden de pago para imprimir */
    public function factura(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirigir('tramite/consulta');
        verificar_csrf();
        $t = $this->tramiteConAcceso();
        header('Location: ' . (new Facturacion())->recibir('tramite', $t, $this->facturaEditable($t), 'tramite/ver', 'tramite/orden-pago'));
        exit;
    }

    /** GET: orden de pago para imprimir (con datos de factura si los pidió) */
    public function ordenPago(): void
    {
        $t = $this->tramiteConAcceso();
        if ((int) $t['requiere_pago'] !== 1 || $t['pago_monto'] === null) $this->redirigir('tramite/ver', ['folio' => $t['folio']]);
        Facturacion::imprimir(Facturacion::datosPago('tramite', $t, url('tramite/ver', ['folio' => $t['folio'], '#' => 'orden-pago'])),
            (new Facturacion())->obtener('tramite', (int) $t['id']));
    }

    /** Trámite del ?folio= si esta sesión tiene acceso; si no, manda a la consulta */
    private function tramiteConAcceso(): array
    {
        $folio = strtoupper(trim($_GET['folio'] ?? ($_POST['folio'] ?? '')));
        if ($folio === '' || empty($_SESSION['tramites'][$folio])) {
            $this->redirigir('tramite/consulta', $folio !== '' ? ['folio' => $folio] : []);
        }
        $t = $this->tramites->porFolio($folio);
        if (!$t) {
            unset($_SESSION['tramites'][$folio]);
            $this->redirigir('tramite/consulta');
        }
        return $t;
    }
}
