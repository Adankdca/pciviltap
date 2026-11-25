<?php
/**
 * Controlador base: todos los controladores heredan de aquí.
 */
abstract class Controller
{
    /**
     * Muestra una vista dentro de un layout.
     *   $this->vista('portal/inicio', ['titulo' => '...']);          // layout "portal"
     *   $this->vista('panel/inicio', [...], 'panel');                  // (más adelante) layout del panel interno
     */
    protected function vista(string $vista, array $datos = [], string $layout = 'portal'): void
    {
        extract($datos);
        require __DIR__ . "/../views/layouts/{$layout}_header.php";
        require __DIR__ . '/../views/' . $vista . '.php';
        require __DIR__ . "/../views/layouts/{$layout}_footer.php";
    }

    protected function redirigir(string $ruta, array $params = []): void
    {
        header('Location: ' . url($ruta, $params));
        exit;
    }

    protected function requiereLogin(): void
    {
        if (!usuario_actual()) {
            $this->redirigir('acceso');
        }
    }

    protected function requiereRol(string $rol): void
    {
        $this->requiereLogin();
        if (usuario_actual()['rol'] !== $rol) {
            http_response_code(403);
            exit('No tienes permiso para esta acción.');
        }
    }
}
