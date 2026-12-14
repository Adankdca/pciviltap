<?php
/**
 * ADMINISTRACIÓN DE USUARIOS (solo el administrador).
 * Alta, cambios, activar/desactivar y restablecer contraseña. Las cuentas no se borran:
 * se desactivan, para conservar su historial y la bitácora.
 * Al crear una cuenta o restablecer su contraseña se genera una contraseña TEMPORAL que se
 * muestra una sola vez; el usuario debe cambiarla al entrar (CuentaController).
 */
class UsuarioController extends Controller
{
    private Usuario $usuarios;

    public function __construct()
    {
        $this->requiereRoles(['admin']);
        $this->usuarios = new Usuario();
    }

    public function index(): void
    {
        $f = [
            'direccion' => (int) ($_GET['direccion'] ?? 0),
            'rol'       => in_array($_GET['rol'] ?? '', array_keys(Usuario::ROLES), true) ? $_GET['rol'] : '',
            'estado'    => in_array($_GET['estado'] ?? '', ['activos', 'inactivos'], true) ? $_GET['estado'] : '',
            'q'         => mb_substr(trim($_GET['q'] ?? ''), 0, 100),
        ];
        $this->vista('usuarios/lista', [
            'activo' => 'usuarios', 'titulo' => 'Usuarios',
            'lista' => $this->usuarios->listar($f), 'f' => $f,
            'roles' => $this->usuarios->roles(), 'direcciones' => $this->usuarios->direcciones(),
            'atencion' => direcciones_atencion(),
        ], 'panel');
    }

    public function nuevo(): void
    {
        $this->formulario(null, $_SESSION['usuario_form'] ?? ['activo' => 1]);
    }

    public function editar(): void
    {
        $usr = $this->usuarioDelRequest();
        $this->formulario($usr, $_SESSION['usuario_form'] ?? $usr);
    }

    private function formulario(?array $usr, array $d): void
    {
        $errores = $_SESSION['usuario_errores'] ?? [];
        $temporal = $_SESSION['pass_temporal'] ?? null;          // se muestra UNA sola vez
        unset($_SESSION['usuario_form'], $_SESSION['usuario_errores'], $_SESSION['pass_temporal']);
        $this->vista('usuarios/form', [
            'activo' => 'usuarios', 'titulo' => $usr ? 'Editar usuario' : 'Nuevo usuario',
            'usr' => $usr, 'd' => $d, 'errores' => $errores,
            'temporal' => $temporal && $usr && $temporal['id'] === (int) $usr['id'] ? $temporal['clave'] : null,
            'roles' => $this->usuarios->roles(), 'direcciones' => $this->usuarios->direcciones(),
            'atencion' => direcciones_atencion(),
            'esYo' => $usr && (int) $usr['id'] === (int) usuario_actual()['id'],
            'scripts' => ['js/usuarios.js'],
        ], 'panel');
    }

    /** POST: alta o cambios */
    public function guardar(): void
    {
        $this->soloPost();
        $id = (int) ($_POST['id'] ?? 0) ?: null;
        if ($id) {
            $antes = $this->usuarioDelRequest();
        }
        $temporal = $id ? null : Usuario::passwordTemporal();
        [$nuevoId, $errores] = $this->usuarios->guardar($_POST, (int) usuario_actual()['id'], $id,
                                                         $temporal ? password_hash($temporal, PASSWORD_BCRYPT) : null);
        if ($errores) {
            $_SESSION['usuario_form'] = $_POST;
            $_SESSION['usuario_errores'] = $errores;
            $this->redirigir($id ? 'usuarios/editar' : 'usuarios/nuevo', $id ? ['id' => $id] : []);
        }

        $u = $this->usuarios->porId($nuevoId);
        $detalle = $u['correo'] . ' · ' . $u['rol'] . ($u['direccion'] ? ' · ' . $u['direccion'] : '');
        if ($id) {
            $cambios = [];
            foreach (['nombre' => 'nombre', 'correo' => 'correo', 'rol' => 'rol', 'direccion' => 'dirección', 'ver_todas' => 'consultar todas', 'administra_cursos' => 'administra cursos', 'atiende_extra' => 'también atiende', 'captura_bitacora' => 'captura en la bitácora', 'activo' => 'activo'] as $k => $txt) {
                if ((string) $antes[$k] !== (string) $u[$k]) $cambios[] = "$txt: " . ($antes[$k] ?? '—') . ' → ' . ($u[$k] ?? '—');
            }
            Bitacora::registrar((int) usuario_actual()['id'], 'usuario.editar', $detalle . ($cambios ? ' (' . implode('; ', $cambios) . ')' : ''));
            flash('success', 'Cambios guardados.');
        } else {
            $_SESSION['pass_temporal'] = ['id' => $nuevoId, 'clave' => $temporal];
            Bitacora::registrar((int) usuario_actual()['id'], 'usuario.crear', $detalle);
            flash('success', 'Cuenta creada. Comparte con la persona su correo y la contraseña temporal.');
        }
        $this->redirigir('usuarios/editar', ['id' => $nuevoId]);
    }

    /** POST: genera una contraseña temporal nueva (el usuario debe cambiarla al entrar) */
    public function restablecer(): void
    {
        $this->soloPost();
        $u = $this->usuarioDelRequest();
        $temporal = Usuario::passwordTemporal();
        $this->usuarios->cambiarPassword((int) $u['id'], password_hash($temporal, PASSWORD_BCRYPT), true);
        $_SESSION['pass_temporal'] = ['id' => (int) $u['id'], 'clave' => $temporal];
        Bitacora::registrar((int) usuario_actual()['id'], 'usuario.restablecer', $u['correo']);
        flash('success', 'Se generó una contraseña temporal. La anterior ya no funciona.');
        $this->redirigir('usuarios/editar', ['id' => $u['id']]);
    }

    private function soloPost(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirigir('usuarios');
        }
        verificar_csrf();
    }

    private function usuarioDelRequest(): array
    {
        $u = $this->usuarios->porId((int) ($_GET['id'] ?? ($_POST['id'] ?? 0)));
        if (!$u) {
            flash('danger', 'El usuario no existe.');
            $this->redirigir('usuarios');
        }
        return $u;
    }
}
