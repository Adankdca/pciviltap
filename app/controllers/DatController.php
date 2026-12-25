<?php
/**
 * PANEL DAT · Inventario tecnológico en 4 pestañas: PCIVILTAP, Infraestructura VHF, Multi-alerta y Eventos.
 * Primera entrega: PCIVILTAP (estaciones hidrometeorológicas)
 *   - Altas y bajas: lista con filtro por estatus, registrar estación, dar de baja, reactivar, ver historial.
 *   - Expediente por estación: Resguardo actual (editar datos, cambiar / reubicar), resguardantes anteriores
 *     y bitácora de mantenimiento (nuevo reporte de servicio, lista cronológica, ficha técnica en PDF).
 * Lo usan los usuarios de la DAT (revisor y director) y el administrador.
 */
class DatController extends Controller
{
    private const PESTANAS = [
        'pciviltap'   => ['PCIVILTAP', 'flaticon-dashboard'],
        'vhf'         => ['Infraestructura VHF', 'flaticon-signs-1'],
        'multialerta' => ['Multi-alerta', 'flaticon-alarm'],
        'eventos'     => ['Eventos', 'flaticon-list-3'],
    ];

    private Dat $dat;
    private array $u;

    public function __construct()
    {
        $this->requiereRoles(['revisor', 'director', 'admin']);
        $this->u = usuario_actual();
        if (!puede_atender('DAT', $this->u)) {
            $this->redirigir(inicio_panel($this->u));
        }
        $this->dat = new Dat();
    }

