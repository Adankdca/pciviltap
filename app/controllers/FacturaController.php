<?php
/**
 * PANEL · Constancia de situación fiscal que subió el solicitante para su factura.
 * La ve el personal de la dirección dueña de la solicitud (revisor, director) y el administrador.
 */
class FacturaController extends Controller
{
    /** Módulo del ?m= si el usuario atiende esa dirección; si no, 403 */
    private function modulo(): string
    {
        $this->requiereRoles(['revisor', 'director', 'admin']);
        $modulo = (string) ($_GET['m'] ?? '');
        if (!isset(Facturacion::MODULOS[$modulo]) || !puede_atender(Facturacion::MODULOS[$modulo], usuario_actual())) {
            http_response_code(403);
            exit('No tienes permiso para ver esta solicitud.');
        }
        return $modulo;
    }

    /**
     * GET ?m=tramite|servicio|drr&id= · Orden de pago para imprimir desde el panel: la misma hoja que imprime el
     * solicitante (con los datos de factura si los pidió), solo con el folio, nunca con la clave de acceso.
     */
    public function ordenPago(): void
    {
        $modulo = $this->modulo();
        $id = (int) ($_GET['id'] ?? 0);
        $modelos = ['tramite' => Tramite::class, 'servicio' => Servicio::class, 'drr' => Reduccion::class];
        $s = (new $modelos[$modulo]())->porId($id);
        if (!$s || $s['pago_monto'] === null) {
            http_response_code(404);
            exit('Esta solicitud no tiene orden de pago.');
        }
        $volver = ['tramite' => ['panel/ver', 'id'], 'servicio' => ['dae/servicio', 'id'], 'drr' => ['drr/solicitud', 'id']][$modulo];
        Facturacion::imprimir(Facturacion::datosPago($modulo, $s, url($volver[0], [$volver[1] => $id]), 'Volver al panel'),
            (new Facturacion())->obtener($modulo, $id));
    }

    /** GET ?m=tramite|servicio|drr&id= */
    public function constancia(): void
    {
        $modulo = $this->modulo();
        $f = (new Facturacion())->obtener($modulo, (int) ($_GET['id'] ?? 0));
        if (!$f || !$f['csf_archivo']) {
            http_response_code(404);
            exit('No hay constancia de situación fiscal.');
        }
        servir_archivo($f['csf_archivo'], 'application/pdf', $f['csf_nombre'] ?: 'constancia_situacion_fiscal.pdf', true);
    }
}
