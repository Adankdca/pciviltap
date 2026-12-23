<?php
/**
 * PANEL DAE · Unidades → Formato único de combustible y recorrido.
 * Captura de hojas (hasta 8 vehículos), impresión en PDF con los firmantes configurados y configuración
 * de firmantes / encabezado / nota. Mismo acceso que Unidades (revisor y director de la DAE, administrador).
 * Borrar una hoja y cambiar los firmantes: director de la DAE o administrador.
 */
class CombustibleController extends Controller
{
    private Combustible $comb;
    private array $u;

    public function __construct()
    {
        $this->requiereRoles(['revisor', 'director', 'admin']);
        $this->u = usuario_actual();
        if (!puede_atender('DAE', $this->u)) {
            $this->redirigir(inicio_panel($this->u));
        }
        $this->comb = new Combustible();
    }

    /** Lista de hojas: ?q=, &desde=, &hasta= */
    public function index(): void
    {
        $fecha = fn($k) => DateTime::createFromFormat('Y-m-d', (string) ($_GET[$k] ?? '')) ? $_GET[$k] : '';
        $f = ['q' => mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 60), 'desde' => $fecha('desde'), 'hasta' => $fecha('hasta')];
        $this->vista('combustible/lista', [
            'activo' => 'unidades', 'titulo' => 'Formatos de combustible',
            'lista' => $this->comb->listar($f['q'], $f['desde'], $f['hasta']), 'f' => $f, 'puedeBorrar' => $this->esDirectorDae(),
        ], 'panel');
    }

    public function nuevo(): void
    {
        $a = $this->comb->ajustes();
        $cab = ['fecha' => date('Y-m-d'), 'combustible' => 'gasolina', 'area' => $a['area'], 'observaciones' => ''];
        // ?unidad=ID: llega desde la ficha de una unidad con ese vehículo ya elegido
        $renglones = [];
        if (!empty($_GET['unidad'])) $renglones[] = ['unidad_id' => (int) $_GET['unidad']];
        $this->formulario(null, $cab, $renglones, []);
    }

    public function editar(): void
    {
        $fmt = $this->formatoDelRequest();
        $renglones = array_map(fn($c) => [
            'unidad_id' => $c['unidad_id'], 'nombre' => $c['nombre'], 'capacidad' => $c['capacidad_tanque'], 'serie' => $c['numero_serie'],
            'lts_sol' => $c['litros_solicitados'], 'lts_aut' => $c['litros_autorizados'], 'importe' => $c['importe'], 'ticket' => $c['ticket'],
            'km_ini' => $c['km_inicial'], 'km_fin' => $c['km_final'], 'recorrido' => $c['recorrido'],
        ], $this->comb->cargas((int) $fmt['id']));
        $this->formulario($fmt, $fmt, $renglones, []);
    }

    /** POST: alta o edición. ?imprimir=1 en el botón "Guardar e imprimir" */
    public function guardar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirigir('combustible');
        verificar_csrf();
        $id = (int) ($_POST['id'] ?? 0);
        $fmt = $id ? $this->formatoDelRequest() : null;
        $unidades = array_column($this->comb->unidadesParaCarga($id), null, 'id');
        [$cab, $renglones, $errores, $mostrar] = $this->comb->validar($_POST, $unidades);
        if ($errores) {
            $this->formulario($fmt, $cab, $mostrar, $errores);
            return;
        }
        $nuevoId = $this->comb->guardar($cab, $renglones, $id ?: null, (int) $this->u['id']);
        Bitacora::registrar((int) $this->u['id'], $id ? 'combustible.editar' : 'combustible.alta',
            'Formato de combustible #' . $nuevoId . ' del ' . date('d/m/Y', strtotime($cab['fecha'])) . ' · ' . count($renglones) . ' vehículo(s)');
        flash('success', $id ? 'Formato actualizado.' : 'Formato guardado.');
        $this->redirigir('combustible', !empty($_POST['imprimir']) ? ['imprimir' => $nuevoId] : []);
    }

    /** GET: PDF del formato (?id=) */
    public function pdf(): void
    {
        $fmt = $this->formatoDelRequest();
        $bytes = CombustiblePdf::generar($fmt, $this->comb->cargas((int) $fmt['id']), $this->comb->ajustes());
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="Formato combustible ' . date('Y-m-d', strtotime($fmt['fecha'])) . ' #' . (int) $fmt['id'] . '.pdf"');
        header('Content-Length: ' . strlen($bytes));
        header('Cache-Control: private, no-store');
        echo $bytes;
        exit;
    }

    /** POST: borra una hoja (director de la DAE o administrador) */
    public function quitar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirigir('combustible');
        verificar_csrf();
        $fmt = $this->formatoDelRequest();
        if (!$this->esDirectorDae()) {
            flash('warning', 'Solo el director de la DAE o el administrador pueden borrar un formato.');
        } else {
            $this->comb->eliminar((int) $fmt['id']);
            Bitacora::registrar((int) $this->u['id'], 'combustible.borrar', 'Formato de combustible #' . $fmt['id'] . ' del ' . date('d/m/Y', strtotime($fmt['fecha'])));
            flash('success', 'Formato borrado.');
        }
        $this->redirigir('combustible');
    }

    /** Firmantes, encabezado, área y nota del formato. Los cambia el director de la DAE o el administrador. */
    public function ajustes(): void
    {
        $puede = $this->esDirectorDae();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verificar_csrf();
            if (!$puede) {
                flash('warning', 'Solo el director de la DAE o el administrador cambian los firmantes.');
            } else {
                $this->comb->guardarAjustes($_POST);
                Bitacora::registrar((int) $this->u['id'], 'combustible.ajustes', 'Firmantes y nota del formato de combustible');
                flash('success', 'Firmantes y textos guardados. Se usan en todos los formatos que se impriman desde ahora.');
            }
            $this->redirigir('combustible/ajustes');
        }
        $this->vista('combustible/ajustes', [
            'activo' => 'unidades', 'titulo' => 'Firmantes del formato de combustible', 'a' => $this->comb->ajustes(), 'puede' => $puede,
        ], 'panel');
    }

    private function formulario(?array $fmt, array $cab, array $renglones, array $errores): void
    {
        $this->vista('combustible/form', [
            'activo' => 'unidades', 'titulo' => $fmt ? 'Editar formato de combustible' : 'Nuevo formato de combustible',
            'fmt' => $fmt, 'cab' => $cab, 'renglones' => $renglones, 'errores' => $errores,
            'unidades' => $this->comb->unidadesParaCarga((int) ($fmt['id'] ?? 0)),
            'scripts' => ['js/combustible.js'],
        ], 'panel');
    }

    private function esDirectorDae(): bool
    {
        return $this->u['rol'] === 'admin' || ($this->u['rol'] === 'director' && $this->u['direccion'] === 'DAE');
    }

    private function formatoDelRequest(): array
    {
        $fmt = $this->comb->porId((int) ($_GET['id'] ?? ($_POST['id'] ?? 0)));
        if (!$fmt) {
            flash('warning', 'No se encontró el formato.');
            $this->redirigir('combustible');
        }
        return $fmt;
    }
}
