<?php
/**
 * Inicio y cierre de sesión del PERSONAL (revisor, director, administrador).
 * El solicitante no inicia sesión: usa folio + clave (TramiteController).
 */
class AuthController extends Controller
{
    /** GET: formulario. POST: valida correo y contraseña */
    public function login(): void
    {
        if (usuario_actual()) {
            $this->redirigir(inicio_panel());
        }

        $error  = null;
        $correo = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verificar_csrf();
            $correo   = strtolower(trim($_POST['correo'] ?? ''));
            $password = $_POST['password'] ?? '';

            // Freno contra fuerza bruta: 5 errores = esperar 10 minutos
            $intentos = $_SESSION['login_intentos'] ?? ['n' => 0, 'hasta' => 0];
            if ($intentos['hasta'] > time()) {
                $error = 'Demasiados intentos. Espera unos minutos y vuelve a intentarlo.';
            } else {
                $u = (new Usuario())->porCorreo($correo);
                if ($u && password_verify($password, $u['password'])) {
                    unset($_SESSION['login_intentos']);
                    session_regenerate_id(true);
                    $_SESSION['usuario'] = [
                        'id'         => (int) $u['id'],
                        'nombre'     => $u['nombre'],
                        'correo'     => $u['correo'],
                        'rol'        => $u['rol'],
                        'rol_nombre' => $u['rol_nombre'],
                        'direccion'  => $u['direccion'],
                    ];
                    $_SESSION['ultima_actividad'] = time();
                    (new Usuario())->registrarAcceso((int) $u['id']);
                    Bitacora::registrar((int) $u['id'], 'login');
                    $this->redirigir(inicio_panel());
                }
                $intentos['n']++;
                if ($intentos['n'] >= 5) {
                    $intentos = ['n' => 0, 'hasta' => time() + 600];
                }
                $_SESSION['login_intentos'] = $intentos;
                Bitacora::registrar($u ? (int) $u['id'] : null, 'login.fallido', $correo);
                $error = 'El correo o la contraseña no son correctos.';
            }
        }

        // Pantalla completa, sin el encabezado del portal
        $flash = obtener_flash();
        require __DIR__ . '/../views/portal/acceso.php';
    }

    public function logout(): void
    {
        if ($u = usuario_actual()) {
            Bitacora::registrar($u['id'], 'logout');
        }
        unset($_SESSION['usuario'], $_SESSION['ultima_actividad']);
        session_regenerate_id(true);
        flash('success', 'Cerraste tu sesión.');
        $this->redirigir('acceso');
    }
}
