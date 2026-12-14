<?php
/**
 * Personal de la Secretaría que entra al panel interno.
 * Las cuentas las administra solo el administrador (UsuarioController).
 */
class Usuario
{
    /** Roles y qué hace cada uno (se muestran en la pantalla de usuarios) */
    public const ROLES = [
        'admin'      => 'Todo el sistema, incluida la administración de usuarios.',
        'director'   => 'Todo en su dirección: eventos, tipos de evento y eliminar; en la DIAR autoriza y concluye trámites; en la DAE atiende servicios y unidades y ajusta los tipos de servicio; en la DDSR administra sus documentos.',
        'revisor'    => 'Atiende los trámites de la DIAR, los servicios y unidades de la DAE o los documentos de la DDSR, y captura eventos.',
        'capturista' => 'Solo registrar comunicados y editar los que él capturó. Puede registrar en la Bitácora de emergencias si el administrador se lo permite.',
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::conectar();
    }

    private const SELECT = 'SELECT u.*, r.clave AS rol, r.nombre AS rol_nombre, d.siglas AS direccion, d.nombre AS direccion_nombre
                            FROM usuarios u
                            JOIN roles r ON r.id = u.rol_id
                            LEFT JOIN direcciones d ON d.id = u.direccion_id';

    /** Usuario activo por correo, con su rol y dirección (inicio de sesión) */
    public function porCorreo(string $correo): ?array
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE u.correo = :correo AND u.activo = 1 LIMIT 1');
        $stmt->execute([':correo' => $correo]);
        return $stmt->fetch() ?: null;
    }

    /** Usuario por id (activo o no) */
    public function porId(int $id): ?array
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE u.id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /** Lo que se guarda en $_SESSION['usuario'] (sin la contraseña) */
    public static function datosSesion(array $u): array
    {
        return [
            'id'           => (int) $u['id'],
            'nombre'       => $u['nombre'],
            'correo'       => $u['correo'],
            'rol'          => $u['rol'],
            'rol_nombre'   => $u['rol_nombre'],
            'direccion'    => $u['direccion'],
            'ver_todas'    => $u['rol'] === 'admin' || !empty($u['ver_todas']),
            'administra_cursos' => $u['rol'] === 'admin' || !empty($u['administra_cursos']),
            'atiende'      => self::listaAtiende($u['atiende_extra'] ?? null),   // trámites/servicios de otras direcciones
            'captura_bitacora' => ($u['rol'] ?? '') === 'capturista' && !empty($u['captura_bitacora']),
            'debe_cambiar' => !empty($u['debe_cambiar']),
        ];
    }

    /** 'DIAR,DAE' → ['DIAR', 'DAE'] (solo direcciones que tienen trámites o servicios) */
    public static function listaAtiende(?string $csv): array
    {
        return array_values(array_intersect(direcciones_atencion(), array_map('trim', explode(',', (string) $csv))));
    }

    public function registrarAcceso(int $id): void
    {
        $this->db->prepare('UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = :id')->execute([':id' => $id]);
    }

    // ------------------------------------------------------------------
    //  Administración (solo el administrador)
    // ------------------------------------------------------------------

    public function listar(array $f = []): array
    {
        $w = ['1 = 1'];
        $p = [];
        if (!empty($f['direccion'])) { $w[] = 'u.direccion_id = :dir'; $p[':dir'] = (int) $f['direccion']; }
        if (!empty($f['rol']))       { $w[] = 'r.clave = :rol';        $p[':rol'] = $f['rol']; }
        if (($f['estado'] ?? '') === 'activos')   $w[] = 'u.activo = 1';
        if (($f['estado'] ?? '') === 'inactivos') $w[] = 'u.activo = 0';
        if (($f['q'] ?? '') !== '') {
            $w[] = '(u.nombre LIKE :q1 OR u.correo LIKE :q2)';
            $p[':q1'] = $p[':q2'] = '%' . $f['q'] . '%';
        }
        $stmt = $this->db->prepare(self::SELECT . ' WHERE ' . implode(' AND ', $w) . ' ORDER BY u.activo DESC, d.id, r.id, u.nombre');
        $stmt->execute($p);
        return $stmt->fetchAll();
    }

    public function roles(): array
    {
        return $this->db->query('SELECT id, clave, nombre FROM roles ORDER BY id')->fetchAll();
    }

    public function direcciones(): array
    {
        return $this->db->query('SELECT id, siglas, nombre FROM direcciones WHERE activo = 1 ORDER BY id')->fetchAll();
    }

    /**
     * Alta o cambio de una cuenta. Devuelve [id, errores].
     * $actual = id del administrador que hace el cambio (no puede quitarse a sí mismo el acceso).
     * Al dar de alta, $hash es la contraseña temporal ya cifrada.
     */
    public function guardar(array $d, int $actual, ?int $id = null, ?string $hash = null): array
    {
        $nombre = trim(preg_replace('/\s+/u', ' ', (string) ($d['nombre'] ?? '')));
        $correo = strtolower(trim((string) ($d['correo'] ?? '')));
        $rolId  = (int) ($d['rol_id'] ?? 0);
        $dirId  = (int) ($d['direccion_id'] ?? 0) ?: null;
        $activo = !empty($d['activo']) ? 1 : 0;
        $todas  = !empty($d['ver_todas']) ? 1 : 0;
        $cursos = !empty($d['administra_cursos']) ? 1 : 0;
        $extra  = array_values(array_intersect(direcciones_atencion(), (array) ($d['atiende'] ?? [])));

        $roles = array_column($this->roles(), 'clave', 'id');
        $dirs  = array_column($this->direcciones(), 'siglas', 'id');
        $rol   = $roles[$rolId] ?? null;
        $e = [];
        if ($nombre === '' || mb_strlen($nombre) > 150) $e[] = 'Escribe el nombre completo (máximo 150 caracteres).';
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($correo) > 150) $e[] = 'Escribe un correo válido.';
        if (!$rol) $e[] = 'Elige el rol.';
        if ($rol === 'admin') {
            $dirId = null;                                   // el administrador no pertenece a una dirección
            $todas = 1;
        } elseif ($rol) {
            if (!$dirId || !isset($dirs[$dirId])) $e[] = 'Elige la dirección a la que pertenece.';
            elseif ($rol === 'revisor' && !in_array($dirs[$dirId], direcciones_atencion(), true)) {
                $e[] = 'El rol de revisor es para las direcciones que atienden trámites o servicios (' . implode(', ', direcciones_atencion()) . ').';
            }
            // "También atiende" solo aplica a revisor y director, y no incluye su propia dirección
            $extra = in_array($rol, ['revisor', 'director'], true) && isset($dirs[$dirId])
                ? array_values(array_diff($extra, [$dirs[$dirId]])) : [];
        }
        if ($rol === 'admin') $extra = [];
        // "Captura en la Bitácora de emergencias": permiso que el administrador da a un capturista
        $bitacora = $rol === 'capturista' && !empty($d['captura_bitacora']) ? 1 : 0;
        if ($correo !== '') {
            $stmt = $this->db->prepare('SELECT id FROM usuarios WHERE correo = :c AND id <> :id');
            $stmt->execute([':c' => $correo, ':id' => (int) $id]);
            if ($stmt->fetchColumn()) $e[] = 'Ya existe una cuenta con ese correo.';
        }
        // Protecciones: no quitarse el acceso a sí mismo y que siempre quede un administrador activo
        if ($id && $id === $actual && ($rol !== 'admin' || !$activo)) {
            $e[] = 'No puedes quitarte el rol de administrador ni desactivar tu propia cuenta.';
        }
        if ($id && (!$activo || $rol !== 'admin')) {
            $stmt = $this->db->prepare(
                "SELECT COUNT(*) FROM usuarios u JOIN roles r ON r.id = u.rol_id WHERE r.clave = 'admin' AND u.activo = 1 AND u.id <> :id"
            );
            $stmt->execute([':id' => $id]);
            $antes = $this->porId($id);
            if ($antes && $antes['rol'] === 'admin' && $antes['activo'] && !(int) $stmt->fetchColumn()) {
                $e[] = 'Debe quedar al menos un administrador activo.';
            }
        }
        if ($e) {
            return [null, $e];
        }

        $p = [':n' => $nombre, ':c' => $correo, ':r' => $rolId, ':d' => $dirId, ':t' => $todas, ':k' => $cursos,
              ':x' => $extra ? implode(',', $extra) : null, ':b' => $bitacora, ':a' => $activo];
        if ($id) {
            $this->db->prepare(
                'UPDATE usuarios SET nombre = :n, correo = :c, rol_id = :r, direccion_id = :d, ver_todas = :t, administra_cursos = :k,
                        atiende_extra = :x, captura_bitacora = :b, activo = :a, actualizado_en = NOW() WHERE id = :id'
            )->execute($p + [':id' => $id]);
            return [$id, []];
        }
        $this->db->prepare(
            'INSERT INTO usuarios (nombre, correo, password, rol_id, direccion_id, ver_todas, administra_cursos, atiende_extra, captura_bitacora, debe_cambiar, activo)
             VALUES (:n, :c, :h, :r, :d, :t, :k, :x, :b, 1, :a)'
        )->execute($p + [':h' => $hash]);
        return [(int) $this->db->lastInsertId(), []];
    }

    /** Contraseña nueva ya cifrada; $temporal = true obliga a cambiarla al entrar */
    public function cambiarPassword(int $id, string $hash, bool $temporal): void
    {
        $this->db->prepare(
            'UPDATE usuarios SET password = :h, debe_cambiar = :t, actualizado_en = NOW() WHERE id = :id'
        )->execute([':h' => $hash, ':t' => $temporal ? 1 : 0, ':id' => $id]);
    }

    /** Contraseña temporal fácil de dictar: sin 0/O ni 1/l/I, con letras y números (p. ej. "Kp7m-Xr4q") */
    public static function passwordTemporal(): string
    {
        $letras = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ';
        $nums = '23456789';
        $parte = function () use ($letras, $nums) {
            return $letras[random_int(0, strlen($letras) - 1)] . $letras[random_int(0, strlen($letras) - 1)]
                 . $nums[random_int(0, strlen($nums) - 1)] . $letras[random_int(0, strlen($letras) - 1)];
        };
        return $parte() . '-' . $parte();
    }

    /** Reglas de contraseña: 8 caracteres o más, con al menos una letra y un número. Devuelve el error o null */
    public static function validarPassword(string $p): ?string
    {
        if (mb_strlen($p) < 8) return 'La contraseña debe tener al menos 8 caracteres.';
        if (!preg_match('/[A-Za-zÁÉÍÓÚáéíóúÑñ]/u', $p) || !preg_match('/\d/', $p)) return 'La contraseña debe tener letras y números.';
        return null;
    }
}
