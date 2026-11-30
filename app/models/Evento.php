<?php
/**
 * Modelo Evento: lo que realiza una dirección (DRR: comités, capacitaciones, simulacros...).
 * Es genérico: cada dirección tiene sus propios tipos de evento (tabla evento_tipos).
 */
class Evento
{
    /** Tipos de lugar donde se realiza el evento (sirven para los indicadores) */
    public const LUGARES = [
        'escuela' => 'Escuela', 'inmueble' => 'Inmueble (empresa, dependencia, comercio)',
        'espacio_publico' => 'Espacio público', 'otro' => 'Otro',
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::conectar();
    }

    // ------------------------------------------------------------------
    //  Catálogos
    // ------------------------------------------------------------------

    public function direccionId(?string $siglas): ?int
    {
        $stmt = $this->db->prepare('SELECT id FROM direcciones WHERE siglas = :s');
        $stmt->execute([':s' => (string) $siglas]);
        return ($id = $stmt->fetchColumn()) ? (int) $id : null;
    }

    /** Direcciones que tienen módulo de eventos (para el selector del administrador) */
    public function direccionesConEventos(): array
    {
        return $this->db->query(
            'SELECT d.id, d.siglas, d.nombre FROM direcciones d
             WHERE EXISTS (SELECT 1 FROM evento_tipos t WHERE t.direccion_id = d.id) ORDER BY d.id'
        )->fetchAll();
    }

