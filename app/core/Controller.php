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

    /** Sesión del personal: si no hay, o lleva más de 2 horas inactiva, manda al login */
    protected function requiereLogin(): void
    {
        $u = usuario_actual();
        if ($u && (time() - ($_SESSION['ultima_actividad'] ?? 0)) > 7200) {
            unset($_SESSION['usuario']);
            flash('warning', 'Tu sesión expiró por inactividad. Vuelve a iniciar sesión.');
            $u = null;
        }
        if (!$u) {
            $this->redirigir('acceso');
        }
        $_SESSION['ultima_actividad'] = time();

        // La cuenta se vuelve a leer en cada página: si el administrador la desactiva o le cambia
        // el rol o la dirección, el cambio aplica de inmediato (no hasta que vuelva a entrar).
        $db = (new Usuario())->porId((int) $u['id']);
        if (!$db || !(int) $db['activo']) {
            unset($_SESSION['usuario']);
            flash('warning', 'Tu cuenta fue desactivada. Consulta con el administrador del sistema.');
            $this->redirigir('acceso');
        }
        $_SESSION['usuario'] = Usuario::datosSesion($db);

        // Contraseña temporal: primero debe cambiarla
        if ($_SESSION['usuario']['debe_cambiar'] && !in_array($_GET['r'] ?? '', ['cuenta', 'cuenta/guardar'], true)) {
            flash('warning', 'Antes de continuar, cambia tu contraseña temporal por una propia.');
            $this->redirigir('cuenta');
        }
    }

    /** Permite el paso solo a los roles indicados: requiereRoles(['director', 'admin']) */
    protected function requiereRoles(array $roles): void
    {
        $this->requiereLogin();
        if (!in_array(usuario_actual()['rol'], $roles, true)) {
            // un rol sin acceso aquí (p. ej. capturista en trámites) va a la página de su dirección
            if ($_SERVER['REQUEST_METHOD'] === 'GET' && inicio_panel() !== ($_GET['r'] ?? '')) {
                $this->redirigir(inicio_panel());
            }
            http_response_code(403);
            exit('No tienes permiso para esta acción.');
        }
    }
}
