<?php
/**
 * Modelo Dat: inventario de equipos de la Dirección de Administración Tecnológica.
 * Una sola estructura para las secciones (PCIVILTAP, VHF, Multi-alerta):
 *   - el estatus del equipo solo cambia registrando un movimiento (así el historial siempre cuadra);
 *   - la ubicación sale del resguardo vigente (fecha_retiro NULL), que apunta a un sitio del catálogo;
 *   - cambiar el resguardo cierra el vigente y abre uno nuevo en la misma operación.
 */
class Dat
{
    public const SECCIONES = ['pciviltap' => 'PCIVILTAP', 'vhf' => 'Infraestructura VHF', 'multialerta' => 'Multi-alerta'];

    /** estatus => [etiqueta, color del badge] */
    public const ESTATUS = [
        'activa_en_red'       => ['Activa en red', 'success'],
        'activa_sin_internet' => ['Activa sin internet', 'info'],
        'instalada_caida'     => ['Instalada caída', 'danger'],
        'en_mantenimiento'    => ['En mantenimiento', 'warning'],
        'en_stock'            => ['En stock', 'metal'],
        'baja_definitiva'     => ['Baja definitiva', 'dark'],
    ];

    public const MOVIMIENTOS = [
        'alta_inicial'    => 'Alta inicial',
        'cambio_estatus'  => 'Cambio de estatus',
        'reubicacion'     => 'Reubicación / cambio de resguardo',
        'reactivacion'    => 'Reactivación',
        'baja_definitiva' => 'Baja definitiva',
    ];

