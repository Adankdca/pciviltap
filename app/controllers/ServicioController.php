<?php
/**
 * PANEL DAE · Servicios: bandeja, detalle con acciones, archivos y catálogo de tipos.
 * Lo usan el revisor y el director de la DAE, y el administrador. Los tipos los ajusta el director.
 */
class ServicioController extends Controller
{
    private Servicio $servicios;
    private array $u;

    public function __construct()
    {
        $this->requiereRoles(['revisor', 'director', 'admin']);
        $this->u = usuario_actual();
        if (!puede_atender('DAE', $this->u)) {          // usuarios de la DAE o con acceso que les dio el administrador
            $this->redirigir(inicio_panel($this->u));
        }
        $this->servicios = new Servicio();
    }

    /** Bandeja: ?vista=atender|espera|agenda|cerrados|todos, &tipo=, &q= */
    public function index(): void
    {
        $vista = isset(Servicio::VISTAS[$_GET['vista'] ?? '']) ? $_GET['vista'] : 'atender';
        $tipo = (int) ($_GET['tipo'] ?? 0);
        $texto = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 80);
        $this->vista('dae/servicios', [
            'activo' => 'dae/servicios', 'titulo' => 'Servicios de emergencias',
            'lista' => $this->servicios->listar($vista, $tipo, $texto), 'conteos' => $this->servicios->conteos(),
            'proximos' => $this->servicios->proximos(), 'tipos' => $this->servicios->tipos(),
            'vistaActual' => $vista, 'tipo' => $tipo, 'texto' => $texto,   // no 'vista': choca con el parámetro de Controller::vista()
        ], 'panel');
    }

    public function ver(): void
    {
        $s = $this->servicioDelRequest();
        $fecha = $s['agenda_fecha'] ? substr($s['agenda_fecha'], 0, 10) : ($s['fecha_servicio'] ?: date('Y-m-d'));
        $unidades = new Unidad();
        $this->vista('dae/servicio', [
            'activo' => 'dae/servicios', 'titulo' => $s['folio'],
            's' => $s, 'archivos' => $this->servicios->archivos((int) $s['id']),
            'historial' => $this->servicios->seguimiento((int) $s['id']),
            'acciones' => Servicio::accionesDisponibles($s),
            'opciones' => $s['flujo'] === 'poda' ? $unidades->operativas() : $unidades->ambulanciasDisponibles(),
            'ocupadas' => $this->servicios->unidadesOcupadasEl($fecha, (int) $s['id']), 'fechaUnidades' => $fecha,
            'estilos' => ['vendors/glightbox/glightbox.min.css'],
            'scripts' => ['vendors/glightbox/glightbox.min.js', 'js/panel.js', 'js/dae.js'],
        ], 'panel');
    }

    /** POST: acción del personal (con archivos: opinión técnica, evidencias del servicio) */
    public function accion(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirigir('dae/servicios');
        verificar_csrf();
        $s = $this->servicioDelRequest();
        $accion = (string) ($_POST['accion'] ?? '');
        $archivos = [];
        $error = null;
        if ($accion === 'registrar_verificacion' && ($_POST['resultado'] ?? '') === 'requiere_opinion' && !empty($_FILES['opinion']['name'])) {
            $r = $this->guardar($_FILES['opinion'], 'opinion', ['pdf' => ['application/pdf']] + ServicioPublicoController::IMAGENES);
            if (is_string($r)) $error = 'Opinión técnica: ' . $r;
            else $archivos[] = $r;
        }
        if ($accion === 'concluir') {
            foreach (array_slice(archivos_multiples($_FILES['evidencias'] ?? null), 0, 6) as $f) {
                $r = $this->guardar($f, 'evidencia', ServicioPublicoController::IMAGENES);
                if (is_string($r)) { $error = $f['name'] . ': ' . $r; break; }
                $archivos[] = $r;
            }
        }
        $errores = $error ? [$error] : $this->servicios->ejecutarAccion($s, $accion, $this->u, $_POST, $archivos);
        if ($errores) {
            foreach ($archivos as $a) @unlink(STORAGE_PATH . '/' . $a[1]);
            flash('danger', implode(' ', $errores));
            $this->redirigir('dae/servicio', ['id' => $s['id']]);
        }
        if ($accion !== 'nota') {
            $nuevo = $this->servicios->porId((int) $s['id']);
            Servicio::notificar($nuevo, $this->servicios->seguimiento((int) $s['id'], true)[0]['comentario'] ?? '');
        }
        flash('success', $accion === 'nota' ? 'Nota agregada.' : 'Listo: ' . Servicio::CORTO[$this->servicios->porId((int) $s['id'])['estatus']] . '.');
        $this->redirigir('dae/servicio', ['id' => $s['id']]);
    }

    /** POST: el personal adjunta un documento para el solicitante (opinión técnica corregida, oficio) */
    public function adjuntar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirigir('dae/servicios');
        verificar_csrf();
        $s = $this->servicioDelRequest();
        $tipo = ($_POST['tipo'] ?? '') === 'opinion' ? 'opinion' : 'documento';
        $r = $this->guardar($_FILES['archivo'] ?? null, $tipo, ['pdf' => ['application/pdf']] + ServicioPublicoController::IMAGENES);
        if (is_string($r)) {
            flash('danger', $r);
        } else {
            $this->servicios->adjuntarPersonal($s, $tipo, $r, (int) $this->u['id']);
            flash('success', 'Documento adjunto. El solicitante ya puede descargarlo.');
        }
        $this->redirigir('dae/servicio', ['id' => $s['id']]);
    }

    /** GET: archivo de un servicio (?id=archivo, &ver=1) */
    public function archivo(): void
    {
        $a = $this->servicios->archivo((int) ($_GET['id'] ?? 0));
        if (!$a) {
            http_response_code(404);
            exit('Archivo no disponible.');
        }
        servir_archivo($a['archivo'], $a['mime'], $a['nombre'], !empty($_GET['ver']));
    }

    /** Catálogo de tipos de servicio: lo ajusta el director (y el administrador) */
    public function tipos(): void
    {
        $puede = $this->u['rol'] === 'admin' || ($this->u['rol'] === 'director' && $this->u['direccion'] === 'DAE');
        $errores = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verificar_csrf();
            if (!$puede) {
                http_response_code(403);
                exit('Solo el director ajusta los tipos de servicio.');
            }
            $id = (int) ($_POST['id'] ?? 0);
            if ($this->servicios->tipo($id)) {
                $errores = $this->servicios->guardarTipo($id, $_POST);
                if (!$errores) {
                    flash('success', 'Tipo de servicio actualizado.');
                    $this->redirigir('dae/tipos');
                }
            }
        }
        $this->vista('dae/tipos', ['activo' => 'dae/servicios', 'titulo' => 'Tipos de servicio',
                                   'tipos' => $this->servicios->tipos(), 'puede' => $puede, 'errores' => $errores], 'panel');
    }

    // ------------------------------------------------------------------

    private function guardar(?array $f, string $tipo, array $tipos)
    {
        $r = subir_archivo($f, 'servicios/' . date('Y'), $tipos, $tipo . '_');
        if (is_string($r)) return $r;
        $ruta = STORAGE_PATH . '/' . $r[0];
        if (in_array($r[2], ['image/jpeg', 'image/png'], true)) reducir_imagen($ruta, $r[2], 1920);
        clearstatcache(true, $ruta);
        return [$tipo, $r[0], $r[1], $r[2], (int) filesize($ruta)];
    }

    private function servicioDelRequest(): array
    {
        $s = $this->servicios->porId((int) ($_GET['id'] ?? ($_POST['id'] ?? 0)));
        if (!$s) {
            flash('warning', 'No se encontró el servicio.');
            $this->redirigir('dae/servicios');
        }
        return $s;
    }
}
