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

    /** Estatus de los equipos de radio VHF (el dictamen de la última inspección va aparte) */
    public const ESTATUS_VHF = [
        'operativo'        => ['Operativo', 'success'],
        'en_mantenimiento' => ['En mantenimiento', 'warning'],
        'en_bodega'        => ['En bodega', 'metal'],
        'baja_definitiva'  => ['Baja definitiva', 'dark'],
    ];
    /** Etiquetas de todos los estatus (para historial, pastillas y PDF) */
    public const ETIQUETAS = self::ESTATUS + self::ESTATUS_VHF;

    public const TIPOS_VHF = ['radio_base' => 'Radio base', 'radio_movil' => 'Radio móvil', 'portatil' => 'Portátil'];
    /** Dictamen de la última inspección: [etiqueta, color] (verde excelente, amarillo bueno, rojo malo) */
    public const DICTAMENES = ['excelente' => ['Excelente', 'success'], 'bueno' => ['Bueno', 'warning'], 'malo' => ['Malo', 'danger']];
    public const COMPONENTES = ['carcasa' => 'Carcasa', 'antena' => 'Antena', 'bateria' => 'Batería'];
    /** Tipos de servicio: la inspección de rutina solo existe en VHF */
    public const TIPOS_SERVICIO = ['rutina' => 'Inspección de rutina', 'preventivo' => 'Preventivo', 'correctivo' => 'Correctivo'];
    public const MODOS_VHF = ['inspeccion' => 'Inspección realizada', 'mantenimiento' => 'Mantenimiento realizado', 'programar' => 'Programar mantenimiento'];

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
        [$txt, $color] = self::ETIQUETAS[$e] ?? [$e ?: '—', 'metal'];
        return '<span class="pc-dat-est pc-dat-est--' . $color . '">' . e($txt) . '</span>';
    }

    /** Pastilla del dictamen (sin inspección = gris) */
    public static function dictamen(?string $d): string
    {
        [$txt, $color] = self::DICTAMENES[$d] ?? ['Sin inspección', 'metal'];
        return '<span class="pc-dat-est pc-dat-est--' . $color . '">' . e($txt) . '</span>';
    }

    /** Estatus válidos de una sección */
    public static function estatusDe(string $seccion): array
    {
        return $seccion === 'vhf' ? self::ESTATUS_VHF : self::ESTATUS;
    }

    /** Las 4 fotografías obligatorias de un servicio de radio, según el tipo de equipo */
    public static function fotosPara(string $tipo): array
    {
        return $tipo === 'portatil'
            ? ['frontal' => 'Frontal', 'lateral' => 'Lateral', 'trasero' => 'Trasero', 'interior' => 'Interior']
            : ['frontal' => 'Frontal', 'lateral' => 'Lateral', 'trasera' => 'Trasera', 'antena' => 'Antena'];
    }

    /** Etiqueta del equipo para títulos: "estación" o el tipo de radio */
    public static function nombreTipo(array $eq): string
    {
        return $eq['seccion'] === 'vhf' ? (self::TIPOS_VHF[$eq['tipo']] ?? 'Equipo VHF') : 'Estación';
    }

    // ------------------------------------------------------------------ consultas

    /** Lista de una sección con su ubicación actual y su último servicio. Filtros: estatus, texto */
    public function listar(string $seccion, string $estatus = '', string $texto = '', string $tipo = '', string $dictamen = ''): array
    {
        $where = ['e.seccion = :s'];
        $p = [':s' => $seccion];
        if (isset(self::TIPOS_VHF[$tipo])) {
            $where[] = 'e.tipo = :tipo';
            $p[':tipo'] = $tipo;
        }
        if (isset(self::DICTAMENES[$dictamen])) {
            $where[] = 'e.dictamen = :dic';
            $p[':dic'] = $dictamen;
        } elseif ($dictamen === 'sin') {
            $where[] = 'e.dictamen IS NULL';
        }
        if (isset(self::estatusDe($seccion)[$estatus])) {
            $where[] = 'e.estatus = :e';
            $p[':e'] = $estatus;
        }
        if ($texto !== '') {
            $where[] = '(e.no_inventario LIKE :t1 OR e.modelo LIKE :t2 OR e.marca LIKE :t3 OR e.mac_address LIKE :t4
                         OR e.numero_serie LIKE :t5 OR s.nombre LIKE :t6 OR e.frecuencias LIKE :t7 OR r.resguardante LIKE :t8)';
            foreach (['t1', 't2', 't3', 't4', 't5', 't6', 't7', 't8'] as $k) $p[":$k"] = "%$texto%";
        }
        $stmt = $this->db->prepare(
            'SELECT e.*, r.tipo_asignacion, r.resguardante, s.nombre AS sitio, s.zona, u.numero_economico,
                    (SELECT MAX(m.fecha_realizada) FROM dat_mantenimientos m WHERE m.equipo_id = e.id AND m.estado = \'realizado\') AS ultimo_mtto,
                    (SELECT m.proxima_fecha FROM dat_mantenimientos m WHERE m.equipo_id = e.id AND m.estado = \'realizado\'
                      ORDER BY m.fecha_realizada DESC, m.id DESC LIMIT 1) AS proximo_mtto,
                    (SELECT MIN(m.fecha_programada) FROM dat_mantenimientos m WHERE m.equipo_id = e.id AND m.estado = \'programado\') AS programado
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

    /** Equipos VHF (sin bajas) por dictamen: ['excelente' => 3, ..., 'sin' => 1] */
    public function conteoDictamen(string $seccion): array
    {
        $stmt = $this->db->prepare("SELECT COALESCE(dictamen, 'sin'), COUNT(*) FROM dat_equipos WHERE seccion = ? AND estatus <> 'baja_definitiva' GROUP BY COALESCE(dictamen, 'sin')");
        $stmt->execute([$seccion]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_KEY_PAIR));
    }

    /**
     * Pendientes de mantenimiento (VHF): equipos con dictamen malo y servicios programados,
     * marcados si ya vencieron o vencen dentro de DIAS_AVISO. Cada renglón trae 'motivo' (malo | programado).
     */
    public function pendientes(string $seccion): array
    {
        $base = 'SELECT e.id, e.no_inventario, e.tipo, e.marca, e.modelo, e.dictamen, s.nombre AS sitio, r.resguardante
                 FROM dat_equipos e
                 LEFT JOIN dat_resguardos r ON r.equipo_id = e.id AND r.fecha_retiro IS NULL
                 LEFT JOIN dat_sitios s ON s.id = r.sitio_id';
        $malos = $this->db->prepare($base . " WHERE e.seccion = ? AND e.estatus <> 'baja_definitiva' AND e.dictamen = 'malo' ORDER BY e.no_inventario");
        $malos->execute([$seccion]);
        $prog = $this->db->prepare(
            'SELECT m.id AS mtto_id, m.tipo AS mtto_tipo, m.fecha_programada, m.descripcion, m.tecnico, x.*
             FROM dat_mantenimientos m
             JOIN (' . $base . ') x ON x.id = m.equipo_id
             JOIN dat_equipos e2 ON e2.id = m.equipo_id
             WHERE e2.seccion = ? AND e2.estatus <> \'baja_definitiva\' AND m.estado = \'programado\'
             ORDER BY m.fecha_programada, x.no_inventario'
        );
        $prog->execute([$seccion]);
        $limite = date('Y-m-d', strtotime('+' . self::DIAS_AVISO . ' days'));
        $lista = [];
        foreach ($malos->fetchAll() as $r) $lista[] = $r + ['motivo' => 'malo'];
        foreach ($prog->fetchAll() as $r) $lista[] = $r + ['motivo' => 'programado', 'proximo' => $r['fecha_programada'] <= $limite];
        return $lista;
    }

    /** Últimos servicios realizados de la sección (cronología) */
    public function realizados(string $seccion, int $limite = 15): array
    {
        $stmt = $this->db->prepare(
            'SELECT m.*, e.no_inventario, e.tipo AS equipo_tipo, e.modelo,
                    (SELECT COUNT(*) FROM dat_mant_fotos f WHERE f.mantenimiento_id = m.id) AS fotos
             FROM dat_mantenimientos m JOIN dat_equipos e ON e.id = m.equipo_id
             WHERE e.seccion = ? AND m.estado = \'realizado\'
             ORDER BY m.fecha_realizada DESC, m.id DESC LIMIT ' . max(1, $limite)
        );
        $stmt->execute([$seccion]);
        return $stmt->fetchAll();
    }

    /** Equipos con coordenadas (de su sitio vigente) para el mapa, con lo que muestra la tarjeta emergente */
    public function mapa(string $seccion): array
    {
        $stmt = $this->db->prepare(
            "SELECT e.id, e.no_inventario, e.tipo, e.marca, e.modelo, e.estatus, e.dictamen,
                    r.tipo_asignacion, r.resguardante, s.nombre AS sitio, s.zona, s.latitud, s.longitud,
                    u.numero_economico,
                    (SELECT MAX(m.fecha_realizada) FROM dat_mantenimientos m WHERE m.equipo_id = e.id AND m.estado = 'realizado') AS ultima
             FROM dat_equipos e
             JOIN dat_resguardos r ON r.equipo_id = e.id AND r.fecha_retiro IS NULL
             JOIN dat_sitios s ON s.id = r.sitio_id
             LEFT JOIN unidades u ON u.id = r.unidad_id
             WHERE e.seccion = ? AND e.estatus <> 'baja_definitiva' AND s.latitud IS NOT NULL AND s.longitud IS NOT NULL
             ORDER BY e.no_inventario"
        );
        $stmt->execute([$seccion]);
        return $stmt->fetchAll();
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
        $c = $this->db->prepare('SELECT * FROM dat_mant_componentes WHERE mantenimiento_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')');
        $c->execute($ids);
        $comp = [];
        foreach ($c->fetchAll() as $x) $comp[(int) $x['mantenimiento_id']][$x['componente']] = $x['calificacion'];
        $h = $this->db->prepare('SELECT c.*, u.nombre AS usuario FROM dat_mant_cambios c LEFT JOIN usuarios u ON u.id = c.usuario_id
                                 WHERE c.mantenimiento_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY c.creado_en, c.id');
        $h->execute($ids);
        $cambios = [];
        foreach ($h->fetchAll() as $x) $cambios[(int) $x['mantenimiento_id']][] = $x;
        foreach ($lista as &$m) {
            $m['fotos'] = $fotos[(int) $m['id']] ?? [];
            $m['componentes'] = $comp[(int) $m['id']] ?? [];
            $m['cambios'] = $cambios[(int) $m['id']] ?? [];
        }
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
                $det[] = ($m['estatus_anterior'] ? (self::ETIQUETAS[$m['estatus_anterior']][0] ?? $m['estatus_anterior']) . ' → ' : '')
                       . (self::ETIQUETAS[$m['estatus_nuevo']][0] ?? $m['estatus_nuevo']);
            }
            if ($m['motivo']) $det[] = $m['motivo'];
            $items[] = ['fecha' => $m['fecha'], 'orden' => 1, 'tipo' => $m['tipo'], 'titulo' => self::MOVIMIENTOS[$m['tipo']] ?? $m['tipo'],
                        'detalle' => implode(' · ', $det), 'quien' => (string) $m['usuario'], 'mov_id' => $m['documento'] ? (int) $m['id'] : null];
        }
        foreach ($this->mantenimientos((int) $eq['id']) as $m) {
            if ($m['estado'] !== 'realizado') continue;
            $items[] = ['fecha' => $m['fecha_realizada'], 'orden' => 2, 'tipo' => 'mantenimiento',
                        'titulo' => $m['tipo'] === 'rutina' ? 'Inspección de rutina' : 'Servicio ' . mb_strtolower(self::TIPOS_SERVICIO[$m['tipo']] ?? $m['tipo']),
                        'detalle' => ($m['dictamen'] ? 'Dictamen: ' . self::DICTAMENES[$m['dictamen']][0] . ' · ' : '')
                                     . mb_strimwidth($m['descripcion'], 0, 160, '…') . ($m['refacciones'] ? ' · Repuestos: ' . $m['refacciones'] : ''),
                        'quien' => (string) ($m['tecnico'] ?: $m['usuario'])];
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
            'tipo'              => $seccion === 'vhf' ? (string) ($d['tipo'] ?? '') : 'estacion',
            'frecuencias'       => $seccion === 'vhf' ? ($t('frecuencias', 250) ?: null) : null,
            'fecha_adquisicion' => $t('fecha_adquisicion', 10) ?: null,
            'observaciones'     => $t('observaciones', 2000) ?: null,
        ];
        $err = [];
        if ($v['no_inventario'] === '') $err[] = 'Captura el número de inventario.';
        if ($seccion === 'vhf' && !isset(self::TIPOS_VHF[$v['tipo']])) $err[] = 'Elige el tipo de equipo (radio base, móvil o portátil).';
        $mac = $seccion === 'vhf' ? '' : strtoupper(str_replace(['-', '.', ' '], ':', $t('mac_address', 20)));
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
            if (!isset(self::estatusDe($seccion)[$v['estatus']]) || $v['estatus'] === 'baja_definitiva') $err[] = 'Elige el estatus inicial.';
            $v['fecha_alta'] = $t('fecha_alta', 10) ?: date('Y-m-d');
            $fa = DateTime::createFromFormat('!Y-m-d', $v['fecha_alta']);
            if (!$fa || $fa->format('Y-m-d') !== $v['fecha_alta'] || $v['fecha_alta'] > date('Y-m-d')) $err[] = 'La fecha de alta no es válida.';
            elseif ($v['fecha_adquisicion'] && $v['fecha_alta'] < $v['fecha_adquisicion']) $err[] = 'La fecha de alta no puede ser anterior a la adquisición.';
        }
        $v['seccion'] = $seccion;
        return [$v, $err];
    }

    /** Alta (con su movimiento "alta inicial") o edición de la ficha. El estatus no se edita aquí. */
    public function guardarEquipo(array $v, ?int $id, int $usuarioId): int
    {
        $campos = ['no_inventario', 'tipo', 'marca', 'modelo', 'numero_serie', 'mac_address', 'frecuencias', 'fecha_adquisicion', 'observaciones'];
        if ($id) {
            $set = implode(', ', array_map(fn($c) => "$c = :$c", $campos));
            $p = [':id' => $id];
            foreach ($campos as $c) $p[":$c"] = $v[$c];
            $this->db->prepare("UPDATE dat_equipos SET $set WHERE id = :id")->execute($p);
            return $id;
        }
        $this->db->beginTransaction();
        try {
            $p = [':seccion' => $v['seccion'], ':estatus' => $v['estatus'], ':u' => $usuarioId];
            foreach ($campos as $c) $p[":$c"] = $v[$c];
            $this->db->prepare(
                'INSERT INTO dat_equipos (seccion, estatus, creado_por, ' . implode(', ', $campos) . ')
                 VALUES (:seccion, :estatus, :u, :' . implode(', :', $campos) . ')'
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
        } else {
            // Unidad móvil o portador: el sitio es opcional (base de operación, para ubicarlo en el mapa)
            if ($v['tipo_asignacion'] === 'unidad_movil') {
                if (!$v['unidad_id']) $err[] = 'Elige la unidad.';
            } else {
                $v['unidad_id'] = null;
            }
            if (($d['sitio_id'] ?? '') === 'nuevo') {
                $s = $this->validarSitio($d);
                if (is_string($s)) $err[] = $s;
                else $v['nuevo_sitio'] = $s;
            } elseif ($v['sitio_id'] && !$this->sitioExiste($v['sitio_id'])) {
                $v['sitio_id'] = null;
            }
        }
        if ($v['tipo_asignacion'] !== 'bodega' && !$v['resguardante']) $err[] = 'Captura el nombre del resguardante.';
        if ($v['estatus'] !== '' && (!isset(self::estatusDe($eq['seccion'])[$v['estatus']]) || $v['estatus'] === 'baja_definitiva')) $err[] = 'El estatus elegido no es válido.';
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
        if ($v['unidad_id']) {
            $s = $this->db->prepare('SELECT numero_economico FROM unidades WHERE id = ?');
            $s->execute([$v['unidad_id']]);
            $txt .= ': unidad ' . $s->fetchColumn();
        }
        if ($v['sitio_id']) {
            $s = $this->db->prepare('SELECT nombre FROM dat_sitios WHERE id = ?');
            $s->execute([$v['sitio_id']]);
            $txt .= ($v['unidad_id'] || $v['tipo_asignacion'] === 'portador' ? ' · base ' : ': ') . $s->fetchColumn();
        }
        return $txt . ($v['resguardante'] ? ' · resguarda ' . $v['resguardante'] : '');
    }

    // ------------------------------------------------------------------ mantenimiento

    /** Un servicio programado del equipo (para registrarlo como realizado o cancelarlo) */
    public function programado(int $id, int $equipoId): ?array
    {
        $s = $this->db->prepare("SELECT * FROM dat_mantenimientos WHERE id = ? AND equipo_id = ? AND estado = 'programado'");
        $s->execute([$id, $equipoId]);
        return $s->fetch() ?: null;
    }

    /**
     * Valida el formulario de servicio. Devuelve [datos, errores].
     * PCIVILTAP: siempre un servicio realizado (preventivo o correctivo).
     * VHF (formulario dinámico, campo "modo"):
     *   - inspeccion:    inspección de rutina realizada → componentes, dictamen resultante y 4 fotos
     *   - mantenimiento: preventivo / correctivo realizado → lo mismo, más la descripción del trabajo
     *   - programar:     deja un preventivo / correctivo pendiente con su fecha programada
     * "mtto_id" registra como realizado un servicio que estaba programado.
     */
    public function validarMantenimiento(array $eq, array $d): array
    {
        $t = fn($k, $max) => mb_substr(trim((string) ($d[$k] ?? '')), 0, $max);
        $vhf = $eq['seccion'] === 'vhf';
        $modo = $vhf ? (string) ($d['modo'] ?? '') : 'mantenimiento';
        $v = [
            'modo'             => $modo,
            'mtto_id'          => (int) ($d['mtto_id'] ?? 0) ?: null,
            'tipo'             => $modo === 'inspeccion' ? 'rutina' : (string) ($d['tipo'] ?? ''),
            'fecha_realizada'  => $t('fecha_realizada', 10),
            'fecha_programada' => $t('fecha_programada', 10),
            'descripcion'      => $t('descripcion', 3000),
            'refacciones'      => $t('refacciones', 500) ?: null,
            'tecnico'          => $t('tecnico', 150) ?: null,
            'proxima_fecha'    => $t('proxima_fecha', 10) ?: null,
            'observaciones'    => $t('observaciones', 500) ?: null,
            'estatus'          => (string) ($d['estatus'] ?? ''),
            'dictamen'         => null,
            'componentes'      => [],
        ];
        $err = [];
        $fecha = function (string $f) { $x = DateTime::createFromFormat('!Y-m-d', $f); return $x && $x->format('Y-m-d') === $f; };
        if ($eq['estatus'] === 'baja_definitiva') $err[] = 'El equipo está dado de baja: no se le pueden registrar servicios.';
        if ($vhf && !isset(self::MODOS_VHF[$modo])) {
            $err[] = 'Elige qué vas a registrar: inspección, mantenimiento o programar.';
            return [$v, $err];
        }
        if ($v['mtto_id'] && ($modo === 'programar' || !$this->programado($v['mtto_id'], (int) $eq['id']))) {
            $err[] = 'El servicio programado ya no está pendiente.';
            $v['mtto_id'] = null;
        }
        if ($modo !== 'inspeccion' && !in_array($v['tipo'], ['preventivo', 'correctivo'], true)) $err[] = 'Elige el tipo de mantenimiento.';

        if ($modo === 'programar') {
            if (!$fecha($v['fecha_programada'])) $err[] = 'Captura la fecha programada.';
            elseif ($v['fecha_programada'] < date('Y-m-d')) $err[] = 'La fecha programada no puede ser pasada.';
            if ($v['descripcion'] === '') $err[] = 'Describe el trabajo a realizar.';
            $v['estatus'] = '';
            return [$v, $err];
        }

        if ($modo === 'inspeccion' && $v['descripcion'] === '') $v['descripcion'] = 'Inspección de rutina';
        if ($v['descripcion'] === '') $err[] = 'Describe la falla o el trabajo realizado.';
        if (!$v['tecnico']) $err[] = $vhf ? 'Captura el técnico inspector.' : 'Captura el técnico responsable.';
        if (!$fecha($v['fecha_realizada'])) $err[] = 'Captura la fecha del servicio.';
        elseif ($v['fecha_realizada'] > date('Y-m-d')) $err[] = 'La fecha del servicio no puede ser futura.';
        if ($vhf) {
            foreach (self::COMPONENTES as $k => $txt) {
                $cal = (string) ($d['comp_' . $k] ?? '');
                if (!isset(self::DICTAMENES[$cal])) $err[] = "Califica el componente: $txt.";
                else $v['componentes'][$k] = $cal;
            }
            $v['dictamen'] = isset(self::DICTAMENES[$d['dictamen'] ?? '']) ? $d['dictamen'] : null;
            if (!$v['dictamen']) $err[] = 'Elige el dictamen resultante.';
        }
        if ($v['proxima_fecha'] !== null) {
            if (!$fecha($v['proxima_fecha'])) $err[] = 'La próxima fecha sugerida no es válida.';
            elseif ($fecha($v['fecha_realizada']) && $v['proxima_fecha'] <= $v['fecha_realizada']) $err[] = 'La próxima fecha sugerida debe ser posterior al servicio.';
        }
        if ($v['estatus'] !== '') {
            if (!isset(self::estatusDe($eq['seccion'])[$v['estatus']]) || $v['estatus'] === 'baja_definitiva') $err[] = 'El estatus elegido no es válido.';
            elseif (!$err) $err = array_merge($err, $this->validarFecha($eq, $v['fecha_realizada'], 'del servicio'));
        }
        return [$v, $err];
    }

    /**
     * Guarda el servicio: programado, realizado nuevo o realizado de uno programado (mtto_id).
     * En VHF el dictamen resultante pasa a ser el dictamen actual del equipo. Si se eligió, cambia el estatus.
     * Devuelve el id del servicio.
     */
    public function guardarMantenimiento(array $eq, array $v, int $usuarioId): int
    {
        $this->db->beginTransaction();
        try {
            if ($v['modo'] === 'programar') {
                $this->db->prepare(
                    "INSERT INTO dat_mantenimientos (equipo_id, estado, tipo, fecha_programada, descripcion, tecnico, observaciones, usuario_id)
                     VALUES (?, 'programado', ?, ?, ?, ?, ?, ?)"
                )->execute([(int) $eq['id'], $v['tipo'], $v['fecha_programada'], $v['descripcion'], $v['tecnico'], $v['observaciones'], $usuarioId]);
                $id = (int) $this->db->lastInsertId();
                $this->db->commit();
                return $id;
            }
            $vals = [$v['tipo'], $v['fecha_realizada'], $v['descripcion'], $v['refacciones'], $v['tecnico'], $v['dictamen'],
                     $v['proxima_fecha'], $v['observaciones'], $usuarioId];
            if ($v['mtto_id']) {
                $this->db->prepare(
                    "UPDATE dat_mantenimientos SET estado = 'realizado', tipo = ?, fecha_realizada = ?, descripcion = ?, refacciones = ?, tecnico = ?,
                            dictamen = ?, proxima_fecha = ?, observaciones = ?, usuario_id = ? WHERE id = ?"
                )->execute(array_merge($vals, [$v['mtto_id']]));
                $id = $v['mtto_id'];
            } else {
                $this->db->prepare(
                    "INSERT INTO dat_mantenimientos (equipo_id, estado, tipo, fecha_realizada, descripcion, refacciones, tecnico, dictamen, proxima_fecha, observaciones, usuario_id)
                     VALUES (?, 'realizado', ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                )->execute(array_merge([(int) $eq['id']], $vals));
                $id = (int) $this->db->lastInsertId();
            }
            foreach ($v['componentes'] as $k => $cal) {
                $this->db->prepare('INSERT INTO dat_mant_componentes (mantenimiento_id, componente, calificacion) VALUES (?, ?, ?)')->execute([$id, $k, $cal]);
            }
            if ($v['dictamen']) {
                $this->db->prepare('UPDATE dat_equipos SET dictamen = ? WHERE id = ?')->execute([$v['dictamen'], (int) $eq['id']]);
            }
            if ($v['estatus'] !== '' && $v['estatus'] !== $eq['estatus']) {
                $this->db->prepare('UPDATE dat_equipos SET estatus = ? WHERE id = ?')->execute([$v['estatus'], (int) $eq['id']]);
                $this->registrarMovimiento((int) $eq['id'], 'cambio_estatus', $v['fecha_realizada'], $eq['estatus'], $v['estatus'],
                                           'Después de: ' . mb_strtolower(self::TIPOS_SERVICIO[$v['tipo']]), null, $usuarioId);
            }
            $this->db->commit();
            return $id;
        } catch (Throwable $ex) {
            $this->db->rollBack();
            throw $ex;
        }
    }

    /** Cancela (borra) un servicio programado que aún no se realiza */
    public function cancelarProgramado(int $id, int $equipoId): bool
    {
        $s = $this->db->prepare("DELETE FROM dat_mantenimientos WHERE id = ? AND equipo_id = ? AND estado = 'programado'");
        $s->execute([$id, $equipoId]);
        return $s->rowCount() > 0;
    }

    /** Campos de un servicio realizado que se pueden corregir (los demás quedan fijos) */
    public const CAMPOS_CORREGIBLES = [
        'tecnico'       => 'Técnico',
        'descripcion'   => 'Descripción',
        'refacciones'   => 'Refacciones',
        'proxima_fecha' => 'Próxima fecha sugerida',
        'observaciones' => 'Observaciones',
        'fotos'         => 'Fotos',
    ];

    /** Servicio realizado de un equipo, con sus fotos (null si no existe, es de otro equipo o sigue programado) */
    public function mantenimientoRealizado(int $id, int $equipoId): ?array
    {
        $st = $this->db->prepare("SELECT * FROM dat_mantenimientos WHERE id = ? AND equipo_id = ? AND estado = 'realizado'");
        $st->execute([$id, $equipoId]);
        $m = $st->fetch();
        if (!$m) return null;
        $f = $this->db->prepare('SELECT COUNT(*) FROM dat_mant_fotos WHERE mantenimiento_id = ?');
        $f->execute([$id]);
        $m['num_fotos'] = (int) $f->fetchColumn();
        return $m;
    }

    /**
     * Valida la corrección de un servicio realizado. Solo los campos no sensibles al control;
     * fecha, tipo, dictamen y componentes no se tocan.
     */
    public function validarCorreccionMtto(array $eq, array $m, array $d): array
    {
        $t = fn($k, $max) => mb_substr(trim((string) ($d[$k] ?? '')), 0, $max);
        $v = [
            'tecnico'       => $t('tecnico', 150) ?: null,
            'descripcion'   => $t('descripcion', 3000),
            'refacciones'   => $t('refacciones', 500) ?: null,
            'proxima_fecha' => $t('proxima_fecha', 10) ?: null,
            'observaciones' => $t('observaciones', 500) ?: null,
        ];
        $err = [];
        if ($v['descripcion'] === '') $err[] = 'La descripción no puede quedar vacía.';
        if (!$v['tecnico']) $err[] = $eq['seccion'] === 'vhf' ? 'Captura el técnico inspector.' : 'Captura el técnico responsable.';
        if ($v['proxima_fecha'] !== null) {
            $x = DateTime::createFromFormat('!Y-m-d', $v['proxima_fecha']);
            if (!$x || $x->format('Y-m-d') !== $v['proxima_fecha']) $err[] = 'La próxima fecha sugerida no es válida.';
            elseif ($v['proxima_fecha'] <= $m['fecha_realizada']) $err[] = 'La próxima fecha sugerida debe ser posterior al servicio (' . date('d/m/Y', strtotime($m['fecha_realizada'])) . ').';
        }
        return [$v, $err];
    }

    /**
     * Aplica la corrección y deja en dat_mant_cambios cada campo que cambió (valor anterior y nuevo).
     * $fotosNuevas = cuántas fotos se agregaron. Devuelve cuántos cambios se registraron.
     */
    public function corregirMantenimiento(array $m, array $v, int $usuarioId, int $fotosNuevas): int
    {
        $cambios = [];
        foreach ($v as $campo => $nuevo) {
            $antes = $m[$campo] === null ? null : (string) $m[$campo];
            if ($antes !== $nuevo) $cambios[] = [$campo, $antes, $nuevo];
        }
        if ($fotosNuevas > 0) $cambios[] = ['fotos', null, $fotosNuevas === 1 ? 'Se agregó 1 foto' : "Se agregaron $fotosNuevas fotos"];
        if (!$cambios) return 0;

        $this->db->beginTransaction();
        try {
            $this->db->prepare('UPDATE dat_mantenimientos SET tecnico = ?, descripcion = ?, refacciones = ?, proxima_fecha = ?, observaciones = ? WHERE id = ?')
                     ->execute([$v['tecnico'], $v['descripcion'], $v['refacciones'], $v['proxima_fecha'], $v['observaciones'], (int) $m['id']]);
            $ins = $this->db->prepare('INSERT INTO dat_mant_cambios (mantenimiento_id, usuario_id, campo, antes, despues) VALUES (?, ?, ?, ?, ?)');
            foreach ($cambios as [$campo, $antes, $nuevo]) $ins->execute([(int) $m['id'], $usuarioId, $campo, $antes, $nuevo]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
        return count($cambios);
    }

    public function agregarFoto(int $mttoId, array $archivo, ?string $posicion = null): void
    {
        $this->db->prepare('INSERT INTO dat_mant_fotos (mantenimiento_id, posicion, archivo, mime, nombre) VALUES (?, ?, ?, ?, ?)')
                 ->execute([$mttoId, $posicion, $archivo[0], $archivo[2], $archivo[1]]);
    }
}