    /** Página con las 4 pestañas: ?tab=pciviltap|vhf|multialerta|eventos; en PCIVILTAP, &estatus= y &q= */
    public function index(): void
    {
        $tab = isset(self::PESTANAS[$_GET['tab'] ?? '']) ? $_GET['tab'] : 'pciviltap';
        $f = ['estatus' => isset(Dat::ESTATUS[$_GET['estatus'] ?? '']) ? $_GET['estatus'] : '',
              'q' => mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 60)];
        $datos = ['activo' => 'dat', 'titulo' => 'Tecnologías', 'tab' => $tab, 'pestanas' => self::PESTANAS, 'f' => $f,
                  'scripts' => ['js/dat.js']];
        if ($tab === 'pciviltap') {
            $datos += ['lista' => $this->dat->listar('pciviltap', $f['estatus'], $f['q']), 'conteo' => $this->dat->conteo('pciviltap'),
                       'proximos' => $this->dat->proximos('pciviltap')];
        }
        $this->vista('dat/index', $datos, 'panel');
    }

    public function nuevo(): void
    {
        $this->formulario(null, ['estatus' => 'en_stock', 'fecha_alta' => date('Y-m-d')], []);
    }

    public function editar(): void
    {
        $eq = $this->equipoDelRequest();
        $this->formulario($eq, $eq, []);
    }

    /** POST: alta o edición de la ficha de la estación */
    public function guardar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirigir('dat');
        verificar_csrf();
        $id = (int) ($_POST['id'] ?? 0);
        $eq = $id ? $this->equipoDelRequest() : null;
        [$v, $errores] = $this->dat->validarEquipo($_POST, 'pciviltap', $id ?: null);
        if ($errores) {
            $this->formulario($eq, $_POST, $errores);
            return;
        }
        $nuevo = $this->dat->guardarEquipo($v, $id ?: null, (int) $this->u['id']);
        Bitacora::registrar((int) $this->u['id'], $id ? 'DAT: editó equipo' : 'DAT: alta de equipo', $v['no_inventario']);
        flash('success', $id ? 'Ficha actualizada.' : 'Estación registrada. Asígnale su resguardo y ubicación.');
        $this->redirigir('dat/estacion', ['id' => $nuevo]);
    }

    /** Expediente de la estación: ?id= (las secciones se alcanzan con #sec-resguardo, #sec-anteriores, #sec-mantenimiento) */
    public function estacion(): void
    {
        $eq = $this->equipoDelRequest();
        $this->expediente($eq, '', [], [], '');
    }

    /** POST: cambia el estatus (dar de baja, reactivar, en mantenimiento...) con su motivo y documento */
    public function estatus(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirigir('dat');
        verificar_csrf();
        $eq = $this->equipoDelRequest();
        $volver = ($_POST['volver'] ?? '') === 'estacion' ? ['dat/estacion', ['id' => $eq['id']]] : ['dat', ['tab' => 'pciviltap']];
        $nuevo = (string) ($_POST['estatus'] ?? '');
        $fecha = trim((string) ($_POST['fecha'] ?? ''));
        $motivo = mb_substr(trim((string) ($_POST['motivo'] ?? '')), 0, 500);
        $errores = [];
        if (!isset(Dat::ESTATUS[$nuevo])) $errores[] = 'Elige el nuevo estatus.';
        elseif ($nuevo === $eq['estatus']) $errores[] = 'La estación ya tiene ese estatus.';
        if ($motivo === '') $errores[] = 'Captura el motivo.';
        $errores = array_merge($errores, $this->dat->validarFecha($eq, $fecha));
        $doc = null;
        if (!$errores && !empty($_FILES['documento']['name'])) {
            $r = subir_archivo($_FILES['documento'], 'dat/' . $eq['id'], Dat::DOCUMENTOS, 'mov_');
            if (is_string($r)) $errores[] = 'Documento: ' . $r;
            else $doc = $r;
        }
        if ($errores) {
            flash('danger', implode(' ', $errores));
            $this->redirigir(...$volver);
        }
        $this->dat->cambiarEstatus($eq, $nuevo, $fecha, $motivo, $doc, (int) $this->u['id']);
        Bitacora::registrar((int) $this->u['id'], 'DAT: cambio de estatus', $eq['no_inventario'] . ': ' . $eq['estatus'] . ' → ' . $nuevo);
        flash('success', $eq['no_inventario'] . ': ' . ($nuevo === 'baja_definitiva' ? 'dada de baja.'
            : ($eq['estatus'] === 'baja_definitiva' ? 'reactivada.' : 'estatus actualizado a ' . Dat::ESTATUS[$nuevo][0] . '.')));
        $this->redirigir(...$volver);
    }

    /** GET: línea de tiempo del equipo (fragmento HTML para la ventana "Ver historial") */
    public function historial(): void
    {
        $eq = $this->dat->porId((int) ($_GET['id'] ?? 0));
        if (!$eq) {
            http_response_code(404);
            exit('<p class="text-muted">No se encontró el equipo.</p>');
        }
        $items = $this->dat->historial($eq);
        require __DIR__ . '/../views/dat/_historial.php';
    }

    /** POST: cambia el resguardo / reubica (cierra el vigente y abre uno nuevo) */
    public function resguardo(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirigir('dat');
        verificar_csrf();
        $eq = $this->equipoDelRequest();
        [$v, $errores] = $this->dat->validarResguardo($eq, $_POST);
        $foto = $doc = null;
        if (!$errores && !empty($_FILES['foto']['name'])) {
            $r = subir_archivo($_FILES['foto'], 'dat/' . $eq['id'], ServicioPublicoController::IMAGENES, 'instalacion_');
            if (is_string($r)) $errores[] = 'Foto: ' . $r;
            else { reducir_imagen(STORAGE_PATH . '/' . $r[0], $r[2], 1920); $foto = $r; }
        }
        if (!$errores && !empty($_FILES['documento']['name'])) {
            $r = subir_archivo($_FILES['documento'], 'dat/' . $eq['id'], Dat::DOCUMENTOS, 'resguardo_');
            if (is_string($r)) $errores[] = 'Documento: ' . $r;
            else $doc = $r;
        }
        if ($errores) {
            foreach (array_filter([$foto, $doc]) as $a) @unlink(STORAGE_PATH . '/' . $a[0]);
            $this->expediente($eq, 'resguardo', $errores, $_POST, 'resguardo');
            return;
        }
        $this->dat->cambiarResguardo($eq, $v, $foto, $doc, (int) $this->u['id']);
        Bitacora::registrar((int) $this->u['id'], 'DAT: cambio de resguardo', $eq['no_inventario']);
        flash('success', 'Resguardo actualizado. El anterior quedó en el historial.');
        $this->redirigir('dat/estacion', ['id' => $eq['id'], '#' => 'sec-resguardo']);
    }

    /** POST: corrige los datos del resguardo vigente (y de su sitio) sin cambiar de responsable */
    public function corregir(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirigir('dat');
        verificar_csrf();
        $eq = $this->equipoDelRequest();
        $res = $this->dat->resguardos((int) $eq['id']);
        $vig = ($res && $res[0]['fecha_retiro'] === null) ? $res[0] : null;
        if (!$vig) {
            flash('warning', 'La estación no tiene un resguardo vigente que corregir.');
            $this->redirigir('dat/estacion', ['id' => $eq['id']]);
        }
        [$v, $errores] = $this->dat->validarCorreccion($vig, $_POST);
        $foto = $doc = null;
        if (!$errores && !empty($_FILES['foto']['name'])) {
            $r = subir_archivo($_FILES['foto'], 'dat/' . $eq['id'], ServicioPublicoController::IMAGENES, 'instalacion_');
            if (is_string($r)) $errores[] = 'Foto: ' . $r;
            else { reducir_imagen(STORAGE_PATH . '/' . $r[0], $r[2], 1920); $foto = $r; }
        }
        if (!$errores && !empty($_FILES['documento']['name'])) {
            $r = subir_archivo($_FILES['documento'], 'dat/' . $eq['id'], Dat::DOCUMENTOS, 'resguardo_');
            if (is_string($r)) $errores[] = 'Documento: ' . $r;
            else $doc = $r;
        }
        if ($errores) {
            foreach (array_filter([$foto, $doc]) as $a) @unlink(STORAGE_PATH . '/' . $a[0]);
            $this->expediente($eq, 'resguardo', $errores, $_POST, 'corregir');
            return;
        }
        foreach ($this->dat->corregirResguardo($vig, $v, $foto, $doc) as $viejo) @unlink(STORAGE_PATH . '/' . $viejo);
        Bitacora::registrar((int) $this->u['id'], 'DAT: corrigió datos del resguardo', $eq['no_inventario']);
        flash('success', 'Datos del resguardo actualizados.');
        $this->redirigir('dat/estacion', ['id' => $eq['id'], '#' => 'sec-resguardo']);
    }

    /** POST: nuevo reporte de servicio, con fotos de evidencia */
    public function mantenimiento(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirigir('dat');
        verificar_csrf();
        $eq = $this->equipoDelRequest();
        [$v, $errores] = $this->dat->validarMantenimiento($eq, $_POST);
        $fotos = array_slice(archivos_multiples($_FILES['fotos'] ?? null), 0, Dat::MAX_FOTOS);
        if (!$errores && !$fotos) $errores[] = 'Agrega al menos una foto de evidencia.';
        $subidas = [];
        if (!$errores) {
            foreach ($fotos as $f) {
                $r = subir_archivo($f, 'dat/' . $eq['id'], ServicioPublicoController::IMAGENES, 'servicio_');
                if (is_string($r)) { $errores[] = $f['name'] . ': ' . $r; continue; }
                reducir_imagen(STORAGE_PATH . '/' . $r[0], $r[2], 1920);
                $subidas[] = $r;
            }
        }
        if ($errores) {
            foreach ($subidas as $a) @unlink(STORAGE_PATH . '/' . $a[0]);
            $this->expediente($eq, 'mantenimiento', $errores, $_POST, 'mantenimiento');
            return;
        }
        $id = $this->dat->guardarMantenimiento($eq, $v, (int) $this->u['id']);
        foreach ($subidas as $a) $this->dat->agregarFoto($id, $a);
        Bitacora::registrar((int) $this->u['id'], 'DAT: reporte de servicio', $eq['no_inventario'] . ' · ' . $v['tipo']);
        flash('success', 'Reporte de servicio guardado.');
        $this->redirigir('dat/estacion', ['id' => $eq['id'], '#' => 'sec-mantenimiento']);
    }

    /** GET: archivos del expediente. ?tipo=foto|instalacion|resguardo|movimiento&id= */
    public function archivo(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        $tipo = (string) ($_GET['tipo'] ?? '');
        $a = null;
        if ($tipo === 'foto' && ($f = $this->dat->foto($id))) {
            $a = [$f['archivo'], $f['mime'], $f['nombre']];
        } elseif (($tipo === 'instalacion' || $tipo === 'resguardo') && ($r = $this->dat->resguardo($id))) {
            $a = $tipo === 'instalacion' ? ($r['foto'] ? [$r['foto'], $r['foto_mime'], 'instalacion.' . pathinfo($r['foto'], PATHINFO_EXTENSION)] : null)
                                         : ($r['documento'] ? [$r['documento'], $r['documento_mime'], $r['documento_nombre']] : null);
        } elseif ($tipo === 'movimiento' && ($m = $this->dat->movimiento($id)) && $m['documento']) {
            $a = [$m['documento'], $m['documento_mime'], $m['documento_nombre']];
        }
        if (!$a) {
            http_response_code(404);
            exit('Archivo no disponible.');
        }
        header('Cache-Control: private, max-age=86400');
        servir_archivo($a[0], $a[1], $a[2], true);
    }

    /** GET: ficha técnica de la estación en PDF */
    public function ficha(): void
    {
        $eq = $this->equipoDelRequest();
        $pdf = DatFichaPdf::generar($eq, $this->dat->resguardos((int) $eq['id']), $this->dat->mantenimientos((int) $eq['id']));
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="ficha_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $eq['no_inventario']) . '.pdf"');
        header('Content-Length: ' . strlen($pdf));
        echo $pdf;
    }

    // ------------------------------------------------------------------

    private function formulario(?array $eq, array $d, array $errores): void
    {
        $this->vista('dat/form', [
            'activo' => 'dat', 'titulo' => $eq ? 'Editar estación ' . $eq['no_inventario'] : 'Registrar nueva estación',
            'eq' => $eq, 'd' => $d, 'errores' => $errores,
        ], 'panel');
    }

    /** $form = 'resguardo' | 'corregir' | 'mantenimiento' abre ese formulario con lo capturado y sus errores */
    private function expediente(array $eq, string $pest, array $errores, array $capturado, string $form): void
    {
        $resguardos = $this->dat->resguardos((int) $eq['id']);
        $this->vista('dat/estacion', [
            'activo' => 'dat', 'titulo' => 'Estación ' . $eq['no_inventario'], 'eq' => $eq, 'pest' => $pest,
            'vigente' => ($resguardos && $resguardos[0]['fecha_retiro'] === null) ? $resguardos[0] : null,
            'anteriores' => array_values(array_filter($resguardos, fn($r) => $r['fecha_retiro'] !== null)),
            'mttos' => $this->dat->mantenimientos((int) $eq['id']),
            'sitios' => $this->dat->sitios(), 'unidades' => $this->dat->unidades(),
            'errores' => $errores, 'c' => $capturado, 'form' => $form,
            'otros_en_sitio' => ($resguardos && $resguardos[0]['fecha_retiro'] === null && $resguardos[0]['sitio_id'])
                ? $this->dat->otrosEnSitio((int) $resguardos[0]['sitio_id'], (int) $eq['id']) : 0,
            'estilos' => ['vendors/glightbox/glightbox.min.css', 'vendors/leaflet/leaflet.css'],
            'scripts' => ['vendors/glightbox/glightbox.min.js', 'vendors/leaflet/leaflet.js', 'js/dat.js'],
        ], 'panel');
    }

    private function equipoDelRequest(): array
    {
        $eq = $this->dat->porId((int) ($_GET['id'] ?? ($_POST['id'] ?? 0)));
        if (!$eq || $eq['seccion'] !== 'pciviltap') {
            flash('warning', 'No se encontró la estación.');
            $this->redirigir('dat');
        }
        return $eq;
    }
}
