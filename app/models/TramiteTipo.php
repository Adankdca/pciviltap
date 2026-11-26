<?php
/**
 * Catálogo de tipos de trámite y sus requisitos.
 */
class TramiteTipo
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::conectar();
    }

    /** Tipos activos agrupados por categoría: ['Permisos de eventos' => [tipo, tipo...], ...] */
    public function activosPorCategoria(): array
    {
        $filas = $this->db->query(
            'SELECT t.id, t.clave, t.nombre, t.requiere_pago, t.dias_anticipacion,
                    c.id AS categoria_id, c.nombre AS categoria
             FROM tramite_tipos t
             JOIN tramite_categorias c ON c.id = t.categoria_id
             WHERE t.activo = 1
             ORDER BY c.orden, t.id'
        )->fetchAll();

        $grupos = [];
        foreach ($filas as $f) {
            $grupos[$f['categoria']][] = $f;
        }
        return $grupos;
    }

    public function obtener(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT t.*, c.nombre AS categoria, d.siglas AS direccion
             FROM tramite_tipos t
             JOIN tramite_categorias c ON c.id = t.categoria_id
             JOIN direcciones d ON d.id = c.direccion_id
             WHERE t.id = :id AND t.activo = 1'
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /** Requisitos de un tipo, en orden */
    public function requisitos(int $tipoId): array
    {
        $stmt = $this->db->prepare(
            'SELECT nombre, descripcion, obligatorio
             FROM requisitos
             WHERE tramite_tipo_id = :id AND activo = 1
             ORDER BY orden'
        );
        $stmt->execute([':id' => $tipoId]);
        return $stmt->fetchAll();
    }

    /** Requisitos de TODOS los tipos: [tipo_id => [requisito, ...]] (para el wizard en JavaScript) */
    public function requisitosDeTodos(): array
    {
        $filas = $this->db->query(
            'SELECT tramite_tipo_id, nombre, descripcion
             FROM requisitos WHERE activo = 1
             ORDER BY tramite_tipo_id, orden'
        )->fetchAll();

        $mapa = [];
        foreach ($filas as $f) {
            $mapa[$f['tramite_tipo_id']][] = ['nombre' => $f['nombre'], 'descripcion' => $f['descripcion']];
        }
        return $mapa;
    }
}
