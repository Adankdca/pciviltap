<?php
/**
 * Modelo Unidad: parque vehicular de la Secretaría (lo administra la DAE).
 * Fotos, tarjeta de circulación, póliza de seguro e historial de mantenimientos.
 */
class Unidad
{
    public const ESTADOS = ['activa' => 'Activa', 'en_taller' => 'En taller', 'inactiva' => 'Inactiva', 'baja' => 'Baja'];
    public const COLORES = ['activa' => 'success', 'en_taller' => 'warning', 'inactiva' => 'metal', 'baja' => 'danger'];
    public const DIAS_AVISO = 30;     // tarjeta o póliza que vence en estos días se marca "por vencer"

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::conectar();
    }

    /** Situación de un documento con vigencia: 'vencido', 'por_vencer', 'vigente' o null (sin capturar) */
    public static function vigencia(?string $fecha): ?string
    {
        if (!$fecha) return null;
        $dias = (int) floor((strtotime($fecha) - strtotime('today')) / 86400);
        return $dias < 0 ? 'vencido' : ($dias <= self::DIAS_AVISO ? 'por_vencer' : 'vigente');
    }

    /** Lista con filtros: texto (no. económico, descripción, marca, placas), estado, ambulancias */
    public function listar(string $texto = '', string $estado = '', bool $soloAmbulancias = false, string $documentos = ''): array
    {
        $where = ['1 = 1'];
        $p = [];
        if ($texto !== '') {
            $where[] = '(u.numero_economico LIKE :t1 OR u.descripcion LIKE :t2 OR u.marca LIKE :t3 OR u.placas LIKE :t4)';
            foreach (['t1', 't2', 't3', 't4'] as $k) $p[":$k"] = "%$texto%";
        }
        if ($estado === 'sin') {
            $where[] = 'u.estado IS NULL';
        } elseif (isset(self::ESTADOS[$estado])) {
            $where[] = 'u.estado = :e';
            $p[':e'] = $estado;
        }
        if ($soloAmbulancias) $where[] = 'u.es_ambulancia = 1';
        if ($documentos === 'vencidos') {
            $where[] = '(u.tc_vigencia < CURDATE() OR u.poliza_vigencia < CURDATE())';
        } elseif ($documentos === 'por_vencer') {
            $where[] = '(u.tc_vigencia BETWEEN CURDATE() AND CURDATE() + INTERVAL ' . self::DIAS_AVISO . ' DAY
                         OR u.poliza_vigencia BETWEEN CURDATE() AND CURDATE() + INTERVAL ' . self::DIAS_AVISO . ' DAY)';
        }
        $stmt = $this->db->prepare(
            'SELECT u.*,
                    (SELECT f.id FROM unidad_fotos f WHERE f.unidad_id = u.id ORDER BY f.orden, f.id LIMIT 1) AS foto_id,
                    (SELECT COUNT(*) FROM unidad_fotos f WHERE f.unidad_id = u.id) AS fotos,
                    (SELECT MAX(m.fecha) FROM unidad_mantenimientos m WHERE m.unidad_id = u.id) AS ultimo_mtto,
                    (SELECT COALESCE(SUM(m.costo), 0) FROM unidad_mantenimientos m
                      WHERE m.unidad_id = u.id AND YEAR(m.fecha) = YEAR(CURDATE())) AS gasto_anio
             FROM unidades u WHERE ' . implode(' AND ', $where) . '
             ORDER BY u.id'          // el orden del inventario (como en el Excel de la DAE)
        );
        $stmt->execute($p);
        return $stmt->fetchAll();
    }

    /** Indicadores del tablero de unidades */
    public function resumen(): array
    {
        $a = self::DIAS_AVISO;
        return $this->db->query(
            "SELECT COUNT(*) AS total,
                    SUM(estado = 'activa') AS activas,
                    SUM(estado = 'en_taller') AS taller,
                    SUM(es_ambulancia = 1) AS ambulancias,
                    SUM(tc_vigencia < CURDATE() OR poliza_vigencia < CURDATE()) AS vencidos,
                    SUM((tc_vigencia BETWEEN CURDATE() AND CURDATE() + INTERVAL $a DAY)
                        OR (poliza_vigencia BETWEEN CURDATE() AND CURDATE() + INTERVAL $a DAY)) AS por_vencer,
                    (SELECT COALESCE(SUM(costo), 0) FROM unidad_mantenimientos WHERE YEAR(fecha) = YEAR(CURDATE())) AS gasto_anio
             FROM unidades"
        )->fetch();
    }

    public function porId(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM unidades WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /** Alta o edición. Devuelve [id, errores] */
    public function guardar(array $d, ?int $id = null): array
    {
        $econ = mb_strtoupper(trim((string) ($d['numero_economico'] ?? '')));
        $desc = mb_strtoupper(trim((string) ($d['descripcion'] ?? '')));
        $errores = [];
        if ($econ === '') $errores[] = 'Escribe el número económico.';
        if ($desc === '') $errores[] = 'Escribe la descripción de la unidad.';
        $anio = trim((string) ($d['anio'] ?? ''));
        if ($anio !== '' && (!ctype_digit($anio) || (int) $anio < 1950 || (int) $anio > (int) date('Y') + 1)) $errores[] = 'El modelo (año) no es válido.';
        $estado = $d['estado'] ?? '';
        if ($estado !== '' && !isset(self::ESTADOS[$estado])) $errores[] = 'El estado no es válido.';
        $fechas = [];
        foreach (['tc_vigencia' => 'tarjeta de circulación', 'poliza_vigencia' => 'póliza'] as $k => $txt) {
            $v = trim((string) ($d[$k] ?? ''));
            if ($v !== '' && !DateTime::createFromFormat('Y-m-d', $v)) $errores[] = "La vigencia de la $txt no es válida.";
            $fechas[$k] = $v ?: null;
        }
        $tanque = trim((string) ($d['capacidad_tanque'] ?? ''));
        if ($tanque !== '' && (!ctype_digit($tanque) || (int) $tanque < 1 || (int) $tanque > 2000)) $errores[] = 'La capacidad del tanque debe ser un número de litros.';
        $comb = (string) ($d['combustible'] ?? '');
        if ($comb !== '' && !isset(Combustible::TIPOS[$comb])) $errores[] = 'El tipo de combustible no es válido.';
        $costo = str_replace([',', '$', ' '], '', (string) ($d['seguro_costo'] ?? ''));
        if ($costo !== '' && (!is_numeric($costo) || (float) $costo < 0)) $errores[] = 'El costo del seguro no es válido.';
        if (!$errores) {
            $stmt = $this->db->prepare('SELECT id FROM unidades WHERE numero_economico = :e AND id <> :id');
            $stmt->execute([':e' => $econ, ':id' => (int) $id]);
            if ($stmt->fetch()) $errores[] = 'Ya existe una unidad con el número económico ' . $econ . '.';
        }
        if ($errores) return [null, $errores];

        $placas = mb_strtoupper(trim((string) ($d['placas'] ?? '')));
        $p = [
            ':econ' => mb_substr($econ, 0, 20), ':desc' => mb_substr($desc, 0, 150),
            ':marca' => mb_substr(mb_strtoupper(trim((string) ($d['marca'] ?? ''))), 0, 100) ?: null,
            ':anio' => $anio !== '' ? (int) $anio : null,
            ':placas' => in_array($placas, ['', 'S/P', 'N/A'], true) ? null : mb_substr($placas, 0, 20),
            ':serie' => mb_substr(mb_strtoupper(trim((string) ($d['numero_serie'] ?? ''))), 0, 40) ?: null,
            ':tanque' => $tanque !== '' ? (int) $tanque : null, ':comb' => $comb ?: null,
            ':amb' => !empty($d['es_ambulancia']) ? 1 : 0, ':estado' => $estado ?: null,
            ':tc' => $fechas['tc_vigencia'], ':pn' => mb_substr(trim((string) ($d['poliza_numero'] ?? '')), 0, 60) ?: null,
            ':pa' => mb_substr(trim((string) ($d['poliza_aseguradora'] ?? '')), 0, 100) ?: null,
            ':pv' => $fechas['poliza_vigencia'], ':sc' => $costo !== '' ? round((float) $costo, 2) : null,
            ':obs' => trim((string) ($d['observaciones'] ?? '')) ?: null,
        ];
        if ($id) {
            $p[':id'] = $id;
            $this->db->prepare(
                'UPDATE unidades SET numero_economico = :econ, descripcion = :desc, marca = :marca, anio = :anio, placas = :placas,
                        numero_serie = :serie, capacidad_tanque = :tanque, combustible = :comb,
                        es_ambulancia = :amb, estado = :estado, tc_vigencia = :tc, poliza_numero = :pn, poliza_aseguradora = :pa,
                        poliza_vigencia = :pv, seguro_costo = :sc, observaciones = :obs, actualizado_en = NOW() WHERE id = :id'
            )->execute($p);
            return [$id, []];
        }
        $this->db->prepare(
            'INSERT INTO unidades (numero_economico, descripcion, marca, anio, placas, numero_serie, capacidad_tanque, combustible,
                                   es_ambulancia, estado, tc_vigencia, poliza_numero, poliza_aseguradora, poliza_vigencia, seguro_costo, observaciones)
             VALUES (:econ, :desc, :marca, :anio, :placas, :serie, :tanque, :comb, :amb, :estado, :tc, :pn, :pa, :pv, :sc, :obs)'
        )->execute($p);
        return [(int) $this->db->lastInsertId(), []];
    }

    // ------------------------------------------------------------------ Fotos

    public function fotos(int $unidadId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM unidad_fotos WHERE unidad_id = :u ORDER BY orden, id');
        $stmt->execute([':u' => $unidadId]);
        return $stmt->fetchAll();
    }

    /** Fotos de varias unidades a la vez, agrupadas por unidad (para la galería de la lista) */
    public function fotosDe(array $ids): array
    {
        if (!$ids) return [];
        $in = implode(',', array_map('intval', $ids));
        $res = [];
        foreach ($this->db->query("SELECT id, unidad_id FROM unidad_fotos WHERE unidad_id IN ($in) ORDER BY orden, id") as $f) {
            $res[(int) $f['unidad_id']][] = (int) $f['id'];
        }
        return $res;
    }

    public function foto(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM unidad_fotos WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function agregarFoto(int $unidadId, array $archivo, int $uid): void
    {
        $this->db->prepare(
            'INSERT INTO unidad_fotos (unidad_id, archivo, nombre, mime, orden, subido_por)
             VALUES (:u, :a, :n, :m, (SELECT COALESCE(MAX(f.orden), 0) + 1 FROM unidad_fotos f WHERE f.unidad_id = :u2), :s)'
        )->execute([':u' => $unidadId, ':u2' => $unidadId, ':a' => $archivo[0], ':n' => $archivo[1], ':m' => $archivo[2], ':s' => $uid]);
    }

    /** Pone la foto como portada (primera de la galería) */
    public function portada(array $foto): void
    {
        $this->db->prepare('UPDATE unidad_fotos SET orden = orden + 1 WHERE unidad_id = :u')->execute([':u' => $foto['unidad_id']]);
        $this->db->prepare('UPDATE unidad_fotos SET orden = 0 WHERE id = :id')->execute([':id' => $foto['id']]);
    }

    public function quitarFoto(array $foto): void
    {
        $this->db->prepare('DELETE FROM unidad_fotos WHERE id = :id')->execute([':id' => $foto['id']]);
        @unlink(STORAGE_PATH . '/' . $foto['archivo']);
    }

    // ------------------------------------------------------------------ Mantenimientos

    public function mantenimientos(int $unidadId): array
    {
        $stmt = $this->db->prepare(
            'SELECT m.*, us.nombre AS registro FROM unidad_mantenimientos m JOIN usuarios us ON us.id = m.registrado_por
             WHERE m.unidad_id = :u ORDER BY m.fecha DESC, m.id DESC'
        );
        $stmt->execute([':u' => $unidadId]);
        return $stmt->fetchAll();
    }

    public function mantenimiento(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM unidad_mantenimientos WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /** Valida los datos del mantenimiento. Devuelve [datos limpios, errores] */
    public static function validarMantenimiento(array $d): array
    {
        $errores = [];
        $fecha = trim((string) ($d['fecha'] ?? ''));
        $f = DateTime::createFromFormat('Y-m-d', $fecha);
        if (!$f) $errores[] = 'Indica la fecha del mantenimiento.';
        elseif ($f > new DateTime('tomorrow')) $errores[] = 'La fecha del mantenimiento no puede ser futura.';
        $tipo = in_array($d['tipo'] ?? '', ['preventivo', 'correctivo'], true) ? $d['tipo'] : null;
        if (!$tipo) $errores[] = 'Indica si fue preventivo o correctivo.';
        $desc = trim((string) ($d['descripcion'] ?? ''));
        if ($desc === '') $errores[] = 'Describe qué se le hizo a la unidad.';
        $costo = str_replace([',', '$', ' '], '', (string) ($d['costo'] ?? ''));
        if (!is_numeric($costo) || (float) $costo < 0) $errores[] = 'Indica el costo (0 si no tuvo costo).';
        $km = trim((string) ($d['kilometraje'] ?? ''));
        if ($km !== '' && !ctype_digit(str_replace(',', '', $km))) $errores[] = 'El kilometraje debe ser un número.';
        return [[
            'fecha' => $fecha, 'tipo' => $tipo, 'descripcion' => mb_substr($desc, 0, 500),
            'taller' => mb_substr(trim((string) ($d['taller'] ?? '')), 0, 150) ?: null,
            'kilometraje' => $km !== '' ? (int) str_replace(',', '', $km) : null, 'costo' => round((float) $costo, 2),
        ], $errores];
    }

    public function agregarMantenimiento(int $unidadId, array $m, ?array $factura, int $uid): void
    {
        $this->db->prepare(
            'INSERT INTO unidad_mantenimientos (unidad_id, fecha, tipo, descripcion, taller, kilometraje, costo,
                                                factura, factura_nombre, factura_mime, registrado_por)
             VALUES (:u, :f, :t, :d, :ta, :km, :c, :fa, :fn, :fm, :r)'
        )->execute([':u' => $unidadId, ':f' => $m['fecha'], ':t' => $m['tipo'], ':d' => $m['descripcion'], ':ta' => $m['taller'],
                    ':km' => $m['kilometraje'], ':c' => $m['costo'], ':fa' => $factura[0] ?? null, ':fn' => $factura[1] ?? null,
                    ':fm' => $factura[2] ?? null, ':r' => $uid]);
    }

    /** Corrige un mantenimiento. Factura: si llega una nueva reemplaza a la anterior; $quitarFactura la elimina */
    public function actualizarMantenimiento(array $actual, array $m, ?array $factura, bool $quitarFactura): void
    {
        $fa = [$actual['factura'], $actual['factura_nombre'], $actual['factura_mime']];
        if ($factura || $quitarFactura) {
            if ($actual['factura']) @unlink(STORAGE_PATH . '/' . $actual['factura']);
            $fa = $factura ? [$factura[0], $factura[1], $factura[2]] : [null, null, null];
        }
        $this->db->prepare(
            'UPDATE unidad_mantenimientos SET fecha = :f, tipo = :t, descripcion = :d, taller = :ta, kilometraje = :km,
                    costo = :c, factura = :fa, factura_nombre = :fn, factura_mime = :fm WHERE id = :id'
        )->execute([':f' => $m['fecha'], ':t' => $m['tipo'], ':d' => $m['descripcion'], ':ta' => $m['taller'],
                    ':km' => $m['kilometraje'], ':c' => $m['costo'], ':fa' => $fa[0], ':fn' => $fa[1], ':fm' => $fa[2],
                    ':id' => $actual['id']]);
    }

    public function quitarMantenimiento(array $m): void
    {
        $this->db->prepare('DELETE FROM unidad_mantenimientos WHERE id = :id')->execute([':id' => $m['id']]);
        if ($m['factura']) @unlink(STORAGE_PATH . '/' . $m['factura']);
    }

    // ------------------------------------------------------------------ Ambulancias para los servicios

    /** Ambulancias que se pueden asignar (activas o sin estado capturado) */
    public function ambulanciasDisponibles(): array
    {
        return $this->db->query(
            "SELECT id, numero_economico, descripcion, marca, anio FROM unidades
             WHERE es_ambulancia = 1 AND (estado IS NULL OR estado = 'activa') ORDER BY numero_economico"
        )->fetchAll();
    }

    /** Unidades que se pueden asignar a una poda (cualquiera activa o sin estado) */
    public function operativas(): array
    {
        return $this->db->query(
            "SELECT id, numero_economico, descripcion, es_ambulancia FROM unidades
             WHERE estado IS NULL OR estado = 'activa' ORDER BY es_ambulancia, descripcion, numero_economico"
        )->fetchAll();
    }
}
