<?php
/**
 * MI CUENTA: cada usuario cambia su propia contraseña.
 * Si entró con una contraseña temporal, el sistema lo trae aquí antes de dejarlo seguir.
 */
class CuentaController extends Controller
{
    public function index(): void
    {
        $this->requiereLogin();
        $u = (new Usuario())->porId((int) usuario_actual()['id']);
        $this->vista('cuenta/index', [
            'activo' => '', 'titulo' => 'Mi cuenta', 'cuenta' => $u,
            'errores' => $_SESSION['cuenta_errores'] ?? [],
        ], 'panel');
        unset($_SESSION['cuenta_errores']);
    }

    /** POST: contraseña actual + nueva (dos veces) */
    public function guardar(): void
    {
        $this->requiereLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirigir('cuenta');
        }
        verificar_csrf();
        $usuarios = new Usuario();
        $u = $usuarios->porId((int) usuario_actual()['id']);
        $actual = $_POST['actual'] ?? '';
        $nueva = $_POST['nueva'] ?? '';
        $e = [];
        if (!password_verify($actual, $u['password'])) $e[] = 'La contraseña actual no es correcta.';
        if ($error = Usuario::validarPassword($nueva)) $e[] = $error;
        if ($nueva !== ($_POST['confirmar'] ?? '')) $e[] = 'La confirmación no coincide con la contraseña nueva.';
        if (!$e && password_verify($nueva, $u['password'])) $e[] = 'La contraseña nueva debe ser distinta de la actual.';
        if ($e) {
            $_SESSION['cuenta_errores'] = $e;
            $this->redirigir('cuenta');
        }
        $usuarios->cambiarPassword((int) $u['id'], password_hash($nueva, PASSWORD_BCRYPT), false);
        session_regenerate_id(true);
        Bitacora::registrar((int) $u['id'], 'cuenta.password');
        flash('success', 'Tu contraseña se cambió correctamente.');
        $this->redirigir(inicio_panel());
    }
}