    public const ZONAS = ['baja' => 'Zona baja', 'urbana' => 'Zona urbana', 'alta' => 'Zona alta'];
    public const ASIGNACIONES = ['sitio_fijo' => 'Sitio fijo', 'unidad_movil' => 'Unidad móvil', 'portador' => 'Portador personal', 'bodega' => 'Bodega'];
    public const TIPOS_MTTO = ['preventivo' => 'Preventivo', 'correctivo' => 'Correctivo'];
    public const DIAS_AVISO = 30;              // servicio sugerido dentro de estos días = "próximo"
    public const DOCUMENTOS = ['pdf' => ['application/pdf'], 'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png']];
    public const MAX_FOTOS = 10;

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::conectar();
    }

    /** Pastilla de color del estatus (mismo estilo que el nivel de impacto en Eventos) */
    public static function estatus(?string $e): string
    {
        [$txt, $color] = self::ESTATUS[$e] ?? [$e ?: '—', 'metal'];
        return '<span class="pc-dat-est pc-dat-est--' . $color . '">' . e($txt) . '</span>';
    }

    // ------------------------------------------------------------------ consultas

    /** Lista de una sección con su ubicación actual y su último servicio. Filtros: estatus, texto */
    public function listar(string $seccion, string $estatus = '', string $texto = ''): array
    {
        $where = ['e.seccion = :s'];
        $p = [':s' => $seccion];
        if (isset(self::ESTATUS[$estatus])) {
            $where[] = 'e.estatus = :e';
            $p[':e'] = $estatus;
        }
        if ($texto !== '') {
            $where[] = '(e.no_inventario LIKE :t1 OR e.modelo LIKE :t2 OR e.marca LIKE :t3 OR e.mac_address LIKE :t4
                         OR e.numero_serie LIKE :t5 OR s.nombre LIKE :t6)';
            foreach (['t1', 't2', 't3', 't4', 't5', 't6'] as $k) $p[":$k"] = "%$texto%";
        }
        $stmt = $this->db->prepare(
            'SELECT e.*, r.tipo_asignacion, r.resguardante, s.nombre AS sitio, s.zona, u.numero_economico,
                    (SELECT MAX(m.fecha_realizada) FROM dat_mantenimientos m WHERE m.equipo_id = e.id AND m.estado = \'realizado\') AS ultimo_mtto,
                    (SELECT m.proxima_fecha FROM dat_mantenimientos m WHERE m.equipo_id = e.id AND m.estado = \'realizado\'
                      ORDER BY m.fecha_realizada DESC, m.id DESC LIMIT 1) AS proximo_mtto
             FROM dat_equipos e
             LEFT JOIN dat_resguardos r ON r.equipo_id = e.id AND r.fecha_retiro IS NULL
             LEFT JOIN dat_sitios s ON s.id = r.sitio_id
             LEFT JOIN unidades u ON u.id = r.unidad_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY e.no_inventario'
        );
        $stmt->execute($p);
        return $stmt->fetchAll();
    }

    /** Equipos por estatus en una sección: ['activa_en_red' => 3, ...] */
    public function conteo(string $seccion): array
    {
        $stmt = $this->db->prepare('SELECT estatus, COUNT(*) FROM dat_equipos WHERE seccion = ? GROUP BY estatus');
        $stmt->execute([$seccion]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_KEY_PAIR));
    }

    /** Servicios sugeridos vencidos o dentro de DIAS_AVISO (solo el último servicio de cada equipo que no esté de baja) */
    public function proximos(string $seccion): array
    {
        $stmt = $this->db->prepare(
            'SELECT e.id, e.no_inventario, e.modelo, m.proxima_fecha
             FROM dat_equipos e
             JOIN dat_mantenimientos m ON m.equipo_id = e.id
             WHERE e.seccion = :s AND e.estatus <> \'baja_definitiva\' AND m.proxima_fecha IS NOT NULL
               AND m.proxima_fecha <= CURDATE() + INTERVAL ' . self::DIAS_AVISO . ' DAY
               AND m.id = (SELECT m2.id FROM dat_mantenimientos m2 WHERE m2.equipo_id = e.id AND m2.estado = \'realizado\'
                           ORDER BY m2.fecha_realizada DESC, m2.id DESC LIMIT 1)
             ORDER BY m.proxima_fecha'
        );
        $stmt->execute([':s' => $seccion]);
        return $stmt->fetchAll();
    }

    public function porId(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM dat_equipos WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function movimientos(int $equipoId): array
    {
        $stmt = $this->db->prepare(
            'SELECT m.*, u.nombre AS usuario FROM dat_movimientos m LEFT JOIN usuarios u ON u.id = m.usuario_id
             WHERE m.equipo_id = ? ORDER BY m.fecha, m.id'
        );
        $stmt->execute([$equipoId]);
        return $stmt->fetchAll();
    }

    /** Resguardos del equipo, el vigente primero */
    public function resguardos(int $equipoId): array
    {
        $stmt = $this->db->prepare(
            'SELECT r.*, s.nombre AS sitio, s.zona, s.direccion, s.latitud, s.longitud, s.altitud,
                    un.numero_economico, un.descripcion AS unidad, u.nombre AS usuario
             FROM dat_resguardos r
             LEFT JOIN dat_sitios s ON s.id = r.sitio_id
             LEFT JOIN unidades un ON un.id = r.unidad_id
             LEFT JOIN usuarios u ON u.id = r.usuario_id
             WHERE r.equipo_id = ? ORDER BY r.fecha_retiro IS NULL DESC, r.fecha_asignacion DESC, r.id DESC'
        );
        $stmt->execute([$equipoId]);
        return $stmt->fetchAll();
    }

    public function resguardo(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT r.*, e.seccion FROM dat_resguardos r JOIN dat_equipos e ON e.id = r.equipo_id WHERE r.id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** Mantenimientos del más reciente al más antiguo, cada uno con sus fotos */
    public function mantenimientos(int $equipoId): array
    {
        $stmt = $this->db->prepare(
            'SELECT m.*, u.nombre AS usuario FROM dat_mantenimientos m LEFT JOIN usuarios u ON u.id = m.usuario_id
             WHERE m.equipo_id = ? ORDER BY COALESCE(m.fecha_realizada, m.fecha_programada) DESC, m.id DESC'
        );
        $stmt->execute([$equipoId]);
        $lista = $stmt->fetchAll();
        if (!$lista) return [];
        $ids = array_column($lista, 'id');
        $f = $this->db->prepare('SELECT * FROM dat_mant_fotos WHERE mantenimiento_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY id');
        $f->execute($ids);
        $fotos = [];
        foreach ($f->fetchAll() as $foto) $fotos[(int) $foto['mantenimiento_id']][] = $foto;
        foreach ($lista as &$m) $m['fotos'] = $fotos[(int) $m['id']] ?? [];
        return $lista;
    }

    public function foto(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT f.*, m.equipo_id FROM dat_mant_fotos f JOIN dat_mantenimientos m ON m.id = f.mantenimiento_id WHERE f.id = ?'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function movimiento(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM dat_movimientos WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function sitios(): array
    {
        return $this->db->query('SELECT * FROM dat_sitios ORDER BY nombre')->fetchAll();
    }

    /** Unidades de la DAE que no están de baja (para asignar radios móviles) */
    public function unidades(): array
    {
        return $this->db->query("SELECT id, numero_economico, descripcion FROM unidades WHERE estado IS NULL OR estado <> 'baja' ORDER BY id")->fetchAll();
    }

    /**
     * Línea de tiempo del equipo, de lo más antiguo a lo más reciente:
     * compra, movimientos (alta, estatus, reubicaciones, bajas) y servicios realizados.
     * Cada elemento: ['fecha', 'tipo' (clase), 'titulo', 'detalle', 'quien']
     */
    public function historial(array $eq): array
    {
        $items = [];
        if ($eq['fecha_adquisicion']) {
            $items[] = ['fecha' => $eq['fecha_adquisicion'], 'orden' => 0, 'tipo' => 'compra', 'titulo' => 'Adquisición', 'detalle' => '', 'quien' => ''];
        }
        $resguardos = [];
        foreach ($this->resguardos((int) $eq['id']) as $r) $resguardos[$r['fecha_asignacion']][] = $r;
        foreach ($this->movimientos((int) $eq['id']) as $m) {
            $det = [];
            if ($m['estatus_anterior'] !== $m['estatus_nuevo'] && $m['estatus_nuevo']) {
                $det[] = ($m['estatus_anterior'] ? (self::ESTATUS[$m['estatus_anterior']][0] ?? $m['estatus_anterior']) . ' → ' : '')
                       . (self::ESTATUS[$m['estatus_nuevo']][0] ?? $m['estatus_nuevo']);
            }
            if ($m['motivo']) $det[] = $m['motivo'];
            $items[] = ['fecha' => $m['fecha'], 'orden' => 1, 'tipo' => $m['tipo'], 'titulo' => self::MOVIMIENTOS[$m['tipo']] ?? $m['tipo'],
                        'detalle' => implode(' · ', $det), 'quien' => (string) $m['usuario'], 'mov_id' => $m['documento'] ? (int) $m['id'] : null];
        }
        foreach ($this->mantenimientos((int) $eq['id']) as $m) {
            if ($m['estado'] !== 'realizado') continue;
            $items[] = ['fecha' => $m['fecha_realizada'], 'orden' => 2, 'tipo' => 'mantenimiento',
                        'titulo' => 'Servicio ' . mb_strtolower(self::TIPOS_MTTO[$m['tipo']] ?? $m['tipo']),
                        'detalle' => mb_strimwidth($m['descripcion'], 0, 160, '…'), 'quien' => (string) ($m['tecnico'] ?: $m['usuario'])];
        }
        usort($items, fn($a, $b) => [$a['fecha'], $a['orden']] <=> [$b['fecha'], $b['orden']]);
        return $items;
    }

    // ------------------------------------------------------------------ equipos

    /** Valida la ficha del equipo. Devuelve [datos limpios, errores] */
    public function validarEquipo(array $d, string $seccion, ?int $id = null): array
    {
        $t = fn($k, $max) => mb_substr(trim((string) ($d[$k] ?? '')), 0, $max);
        $v = [
            'no_inventario'     => mb_strtoupper($t('no_inventario', 40)),
            'marca'             => $t('marca', 80) ?: null,
            'modelo'            => $t('modelo', 80) ?: null,
            'numero_serie'      => $t('numero_serie', 80) ?: null,
            'mac_address'       => null,
            'fecha_adquisicion' => $t('fecha_adquisicion', 10) ?: null,
            'observaciones'     => $t('observaciones', 2000) ?: null,
        ];
        $err = [];
        if ($v['no_inventario'] === '') $err[] = 'Captura el número de inventario.';
        $mac = strtoupper(str_replace(['-', '.', ' '], ':', $t('mac_address', 20)));
        if ($mac !== '') {
            if (preg_match('/^[0-9A-F]{12}$/', $mac)) $mac = implode(':', str_split($mac, 2));
            if (!preg_match('/^([0-9A-F]{2}:){5}[0-9A-F]{2}$/', $mac)) $err[] = 'La MAC Address debe tener 6 pares hexadecimales, por ejemplo 00:1A:2B:3C:4D:5E.';
            else $v['mac_address'] = $mac;
        }
        if ($v['fecha_adquisicion'] !== null) {
            $f = DateTime::createFromFormat('!Y-m-d', $v['fecha_adquisicion']);
            if (!$f || $f->format('Y-m-d') !== $v['fecha_adquisicion']) $err[] = 'La fecha de adquisición no es válida.';
            elseif ($v['fecha_adquisicion'] > date('Y-m-d')) $err[] = 'La fecha de adquisición no puede ser futura.';
        }
        foreach (['no_inventario' => 'número de inventario', 'mac_address' => 'MAC Address'] as $campo => $txt) {
            if ($v[$campo] === null || $v[$campo] === '') continue;
            $s = $this->db->prepare("SELECT no_inventario FROM dat_equipos WHERE $campo = ? AND id <> ?");
            $s->execute([$v[$campo], (int) $id]);
            if ($otro = $s->fetchColumn()) $err[] = "Ya hay un equipo con ese $txt ($otro).";
        }
        if (!$id) {
            $v['estatus'] = (string) ($d['estatus'] ?? '');
            if (!isset(self::ESTATUS[$v['estatus']]) || $v['estatus'] === 'baja_definitiva') $err[] = 'Elige el estatus inicial.';
            $v['fecha_alta'] = $t('fecha_alta', 10) ?: date('Y-m-d');
            $fa = DateTime::createFromFormat('!Y-m-d', $v['fecha_alta']);
            if (!$fa || $fa->format('Y-m-d') !== $v['fecha_alta'] || $v['fecha_alta'] > date('Y-m-d')) $err[] = 'La fecha de alta no es válida.';
            elseif ($v['fecha_adquisicion'] && $v['fecha_alta'] < $v['fecha_adquisicion']) $err[] = 'La fecha de alta no puede ser anterior a la adquisición.';
        }
        $v['seccion'] = $seccion;
        return [$v, $err];
    }

    /** Alta (con su movimiento "alta inicial") o edición de la ficha. El estatus no se edita aquí. */
    public function guardarEquipo(array $v, ?int $id, int $usuarioId, string $tipo = 'estacion'): int
    {
        $campos = ['no_inventario', 'marca', 'modelo', 'numero_serie', 'mac_address', 'fecha_adquisicion', 'observaciones'];
        if ($id) {
            $set = implode(', ', array_map(fn($c) => "$c = :$c", $campos));
            $p = [':id' => $id];
            foreach ($campos as $c) $p[":$c"] = $v[$c];
            $this->db->prepare("UPDATE dat_equipos SET $set WHERE id = :id")->execute($p);
            return $id;
        }
        $this->db->beginTransaction();
        try {
            $p = [':seccion' => $v['seccion'], ':tipo' => $tipo, ':estatus' => $v['estatus'], ':u' => $usuarioId];
            foreach ($campos as $c) $p[":$c"] = $v[$c];
            $this->db->prepare(
                'INSERT INTO dat_equipos (seccion, tipo, estatus, creado_por, ' . implode(', ', $campos) . ')
                 VALUES (:seccion, :tipo, :estatus, :u, :' . implode(', :', $campos) . ')'
            )->execute($p);
            $nuevo = (int) $this->db->lastInsertId();
            $this->registrarMovimiento($nuevo, 'alta_inicial', $v['fecha_alta'], null, $v['estatus'], 'Registro en el inventario', null, $usuarioId);
            $this->db->commit();
            return $nuevo;
        } catch (Throwable $ex) {
            $this->db->rollBack();
            throw $ex;
        }
    }

    private function registrarMovimiento(int $equipoId, string $tipo, string $fecha, ?string $antes, ?string $despues, ?string $motivo, ?array $doc, int $usuarioId): void
    {
        $this->db->prepare(
            'INSERT INTO dat_movimientos (equipo_id, tipo, fecha, estatus_anterior, estatus_nuevo, motivo, documento, documento_nombre, documento_mime, usuario_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([$equipoId, $tipo, $fecha, $antes, $despues, $motivo ?: null, $doc[0] ?? null, $doc[1] ?? null, $doc[2] ?? null, $usuarioId]);
    }

    /** Valida fecha (no futura, no antes del alta) y motivo de un movimiento. Devuelve errores */
    public function validarFecha(array $eq, string $fecha, string $que = 'del movimiento'): array
    {
        $f = DateTime::createFromFormat('!Y-m-d', $fecha);
        if (!$f || $f->format('Y-m-d') !== $fecha) return ["Captura la fecha $que."];
        if ($fecha > date('Y-m-d')) return ["La fecha $que no puede ser futura."];
        $s = $this->db->prepare("SELECT MAX(fecha) FROM dat_movimientos WHERE equipo_id = ?");
        $s->execute([(int) $eq['id']]);
        $ultima = $s->fetchColumn();
        if ($ultima && $fecha < $ultima) return ["La fecha $que no puede ser anterior al último movimiento (" . date('d/m/Y', strtotime($ultima)) . ').'];
        return [];
    }

    /**
     * Cambia el estatus registrando el movimiento: baja definitiva (cierra el resguardo vigente),
     * reactivación (si estaba de baja) o cambio de estatus.
     */
    public function cambiarEstatus(array $eq, string $nuevo, string $fecha, string $motivo, ?array $doc, int $usuarioId): void
    {
        $antes = $eq['estatus'];
        $tipo = $nuevo === 'baja_definitiva' ? 'baja_definitiva' : ($antes === 'baja_definitiva' ? 'reactivacion' : 'cambio_estatus');
        $this->db->beginTransaction();
        try {
            $this->db->prepare('UPDATE dat_equipos SET estatus = ? WHERE id = ?')->execute([$nuevo, (int) $eq['id']]);
            if ($nuevo === 'baja_definitiva') {
                $this->db->prepare('UPDATE dat_resguardos SET fecha_retiro = ? WHERE equipo_id = ? AND fecha_retiro IS NULL')
                         ->execute([$fecha, (int) $eq['id']]);
            }
            $this->registrarMovimiento((int) $eq['id'], $tipo, $fecha, $antes, $nuevo, $motivo, $doc, $usuarioId);
            $this->db->commit();
        } catch (Throwable $ex) {
            $this->db->rollBack();
            throw $ex;
        }
    }

    // ------------------------------------------------------------------ resguardos

    /** Valida el formulario "Cambiar resguardo / Reubicar". Devuelve [datos, errores] */
    public function validarResguardo(array $eq, array $d): array
    {
        $t = fn($k, $max) => mb_substr(trim((string) ($d[$k] ?? '')), 0, $max);
        $v = [
            'tipo_asignacion'  => (string) ($d['tipo_asignacion'] ?? ''),
            'sitio_id'         => (int) ($d['sitio_id'] ?? 0) ?: null,
            'unidad_id'        => (int) ($d['unidad_id'] ?? 0) ?: null,
            'resguardante'     => $t('resguardante', 150) ?: null,
            'cargo'            => $t('cargo', 150) ?: null,
            'telefono'         => preg_replace('/[^0-9+ ]/', '', $t('telefono', 20)) ?: null,
            'fecha_asignacion' => $t('fecha_asignacion', 10),
            'observaciones'    => $t('observaciones', 500) ?: null,
            'motivo'           => $t('motivo', 500),
            'estatus'          => (string) ($d['estatus'] ?? ''),
            'nuevo_sitio'      => null,
        ];
        $err = [];
        if ($eq['estatus'] === 'baja_definitiva') $err[] = 'El equipo está dado de baja: reactívalo antes de asignarle un resguardo.';
        if (!isset(self::ASIGNACIONES[$v['tipo_asignacion']])) $err[] = 'Elige el tipo de asignación.';
        if ($v['tipo_asignacion'] === 'sitio_fijo' || $v['tipo_asignacion'] === 'bodega') {
            $v['unidad_id'] = null;
            if (($d['sitio_id'] ?? '') === 'nuevo') {
                $s = $this->validarSitio($d);
                if (is_string($s)) $err[] = $s;
                else $v['nuevo_sitio'] = $s;
            } elseif (!$v['sitio_id'] || !$this->sitioExiste($v['sitio_id'])) {
                $err[] = 'Elige el sitio o registra uno nuevo.';
            }
        } elseif ($v['tipo_asignacion'] === 'unidad_movil') {
            $v['sitio_id'] = null;
            if (!$v['unidad_id']) $err[] = 'Elige la unidad.';
        } else {
            $v['sitio_id'] = $v['unidad_id'] = null;
        }
        if ($v['tipo_asignacion'] !== 'bodega' && !$v['resguardante']) $err[] = 'Captura el nombre del resguardante.';
        if ($v['estatus'] !== '' && (!isset(self::ESTATUS[$v['estatus']]) || $v['estatus'] === 'baja_definitiva')) $err[] = 'El estatus elegido no es válido.';
        return [$v, array_merge($err, $this->validarFecha($eq, $v['fecha_asignacion'], 'de asignación'))];
    }

    private function sitioExiste(int $id): bool
    {
        $s = $this->db->prepare('SELECT 1 FROM dat_sitios WHERE id = ?');
        $s->execute([$id]);
        return (bool) $s->fetchColumn();
    }

    /** Sitio capturado (nuevo, o corrección del sitio $excluir): arreglo listo para guardar o mensaje de error */
    private function validarSitio(array $d, int $excluir = 0)
    {
        $nombre = mb_substr(trim((string) ($d['sitio_nombre'] ?? '')), 0, 150);
        if ($nombre === '') return $excluir ? 'Captura el nombre del sitio.' : 'Captura el nombre del sitio nuevo.';
        $s = $this->db->prepare('SELECT 1 FROM dat_sitios WHERE nombre = ? AND id <> ?');
        $s->execute([$nombre, $excluir]);
        if ($s->fetchColumn()) return $excluir ? 'Ya existe otro sitio con ese nombre.' : 'Ya existe un sitio con ese nombre: elígelo de la lista.';
        $num = function ($k, $min, $max) use ($d) {
            $x = trim((string) ($d[$k] ?? ''));
            if ($x === '') return null;
            return is_numeric($x) && (float) $x >= $min && (float) $x <= $max ? (float) $x : false;
        };
        $lat = $num('latitud', -90, 90);
        $lng = $num('longitud', -180, 180);
        $alt = $num('altitud', -500, 9000);
        if ($lat === false || $lng === false) return 'Las coordenadas deben ser números decimales (latitud entre -90 y 90, longitud entre -180 y 180).';
        if (($lat === null) !== ($lng === null)) return 'Captura la latitud y la longitud juntas.';
        if ($alt === false) return 'La altitud debe ser un número en metros.';
        $zona = (string) ($d['zona'] ?? '');
        return ['nombre' => $nombre, 'zona' => isset(self::ZONAS[$zona]) ? $zona : null,
                'direccion' => mb_substr(trim((string) ($d['sitio_direccion'] ?? '')), 0, 250) ?: null,
                'latitud' => $lat, 'longitud' => $lng, 'altitud' => $alt];
    }

    /** Cierra el resguardo vigente y abre el nuevo; registra la reubicación (y el cambio de estatus, si lo hubo) */
    public function cambiarResguardo(array $eq, array $v, ?array $foto, ?array $doc, int $usuarioId): void
    {
        $this->db->beginTransaction();
        try {
            if ($v['nuevo_sitio']) {
                $s = $v['nuevo_sitio'];
                $this->db->prepare('INSERT INTO dat_sitios (nombre, zona, direccion, latitud, longitud, altitud) VALUES (?, ?, ?, ?, ?, ?)')
                         ->execute([$s['nombre'], $s['zona'], $s['direccion'], $s['latitud'], $s['longitud'], $s['altitud']]);
                $v['sitio_id'] = (int) $this->db->lastInsertId();
            }
            $this->db->prepare('UPDATE dat_resguardos SET fecha_retiro = ? WHERE equipo_id = ? AND fecha_retiro IS NULL')
                     ->execute([$v['fecha_asignacion'], (int) $eq['id']]);
            $this->db->prepare(
                'INSERT INTO dat_resguardos (equipo_id, tipo_asignacion, sitio_id, unidad_id, resguardante, cargo, telefono, fecha_asignacion,
                                            observaciones, foto, foto_mime, documento, documento_nombre, documento_mime, usuario_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([(int) $eq['id'], $v['tipo_asignacion'], $v['sitio_id'], $v['unidad_id'], $v['resguardante'], $v['cargo'], $v['telefono'],
                        $v['fecha_asignacion'], $v['observaciones'], $foto[0] ?? null, $foto[2] ?? null, $doc[0] ?? null, $doc[1] ?? null, $doc[2] ?? null, $usuarioId]);
            $nuevo = $v['estatus'] !== '' ? $v['estatus'] : $eq['estatus'];
            if ($nuevo !== $eq['estatus']) $this->db->prepare('UPDATE dat_equipos SET estatus = ? WHERE id = ?')->execute([$nuevo, (int) $eq['id']]);
            $lugar = $this->describirAsignacion($v);
            $this->registrarMovimiento((int) $eq['id'], 'reubicacion', $v['fecha_asignacion'], $eq['estatus'], $nuevo,
                                       trim($lugar . ($v['motivo'] !== '' ? ' · ' . $v['motivo'] : '')), null, $usuarioId);
            $this->db->commit();
        } catch (Throwable $ex) {
            $this->db->rollBack();
            throw $ex;
        }
    }

    /**
     * Corrección de los datos del resguardo vigente (sin cambiar de responsable): nombre, cargo, teléfono,
     * observaciones y, si tiene sitio, los datos del sitio (nombre, zona, dirección, coordenadas, altitud).
     * Devuelve [datos, errores]
     */
    public function validarCorreccion(array $vig, array $d): array
    {
        $t = fn($k, $max) => mb_substr(trim((string) ($d[$k] ?? '')), 0, $max);
        $v = [
            'resguardante'  => $t('resguardante', 150) ?: null,
            'cargo'         => $t('cargo', 150) ?: null,
            'telefono'      => preg_replace('/[^0-9+ ]/', '', $t('telefono', 20)) ?: null,
            'observaciones' => $t('observaciones', 500) ?: null,
            'sitio'         => null,
        ];
        $err = [];
        if ($vig['tipo_asignacion'] !== 'bodega' && !$v['resguardante']) $err[] = 'Captura el nombre del resguardante.';
        if ($vig['sitio_id']) {
            $s = $this->validarSitio($d, (int) $vig['sitio_id']);
            if (is_string($s)) $err[] = $s;
            else $v['sitio'] = $s;
        }
        return [$v, $err];
    }

    /** Guarda la corrección; $foto / $doc reemplazan a los anteriores si vienen. Devuelve las rutas reemplazadas (para borrarlas) */
    public function corregirResguardo(array $vig, array $v, ?array $foto, ?array $doc): array
    {
        $viejos = [];
        $this->db->beginTransaction();
        try {
            $this->db->prepare('UPDATE dat_resguardos SET resguardante = ?, cargo = ?, telefono = ?, observaciones = ? WHERE id = ?')
                     ->execute([$v['resguardante'], $v['cargo'], $v['telefono'], $v['observaciones'], (int) $vig['id']]);
            if ($foto) {
                $this->db->prepare('UPDATE dat_resguardos SET foto = ?, foto_mime = ? WHERE id = ?')->execute([$foto[0], $foto[2], (int) $vig['id']]);
                if ($vig['foto']) $viejos[] = $vig['foto'];
            }
            if ($doc) {
                $this->db->prepare('UPDATE dat_resguardos SET documento = ?, documento_nombre = ?, documento_mime = ? WHERE id = ?')
                         ->execute([$doc[0], $doc[1], $doc[2], (int) $vig['id']]);
                if ($vig['documento']) $viejos[] = $vig['documento'];
            }
            if ($v['sitio']) {
                $s = $v['sitio'];
                $this->db->prepare('UPDATE dat_sitios SET nombre = ?, zona = ?, direccion = ?, latitud = ?, longitud = ?, altitud = ? WHERE id = ?')
                         ->execute([$s['nombre'], $s['zona'], $s['direccion'], $s['latitud'], $s['longitud'], $s['altitud'], (int) $vig['sitio_id']]);
            }
            $this->db->commit();
        } catch (Throwable $ex) {
            $this->db->rollBack();
            throw $ex;
        }
        return $viejos;
    }

    /** Cuántos equipos (además de este) tienen hoy resguardo vigente en el sitio */
    public function otrosEnSitio(int $sitioId, int $equipoId): int
    {
        $s = $this->db->prepare('SELECT COUNT(*) FROM dat_resguardos WHERE sitio_id = ? AND fecha_retiro IS NULL AND equipo_id <> ?');
        $s->execute([$sitioId, $equipoId]);
        return (int) $s->fetchColumn();
    }

    private function describirAsignacion(array $v): string
    {
        $txt = self::ASIGNACIONES[$v['tipo_asignacion']];
        if ($v['sitio_id']) {
            $s = $this->db->prepare('SELECT nombre FROM dat_sitios WHERE id = ?');
            $s->execute([$v['sitio_id']]);
            $txt .= ': ' . $s->fetchColumn();
        } elseif ($v['unidad_id']) {
            $s = $this->db->prepare('SELECT numero_economico FROM unidades WHERE id = ?');
            $s->execute([$v['unidad_id']]);
            $txt .= ': unidad ' . $s->fetchColumn();
        }
        return $txt . ($v['resguardante'] ? ' · resguarda ' . $v['resguardante'] : '');
    }

    // ------------------------------------------------------------------ mantenimiento

    /** Valida el reporte de servicio. Devuelve [datos, errores] */
    public function validarMantenimiento(array $eq, array $d): array
    {
        $t = fn($k, $max) => mb_substr(trim((string) ($d[$k] ?? '')), 0, $max);
        $v = [
            'tipo'            => (string) ($d['tipo'] ?? ''),
            'fecha_realizada' => $t('fecha_realizada', 10),
            'descripcion'     => $t('descripcion', 3000),
            'refacciones'     => $t('refacciones', 500) ?: null,
            'tecnico'         => $t('tecnico', 150) ?: null,
            'proxima_fecha'   => $t('proxima_fecha', 10) ?: null,
            'observaciones'   => $t('observaciones', 500) ?: null,
            'estatus'         => (string) ($d['estatus'] ?? ''),
        ];
        $err = [];
        if ($eq['estatus'] === 'baja_definitiva') $err[] = 'El equipo está dado de baja: no se le pueden registrar servicios.';
        if (!isset(self::TIPOS_MTTO[$v['tipo']])) $err[] = 'Elige el tipo de mantenimiento.';
        if ($v['descripcion'] === '') $err[] = 'Describe la falla o el trabajo realizado.';
        if (!$v['tecnico']) $err[] = 'Captura el técnico responsable.';
        $f = DateTime::createFromFormat('!Y-m-d', $v['fecha_realizada']);
        if (!$f || $f->format('Y-m-d') !== $v['fecha_realizada']) $err[] = 'Captura la fecha del servicio.';
        elseif ($v['fecha_realizada'] > date('Y-m-d')) $err[] = 'La fecha del servicio no puede ser futura.';
        if ($v['proxima_fecha'] !== null) {
            $p = DateTime::createFromFormat('!Y-m-d', $v['proxima_fecha']);
            if (!$p || $p->format('Y-m-d') !== $v['proxima_fecha']) $err[] = 'La próxima fecha sugerida no es válida.';
            elseif ($v['proxima_fecha'] <= $v['fecha_realizada']) $err[] = 'La próxima fecha sugerida debe ser posterior al servicio.';
        }
        if ($v['estatus'] !== '') {
            if (!isset(self::ESTATUS[$v['estatus']]) || $v['estatus'] === 'baja_definitiva') $err[] = 'El estatus elegido no es válido.';
            elseif (!$err) $err = array_merge($err, $this->validarFecha($eq, $v['fecha_realizada'], 'del servicio'));
        }
        return [$v, $err];
    }

    /** Guarda el servicio realizado y, si se eligió, el nuevo estatus del equipo (con su movimiento). Devuelve el id */
    public function guardarMantenimiento(array $eq, array $v, int $usuarioId): int
    {
        $this->db->beginTransaction();
        try {
            $this->db->prepare(
                'INSERT INTO dat_mantenimientos (equipo_id, estado, tipo, fecha_realizada, descripcion, refacciones, tecnico, proxima_fecha, observaciones, usuario_id)
                 VALUES (?, \'realizado\', ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([(int) $eq['id'], $v['tipo'], $v['fecha_realizada'], $v['descripcion'], $v['refacciones'], $v['tecnico'],
                        $v['proxima_fecha'], $v['observaciones'], $usuarioId]);
            $id = (int) $this->db->lastInsertId();
            if ($v['estatus'] !== '' && $v['estatus'] !== $eq['estatus']) {
                $this->db->prepare('UPDATE dat_equipos SET estatus = ? WHERE id = ?')->execute([$v['estatus'], (int) $eq['id']]);
                $this->registrarMovimiento((int) $eq['id'], 'cambio_estatus', $v['fecha_realizada'], $eq['estatus'], $v['estatus'],
                                           'Después del servicio ' . mb_strtolower(self::TIPOS_MTTO[$v['tipo']]), null, $usuarioId);
            }
            $this->db->commit();
            return $id;
        } catch (Throwable $ex) {
            $this->db->rollBack();
            throw $ex;
        }
    }

    public function agregarFoto(int $mttoId, array $archivo): void
    {
        $this->db->prepare('INSERT INTO dat_mant_fotos (mantenimiento_id, archivo, mime, nombre) VALUES (?, ?, ?, ?)')
                 ->execute([$mttoId, $archivo[0], $archivo[2], $archivo[1]]);
    }
}