    public function tipos(int $direccionId): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, clave, nombre FROM evento_tipos WHERE direccion_id = :d AND activo = 1 ORDER BY orden, nombre'
        );
        $stmt->execute([':d' => $direccionId]);
        return $stmt->fetchAll();
    }

    public function localidades(): array
    {
        return $this->db->query('SELECT id, nombre, tipo FROM localidades WHERE activo = 1 ORDER BY nombre')->fetchAll();
    }

    /** Busca la colonia/comunidad por nombre; si no existe la agrega al catálogo */
    private function localidadId(string $nombre, string $tipo): ?int
    {
        $nombre = trim(preg_replace('/\s+/u', ' ', $nombre));
        if ($nombre === '') {
            return null;
        }
        $tipo = $tipo === 'comunidad' ? 'comunidad' : 'colonia';
        $stmt = $this->db->prepare('SELECT id FROM localidades WHERE nombre = :n AND tipo = :t');
        $stmt->execute([':n' => $nombre, ':t' => $tipo]);
        if ($id = $stmt->fetchColumn()) {
            return (int) $id;
        }
        $this->db->prepare('INSERT INTO localidades (nombre, tipo) VALUES (:n, :t)')->execute([':n' => $nombre, ':t' => $tipo]);
        return (int) $this->db->lastInsertId();
    }

    // ------------------------------------------------------------------
    //  Consultas con filtros (tablero y lista)
    //  $f = ['direccion' => id, 'desde' => 'Y-m-d', 'hasta' => 'Y-m-d', 'tipo' => id, 'localidad' => id, 'q' => texto]
    // ------------------------------------------------------------------

    private function where(array $f, array &$p): string
    {
        $w = ['e.eliminado = 0', 'e.direccion_id = :dir'];
        $p[':dir'] = $f['direccion'];
        if (!empty($f['desde']))     { $w[] = 'e.fecha >= :desde';        $p[':desde'] = $f['desde']; }
        if (!empty($f['hasta']))     { $w[] = 'e.fecha <= :hasta';        $p[':hasta'] = $f['hasta']; }
        if (!empty($f['tipo']))      { $w[] = 'e.evento_tipo_id = :tipo'; $p[':tipo'] = (int) $f['tipo']; }
        if (!empty($f['localidad'])) { $w[] = 'e.localidad_id = :loc';   $p[':loc'] = (int) $f['localidad']; }
        if (($f['q'] ?? '') !== '') {
            $w[] = '(e.titulo LIKE :q1 OR e.lugar_nombre LIKE :q2)';
            $p[':q1'] = $p[':q2'] = '%' . $f['q'] . '%';
        }
        return 'WHERE ' . implode(' AND ', $w);
    }

    public function listar(array $f, int $limite = 500): array
    {
        $p = [];
        $stmt = $this->db->prepare(
            'SELECT e.id, e.titulo, e.fecha, e.hora, e.lugar_tipo, e.lugar_nombre, e.asistentes,
                    t.nombre AS tipo, l.nombre AS localidad, l.tipo AS localidad_tipo, u.nombre AS capturo,
                    (SELECT COUNT(*) FROM evento_archivos a WHERE a.evento_id = e.id AND a.tipo = \'imagen\') AS fotos,
                    (SELECT COUNT(*) FROM evento_archivos a WHERE a.evento_id = e.id AND a.tipo = \'documento\') AS documentos
             FROM eventos e
             JOIN evento_tipos t ON t.id = e.evento_tipo_id
             LEFT JOIN localidades l ON l.id = e.localidad_id
             JOIN usuarios u ON u.id = e.creado_por
             ' . $this->where($f, $p) . '
             ORDER BY e.fecha DESC, e.id DESC LIMIT ' . (int) $limite
        );
        $stmt->execute($p);
        return $stmt->fetchAll();
    }

    /** Indicadores del tablero */
    public function resumen(array $f): array
    {
        $p = [];
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS eventos,
                    COALESCE(SUM(e.asistentes), 0) AS asistentes,
                    COALESCE(SUM(e.mujeres), 0) AS mujeres, COALESCE(SUM(e.hombres), 0) AS hombres,
                    COUNT(DISTINCT CASE WHEN l.tipo = 'colonia'   THEN l.id END) AS colonias,
                    COUNT(DISTINCT CASE WHEN l.tipo = 'comunidad' THEN l.id END) AS comunidades,
                    COUNT(DISTINCT CASE WHEN e.lugar_tipo = 'escuela'  THEN LOWER(TRIM(e.lugar_nombre)) END) AS escuelas,
                    COUNT(DISTINCT CASE WHEN e.lugar_tipo = 'inmueble' THEN LOWER(TRIM(e.lugar_nombre)) END) AS inmuebles
             FROM eventos e LEFT JOIN localidades l ON l.id = e.localidad_id " . $this->where($f, $p)
        );
        $stmt->execute($p);
        return array_map('intval', $stmt->fetch());
    }

    /** Eventos por tipo (incluye los tipos con 0, para ver qué no se ha hecho) */
    public function porTipo(array $f): array
    {
        $p = [];
        $where = $this->where(array_diff_key($f, ['tipo' => 1]), $p);
        $stmt = $this->db->prepare(
            "SELECT t.id, t.nombre, COUNT(e.id) AS total, COALESCE(SUM(e.asistentes), 0) AS asistentes
             FROM evento_tipos t
             LEFT JOIN eventos e ON e.evento_tipo_id = t.id AND e.id IN (SELECT e.id FROM eventos e $where)
             WHERE t.direccion_id = :dir2 AND t.activo = 1
             GROUP BY t.id, t.nombre, t.orden ORDER BY t.orden"
        );
        $p[':dir2'] = $f['direccion'];
        $stmt->execute($p);
        return $stmt->fetchAll();
    }

    /** Eventos por mes dentro del periodo filtrado: ['2026-01' => 4, ...] (meses sin eventos en 0) */
    public function porMes(array $f): array
    {
        $p = [];
        $stmt = $this->db->prepare(
            "SELECT DATE_FORMAT(e.fecha, '%Y-%m') AS mes, COUNT(*) AS total FROM eventos e " . $this->where($f, $p) . ' GROUP BY mes'
        );
        $stmt->execute($p);
        $datos = array_column($stmt->fetchAll(), 'total', 'mes');
        $meses = [];
        $d = new DateTime(substr($f['desde'], 0, 7) . '-01');
        $fin = new DateTime(substr($f['hasta'], 0, 7) . '-01');
        while ($d <= $fin && count($meses) < 36) {
            $meses[$d->format('Y-m')] = (int) ($datos[$d->format('Y-m')] ?? 0);
            $d->modify('+1 month');
        }
        return $meses;
    }

    // ------------------------------------------------------------------
    //  Un evento
    // ------------------------------------------------------------------

    public function porId(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT e.*, t.nombre AS tipo, d.siglas AS direccion, l.nombre AS localidad, l.tipo AS localidad_tipo,
                    u.nombre AS capturo, ua.nombre AS actualizo
             FROM eventos e
             JOIN evento_tipos t ON t.id = e.evento_tipo_id
             JOIN direcciones d ON d.id = e.direccion_id
             LEFT JOIN localidades l ON l.id = e.localidad_id
             JOIN usuarios u ON u.id = e.creado_por
             LEFT JOIN usuarios ua ON ua.id = e.actualizado_por
             WHERE e.id = :id AND e.eliminado = 0'
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function archivos(int $eventoId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM evento_archivos WHERE evento_id = :id ORDER BY tipo, id');
        $stmt->execute([':id' => $eventoId]);
        return $stmt->fetchAll();
    }

    public function archivo(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT a.*, e.direccion_id, e.creado_por FROM evento_archivos a JOIN eventos e ON e.id = a.evento_id
             WHERE a.id = :id AND e.eliminado = 0'
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Valida y guarda (alta o edición). Devuelve [id, errores].
     * $d = datos del formulario ya recortados; $dir = id de la dirección dueña.
     */
    public function guardar(array $d, int $dir, int $uid, ?int $id = null): array
    {
        $errores = [];
        $tipos = array_column($this->tipos($dir), 'id');
        if (!in_array((int) ($d['evento_tipo_id'] ?? 0), array_map('intval', $tipos), true)) $errores[] = 'Elige el tipo de evento.';
        if (trim($d['titulo'] ?? '') === '')                                         $errores[] = 'Escribe el título del evento.';
        $fecha = DateTime::createFromFormat('!Y-m-d', $d['fecha'] ?? '');
        if (!$fecha)                                                                 $errores[] = 'Indica la fecha del evento.';
        elseif ($fecha > new DateTime('today +1 year'))                              $errores[] = 'La fecha del evento no es válida.';
        $hora = trim($d['hora'] ?? '');
        if ($hora !== '' && !preg_match('/^\d{2}:\d{2}$/', $hora))                   $errores[] = 'La hora no es válida.';
        if (($d['lugar_tipo'] ?? '') !== '' && !isset(self::LUGARES[$d['lugar_tipo']])) $errores[] = 'El tipo de lugar no es válido.';
        foreach (['asistentes', 'mujeres', 'hombres'] as $c) {
            if (($d[$c] ?? '') !== '' && (!ctype_digit((string) $d[$c]) || (int) $d[$c] > 100000)) $errores[] = "El número de $c no es válido.";
        }
        foreach (['latitud' => 90, 'longitud' => 180] as $c => $max) {
            if (($d[$c] ?? '') !== '' && (!is_numeric($d[$c]) || abs((float) $d[$c]) > $max)) $errores[] = "La $c no es válida.";
        }
        if ($errores) {
            return [null, $errores];
        }

        $n = fn($v) => ($v ?? '') === '' ? null : $v;
        $valores = [
            ':tipo' => (int) $d['evento_tipo_id'], ':titulo' => mb_substr(trim($d['titulo']), 0, 200),
            ':fecha' => $fecha->format('Y-m-d'), ':hora' => $hora === '' ? null : $hora . ':00',
            ':loc' => $this->localidadId($d['localidad'] ?? '', $d['localidad_tipo'] ?? 'colonia'),
            ':lt' => $n($d['lugar_tipo'] ?? ''), ':ln' => $n(mb_substr(trim($d['lugar_nombre'] ?? ''), 0, 200)),
            ':dom' => $n(mb_substr(trim($d['domicilio'] ?? ''), 0, 250)),
            ':lat' => $n($d['latitud'] ?? ''), ':lng' => $n($d['longitud'] ?? ''),
            ':asis' => $n($d['asistentes'] ?? ''), ':muj' => $n($d['mujeres'] ?? ''), ':hom' => $n($d['hombres'] ?? ''),
            ':desc' => limpiar_html($d['descripcion'] ?? ''), ':uid' => $uid,
        ];
        if ($id === null) {
            $this->db->prepare(
                'INSERT INTO eventos (direccion_id, evento_tipo_id, titulo, fecha, hora, localidad_id, lugar_tipo, lugar_nombre,
                                      domicilio, latitud, longitud, asistentes, mujeres, hombres, descripcion, creado_por)
                 VALUES (:dir, :tipo, :titulo, :fecha, :hora, :loc, :lt, :ln, :dom, :lat, :lng, :asis, :muj, :hom, :desc, :uid)'
            )->execute($valores + [':dir' => $dir]);
            return [(int) $this->db->lastInsertId(), []];
        }
        $this->db->prepare(
            'UPDATE eventos SET evento_tipo_id = :tipo, titulo = :titulo, fecha = :fecha, hora = :hora, localidad_id = :loc,
                    lugar_tipo = :lt, lugar_nombre = :ln, domicilio = :dom, latitud = :lat, longitud = :lng,
                    asistentes = :asis, mujeres = :muj, hombres = :hom, descripcion = :desc, actualizado_por = :uid
             WHERE id = :id'
        )->execute($valores + [':id' => $id]);
        return [$id, []];
    }

    public function agregarArchivo(int $eventoId, array $a, int $uid): void
    {
        $this->db->prepare(
            'INSERT INTO evento_archivos (evento_id, tipo, archivo, nombre_original, mime, tamano, subido_por)
             VALUES (:e, :t, :a, :o, :m, :s, :u)'
        )->execute([':e' => $eventoId, ':t' => $a['tipo'], ':a' => $a['archivo'], ':o' => $a['nombre_original'],
                    ':m' => $a['mime'], ':s' => $a['tamano'], ':u' => $uid]);
    }

    public function quitarArchivo(int $id): void
    {
        $this->db->prepare('DELETE FROM evento_archivos WHERE id = :id')->execute([':id' => $id]);
    }

    /** Borrado lógico: el evento deja de verse, pero queda en la base */
    public function eliminar(int $id, int $uid): void
    {
        $this->db->prepare('UPDATE eventos SET eliminado = 1, actualizado_por = :u WHERE id = :id')->execute([':u' => $uid, ':id' => $id]);
    }
}
