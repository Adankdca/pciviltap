<?php
/**
 * PANEL DAT · Inventario tecnológico en 4 pestañas: PCIVILTAP, Infraestructura VHF, Multi-alerta y Eventos.
 * PCIVILTAP (estaciones hidrometeorológicas) e Infraestructura VHF (radios base, móviles y portátiles) comparten
 * expediente, resguardos e historial; VHF agrega dictamen por inspección, servicios programados y pendientes.
 * Ambas tienen mapa interactivo (Leaflet) con filtros por zona y tipo.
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

    /**
     * Página con las 4 pestañas: ?tab=pciviltap|vhf|multialerta|eventos
     * y, dentro de PCIVILTAP y VHF, la vista &ver=equipos|mantenimiento|mapa (mantenimiento solo en VHF).
     * Filtros: &estatus= &q= &tipo= &dictamen=
     */
    public function index(): void
    {
        $tab = isset(self::PESTANAS[$_GET['tab'] ?? '']) ? $_GET['tab'] : 'pciviltap';
        $vistas = $tab === 'vhf' ? ['equipos', 'mantenimiento', 'mapa'] : ['equipos', 'mapa'];
        $ver = in_array($_GET['ver'] ?? '', $vistas, true) ? $_GET['ver'] : 'equipos';
        $f = ['estatus'  => isset(Dat::estatusDe($tab)[$_GET['estatus'] ?? '']) ? $_GET['estatus'] : '',
              'q'        => mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 60),
              'tipo'     => isset(Dat::TIPOS_VHF[$_GET['tipo'] ?? '']) ? $_GET['tipo'] : '',
              'dictamen' => (isset(Dat::DICTAMENES[$_GET['dictamen'] ?? '']) || ($_GET['dictamen'] ?? '') === 'sin') ? $_GET['dictamen'] : ''];
        $datos = ['activo' => 'dat', 'titulo' => 'Tecnologías', 'tab' => $tab, 'ver' => $ver, 'pestanas' => self::PESTANAS, 'f' => $f,
                  'scripts' => ['js/dat.js'], 'conteos' => ['pciviltap' => array_sum($this->dat->conteo('pciviltap')), 'vhf' => array_sum($this->dat->conteo('vhf'))]];
        if ($tab === 'pciviltap' || $tab === 'vhf') {
            $datos['conteo'] = $this->dat->conteo($tab);
            if ($ver === 'equipos') {
                $datos['lista'] = $this->dat->listar($tab, $f['estatus'], $f['q'], $f['tipo'], $f['dictamen']);
            }
            if ($ver === 'mapa') {
                $datos['puntos'] = $this->dat->mapa($tab);
                $datos['estilos'] = ['vendors/leaflet/leaflet.css'];
                $datos['scripts'] = ['vendors/leaflet/leaflet.js', 'js/dat.js'];
            }
        }
        if ($tab === 'pciviltap' && $ver === 'equipos') $datos['proximos'] = $this->dat->proximos('pciviltap');
        if ($tab === 'eventos') {
            // Mapa de ubicación de todos los equipos con coordenadas (PCIVILTAP + VHF)
            $datos['puntos'] = ['pciviltap' => $this->dat->mapa('pciviltap'), 'vhf' => $this->dat->mapa('vhf')];
            $datos['estilos'] = ['vendors/leaflet/leaflet.css'];
            $datos['scripts'] = ['vendors/leaflet/leaflet.js', 'js/dat.js'];
        }
        if ($tab === 'vhf') {
            $datos['dictamenes'] = $this->dat->conteoDictamen('vhf');
            $datos['pendientes'] = $this->dat->pendientes('vhf');
            if ($ver === 'mantenimiento') $datos['realizados'] = $this->dat->realizados('vhf');
        }
        $this->vista('dat/index', $datos, 'panel');
    }

    /** ?seccion=pciviltap|vhf */
    public function nuevo(): void
    {
        $sec = ($_GET['seccion'] ?? '') === 'vhf' ? 'vhf' : 'pciviltap';
        $this->formulario(null, ['seccion' => $sec, 'estatus' => $sec === 'vhf' ? 'en_bodega' : 'en_stock', 'fecha_alta' => date('Y-m-d')], []);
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
        $sec = $eq ? $eq['seccion'] : (($_POST['seccion'] ?? '') === 'vhf' ? 'vhf' : 'pciviltap');
        [$v, $errores] = $this->dat->validarEquipo($_POST, $sec, $id ?: null);
        if ($errores) {
            $this->formulario($eq, ['seccion' => $sec] + $_POST, $errores);
            return;
        }
        $nuevo = $this->dat->guardarEquipo($v, $id ?: null, (int) $this->u['id']);
        Bitacora::registrar((int) $this->u['id'], $id ? 'DAT: editó equipo' : 'DAT: alta de equipo', $v['no_inventario']);
        flash('success', $id ? 'Ficha actualizada.' : ($sec === 'vhf' ? 'Equipo registrado.' : 'Estación registrada.') . ' Asígnale su resguardo y ubicación.');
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
        $volver = ($_POST['volver'] ?? '') === 'estacion' ? ['dat/estacion', ['id' => $eq['id']]] : ['dat', ['tab' => $eq['seccion']]];
        $nuevo = (string) ($_POST['estatus'] ?? '');
        $fecha = trim((string) ($_POST['fecha'] ?? ''));
        $motivo = mb_substr(trim((string) ($_POST['motivo'] ?? '')), 0, 500);
        $errores = [];
        if (!isset(Dat::estatusDe($eq['seccion'])[$nuevo])) $errores[] = 'Elige el nuevo estatus.';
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
        $a = $eq['seccion'] === 'vhf' ? 'o' : 'a';          // "el equipo" / "la estación"
        flash('success', $eq['no_inventario'] . ': ' . ($nuevo === 'baja_definitiva' ? "dad$a de baja."
            : ($eq['estatus'] === 'baja_definitiva' ? "reactivad$a." : 'estatus actualizado a ' . Dat::ETIQUETAS[$nuevo][0] . '.')));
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

    /**
     * POST: servicio del equipo.
     * PCIVILTAP: reporte de servicio con fotos de evidencia (fotos[]).
     * VHF: inspección o mantenimiento realizado con las 4 fotos obligatorias (foto_<posición>), o programar un servicio (sin fotos).
     */
    public function mantenimiento(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirigir('dat');
        verificar_csrf();
        $eq = $this->equipoDelRequest();
        [$v, $errores] = $this->dat->validarMantenimiento($eq, $_POST);
        $porSubir = [];                          // [archivo de $_FILES, posición]
        if ($eq['seccion'] === 'vhf') {
            if ($v['modo'] !== 'programar') {
                foreach (Dat::fotosPara($eq['tipo']) as $pos => $txt) {
                    $f = $_FILES['foto_' . $pos] ?? null;
                    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) $errores[] = "Falta la foto $txt.";
                    else $porSubir[] = [$f, $pos];
                }
            }
        } else {
            foreach (array_slice(archivos_multiples($_FILES['fotos'] ?? null), 0, Dat::MAX_FOTOS) as $f) $porSubir[] = [$f, null];
            if (!$porSubir) $errores[] = 'Agrega al menos una foto de evidencia.';
        }
        $subidas = [];
        if (!$errores) {
            foreach ($porSubir as [$f, $pos]) {
                $r = subir_archivo($f, 'dat/' . $eq['id'], ServicioPublicoController::IMAGENES, 'servicio_');
                if (is_string($r)) { $errores[] = $f['name'] . ': ' . $r; continue; }
                reducir_imagen(STORAGE_PATH . '/' . $r[0], $r[2], 1920);
                $subidas[] = [$r, $pos];
            }
        }
        if ($errores) {
            foreach ($subidas as [$a]) @unlink(STORAGE_PATH . '/' . $a[0]);
            $this->expediente($eq, 'mantenimiento', $errores, $_POST, 'mantenimiento');
            return;
        }
        $id = $this->dat->guardarMantenimiento($eq, $v, (int) $this->u['id']);
        foreach ($subidas as [$a, $pos]) $this->dat->agregarFoto($id, $a, $pos);
        Bitacora::registrar((int) $this->u['id'], 'DAT: ' . ($v['modo'] === 'programar' ? 'programó servicio' : 'registró servicio'),
                            $eq['no_inventario'] . ' · ' . $v['tipo']);
        flash('success', $v['modo'] === 'programar' ? 'Servicio programado para el ' . date('d/m/Y', strtotime($v['fecha_programada'])) . '.'
                         : ($v['tipo'] === 'rutina' ? 'Inspección registrada.' : 'Reporte de servicio guardado.'));
        $this->redirigir('dat/estacion', ['id' => $eq['id'], '#' => 'sec-mantenimiento']);
    }

    /**
     * POST: corrige un servicio ya realizado (solo director de la DAT o administrador).
     * Solo técnico, descripción, refacciones, próxima fecha y observaciones; se pueden agregar fotos,
     * nunca borrar las originales. Cada cambio queda en el registro de cambios del servicio.
     */
    public function corregirMantenimiento(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirigir('dat');
        verificar_csrf();
        $eq = $this->equipoDelRequest();
        if (!$this->puedeCorregirMtto()) {
            http_response_code(403);
            exit('Solo el director de la DAT o el administrador pueden corregir servicios.');
        }
        $m = $this->dat->mantenimientoRealizado((int) ($_POST['mtto_id'] ?? 0), (int) $eq['id']);
        if (!$m) {
            flash('warning', 'No se encontró el servicio.');
            $this->redirigir('dat/estacion', ['id' => $eq['id'], '#' => 'sec-mantenimiento']);
        }
        [$v, $errores] = $this->dat->validarCorreccionMtto($eq, $m, $_POST);

        $nuevas = archivos_multiples($_FILES['fotos'] ?? null);
        $libres = max(0, Dat::MAX_FOTOS + 4 - $m['num_fotos']);
        if (count($nuevas) > $libres) $errores[] = $libres ? "Puedes agregar hasta $libres foto(s) más a este servicio." : 'Este servicio ya tiene el máximo de fotos.';
        $subidas = [];
        if (!$errores) {
            foreach ($nuevas as $f) {
                $r = subir_archivo($f, 'dat/' . $eq['id'], ServicioPublicoController::IMAGENES, 'servicio_');
                if (is_string($r)) { $errores[] = $f['name'] . ': ' . $r; continue; }
                reducir_imagen(STORAGE_PATH . '/' . $r[0], $r[2], 1920);
                $subidas[] = $r;
            }
        }
        if ($errores) {
            foreach ($subidas as $a) @unlink(STORAGE_PATH . '/' . $a[0]);
            $this->expediente($eq, 'mantenimiento', $errores, $_POST, 'corregir_mtto');
            return;
        }
        $n = $this->dat->corregirMantenimiento($m, $v, (int) $this->u['id'], count($subidas));
        foreach ($subidas as $a) $this->dat->agregarFoto((int) $m['id'], $a, 'agregada');
        if ($n) {
            Bitacora::registrar((int) $this->u['id'], 'DAT: corrigió servicio', $eq['no_inventario'] . ' · servicio del ' . date('d/m/Y', strtotime($m['fecha_realizada'])));
            flash('success', 'Servicio corregido. El cambio quedó registrado.');
        } else {
            flash('info', 'No hubo cambios que guardar.');
        }
        $this->redirigir('dat/estacion', ['id' => $eq['id'], '#' => 'mtto-' . $m['id']]);
    }

    /** Corregir servicios realizados: director de la DAT o administrador (no quien solo tiene acceso extra a la DAT) */
    private function puedeCorregirMtto(): bool
    {
        return $this->u['rol'] === 'admin' || ($this->u['rol'] === 'director' && $this->u['direccion'] === 'DAT');
    }

    /** POST: cancela un servicio programado que aún no se realiza */
    public function cancelarProgramado(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirigir('dat');
        verificar_csrf();
        $eq = $this->equipoDelRequest();
        if ($this->dat->cancelarProgramado((int) ($_POST['mtto_id'] ?? 0), (int) $eq['id'])) {
            Bitacora::registrar((int) $this->u['id'], 'DAT: canceló servicio programado', $eq['no_inventario']);
            flash('success', 'Servicio programado cancelado.');
        } else {
            flash('warning', 'El servicio ya no estaba pendiente.');
        }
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
            'activo' => 'dat',
            'titulo' => $eq ? 'Editar ' . mb_strtolower(Dat::nombreTipo($eq)) . ' ' . $eq['no_inventario']
                            : (($d['seccion'] ?? '') === 'vhf' ? 'Registrar equipo VHF' : 'Registrar nueva estación'),
            'eq' => $eq, 'd' => $d, 'errores' => $errores,
        ], 'panel');
    }

    /** $form = 'resguardo' | 'corregir' | 'mantenimiento' abre ese formulario con lo capturado y sus errores */
    private function expediente(array $eq, string $pest, array $errores, array $capturado, string $form): void
    {
        $resguardos = $this->dat->resguardos((int) $eq['id']);
        $this->vista('dat/estacion', [
            'activo' => 'dat', 'titulo' => Dat::nombreTipo($eq) . ' ' . $eq['no_inventario'], 'eq' => $eq, 'pest' => $pest,
            'vigente' => ($resguardos && $resguardos[0]['fecha_retiro'] === null) ? $resguardos[0] : null,
            'anteriores' => array_values(array_filter($resguardos, fn($r) => $r['fecha_retiro'] !== null)),
            'mttos' => $this->dat->mantenimientos((int) $eq['id']),
            'sitios' => $this->dat->sitios(), 'unidades' => $this->dat->unidades(),
            'errores' => $errores, 'c' => $capturado, 'form' => $form, 'puedeCorregirMtto' => $this->puedeCorregirMtto(),
            'otros_en_sitio' => ($resguardos && $resguardos[0]['fecha_retiro'] === null && $resguardos[0]['sitio_id'])
                ? $this->dat->otrosEnSitio((int) $resguardos[0]['sitio_id'], (int) $eq['id']) : 0,
            'estilos' => ['vendors/glightbox/glightbox.min.css', 'vendors/leaflet/leaflet.css'],
            'scripts' => ['vendors/glightbox/glightbox.min.js', 'vendors/leaflet/leaflet.js', 'js/dat.js'],
        ], 'panel');
    }

    private function equipoDelRequest(): array
    {
        $eq = $this->dat->porId((int) ($_GET['id'] ?? ($_POST['id'] ?? 0)));
        if (!$eq || !in_array($eq['seccion'], ['pciviltap', 'vhf'], true)) {
            flash('warning', 'No se encontró el equipo.');
            $this->redirigir('dat');
        }
        return $eq;
    }
}
