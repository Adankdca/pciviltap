<?php
/**
 * PANEL DAE · Registro de unidades (parque vehicular): lista con galería de fotos al dar clic,
 * alta y edición, fotos, tarjeta de circulación, póliza e historial de mantenimientos con factura.
 * Lo usan el revisor y el director de la DAE, y el administrador. Corregir o borrar un mantenimiento: director de la DAE o administrador.
 */
class UnidadController extends Controller
{
    private const FOTOS_POR_ENVIO = 10;
    private const FACTURA = ['pdf' => ['application/pdf'], 'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png'],
                             'xml' => ['text/xml', 'application/xml']];

    private Unidad $unidades;
    private array $u;

    public function __construct()
    {
        $this->requiereRoles(['revisor', 'director', 'admin']);
        $this->u = usuario_actual();
        if (!puede_atender('DAE', $this->u)) {          // usuarios de la DAE o con acceso que les dio el administrador
            $this->redirigir(inicio_panel($this->u));
        }
        $this->unidades = new Unidad();
    }

    /** Lista: ?q=, &estado=, &amb=1, &docs=vencidos|por_vencer */
    public function index(): void
    {
        $f = ['q' => mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 60), 'estado' => (string) ($_GET['estado'] ?? ''),
              'amb' => !empty($_GET['amb']), 'docs' => in_array($_GET['docs'] ?? '', ['vencidos', 'por_vencer'], true) ? $_GET['docs'] : ''];
        $lista = $this->unidades->listar($f['q'], $f['estado'], $f['amb'], $f['docs']);
        $this->vista('unidades/lista', [
            'activo' => 'unidades', 'titulo' => 'Unidades',
            'lista' => $lista, 'f' => $f, 'resumen' => $this->unidades->resumen(),
            'galerias' => $this->unidades->fotosDe(array_column($lista, 'id')),
            'estilos' => ['vendors/glightbox/glightbox.min.css'],
            'scripts' => ['vendors/glightbox/glightbox.min.js', 'js/dae.js'],
        ], 'panel');
    }

    public function nueva(): void
    {
        $this->formulario(null, [], []);
    }

    public function editar(): void
    {
        $un = $this->unidadDelRequest();
        $this->formulario($un, $un, []);
    }

    /** POST: alta o edición (con fotos nuevas en la alta) */
    public function guardar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirigir('unidades');
        verificar_csrf();
        $id = (int) ($_POST['id'] ?? 0);
        $actual = $id ? $this->unidadDelRequest() : null;
        [$nuevoId, $errores] = $this->unidades->guardar($_POST, $id ?: null);
        if ($errores) {
            $this->formulario($actual, $_POST, $errores);
            return;
        }
        $msg = $id ? 'Unidad actualizada.' : 'Unidad registrada.';
        $fotos = $this->subirFotos($nuevoId);
        if ($fotos !== '') $msg .= ' ' . $fotos;
        flash('success', $msg);
        $this->redirigir('unidades/ver', ['id' => $nuevoId]);
    }

    /** Ficha de la unidad: galería, documentos y mantenimientos (?editar_mtto=id abre ese mantenimiento para corregirlo) */
    public function ver(): void
    {
        $un = $this->unidadDelRequest();
        $editar = $this->esDirectorDae() ? (int) ($_GET['editar_mtto'] ?? 0) : 0;
        $this->ficha($un, [], [], $editar);
    }

    /** Pinta la ficha. $errores/$mf = formulario de mantenimiento con errores; $editarId = mantenimiento en edición */
    private function ficha(array $un, array $errores, array $mf, int $editarId): void
    {
        $this->vista('unidades/ver', [
            'activo' => 'unidades', 'titulo' => 'Unidad ' . $un['numero_economico'], 'un' => $un,
            'fotos' => $this->unidades->fotos((int) $un['id']), 'mttos' => $this->unidades->mantenimientos((int) $un['id']),
            'puedeBorrar' => $this->esDirectorDae(), 'errores' => $errores, 'mf' => $mf, 'editarId' => $editarId,
            'cargas' => (new Combustible())->cargasDeUnidad((int) $un['id'], 15),
            'estilos' => ['vendors/glightbox/glightbox.min.css'],
            'scripts' => ['vendors/glightbox/glightbox.min.js', 'js/dae.js'],
        ], 'panel');
    }

    /** GET: foto de una unidad (?id=foto) */
    public function foto(): void
    {
        $f = $this->unidades->foto((int) ($_GET['id'] ?? 0));
        if (!$f) {
            http_response_code(404);
            exit('Foto no disponible.');
        }
        header('Cache-Control: private, max-age=86400');
        servir_archivo($f['archivo'], $f['mime'], $f['nombre'], true);
    }

    /** POST: agrega fotos a la unidad */
    public function subirFotosPost(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirigir('unidades');
        verificar_csrf();
        $un = $this->unidadDelRequest();
        $msg = $this->subirFotos((int) $un['id']);
        flash(str_contains($msg, 'no se') || $msg === '' ? 'warning' : 'success', $msg ?: 'Selecciona al menos una foto.');
        $this->redirigir('unidades/ver', ['id' => $un['id']]);
    }

    /** POST: pone la foto como portada, o la quita (&quitar=1) */
    public function fotoAccion(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirigir('unidades');
        verificar_csrf();
        $f = $this->unidades->foto((int) ($_POST['foto_id'] ?? 0));
        if (!$f) $this->redirigir('unidades');
        if (!empty($_POST['quitar'])) {
            $this->unidades->quitarFoto($f);
            flash('success', 'Foto quitada.');
        } else {
            $this->unidades->portada($f);
            flash('success', 'Portada actualizada.');
        }
        $this->redirigir('unidades/ver', ['id' => $f['unidad_id']]);
    }

    /** POST: registra un mantenimiento, o corrige uno ya capturado si llega mtto_id (director de la DAE o administrador) */
    public function mantenimiento(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirigir('unidades');
        verificar_csrf();
        $un = $this->unidadDelRequest();

        $editar = null;
        if (!empty($_POST['mtto_id'])) {
            $editar = $this->unidades->mantenimiento((int) $_POST['mtto_id']);
            if (!$editar || (int) $editar['unidad_id'] !== (int) $un['id']) $this->redirigir('unidades/ver', ['id' => $un['id']]);
            if (!$this->esDirectorDae()) {
                http_response_code(403);
                exit('Solo el director puede corregir mantenimientos.');
            }
        }

        [$m, $errores] = Unidad::validarMantenimiento($_POST);
        $factura = null;
        if (!$errores && !empty($_FILES['factura']['name'])) {
            $r = subir_archivo($_FILES['factura'], 'unidades/' . $un['id'], self::FACTURA, 'factura_');
            if (is_string($r)) $errores[] = 'Factura: ' . $r;
            else $factura = $r;
        }
        if ($errores) {
            $this->ficha($un, $errores, $_POST, $editar ? (int) $editar['id'] : 0);
            return;
        }

        if ($editar) {
            $this->unidades->actualizarMantenimiento($editar, $m, $factura, !empty($_POST['quitar_factura']));
            flash('success', 'Mantenimiento corregido.');
        } else {
            $this->unidades->agregarMantenimiento((int) $un['id'], $m, $factura, (int) $this->u['id']);
            flash('success', 'Mantenimiento registrado.');
        }
        $this->redirigir('unidades/ver', ['id' => $un['id'], '#' => 'mantenimientos']);
    }

    /** POST: borra un mantenimiento capturado por error (director o administrador) */
    public function quitarMantenimiento(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirigir('unidades');
        verificar_csrf();
        $m = $this->unidades->mantenimiento((int) ($_POST['mtto_id'] ?? 0));
        if (!$m) $this->redirigir('unidades');
        if (!$this->esDirectorDae()) {
            http_response_code(403);
            exit('Solo el director puede borrar mantenimientos.');
        }
        $this->unidades->quitarMantenimiento($m);
        flash('success', 'Mantenimiento borrado.');
        $this->redirigir('unidades/ver', ['id' => $m['unidad_id']]);
    }

    /** GET: factura de un mantenimiento (?id=mantenimiento) */
    public function factura(): void
    {
        $m = $this->unidades->mantenimiento((int) ($_GET['id'] ?? 0));
        if (!$m || !$m['factura']) {
            http_response_code(404);
            exit('Factura no disponible.');
        }
        servir_archivo($m['factura'], $m['factura_mime'], $m['factura_nombre'], !empty($_GET['ver']));
    }

    // ------------------------------------------------------------------

    private function formulario(?array $un, array $d, array $errores): void
    {
        $this->vista('unidades/form', [
            'activo' => 'unidades', 'titulo' => $un ? 'Editar unidad ' . $un['numero_economico'] : 'Nueva unidad',
            'un' => $un, 'd' => $d, 'errores' => $errores,
        ], 'panel');
    }

    /** Guarda las fotos del campo fotos[]. Devuelve el mensaje para el usuario ('' si no mandaron fotos) */
    private function subirFotos(int $unidadId): string
    {
        $lista = array_slice(archivos_multiples($_FILES['fotos'] ?? null), 0, self::FOTOS_POR_ENVIO);
        if (!$lista) return '';
        $ok = 0;
        $fallas = [];
        foreach ($lista as $f) {
            $r = subir_archivo($f, 'unidades/' . $unidadId, ServicioPublicoController::IMAGENES, 'foto_');
            if (is_string($r)) { $fallas[] = $f['name'] . ' (' . $r . ')'; continue; }
            reducir_imagen(STORAGE_PATH . '/' . $r[0], $r[2], 1920);
            $this->unidades->agregarFoto($unidadId, $r, (int) $this->u['id']);
            $ok++;
        }
        return ($ok ? "Se agregaron $ok foto(s)." : '') . ($fallas ? ' Estas no se pudieron subir: ' . implode('; ', $fallas) : '');
    }

    /** Director de la DAE o administrador (no el director de otra dirección con acceso extra) */
    private function esDirectorDae(): bool
    {
        return $this->u['rol'] === 'admin' || ($this->u['rol'] === 'director' && $this->u['direccion'] === 'DAE');
    }

    private function unidadDelRequest(): array
    {
        $un = $this->unidades->porId((int) ($_GET['id'] ?? ($_POST['id'] ?? 0)));
        if (!$un) {
            flash('warning', 'No se encontró la unidad.');
            $this->redirigir('unidades');
        }
        return $un;
    }
}
