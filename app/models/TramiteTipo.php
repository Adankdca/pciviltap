<?php
/**
 * Catálogo de tipos de trámite y sus requisitos.
 */
class TramiteTipo
{
    private PDO $db;

    /** Rango de empleados que acepta cada tipo (los demás tipos de empresa: 1 o más) */
    public const RANGO_EMPLEADOS = ['E13' => [1, 3], 'E4A' => [4, null]];

    /**
     * Qué datos pide el registro según el tipo de trámite:
     *  - evento   → fecha del evento (con anticipación) y aforo           (permisos de eventos)
     *  - empresa  → número de empleados                                    (dictamen de cumplimiento)
     *  - inmueble → solo nombre y domicilio del inmueble                   (opiniones técnicas)
     *  - servicio → fecha en que se requiere y número de personas          (capacitaciones, ambulancia)
     */
    public static function modoRegistro(array $t): string
    {
        if (($t['dias_anticipacion'] ?? null) !== null) return 'evento';
        $categoria = mb_strtolower((string) ($t['categoria'] ?? ''));
        if (str_contains($categoria, 'dictamen')) return 'empresa';
        if (str_contains($categoria, 'opini'))    return 'inmueble';
        return 'servicio';
    }

    /** Textos de los campos según el modo */
    public static function etiquetas(string $modo): array
    {
        return [
            'evento'   => ['nombre' => 'Nombre del evento',              'fecha' => 'Fecha del evento',                 'aforo' => 'Aforo (personas o unidades)'],
            'empresa'  => ['nombre' => 'Nombre del establecimiento',     'fecha' => 'Fecha',                            'aforo' => 'Aforo'],
            'inmueble' => ['nombre' => 'Nombre del inmueble o predio',   'fecha' => 'Fecha',                            'aforo' => 'Aforo'],
            'servicio' => ['nombre' => 'Nombre del evento o institución','fecha' => 'Fecha en que se requiere el servicio','aforo' => 'Número de personas'],
        ][$modo];
    }

    /** Texto de ayuda del rango de empleados, p. ej. "De 1 a 3 empleados" */
    public static function textoRangoEmpleados(string $clave): string
    {
        [$min, $max] = self::RANGO_EMPLEADOS[$clave] ?? [1, null];
        return $max === null ? ($min > 1 ? "$min empleados o más" : '') : "De $min a $max empleados";
    }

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

    /**
     * Catálogo para la página pública "Trámites y servicios": tipos activos de una dirección,
     * agrupados por categoría, con cuántos requisitos tienen.
     */
    public function catalogoPublico(string $direccion = 'DIAR'): array
    {
        $stmt = $this->db->prepare(
            'SELECT t.id, t.clave, t.nombre, t.requiere_pago, t.requiere_visita, t.dias_anticipacion, t.documento_emitido,
                    c.nombre AS categoria,
                    (SELECT COUNT(*) FROM requisitos r WHERE r.tramite_tipo_id = t.id AND r.activo = 1) AS num_requisitos
             FROM tramite_tipos t
             JOIN tramite_categorias c ON c.id = t.categoria_id
             JOIN direcciones d ON d.id = c.direccion_id
             WHERE t.activo = 1 AND d.siglas = :dir
             ORDER BY c.orden, t.id'
        );
        $stmt->execute([':dir' => $direccion]);

        $grupos = [];
        foreach ($stmt->fetchAll() as $f) {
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
