<?php
/**
 * PORTAL · Servicios de la Dirección de Administración de la Emergencia (DAE).
 * El ciudadano ve el calendario de ambulancias, solicita (poda, traslado, cobertura de evento),
 * recibe folio y clave, y da seguimiento: sube lo que se le pide y descarga la opinión técnica.
 * La consulta con folio + clave es la misma de los trámites (tramite/consulta reconoce los folios DAE-).
 */
class ServicioPublicoController extends Controller
{
    public const IMAGENES = ['jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png']];
    public const DOCUMENTOS = self::IMAGENES + ['pdf' => ['application/pdf']];
    public const FOTOS_MIN = 4;
    public const FOTOS_MAX = 6;
    private const LADO_MAX_FOTO = 1920;

    private Servicio $servicios;

    public function __construct()
    {
        $this->servicios = new Servicio();
    }

    /** Servicios de la DAE + calendario de ambulancias */
    public function index(): void
    {
        $this->vista('servicios/index', [
            'activo' => 'tramites', 'titulo' => 'Servicios de emergencias',
            'tipos'  => $this->servicios->tipos(true),
            'cal'    => $this->calendario(),
        ]);
    }

    /** Formulario de solicitud del tipo ?tipo=POD|TRA|COB y su registro */
    public function solicitar(): void
    {
        $tipo = $this->servicios->tipoPorClave(strtoupper((string) ($_GET['tipo'] ?? ($_POST['tipo'] ?? ''))));
        if (!$tipo || !(int) $tipo['activo']) {
            flash('warning', 'Elige el servicio que quieres solicitar.');
            $this->redirigir('servicios');
        }
        $errores = [];
        $d = ['fecha_servicio' => $_GET['fecha'] ?? ''];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verificar_csrf();
            [$d, $errores] = $this->validar($_POST, $tipo);
            $guardados = [];
            if (!$errores) {
                [$guardados, $errores] = $this->recibirArchivos($tipo);
            }
            if (!$errores) {
                $r = $this->servicios->registrar($d, $tipo, $guardados);
                session_regenerate_id(true);
                $_SESSION['servicios'][$r['folio']] = true;
                $_SESSION['clave_servicio'] = $r['clave'];
                $s = $this->servicios->porId($r['id']);
                if ($s['sol_correo']) {
                    Correo::enviar($s['sol_correo'], 'Solicitud registrada ' . $s['folio'],
                        '<p>Hola ' . e($s['sol_nombre']) . ':</p><p>Registramos tu solicitud de <b>' . e($s['tipo_nombre']) . '</b>.</p>'
                        . '<table cellpadding="6"><tr><td>Folio</td><td><b style="font-size:17px">' . e($s['folio']) . '</b></td></tr>'
                        . '<tr><td>Clave de acceso</td><td><b style="font-size:17px;letter-spacing:1px">' . e($r['clave']) . '</b></td></tr></table>'
                        . '<p>Te daremos respuesta en <b>' . (int) $s['dias_respuesta'] . ' días hábiles</b>. '
                        . 'Consulta el avance en ' . e(BASE_URL) . 'index.php?r=tramite/consulta</p>');
                }
                $this->redirigir('servicios/registrado', ['folio' => $r['folio']]);
            }
            foreach ($guardados as $g) @unlink(STORAGE_PATH . '/' . $g[1]);
        }
        $this->vista('servicios/solicitar', [
            'activo' => 'tramites', 'titulo' => $tipo['nombre'], 'miga' => ['Servicios de emergencias', url('servicios')],
            'tipo' => $tipo, 'd' => $d, 'errores' => $errores,
            'cal' => $tipo['flujo'] !== 'poda' ? $this->calendario() : null,
            'scripts' => ['js/servicios.js'],
        ]);
    }

    /** Acuse: folio y clave (la clave solo se ve en este momento) */
    public function registrado(): void
    {
        $s = $this->servicioConAcceso();
        $clave = $_SESSION['clave_servicio'] ?? null;
        unset($_SESSION['clave_servicio']);
        $this->vista('servicios/registrado', ['activo' => 'tramites', 'titulo' => 'Solicitud registrada', 's' => $s, 'clave' => $clave]);
    }

    /** Seguimiento del solicitante */
    public function ver(): void
    {
        $s = $this->servicioConAcceso();
        $this->vista('servicios/ver', [
            'activo' => 'tramites', 'titulo' => 'Mi solicitud ' . $s['folio'],
            's' => $s, 'archivos' => $this->servicios->archivos((int) $s['id']),
            'historial' => $this->servicios->seguimiento((int) $s['id'], true),
            'aviso' => in_array($s['estatus'], ['con_observaciones', 'opinion_emitida', 'pago_pendiente', 'no_procede', 'cancelado'], true)
                         ? $this->servicios->ultimoAviso($s) : null,
            'carga' => Servicio::CARGAS_SOLICITANTE[$s['estatus']] ?? null,
            'facValores' => Facturacion::valoresFormulario((new Facturacion())->obtener('servicio', (int) $s['id']),
                                ['razon_social' => (string) $s['sol_nombre'], 'domicilio' => (string) $s['domicilio']]),
            'estilos' => ['vendors/glightbox/glightbox.min.css'],
            'scripts' => ['vendors/glightbox/glightbox.min.js', 'js/servicios.js'],
        ]);
    }

    /** POST: el solicitante sube lo que le toca en su estatus (documentos, respuesta de DU/CFE, comprobante) */
    public function subir(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirigir('servicios');
        verificar_csrf();
        $s = $this->servicioConAcceso();
        $carga = Servicio::CARGAS_SOLICITANTE[$s['estatus']] ?? null;
        if (!$carga) {
            flash('warning', 'En este momento tu solicitud no necesita archivos.');
            $this->redirigir('servicios/ver', ['folio' => $s['folio']]);
        }
        $lista = archivos_multiples($_FILES['archivos'] ?? null);
        $comentario = mb_substr(trim((string) ($_POST['comentario'] ?? '')), 0, 2000);
        $error = null;
        if (!$lista && !($carga[0] === 'documento' && $comentario !== '')) $error = 'Selecciona al menos un archivo.';
        if (count($lista) > 5) $error = 'Puedes subir hasta 5 archivos a la vez.';
        $guardados = [];
        foreach ($error ? [] : $lista as $f) {
            $r = $this->guardar($f, $carga[0], $s['folio']);
            if (is_string($r)) { $error = $f['name'] . ': ' . $r; break; }
            $guardados[] = $r;
        }
        if ($error) {
            foreach ($guardados as $g) @unlink(STORAGE_PATH . '/' . $g[1]);
            flash('danger', $error);
            $this->redirigir('servicios/ver', ['folio' => $s['folio']]);
        }
        $this->servicios->cargaSolicitante($s, $guardados, $comentario);
        flash('success', 'Listo, se envió a la Dirección de Administración de la Emergencia.');
        $this->redirigir('servicios/ver', ['folio' => $s['folio']]);
    }

    /** GET: archivo de la solicitud (?folio=&id=, &ver=1 para verlo en el navegador) */
    public function archivo(): void
    {
        $s = $this->servicioConAcceso();
        $a = $this->servicios->archivo((int) ($_GET['id'] ?? 0));
        if (!$a || (int) $a['servicio_id'] !== (int) $s['id']) {
            http_response_code(404);
            exit('Archivo no disponible.');
        }
        servir_archivo($a['archivo'], $a['mime'], $a['nombre'], !empty($_GET['ver']));
    }

    public function salir(): void
    {
        unset($_SESSION['servicios']);
        flash('success', 'Cerraste la consulta de tu solicitud.');
        $this->redirigir('tramite/consulta');
    }

    // ------------------------------------------------------------------

    /** Calendario del mes ?mes=YYYY-MM (de este mes a 12 meses adelante) */
    private function calendario(): array
    {
        $mes = (string) ($_GET['mes'] ?? '');
        $primero = DateTime::createFromFormat('!Y-m', $mes) ?: new DateTime('first day of this month');
        $min = new DateTime('first day of this month 00:00');
        $max = (clone $min)->modify('+12 months');
        if ($primero < $min) $primero = $min;
        if ($primero > $max) $primero = $max;
        $ultimo = (clone $primero)->modify('last day of this month');
        return [
            'mes' => $primero->format('Y-m'), 'inicio' => $primero->format('Y-m-d'), 'fin' => $ultimo->format('Y-m-d'),
            'total' => $this->servicios->totalAmbulancias(),
            'ocupacion' => $this->servicios->ocupacionAmbulancias($primero->format('Y-m-d'), $ultimo->format('Y-m-d')),
            'anterior' => $primero > $min ? (clone $primero)->modify('-1 month')->format('Y-m') : null,
            'siguiente' => $primero < $max ? (clone $primero)->modify('+1 month')->format('Y-m') : null,
        ];
    }

    /** Valida los datos según el tipo. Devuelve [datos limpios, errores] */
    private function validar(array $p, array $tipo): array
    {
        $t = fn($k, $max = 250) => mb_substr(trim((string) ($p[$k] ?? '')), 0, $max);
        $d = ['sol_nombre' => $t('sol_nombre', 200), 'sol_telefono' => preg_replace('/\D/', '', (string) ($p['sol_telefono'] ?? '')),
              'sol_correo' => mb_strtolower($t('sol_correo', 150)) ?: null, 'descripcion' => $t('descripcion', 3000) ?: null];
        $e = [];
        if (mb_strlen($d['sol_nombre']) < 5) $e[] = 'Escribe tu nombre completo.';
        if (strlen($d['sol_telefono']) !== 10) $e[] = 'El teléfono debe tener 10 dígitos.';
        if ($d['sol_correo'] && !filter_var($d['sol_correo'], FILTER_VALIDATE_EMAIL)) $e[] = 'El correo electrónico no es válido.';
        if (empty($p['acepto'])) $e[] = 'Debes aceptar el aviso de privacidad.';

        if ($tipo['flujo'] === 'poda') {
            $d += ['domicilio' => $t('domicilio'), 'colonia' => $t('colonia', 120) ?: null, 'referencias' => $t('referencias') ?: null,
                   'hay_cables' => in_array($p['hay_cables'] ?? '', ['0', '1'], true) ? (int) $p['hay_cables'] : null,
                   'sobre_techo' => in_array($p['sobre_techo'] ?? '', ['0', '1'], true) ? (int) $p['sobre_techo'] : null];
            if ($d['domicilio'] === '') $e[] = 'Escribe la dirección donde está el árbol.';
            if (!$d['descripcion']) $e[] = 'Describe lo que se observa del árbol (cables, techos, riesgo).';
            if ($d['hay_cables'] === null) $e[] = 'Indica si hay cables cerca del árbol.';
            if ($d['sobre_techo'] === null) $e[] = 'Indica si el árbol está encima de algún techo.';
            return [$d, $e];
        }

        // Ambulancia: fecha disponible en el calendario
        $d['fecha_servicio'] = $t('fecha_servicio', 10);
        $d['hora_inicio'] = $t('hora_inicio', 5) ?: null;
        $fecha = DateTime::createFromFormat('!Y-m-d', $d['fecha_servicio']);
        if (!$fecha) {
            $e[] = 'Elige la fecha del servicio en el calendario.';
        } elseif ($fecha < new DateTime('today')) {
            $e[] = 'La fecha del servicio no puede ser anterior a hoy.';
        } elseif (!$this->servicios->diaDisponible($d['fecha_servicio'])) {
            $e[] = 'Ya no hay ambulancias disponibles el ' . $fecha->format('d/m/Y') . '. Elige otra fecha en el calendario.';
        }
        if (!$d['hora_inicio'] || !DateTime::createFromFormat('H:i', $d['hora_inicio'])) $e[] = 'Indica la hora.';

        if ($tipo['flujo'] === 'traslado') {
            $d += ['paciente_nombre' => $t('paciente_nombre', 200), 'paciente_edad' => ctype_digit((string) ($p['paciente_edad'] ?? '')) ? (int) $p['paciente_edad'] : null,
                   'paciente_condicion' => $t('paciente_condicion', 3000), 'contacto_nombre' => $t('contacto_nombre', 200),
                   'contacto_telefono' => preg_replace('/\D/', '', (string) ($p['contacto_telefono'] ?? '')),
                   'origen' => $t('origen'), 'destino' => $t('destino')];
            if (mb_strlen($d['paciente_nombre']) < 5) $e[] = 'Escribe el nombre completo del paciente.';
            if ($d['paciente_edad'] === null || $d['paciente_edad'] > 120) $e[] = 'Indica la edad del paciente.';
            if ($d['paciente_condicion'] === '') $e[] = 'Describe el diagnóstico o estado del paciente.';
            if (mb_strlen($d['contacto_nombre']) < 5) $e[] = 'Escribe el nombre del familiar o contacto.';
            if (strlen($d['contacto_telefono']) !== 10) $e[] = 'El teléfono del contacto debe tener 10 dígitos.';
            if ($d['origen'] === '') $e[] = 'Indica de dónde sale el traslado.';
            if ($d['destino'] === '') $e[] = 'Indica a dónde va el traslado.';
        } else {
            $d += ['evento_nombre' => $t('evento_nombre', 200), 'domicilio' => $t('domicilio'), 'colonia' => $t('colonia', 120) ?: null,
                   'hora_fin' => $t('hora_fin', 5) ?: null,
                   'afluencia' => ctype_digit((string) ($p['afluencia'] ?? '')) ? (int) $p['afluencia'] : null];
            if ($d['evento_nombre'] === '') $e[] = 'Escribe el nombre del evento.';
            if ($d['domicilio'] === '') $e[] = 'Escribe el lugar del evento.';
            if (!$d['hora_fin'] || !DateTime::createFromFormat('H:i', $d['hora_fin'])) $e[] = 'Indica a qué hora termina el evento.';
            elseif ($d['hora_inicio'] && $d['hora_fin'] <= $d['hora_inicio']) $e[] = 'La hora de término debe ser después de la hora de inicio.';
            if (!$d['afluencia']) $e[] = 'Indica cuántas personas esperan en el evento.';
        }
        return [$d, $e];
    }

    /** Guarda los archivos del formulario. Devuelve [guardados, errores] */
    private function recibirArchivos(array $tipo): array
    {
        $guardados = [];
        $deshacer = function (string $error) use (&$guardados) {
            foreach ($guardados as $g) @unlink(STORAGE_PATH . '/' . $g[1]);
            return [[], [$error]];
        };
        if ($tipo['flujo'] === 'poda') {
            $fotos = archivos_multiples($_FILES['fotos'] ?? null);
            if (count($fotos) < self::FOTOS_MIN) return [[], ['Sube al menos ' . self::FOTOS_MIN . ' fotografías del árbol desde diferentes ángulos.']];
            if (count($fotos) > self::FOTOS_MAX) return [[], ['Puedes subir hasta ' . self::FOTOS_MAX . ' fotografías.']];
            foreach ($fotos as $f) {
                $r = $this->guardar($f, 'foto');
                if (is_string($r)) return $deshacer($f['name'] . ': ' . $r);
                $guardados[] = $r;
            }
        } elseif ($tipo['flujo'] === 'traslado') {
            foreach (['historial' => true, 'alta' => false] as $campo => $obligatorio) {
                $f = $_FILES[$campo] ?? null;
                if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) {
                    if ($obligatorio) return $deshacer('Sube el historial clínico del paciente.');
                    continue;
                }
                $r = $this->guardar($f, $campo);
                if (is_string($r)) return $deshacer(($campo === 'alta' ? 'Alta del paciente: ' : 'Historial clínico: ') . $r);
                $guardados[] = $r;
            }
        }
        return [$guardados, []];
    }

    /** Guarda un archivo en storage/servicios/AAAA. Devuelve [tipo, rel, nombre, mime, tamaño] o el error */
    private function guardar(array $f, string $tipo, string $folio = '')
    {
        $r = subir_archivo($f, 'servicios/' . date('Y'), $tipo === 'foto' ? self::IMAGENES : self::DOCUMENTOS, $tipo . '_');
        if (is_string($r)) return $r;
        $ruta = STORAGE_PATH . '/' . $r[0];
        if (in_array($r[2], ['image/jpeg', 'image/png'], true)) reducir_imagen($ruta, $r[2], self::LADO_MAX_FOTO);
        clearstatcache(true, $ruta);
        return [$tipo, $r[0], $r[1], $r[2], (int) filesize($ruta)];
    }

    /** POST: guarda "Requiere factura" y lleva a la orden de pago para imprimir */
    public function factura(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirigir('tramite/consulta');
        verificar_csrf();
        $s = $this->servicioConAcceso();
        $editable = in_array($s['estatus'], ['pago_pendiente', 'pago_enviado'], true) && $s['pago_monto'] !== null;
        header('Location: ' . (new Facturacion())->recibir('servicio', $s, $editable, 'servicios/ver', 'servicios/orden-pago'));
        exit;
    }

    /** GET: orden de pago para imprimir */
    public function ordenPago(): void
    {
        $s = $this->servicioConAcceso();
        if ($s['pago_monto'] === null || !in_array($s['estatus'], ['pago_pendiente', 'pago_enviado'], true)) {
            $this->redirigir('servicios/ver', ['folio' => $s['folio']]);
        }
        Facturacion::imprimir(Facturacion::datosPago('servicio', $s, url('servicios/ver', ['folio' => $s['folio'], '#' => 'orden-pago'])),
            (new Facturacion())->obtener('servicio', (int) $s['id']));
    }

    /** Servicio del ?folio= si esta sesión tiene acceso; si no, a la consulta */
    private function servicioConAcceso(): array
    {
        $folio = strtoupper(trim((string) ($_GET['folio'] ?? ($_POST['folio'] ?? ''))));
        if ($folio === '' || empty($_SESSION['servicios'][$folio])) {
            $this->redirigir('tramite/consulta', $folio !== '' ? ['folio' => $folio] : []);
        }
        $s = $this->servicios->porFolio($folio);
        if (!$s) {
            unset($_SESSION['servicios'][$folio]);
            $this->redirigir('tramite/consulta');
        }
        return $s;
    }
}
