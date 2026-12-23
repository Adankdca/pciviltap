<?php
/**
 * Formato único de combustible y recorrido (Oficialía Mayor).
 * Una hoja = fecha + tipo de combustible + hasta 8 vehículos. Se imprime en PDF con los firmantes configurados.
 * Los datos del vehículo se copian a cada renglón para que una hoja ya impresa no cambie si después se edita la unidad.
 */
class Combustible
{
    public const MAX_RENGLONES = 8;
    public const TIPOS = ['gasolina' => 'Gasolina', 'diesel' => 'Diésel'];
    public const FIRMAS = 5;

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::conectar();
    }

    // ------------------------------------------------------------------ Ajustes (firmantes, encabezado, nota)

    public function ajustes(): array
    {
        $a = [];
        foreach ($this->db->query('SELECT clave, valor FROM comb_ajustes') as $r) $a[$r['clave']] = (string) $r['valor'];
        $a += ['encabezado' => '', 'area' => '', 'nota' => ''];
        for ($i = 1; $i <= self::FIRMAS; $i++) $a += ["f{$i}_titulo" => '', "f{$i}_nombre" => '', "f{$i}_cargo" => ''];
        return $a;
    }

    public function guardarAjustes(array $d): void
    {
        $claves = ['encabezado' => 600, 'area' => 150, 'nota' => 1000];
        for ($i = 1; $i <= self::FIRMAS; $i++) $claves += ["f{$i}_titulo" => 60, "f{$i}_nombre" => 120, "f{$i}_cargo" => 150];
        $stmt = $this->db->prepare('INSERT INTO comb_ajustes (clave, valor) VALUES (:c, :v) ON DUPLICATE KEY UPDATE valor = VALUES(valor)');
        foreach ($claves as $c => $max) {
            $v = str_replace("\r", '', trim((string) ($d[$c] ?? '')));
            $stmt->execute([':c' => $c, ':v' => mb_substr($v, 0, $max)]);
        }
    }

    // ------------------------------------------------------------------ Consultas

    /** Hojas con su resumen. Filtros: q (no. económico, nombre, ticket), desde, hasta (Y-m-d) */
    public function listar(string $q = '', string $desde = '', string $hasta = ''): array
    {
        $w = [];
        $p = [];
        if ($q !== '') {
            $w[] = 'EXISTS (SELECT 1 FROM comb_cargas x WHERE x.formato_id = f.id AND (x.numero_economico LIKE :q OR x.nombre LIKE :q OR x.ticket LIKE :q OR x.placas LIKE :q))';
            $p[':q'] = '%' . $q . '%';
        }
        if ($desde !== '') { $w[] = 'f.fecha >= :d'; $p[':d'] = $desde; }
        if ($hasta !== '') { $w[] = 'f.fecha <= :h'; $p[':h'] = $hasta; }
        $stmt = $this->db->prepare(
            'SELECT f.*, COUNT(c.id) AS vehiculos, SUM(c.litros_solicitados) AS solicitados, SUM(c.litros_autorizados) AS autorizados,
                    SUM(c.importe) AS importe, GROUP_CONCAT(c.numero_economico ORDER BY c.orden SEPARATOR \', \') AS economicos
             FROM comb_formatos f LEFT JOIN comb_cargas c ON c.formato_id = f.id'
            . ($w ? ' WHERE ' . implode(' AND ', $w) : '') .
            ' GROUP BY f.id ORDER BY f.fecha DESC, f.id DESC LIMIT 300'
        );
        $stmt->execute($p);
        return $stmt->fetchAll();
    }

    public function porId(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM comb_formatos WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function cargas(int $formatoId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM comb_cargas WHERE formato_id = :f ORDER BY orden, id');
        $stmt->execute([':f' => $formatoId]);
        return $stmt->fetchAll();
    }

    /** Últimas cargas de una unidad (para su ficha) */
    public function cargasDeUnidad(int $unidadId, int $limite = 20): array
    {
        $stmt = $this->db->prepare(
            'SELECT c.*, f.fecha, f.combustible FROM comb_cargas c JOIN comb_formatos f ON f.id = c.formato_id
             WHERE c.unidad_id = :u ORDER BY f.fecha DESC, f.id DESC LIMIT ' . max(1, $limite)
        );
        $stmt->execute([':u' => $unidadId]);
        return $stmt->fetchAll();
    }

    /**
     * Unidades que pueden cargar (todas menos las dadas de baja) con lo que el formulario necesita para autollenar:
     * datos del vehículo, el último km final registrado (será el km inicial) y el último nombre usado.
     * $excluirFormato: al editar una hoja, sus propios renglones no cuentan como "última carga".
     */
    public function unidadesParaCarga(int $excluirFormato = 0): array
    {
        $stmt = $this->db->prepare(
            "SELECT u.id, u.numero_economico, u.descripcion, u.marca, u.anio, u.placas, u.numero_serie, u.capacidad_tanque, u.combustible,
                    (SELECT c.km_final FROM comb_cargas c JOIN comb_formatos f ON f.id = c.formato_id
                      WHERE c.unidad_id = u.id AND c.km_final IS NOT NULL AND f.id <> :x1 ORDER BY f.fecha DESC, f.id DESC LIMIT 1) AS ultimo_km,
                    (SELECT c.nombre FROM comb_cargas c JOIN comb_formatos f ON f.id = c.formato_id
                      WHERE c.unidad_id = u.id AND c.nombre IS NOT NULL AND f.id <> :x2 ORDER BY f.fecha DESC, f.id DESC LIMIT 1) AS ultimo_nombre
             FROM unidades u
             WHERE u.estado IS NULL OR u.estado <> 'baja'
             ORDER BY u.numero_economico"
        );
        $stmt->execute([':x1' => $excluirFormato, ':x2' => $excluirFormato]);
        return $stmt->fetchAll();
    }

    // ------------------------------------------------------------------ Captura

    /** Convierte "1,268.50" / "$1268.5" en número; '' si viene vacío; false si no es válido */
    private static function numero($v)
    {
        $v = str_replace([',', '$', ' '], '', trim((string) $v));
        if ($v === '') return '';
        return is_numeric($v) && (float) $v >= 0 ? (float) $v : false;
    }

    /**
     * Valida lo que viene del formulario. Devuelve [cabecera, renglones, errores, renglonesParaVolverAMostrar]
     * $unidades: [id => fila de unidadesParaCarga()]
     */
    public function validar(array $p, array $unidades): array
    {
        $e = [];
        $fecha = trim((string) ($p['fecha'] ?? ''));
        if (!DateTime::createFromFormat('Y-m-d', $fecha)) $e[] = 'Escribe la fecha del formato.';
        $tipo = (string) ($p['combustible'] ?? '');
        if (!isset(self::TIPOS[$tipo])) $e[] = 'Elige si es gasolina o diésel.';
        $cab = ['fecha' => $fecha, 'combustible' => $tipo,
                'area' => mb_substr(trim((string) ($p['area'] ?? '')), 0, 150),
                'observaciones' => mb_substr(trim((string) ($p['observaciones'] ?? '')), 0, 500)];
        if ($cab['area'] === '') $e[] = 'Escribe el área (dependencia).';

        $campos = ['unidad_id', 'nombre', 'capacidad', 'serie', 'lts_sol', 'lts_aut', 'importe', 'ticket', 'km_ini', 'km_fin', 'recorrido'];
        $n = count((array) ($p['unidad_id'] ?? []));
        $renglones = [];
        $mostrar = [];
        $usadas = [];
        for ($i = 0; $i < $n; $i++) {
            $r = [];
            foreach ($campos as $c) $r[$c] = trim((string) (($p[$c] ?? [])[$i] ?? ''));
            if (implode('', $r) === '') continue;                              // renglón vacío
            $mostrar[] = $r;
            $num = count($mostrar);
            $uid = (int) $r['unidad_id'];
            $un = $unidades[$uid] ?? null;
            if (!$un) { $e[] = "Renglón $num: elige la unidad."; continue; }
            if (isset($usadas[$uid])) $e[] = "Renglón $num: la unidad {$un['numero_economico']} ya está en otro renglón.";
            $usadas[$uid] = true;
            $num_ = fn($k) => self::numero($r[$k]);
            $vals = [];
            foreach (['capacidad' => 'la capacidad del tanque', 'lts_sol' => 'los litros solicitados', 'lts_aut' => 'los litros autorizados',
                      'importe' => 'el importe', 'km_ini' => 'el km inicial', 'km_fin' => 'el km final'] as $k => $txt) {
                $vals[$k] = $num_($k);
                if ($vals[$k] === false) $e[] = "Renglón $num ({$un['numero_economico']}): $txt no es un número válido.";
            }
            if ($vals['lts_sol'] === '' || $vals['lts_sol'] === 0.0) $e[] = "Renglón $num ({$un['numero_economico']}): escribe los litros solicitados.";
            $cap = $vals['capacidad'] !== '' && $vals['capacidad'] !== false ? (int) round($vals['capacidad']) : (int) $un['capacidad_tanque'];
            foreach (['lts_sol' => 'solicitados', 'lts_aut' => 'autorizados'] as $k => $txt) {
                if ($cap > 0 && is_float($vals[$k]) && $vals[$k] > $cap) $e[] = "Renglón $num ({$un['numero_economico']}): los litros $txt ($vals[$k]) pasan la capacidad del tanque ($cap L).";
            }
            if (is_float($vals['km_ini']) && is_float($vals['km_fin']) && $vals['km_fin'] < $vals['km_ini']) {
                $e[] = "Renglón $num ({$un['numero_economico']}): el km final no puede ser menor que el km inicial.";
            }
            $nv = fn($k, $dec = 2) => is_float($vals[$k]) ? round($vals[$k], $dec) : null;
            $renglones[] = [
                'unidad_id' => $uid, 'nombre' => mb_substr(mb_strtoupper($r['nombre']), 0, 150) ?: null,
                'numero_economico' => $un['numero_economico'], 'capacidad_tanque' => $cap ?: null,
                'marca' => $un['marca'], 'modelo' => $un['anio'] ? (string) $un['anio'] : null, 'placas' => $un['placas'],
                'numero_serie' => mb_substr(mb_strtoupper($r['serie']), 0, 40) ?: ($un['numero_serie'] ?: null),
                'litros_solicitados' => $nv('lts_sol'), 'litros_autorizados' => $nv('lts_aut'), 'importe' => $nv('importe'),
                'ticket' => mb_substr($r['ticket'], 0, 40) ?: null,
                'km_inicial' => is_float($vals['km_ini']) ? (int) $vals['km_ini'] : null,
                'km_final' => is_float($vals['km_fin']) ? (int) $vals['km_fin'] : null,
                'recorrido' => mb_substr($r['recorrido'], 0, 500) ?: null,
            ];
        }
        if (!$mostrar) $e[] = 'Agrega al menos un vehículo.';
        if (count($mostrar) > self::MAX_RENGLONES) $e[] = 'El formato admite hasta ' . self::MAX_RENGLONES . ' vehículos por hoja.';
        return [$cab, $renglones, $e, $mostrar];
    }

    /** Alta o edición de una hoja con sus renglones. Devuelve el id. */
    public function guardar(array $cab, array $renglones, ?int $id, int $uid): int
    {
        $this->db->beginTransaction();
        try {
            $p = [':f' => $cab['fecha'], ':c' => $cab['combustible'], ':a' => $cab['area'], ':o' => $cab['observaciones'] ?: null];
            if ($id) {
                $this->db->prepare('UPDATE comb_formatos SET fecha = :f, combustible = :c, area = :a, observaciones = :o, actualizado_en = NOW() WHERE id = :id')
                         ->execute($p + [':id' => $id]);
                $this->db->prepare('DELETE FROM comb_cargas WHERE formato_id = :id')->execute([':id' => $id]);
            } else {
                $this->db->prepare('INSERT INTO comb_formatos (fecha, combustible, area, observaciones, creado_por) VALUES (:f, :c, :a, :o, :u)')
                         ->execute($p + [':u' => $uid]);
                $id = (int) $this->db->lastInsertId();
            }
            $ins = $this->db->prepare(
                'INSERT INTO comb_cargas (formato_id, unidad_id, orden, nombre, numero_economico, capacidad_tanque, marca, modelo, placas, numero_serie,
                                          litros_solicitados, litros_autorizados, importe, ticket, km_inicial, km_final, recorrido)
                 VALUES (:f, :u, :o, :n, :e, :cap, :ma, :mo, :pl, :se, :ls, :la, :im, :t, :ki, :kf, :r)'
            );
            // Si la unidad no tenía no. de serie o capacidad del tanque, se le guardan para la próxima vez
            $completar = $this->db->prepare(
                'UPDATE unidades SET numero_serie = COALESCE(numero_serie, :se), capacidad_tanque = COALESCE(capacidad_tanque, :cap),
                                     combustible = COALESCE(combustible, :tc) WHERE id = :u'
            );
            foreach (array_values($renglones) as $i => $r) {
                $ins->execute([':f' => $id, ':u' => $r['unidad_id'], ':o' => $i, ':n' => $r['nombre'], ':e' => $r['numero_economico'],
                               ':cap' => $r['capacidad_tanque'], ':ma' => $r['marca'], ':mo' => $r['modelo'], ':pl' => $r['placas'],
                               ':se' => $r['numero_serie'], ':ls' => $r['litros_solicitados'], ':la' => $r['litros_autorizados'],
                               ':im' => $r['importe'], ':t' => $r['ticket'], ':ki' => $r['km_inicial'], ':kf' => $r['km_final'], ':r' => $r['recorrido']]);
                $completar->execute([':se' => $r['numero_serie'], ':cap' => $r['capacidad_tanque'], ':tc' => $cab['combustible'], ':u' => $r['unidad_id']]);
            }
            $this->db->commit();
        } catch (Throwable $ex) {
            $this->db->rollBack();
            throw $ex;
        }
        return $id;
    }

    public function eliminar(int $id): void
    {
        $this->db->prepare('DELETE FROM comb_formatos WHERE id = :id')->execute([':id' => $id]);
    }
}
