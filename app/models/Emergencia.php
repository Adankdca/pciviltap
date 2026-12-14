<?php
/**
 * Modelo Emergencia: Bitácora de emergencias (registro interno de los eventos atendidos).
 * Tablas bit_* (la tabla "bitacora" es otra: la bitácora de cambios del sistema).
 *   Parte I   bit_eventos (registro)        Parte II  cronometría (columnas hora_* de bit_eventos)
 *   Parte III bit_lesionados                Parte IV  bit_fuerza (fuerza de tarea)
 *   Parte V   bit_vehiculos                 Parte VI  bit_fotos
 */
class Emergencia
{
    public const IMPACTO = ['municipal' => 'I. Municipal', 'estatal' => 'II. Estatal', 'federal' => 'III. Federal'];
    public const SEXO = ['hombre' => 'Hombre', 'mujer' => 'Mujer', 'no_especificado' => 'No especificado'];
    public const VEHICULO = ['terrestre' => 'Terrestre', 'maritimo' => 'Marítimo', 'aereo' => 'Aéreo'];
    public const CATALOGOS = ['lesion' => 'Tipo de lesión', 'condicion' => 'Condición del lesionado',
                              'tipo_unidad' => 'Tipo de unidad', 'dependencia' => 'Dependencia'];
    /** Parte II: campo → etiqueta, en el orden en que suceden */
    public const CRONOMETRIA = ['hora_salida' => 'Hora de salida', 'hora_lugar' => 'En el lugar', 'hora_traslado' => 'Sale a traslado',
                                'hora_hospital' => 'En el hospital', 'hora_ingreso' => 'Queda ingresado', 'hora_retorno' => 'Retorna a base'];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::conectar();
    }

    // ------------------------------------------------------------------
    //  Catálogos
    // ------------------------------------------------------------------

    public function tipos(bool $soloActivos = true): array
    {
        return $this->db->query('SELECT * FROM bit_tipos' . ($soloActivos ? ' WHERE activo = 1' : '') . ' ORDER BY orden, nombre')->fetchAll();
    }

    /** Clasificaciones agrupadas por tipo: [tipo_id => [[id, nombre, activo], ...]] */
    public function clasificaciones(bool $soloActivas = true): array
    {
        $res = [];
        $sql = 'SELECT id, tipo_id, nombre, activo FROM bit_clasificaciones' . ($soloActivas ? ' WHERE activo = 1' : '') . ' ORDER BY nombre';
        foreach ($this->db->query($sql) as $c) $res[(int) $c['tipo_id']][] = $c;
        return $res;
    }

    public function catalogo(string $cat, bool $soloActivos = true): array
    {
        $stmt = $this->db->prepare('SELECT * FROM bit_catalogo WHERE catalogo = :c' . ($soloActivos ? ' AND activo = 1' : '') . ' ORDER BY orden, nombre');
        $stmt->execute([':c' => $cat]);
        return $stmt->fetchAll();
    }

    public function direcciones(): array
    {
        return $this->db->query("SELECT id, siglas, nombre FROM direcciones WHERE siglas <> 'DG' ORDER BY id")->fetchAll();
    }

    public function localidades(): array
    {
        return $this->db->query('SELECT nombre, tipo FROM localidades WHERE activo = 1 ORDER BY nombre')->fetchAll();
    }

    /** Alta o edición de un tipo de fenómeno, una clasificación o un valor de catálogo. Devuelve el error o null */
    public function guardarCatalogo(string $que, array $d): ?string
    {
        $nombre = mb_substr(trim(preg_replace('/\s+/u', ' ', (string) ($d['nombre'] ?? ''))), 0, 150);
        if ($nombre === '') return 'Escribe el nombre.';
        $activo = !empty($d['activo']) ? 1 : 0;
        $id = (int) ($d['id'] ?? 0);
        try {
            if ($que === 'tipo') {
                if ($id) {
                    $this->db->prepare('UPDATE bit_tipos SET nombre = :n, activo = :a WHERE id = :id')->execute([':n' => $nombre, ':a' => $activo, ':id' => $id]);
                } else {
                    $this->db->prepare('INSERT INTO bit_tipos (nombre, orden) VALUES (:n, (SELECT COALESCE(MAX(t.orden), 0) + 1 FROM bit_tipos t))')->execute([':n' => $nombre]);
                }
            } elseif ($que === 'clasificacion') {
                $tipo = (int) ($d['tipo_id'] ?? 0);
                if (!$this->existe('bit_tipos', $tipo)) return 'Elige el tipo de fenómeno.';
                if ($id) {
                    $this->db->prepare('UPDATE bit_clasificaciones SET tipo_id = :t, nombre = :n, activo = :a WHERE id = :id')
                        ->execute([':t' => $tipo, ':n' => $nombre, ':a' => $activo, ':id' => $id]);
                } else {
                    $this->db->prepare('INSERT INTO bit_clasificaciones (tipo_id, nombre) VALUES (:t, :n)')->execute([':t' => $tipo, ':n' => $nombre]);
                }
            } elseif (isset(self::CATALOGOS[$que])) {
                if ($id) {
                    $this->db->prepare('UPDATE bit_catalogo SET nombre = :n, activo = :a WHERE id = :id AND catalogo = :c')
                        ->execute([':n' => $nombre, ':a' => $activo, ':id' => $id, ':c' => $que]);
                } else {
                    $this->db->prepare('INSERT INTO bit_catalogo (catalogo, nombre, orden) VALUES (:c, :n, (SELECT COALESCE(MAX(x.orden), 0) + 1 FROM bit_catalogo x WHERE x.catalogo = :c2))')
                        ->execute([':c' => $que, ':c2' => $que, ':n' => $nombre]);
                }
            } else {
                return 'Catálogo no válido.';
            }
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') return 'Ya existe "' . $nombre . '" en ese catálogo.';
            throw $ex;
        }
        return null;
    }

    /** Cuántos eventos usan cada valor (para que el panel avise antes de desactivar) */
    public function usosCatalogo(): array
    {
        $u = ['tipo' => [], 'clasificacion' => [], 'cat' => []];
        foreach ($this->db->query('SELECT tipo_id, COUNT(*) n FROM bit_eventos GROUP BY tipo_id') as $r) $u['tipo'][(int) $r['tipo_id']] = (int) $r['n'];
        foreach ($this->db->query('SELECT clasificacion_id, COUNT(*) n FROM bit_eventos GROUP BY clasificacion_id') as $r) $u['clasificacion'][(int) $r['clasificacion_id']] = (int) $r['n'];
        $sql = 'SELECT id, SUM(n) n FROM (
                  SELECT tipo_lesion_id id, COUNT(*) n FROM bit_lesionados WHERE tipo_lesion_id IS NOT NULL GROUP BY tipo_lesion_id
                  UNION ALL SELECT condicion_id, COUNT(*) FROM bit_lesionados WHERE condicion_id IS NOT NULL GROUP BY condicion_id
                  UNION ALL SELECT dependencia_id, COUNT(*) FROM bit_fuerza WHERE dependencia_id IS NOT NULL GROUP BY dependencia_id
                  UNION ALL SELECT tipo_unidad_id, COUNT(*) FROM bit_fuerza WHERE tipo_unidad_id IS NOT NULL GROUP BY tipo_unidad_id) x GROUP BY id';
        foreach ($this->db->query($sql) as $r) $u['cat'][(int) $r['id']] = (int) $r['n'];
        return $u;
    }

    private function existe(string $tabla, int $id, string $extra = '', array $p = []): bool
    {
        $stmt = $this->db->prepare("SELECT 1 FROM $tabla WHERE id = :id $extra");   // $tabla viene de este código
        $stmt->execute([':id' => $id] + $p);
        return (bool) $stmt->fetchColumn();
    }

    // ------------------------------------------------------------------
    //  Parte I: registro
    // ------------------------------------------------------------------

    private const SELECT = 'SELECT e.*, t.nombre AS tipo, c.nombre AS clasificacion, l.nombre AS localidad, l.tipo AS localidad_tipo,
                                   d.siglas AS direccion, uc.nombre AS capturo, ua.nombre AS actualizo,
                                   (SELECT COUNT(*) FROM bit_lesionados x WHERE x.evento_id = e.id) AS lesionados,
                                   (SELECT COUNT(*) FROM bit_fotos x WHERE x.evento_id = e.id) AS fotos,
                                   (SELECT COALESCE(SUM(x.unidades), 0) FROM bit_fuerza x WHERE x.evento_id = e.id) AS unidades
                            FROM bit_eventos e
                            JOIN bit_tipos t ON t.id = e.tipo_id
                            JOIN bit_clasificaciones c ON c.id = e.clasificacion_id
                            JOIN direcciones d ON d.id = e.direccion_id
                            JOIN usuarios uc ON uc.id = e.capturado_por
                            LEFT JOIN usuarios ua ON ua.id = e.actualizado_por
                            LEFT JOIN localidades l ON l.id = e.localidad_id';

    public function porId(int $id): ?array
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE e.id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /** Filtros: desde, hasta, tipo, clasificacion, impacto, direccion, q */
    private function where(array $f, array &$p, string $a = 'e'): string
    {
        $w = ["$a.fecha BETWEEN :desde AND :hasta"];
        $p[':desde'] = $f['desde'];
        $p[':hasta'] = $f['hasta'];
        if (!empty($f['tipo'])) { $w[] = "$a.tipo_id = :tipo"; $p[':tipo'] = (int) $f['tipo']; }
        if (!empty($f['clasificacion'])) { $w[] = "$a.clasificacion_id = :clas"; $p[':clas'] = (int) $f['clasificacion']; }
        if (!empty($f['impacto']) && isset(self::IMPACTO[$f['impacto']])) { $w[] = "$a.nivel_impacto = :imp"; $p[':imp'] = $f['impacto']; }
        if (!empty($f['direccion'])) { $w[] = "$a.direccion_id = :dir"; $p[':dir'] = (int) $f['direccion']; }
        if (!empty($f['q'])) {
            $w[] = "($a.folio LIKE :q1 OR $a.nombre LIKE :q2 OR $a.domicilio LIKE :q3 OR $a.reportado_por LIKE :q4)";
            foreach (['q1', 'q2', 'q3', 'q4'] as $k) $p[":$k"] = '%' . $f['q'] . '%';
        }
        return implode(' AND ', $w);
    }

    public function listar(array $f, int $limite = 500): array
    {
        $p = [];
        $stmt = $this->db->prepare(self::SELECT . ' WHERE ' . $this->where($f, $p) . " ORDER BY e.fecha DESC, e.hora DESC, e.id DESC LIMIT $limite");
        $stmt->execute($p);
        return $stmt->fetchAll();
    }

    /** Valida y guarda la Parte I. Devuelve [id, errores] */
    public function guardar(array $d, int $uid, ?int $id = null): array
    {
        $e = [];
        $t = fn($k, $max) => mb_substr(trim((string) ($d[$k] ?? '')), 0, $max);
        $nombre = $t('nombre', 250);
        if ($nombre === '') $e[] = 'Escribe el nombre del evento.';
        $fecha = DateTime::createFromFormat('!Y-m-d', $t('fecha', 10));
        if (!$fecha) $e[] = 'Indica la fecha del evento.';
        elseif ($fecha > new DateTime('tomorrow')) $e[] = 'La fecha del evento no puede ser futura.';
        $hora = $t('hora', 5);
        if ($hora !== '' && !DateTime::createFromFormat('H:i', $hora)) $e[] = 'La hora no es válida.';
        $tipo = (int) ($d['tipo_id'] ?? 0);
        $clas = (int) ($d['clasificacion_id'] ?? 0);
        if (!$tipo || !$this->existe('bit_tipos', $tipo)) $e[] = 'Elige el tipo de fenómeno.';
        elseif (!$clas || !$this->existe('bit_clasificaciones', $clas, 'AND tipo_id = :t', [':t' => $tipo])) $e[] = 'Elige la clasificación.';
        $impacto = isset(self::IMPACTO[$d['nivel_impacto'] ?? '']) ? $d['nivel_impacto'] : null;
        if (!$impacto) $e[] = 'Indica el nivel de impacto.';
        $dir = (int) ($d['direccion_id'] ?? 0);
        if (!$dir || !$this->existe('direcciones', $dir)) $e[] = 'Indica la dirección que atiende el evento.';
        [$lat, $lng] = [trim((string) ($d['latitud'] ?? '')), trim((string) ($d['longitud'] ?? ''))];
        if (($lat !== '') !== ($lng !== '')) $e[] = 'Captura latitud y longitud, o deja ambas vacías.';
        elseif ($lat !== '' && (!is_numeric($lat) || !is_numeric($lng) || abs((float) $lat) > 90 || abs((float) $lng) > 180)) $e[] = 'La coordenada no es válida.';
        if ($e) return [null, $e];

        $p = [':n' => $nombre, ':f' => $fecha->format('Y-m-d'), ':h' => $hora ?: null, ':t' => $tipo, ':c' => $clas,
              ':dom' => $t('domicilio', 250) ?: null, ':loc' => $this->localidadId($t('localidad', 150), (string) ($d['localidad_tipo'] ?? 'colonia')),
              ':lat' => $lat !== '' ? round((float) $lat, 7) : null, ':lng' => $lng !== '' ? round((float) $lng, 7) : null,
              ':imp' => $impacto, ':rep' => $t('reportado_por', 200) ?: null, ':dir' => $dir,
              ':des' => ($html = limpiar_html((string) ($d['descripcion'] ?? ''))) !== '' ? $html : null, ':u' => $uid];
        if ($id) {
            $p[':id'] = $id;
            $this->db->prepare(
                'UPDATE bit_eventos SET nombre = :n, fecha = :f, hora = :h, tipo_id = :t, clasificacion_id = :c, domicilio = :dom, localidad_id = :loc,
                        latitud = :lat, longitud = :lng, nivel_impacto = :imp, reportado_por = :rep, direccion_id = :dir, descripcion = :des,
                        actualizado_por = :u, actualizado_en = NOW() WHERE id = :id'
            )->execute($p);
            return [$id, []];
        }
        $this->db->beginTransaction();
        try {
            $p[':folio'] = $this->siguienteFolio((int) $fecha->format('Y'));
            $this->db->prepare(
                'INSERT INTO bit_eventos (folio, nombre, fecha, hora, tipo_id, clasificacion_id, domicilio, localidad_id, latitud, longitud,
                                          nivel_impacto, reportado_por, direccion_id, descripcion, capturado_por)
                 VALUES (:folio, :n, :f, :h, :t, :c, :dom, :loc, :lat, :lng, :imp, :rep, :dir, :des, :u)'
            )->execute($p);
            $nuevo = (int) $this->db->lastInsertId();
            $this->db->commit();
            return [$nuevo, []];
        } catch (Throwable $ex) {
            $this->db->rollBack();
            throw $ex;
        }
    }

    /** BIT-2026-00001: consecutivo por año del evento */
    private function siguienteFolio(int $anio): string
    {
        $this->db->prepare('INSERT INTO bit_folios (anio, ultimo) VALUES (:a, LAST_INSERT_ID(1)) ON DUPLICATE KEY UPDATE ultimo = LAST_INSERT_ID(ultimo + 1)')
            ->execute([':a' => $anio]);
        return sprintf('BIT-%d-%05d', $anio, (int) $this->db->query('SELECT LAST_INSERT_ID()')->fetchColumn());
    }

    /** Busca la colonia/comunidad; si no existe la agrega al catálogo compartido */
    private function localidadId(string $nombre, string $tipo): ?int
    {
        $nombre = trim(preg_replace('/\s+/u', ' ', $nombre));
        if ($nombre === '') return null;
        $tipo = $tipo === 'comunidad' ? 'comunidad' : 'colonia';
        $stmt = $this->db->prepare('SELECT id FROM localidades WHERE nombre = :n AND tipo = :t');
        $stmt->execute([':n' => $nombre, ':t' => $tipo]);
        if ($id = $stmt->fetchColumn()) return (int) $id;
        $this->db->prepare('INSERT INTO localidades (nombre, tipo) VALUES (:n, :t)')->execute([':n' => $nombre, ':t' => $tipo]);
        return (int) $this->db->lastInsertId();
    }

    /** Elimina el evento con todas sus partes y fotos */
    public function eliminar(array $ev): void
    {
        foreach ($this->fotos((int) $ev['id']) as $f) @unlink(STORAGE_PATH . '/' . $f['archivo']);
        $this->db->prepare('DELETE FROM bit_eventos WHERE id = :id')->execute([':id' => $ev['id']]);
        @rmdir(STORAGE_PATH . '/bitacora/' . $ev['id']);
    }

    private function tocar(int $eventoId, int $uid): void
    {
        $this->db->prepare('UPDATE bit_eventos SET actualizado_por = :u, actualizado_en = NOW() WHERE id = :id')->execute([':u' => $uid, ':id' => $eventoId]);
    }

    // ------------------------------------------------------------------
    //  Parte II: cronometría
    // ------------------------------------------------------------------

    public function guardarCronometria(int $eventoId, array $d, int $uid): ?string
    {
        $sets = [];
        $p = [':id' => $eventoId];
        foreach (array_keys(self::CRONOMETRIA) as $c) {
            $v = trim((string) ($d[$c] ?? ''));
            if ($v !== '' && !DateTime::createFromFormat('H:i', $v)) return 'Revisa las horas: usa el formato 24 h (14:35).';
            $sets[] = "$c = :$c";
            $p[":$c"] = $v !== '' ? $v : null;
        }
        $this->db->prepare('UPDATE bit_eventos SET ' . implode(', ', $sets) . ' WHERE id = :id')->execute($p);
        $this->tocar($eventoId, $uid);
        return null;
    }

    /** Minutos entre dos horas del mismo servicio (si cruza la medianoche, suma 24 h) */
    public static function minutos(?string $de, ?string $a): ?int
    {
        if (!$de || !$a) return null;
        $m = (int) round((strtotime("2000-01-01 $a") - strtotime("2000-01-01 $de")) / 60);
        return $m < 0 ? $m + 1440 : $m;
    }

    // ------------------------------------------------------------------
    //  Partes III a V: filas repetibles
    // ------------------------------------------------------------------

    public function lesionados(int $eventoId): array
    {
        $stmt = $this->db->prepare(
            'SELECT x.*, l.nombre AS lesion, c.nombre AS condicion FROM bit_lesionados x
             LEFT JOIN bit_catalogo l ON l.id = x.tipo_lesion_id LEFT JOIN bit_catalogo c ON c.id = x.condicion_id
             WHERE x.evento_id = :e ORDER BY x.id'
        );
        $stmt->execute([':e' => $eventoId]);
        return $stmt->fetchAll();
    }

    public function fuerza(int $eventoId): array
    {
        $stmt = $this->db->prepare(
            'SELECT x.*, d.nombre AS dependencia, u.nombre AS tipo_unidad FROM bit_fuerza x
             LEFT JOIN bit_catalogo d ON d.id = x.dependencia_id LEFT JOIN bit_catalogo u ON u.id = x.tipo_unidad_id
             WHERE x.evento_id = :e ORDER BY x.id'
        );
        $stmt->execute([':e' => $eventoId]);
        return $stmt->fetchAll();
    }

    public function vehiculos(int $eventoId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM bit_vehiculos WHERE evento_id = :e ORDER BY id');
        $stmt->execute([':e' => $eventoId]);
        return $stmt->fetchAll();
    }

    /**
     * Agrega o edita una fila de la parte $parte ('lesionado' | 'fuerza' | 'vehiculo').
     * Devuelve el error o null. Si viene 'fila_id', edita esa fila (debe ser de este evento).
     */
    public function guardarFila(string $parte, int $eventoId, array $d, int $uid): ?string
    {
        $t = fn($k, $max) => mb_substr(trim((string) ($d[$k] ?? '')), 0, $max) ?: null;
        $cat = function ($k, $catalogo) use ($d) {
            $id = (int) ($d[$k] ?? 0);
            return $id && $this->existe('bit_catalogo', $id, 'AND catalogo = :c', [':c' => $catalogo]) ? $id : null;
        };
        $num = fn($k, $max) => ctype_digit((string) ($d[$k] ?? '')) && (int) $d[$k] <= $max ? (int) $d[$k] : null;
        switch ($parte) {
            case 'lesionado':
                $tabla = 'bit_lesionados';
                $f = ['tipo_lesion_id' => $cat('tipo_lesion_id', 'lesion'), 'condicion_id' => $cat('condicion_id', 'condicion'),
                      'trasladado_a' => $t('trasladado_a', 200), 'nombre' => $t('nombre', 200), 'edad' => $num('edad', 120),
                      'sexo' => isset(self::SEXO[$d['sexo'] ?? '']) ? $d['sexo'] : 'no_especificado',
                      'nacionalidad' => $t('nacionalidad', 80), 'rasgos' => $t('rasgos', 500)];
                if (!$f['tipo_lesion_id'] && !$f['condicion_id'] && !$f['nombre']) return 'Indica al menos el tipo de lesión, la condición o el nombre.';
                if (($d['edad'] ?? '') !== '' && $f['edad'] === null) return 'La edad debe ser un número de 0 a 120.';
                break;
            case 'fuerza':
                $tabla = 'bit_fuerza';
                $f = ['dependencia_id' => $cat('dependencia_id', 'dependencia'), 'tipo_unidad_id' => $cat('tipo_unidad_id', 'tipo_unidad'),
                      'elementos' => $num('elementos', 9999) ?? 0, 'unidades' => $num('unidades', 999) ?? 0];
                if (!$f['dependencia_id']) return 'Elige la dependencia.';
                if (!$f['elementos'] && !$f['unidades']) return 'Indica cuántos elementos o unidades participaron.';
                break;
            case 'vehiculo':
                $tabla = 'bit_vehiculos';
                $f = ['tipo' => isset(self::VEHICULO[$d['tipo'] ?? '']) ? $d['tipo'] : 'terrestre', 'marca' => $t('marca', 80), 'color' => $t('color', 50),
                      'modelo' => $t('modelo', 80), 'placas' => ($pl = $t('placas', 20)) ? mb_strtoupper($pl) : null, 'estado' => $t('estado', 100),
                      'causa' => $t('causa', 250), 'descripcion' => $t('descripcion', 2000)];
                if (!$f['marca'] && !$f['placas'] && !$f['descripcion']) return 'Indica al menos la marca, las placas o una descripción del vehículo.';
                break;
            default:
                return 'Parte no válida.';
        }
        $filaId = (int) ($d['fila_id'] ?? 0);
        $p = [];
        foreach ($f as $k => $v) $p[":$k"] = $v;                      // las columnas vienen de este código
        if ($filaId) {
            if (!$this->existe($tabla, $filaId, 'AND evento_id = :e', [':e' => $eventoId])) return 'No se encontró el registro.';
            $sets = implode(', ', array_map(fn($k) => "$k = :$k", array_keys($f)));
            $this->db->prepare("UPDATE $tabla SET $sets WHERE id = :id")->execute($p + [':id' => $filaId]);
        } else {
            $this->db->prepare("INSERT INTO $tabla (evento_id, " . implode(', ', array_keys($f)) . ') VALUES (:evento_id, :' . implode(', :', array_keys($f)) . ')')
                ->execute($p + [':evento_id' => $eventoId]);
        }
        $this->tocar($eventoId, $uid);
        return null;
    }

    public function quitarFila(string $parte, int $eventoId, int $filaId, int $uid): void
    {
        $tabla = ['lesionado' => 'bit_lesionados', 'fuerza' => 'bit_fuerza', 'vehiculo' => 'bit_vehiculos'][$parte] ?? null;
        if (!$tabla) return;
        $this->db->prepare("DELETE FROM $tabla WHERE id = :id AND evento_id = :e")->execute([':id' => $filaId, ':e' => $eventoId]);
        $this->tocar($eventoId, $uid);
    }

    // ------------------------------------------------------------------
    //  Parte VI: fotos
    // ------------------------------------------------------------------

    public function fotos(int $eventoId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM bit_fotos WHERE evento_id = :e ORDER BY id');
        $stmt->execute([':e' => $eventoId]);
        return $stmt->fetchAll();
    }

    public function foto(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM bit_fotos WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function agregarFoto(int $eventoId, array $a, string $descripcion, int $uid): void
    {
        $this->db->prepare('INSERT INTO bit_fotos (evento_id, archivo, nombre, mime, descripcion, subido_por) VALUES (:e, :a, :n, :m, :d, :u)')
            ->execute([':e' => $eventoId, ':a' => $a[0], ':n' => $a[1], ':m' => $a[2], ':d' => mb_substr(trim($descripcion), 0, 300) ?: null, ':u' => $uid]);
        $this->tocar($eventoId, $uid);
    }

    public function describirFoto(array $foto, string $descripcion): void
    {
        $this->db->prepare('UPDATE bit_fotos SET descripcion = :d WHERE id = :id')->execute([':d' => mb_substr(trim($descripcion), 0, 300) ?: null, ':id' => $foto['id']]);
    }

    public function quitarFoto(array $foto, int $uid): void
    {
        $this->db->prepare('DELETE FROM bit_fotos WHERE id = :id')->execute([':id' => $foto['id']]);
        @unlink(STORAGE_PATH . '/' . $foto['archivo']);
        $this->tocar((int) $foto['evento_id'], $uid);
    }

    // ------------------------------------------------------------------
    //  Tablero
    // ------------------------------------------------------------------

    public function resumen(array $f): array
    {
        $p = [];
        $w = $this->where($f, $p);
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) eventos,
                    COALESCE(SUM((SELECT COUNT(*) FROM bit_lesionados x WHERE x.evento_id = e.id)), 0) lesionados,
                    COALESCE(SUM((SELECT COUNT(*) FROM bit_lesionados x JOIN bit_catalogo c ON c.id = x.condicion_id
                                  WHERE x.evento_id = e.id AND c.nombre = 'Fallecido')), 0) fallecidos,
                    AVG(CASE WHEN e.hora_salida IS NOT NULL AND e.hora_lugar IS NOT NULL
                             THEN MOD(TIME_TO_SEC(TIMEDIFF(e.hora_lugar, e.hora_salida)) / 60 + 1440, 1440) END) respuesta,
                    SUM(e.hora_salida IS NOT NULL AND e.hora_lugar IS NOT NULL) con_tiempo,
                    COUNT(DISTINCT e.localidad_id) colonias
             FROM bit_eventos e WHERE $w"
        );
        $stmt->execute($p);
        return $stmt->fetch();
    }

    /** Conteo agrupado: 'tipo' | 'clasificacion' | 'localidad' | 'impacto' | 'direccion' */
    public function agrupar(string $por, array $f, int $limite = 12): array
    {
        $col = ['tipo' => 't.nombre', 'clasificacion' => 'c.nombre', 'localidad' => "COALESCE(l.nombre, 'Sin colonia')",
                'impacto' => 'e.nivel_impacto', 'direccion' => 'd.siglas'][$por];
        $p = [];
        $stmt = $this->db->prepare(
            "SELECT $col AS etiqueta, COUNT(*) n FROM bit_eventos e JOIN bit_tipos t ON t.id = e.tipo_id
             JOIN bit_clasificaciones c ON c.id = e.clasificacion_id JOIN direcciones d ON d.id = e.direccion_id
             LEFT JOIN localidades l ON l.id = e.localidad_id
             WHERE " . $this->where($f, $p) . " GROUP BY etiqueta ORDER BY n DESC, etiqueta LIMIT $limite"
        );
        $stmt->execute($p);
        return $stmt->fetchAll();
    }

    /** Eventos por mes del rango: ['2026-01' => 12, ...] */
    public function porMes(array $f): array
    {
        $p = [];
        $stmt = $this->db->prepare("SELECT DATE_FORMAT(e.fecha, '%Y-%m') mes, COUNT(*) n FROM bit_eventos e WHERE " . $this->where($f, $p) . ' GROUP BY mes ORDER BY mes');
        $stmt->execute($p);
        return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    /** Puntos para el mapa */
    public function puntos(array $f): array
    {
        $p = [];
        $stmt = $this->db->prepare(
            'SELECT e.id, e.folio, e.nombre, e.fecha, e.latitud, e.longitud, t.nombre AS tipo FROM bit_eventos e JOIN bit_tipos t ON t.id = e.tipo_id
             WHERE e.latitud IS NOT NULL AND ' . $this->where($f, $p) . ' ORDER BY e.fecha DESC LIMIT 2000'
        );
        $stmt->execute($p);
        return $stmt->fetchAll();
    }
}
