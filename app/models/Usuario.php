<?php
/**
 * Personal de la Secretaría que entra al panel interno.
 */
class Usuario
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::conectar();
    }

    /** Usuario activo por correo, con su rol y dirección */
    public function porCorreo(string $correo): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT u.*, r.clave AS rol, r.nombre AS rol_nombre, d.siglas AS direccion
             FROM usuarios u
             JOIN roles r ON r.id = u.rol_id
             LEFT JOIN direcciones d ON d.id = u.direccion_id
             WHERE u.correo = :correo AND u.activo = 1
             LIMIT 1'
        );
        $stmt->execute([':correo' => $correo]);
        return $stmt->fetch() ?: null;
    }

    public function registrarAcceso(int $id): void
    {
        $this->db->prepare('UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = :id')->execute([':id' => $id]);
    }
}
