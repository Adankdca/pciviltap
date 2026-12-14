<?php
/**
 * PANEL · Bitácora de emergencias (solo interno).
 * Registro de eventos atendidos en 6 partes: la Parte I crea el folio; las demás (cronometría,
 * lesionados, fuerza de tarea, vehículos y fotos) se agregan en el detalle solo cuando aplican.
 * Acceso: DAE (revisor y director), administrador, quien tenga acceso extra a la DAE y el capturista
 * con permiso. Catálogos y eliminar: director de la DAE y administrador.
 */
class BitacoraController extends Controller
{
    private const FOTOS = ['jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png']];

    private Emergencia $bit;
    private array $u;

    public function __construct()
    {
        $this->requiereRoles(['revisor', 'director', 'admin', 'capturista']);
        $this->u = usuario_actual();
        if (!puede_bitacora($this->u)) {
            $this->redirigir(inicio_panel($this->u));
        }
        $this->bit = new Emergencia();
    }

    // ------------------------------------------------------------------
    //  Lista y tablero
    // ------------------------------------------------------------------

    public function index(): void
    {
        $f = $this->filtros();
        $this->vista('bitacora/lista', [
            'activo' => 'bitacora', 'titulo' => 'Bitácora de emergencias',
            'f' => $f, 'lista' => $this->bit->listar($f), 'tipos' => $this->bit->tipos(false),
            'clasificaciones' => $this->bit->clasificaciones(false), 'puedeAdmin' => administra_bitacora($this->u),
            'scripts' => ['js/bitacora.js'],
        ], 'panel');
    }

    public function tablero(): void
    {
        $f = $this->filtros();
        $this->vista('bitacora/tablero', [
            'activo' => 'bitacora', 'titulo' => 'Tablero de la bitácora', 'f' => $f, 'tipos' => $this->bit->tipos(false),
            'r' => $this->bit->resumen($f), 'porTipo' => $this->bit->agrupar('tipo', $f, 20), 'porClas' => $this->bit->agrupar('clasificacion', $f, 10),
            'porColonia' => $this->bit->agrupar('localidad', $f, 10), 'porImpacto' => $this->bit->agrupar('impacto', $f, 3),
            'porMes' => $this->bit->porMes($f), 'puntos' => $this->bit->puntos($f),
            'estilos' => ['vendors/leaflet/leaflet.css'], 'scripts' => ['vendors/leaflet/leaflet.js', 'js/bitacora.js'],
        ], 'panel');
    }

    // ------------------------------------------------------------------
    //  Parte I
    // ------------------------------------------------------------------

    public function nuevo(): void
    {
        $dae = array_values(array_filter($this->bit->direcciones(), fn($d) => $d['siglas'] === 'DAE'));
        $this->formulario(null, ['fecha' => date('Y-m-d'), 'hora' => date('H:i'), 'nivel_impacto' => 'municipal',
                                 'direccion_id' => $dae[0]['id'] ?? null], []);
    }

    public function editar(): void
    {
        $ev = $this->evento();
        $this->formulario($ev, $ev + ['hora' => $ev['hora'] ? substr($ev['hora'], 0, 5) : ''], []);
    }

    public function guardar(): void
    {
        $this->post();
        $id = (int) ($_POST['id'] ?? 0);
        $ev = $id ? $this->evento($id) : null;
        [$nuevo, $errores] = $this->bit->guardar($_POST, (int) $this->u['id'], $id ?: null);
        if ($errores) {
            $this->formulario($ev, $_POST, $errores);
            return;
        }
        if (!$id) Bitacora::registrar((int) $this->u['id'], 'bitacora_alta', 'Evento ' . $this->bit->porId($nuevo)['folio']);
        flash('success', $id ? 'Evento actualizado.' : 'Evento registrado con el folio ' . $this->bit->porId($nuevo)['folio'] . '. Agrega las partes que apliquen.');
        $this->redirigir('bitacora/ver', ['id' => $nuevo]);
    }

    public function ver(): void
    {
        $ev = $this->evento();
        $id = (int) $ev['id'];
        $this->vista('bitacora/ver', [
            'activo' => 'bitacora', 'titulo' => $ev['folio'], 'ev' => $ev,
            'lesionados' => $this->bit->lesionados($id), 'fuerza' => $this->bit->fuerza($id), 'vehiculos' => $this->bit->vehiculos($id),
            'fotos' => $this->bit->fotos($id), 'puedeAdmin' => administra_bitacora($this->u),
            'catLesion' => $this->bit->catalogo('lesion'), 'catCondicion' => $this->bit->catalogo('condicion'),
            'catUnidad' => $this->bit->catalogo('tipo_unidad'), 'catDependencia' => $this->bit->catalogo('dependencia'),
            'estilos' => ['vendors/leaflet/leaflet.css', 'vendors/glightbox/glightbox.min.css'],
            'scripts' => ['vendors/leaflet/leaflet.js', 'vendors/glightbox/glightbox.min.js', 'js/dae.js', 'js/bitacora.js'],
        ], 'panel');
    }

    public function eliminar(): void
    {
        $this->post();
        $ev = $this->evento();
        if (!administra_bitacora($this->u)) {
            http_response_code(403);
            exit('Solo el director de la DAE o el administrador pueden eliminar eventos.');
        }
        $this->bit->eliminar($ev);
        Bitacora::registrar((int) $this->u['id'], 'bitacora_baja', 'Evento ' . $ev['folio'] . ': ' . mb_substr($ev['nombre'], 0, 200));
        flash('success', 'Se eliminó el evento ' . $ev['folio'] . '.');
        $this->redirigir('bitacora');
    }

    // ------------------------------------------------------------------
    //  Partes II a VI
    // ------------------------------------------------------------------

    public function cronometria(): void
    {
        $this->post();
        $ev = $this->evento();
        $error = $this->bit->guardarCronometria((int) $ev['id'], $_POST, (int) $this->u['id']);
        flash($error ? 'danger' : 'success', $error ?? 'Cronometría guardada.');
        $this->redirigir('bitacora/ver', ['id' => $ev['id'], '#' => 'cronometria']);
    }

    /** POST: agrega o edita un lesionado, una fuerza de tarea o un vehículo (parte = lesionado|fuerza|vehiculo) */
    public function fila(): void
    {
        $this->post();
        $ev = $this->evento();
        $parte = (string) ($_POST['parte'] ?? '');
        $error = $this->bit->guardarFila($parte, (int) $ev['id'], $_POST, (int) $this->u['id']);
        $txt = ['lesionado' => ['Lesionado', 'o'], 'fuerza' => ['Fuerza de tarea', 'a'], 'vehiculo' => ['Vehículo', 'o']][$parte] ?? ['Registro', 'o'];
        flash($error ? 'danger' : 'success', $error ?? $txt[0] . (empty($_POST['fila_id']) ? ' agregad' : ' actualizad') . $txt[1] . '.');
        $this->redirigir('bitacora/ver', ['id' => $ev['id'], '#' => $parte]);
    }

    public function quitarFila(): void
    {
        $this->post();
        $ev = $this->evento();
        $parte = (string) ($_POST['parte'] ?? '');
        $this->bit->quitarFila($parte, (int) $ev['id'], (int) ($_POST['fila_id'] ?? 0), (int) $this->u['id']);
        flash('success', 'Registro quitado.');
        $this->redirigir('bitacora/ver', ['id' => $ev['id'], '#' => $parte]);
    }

    public function fotos(): void
    {
        $this->post();
        $ev = $this->evento();
        $lista = array_slice(archivos_multiples($_FILES['fotos'] ?? null), 0, 20);
        $ok = 0;
        $fallas = [];
        foreach ($lista as $f) {
            $r = subir_archivo($f, 'bitacora/' . $ev['id'], self::FOTOS, 'foto_');
            if (is_string($r)) { $fallas[] = $f['name'] . ': ' . $r; continue; }
            reducir_imagen(STORAGE_PATH . '/' . $r[0], $r[2], 1920);
            $this->bit->agregarFoto((int) $ev['id'], $r, count($lista) === 1 ? (string) ($_POST['descripcion'] ?? '') : '', (int) $this->u['id']);
            $ok++;
        }
        $msg = !$lista ? 'Selecciona al menos una foto.' : trim(($ok ? "Se agregaron $ok foto(s)." : '') . ($fallas ? ' No se pudieron subir: ' . implode(' · ', $fallas) : ''));
        flash(!$lista || ($fallas && !$ok) ? 'danger' : ($fallas ? 'warning' : 'success'), $msg);
        $this->redirigir('bitacora/ver', ['id' => $ev['id'], '#' => 'fotos']);
    }

    /** POST: describe o quita una foto (&quitar=1) */
    public function fotoAccion(): void
    {
        $this->post();
        $foto = $this->bit->foto((int) ($_POST['foto_id'] ?? 0));
        if (!$foto) $this->redirigir('bitacora');
        if (!empty($_POST['quitar'])) {
            $this->bit->quitarFoto($foto, (int) $this->u['id']);
            flash('success', 'Foto quitada.');
        } else {
            $this->bit->describirFoto($foto, (string) ($_POST['descripcion'] ?? ''));
            flash('success', 'Descripción guardada.');
        }
        $this->redirigir('bitacora/ver', ['id' => $foto['evento_id'], '#' => 'fotos']);
    }

    public function foto(): void
    {
        $foto = $this->bit->foto((int) ($_GET['id'] ?? 0));
        if (!$foto) {
            http_response_code(404);
            exit('Foto no disponible.');
        }
        servir_archivo($foto['archivo'], $foto['mime'], $foto['nombre'], true);
    }

    // ------------------------------------------------------------------
    //  Catálogos (director de la DAE y administrador)
    // ------------------------------------------------------------------

    public function catalogos(): void
    {
        if (!administra_bitacora($this->u)) {
            flash('warning', 'Los catálogos los administra el director de la DAE.');
            $this->redirigir('bitacora');
        }
        $tab = (string) ($_GET['tab'] ?? 'fenomenos');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verificar_csrf();
            $que = (string) ($_POST['que'] ?? '');
            $error = $this->bit->guardarCatalogo($que, $_POST);
            flash($error ? 'danger' : 'success', $error ?? 'Catálogo actualizado.');
            $this->redirigir('bitacora/catalogos', ['tab' => $tab, '#' => $_POST['ancla'] ?? null]);
        }
        $cats = [];
        foreach (array_keys(Emergencia::CATALOGOS) as $c) $cats[$c] = $this->bit->catalogo($c, false);
        $this->vista('bitacora/catalogos', [
            'activo' => 'bitacora', 'titulo' => 'Catálogos de la bitácora', 'tab' => $tab,
            'tipos' => $this->bit->tipos(false), 'clasificaciones' => $this->bit->clasificaciones(false), 'cats' => $cats,
            'usos' => $this->bit->usosCatalogo(), 'scripts' => ['js/bitacora.js'],
        ], 'panel');
    }

    // ------------------------------------------------------------------

    private function formulario(?array $ev, array $d, array $errores): void
    {
        $this->vista('bitacora/form', [
            'activo' => 'bitacora', 'titulo' => $ev ? 'Editar ' . $ev['folio'] : 'Registrar evento',
            'ev' => $ev, 'd' => $d, 'errores' => $errores,
            'tipos' => $this->bit->tipos(), 'clasificaciones' => $this->bit->clasificaciones(),
            'direcciones' => $this->bit->direcciones(), 'localidades' => $this->bit->localidades(),
            'estilos' => ['vendors/quill/quill.snow.css', 'vendors/leaflet/leaflet.css'],
            'scripts' => ['vendors/quill/quill.min.js', 'vendors/leaflet/leaflet.js', 'js/bitacora.js'],
        ], 'panel');
    }

    /** Filtros de lista y tablero; por omisión, el año en curso */
    private function filtros(): array
    {
        $fecha = fn($k, $def) => DateTime::createFromFormat('!Y-m-d', (string) ($_GET[$k] ?? '')) ? $_GET[$k] : $def;
        return ['desde' => $fecha('desde', date('Y-01-01')), 'hasta' => $fecha('hasta', date('Y-12-31')),
                'tipo' => (int) ($_GET['tipo'] ?? 0), 'clasificacion' => (int) ($_GET['clasificacion'] ?? 0),
                'impacto' => (string) ($_GET['impacto'] ?? ''), 'q' => mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 80)];
    }

    private function post(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirigir('bitacora');
        verificar_csrf();
    }

    private function evento(?int $id = null): array
    {
        $ev = $this->bit->porId($id ?? (int) ($_GET['id'] ?? ($_POST['id'] ?? 0)));
        if (!$ev) {
            flash('warning', 'No se encontró el evento.');
            $this->redirigir('bitacora');
        }
        return $ev;
    }
}
