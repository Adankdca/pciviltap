<?php
/**
 * Modelo Servicio: servicios que el ciudadano solicita a la DAE (poda de árbol, ambulancia para
 * traslado o para cubrir un evento). Folio y clave de acceso, archivos, máquina de estados,
 * calendario de ambulancias e historial.
 *
 * FLUJOS
 *  Poda:      recibido → verificacion_programada → (procede) por_agendar
 *                                               → (requiere opinión) opinion_emitida → respuesta_enviada → por_agendar
 *                                               → (no procede) no_procede
 *             por_agendar → [pago_pendiente → pago_enviado →] agendado → concluido
 *  Ambulancia (traslado / evento):
 *             recibido → (se asigna ambulancia y fecha) [pago_pendiente → pago_enviado →] agendado → concluido
 *  En cualquiera: recibido → con_observaciones (el solicitante completa y reenvía) → recibido
 */
class Servicio
{
    /** Lo que ve el solicitante */
    public const ESTATUS = [
        'recibido'                => 'Recibida: en espera de respuesta',
        'con_observaciones'       => 'Con observaciones: completa tu información',
        'verificacion_programada' => 'Verificación programada',
        'opinion_emitida'         => 'Opinión técnica emitida: sube la respuesta de Desarrollo Urbano o CFE',
        'respuesta_enviada'       => 'Respuesta enviada: en revisión',
        'por_agendar'             => 'Procede: en espera de fecha de atención',
        'pago_pendiente'          => 'Autorizado: realiza tu pago',
        'pago_enviado'            => 'Comprobante de pago enviado',
        'agendado'                => 'Servicio agendado',
        'concluido'               => 'Concluido',
        'no_procede'              => 'No procede',
        'cancelado'               => 'Cancelado',
    ];

    /** Nombre corto para el personal */
    public const CORTO = [
        'recibido' => 'Recibido', 'con_observaciones' => 'Con observaciones', 'verificacion_programada' => 'Verificación programada',
        'opinion_emitida' => 'Opinión emitida', 'respuesta_enviada' => 'Respuesta por revisar', 'por_agendar' => 'Por agendar',
        'pago_pendiente' => 'Pago pendiente', 'pago_enviado' => 'Pago por validar', 'agendado' => 'Agendado',
        'concluido' => 'Concluido', 'no_procede' => 'No procede', 'cancelado' => 'Cancelado',
    ];

    public const COLORES = [
        'recibido' => 'info', 'con_observaciones' => 'warning', 'verificacion_programada' => 'brand',
        'opinion_emitida' => 'focus', 'respuesta_enviada' => 'info', 'por_agendar' => 'primary',
        'pago_pendiente' => 'warning', 'pago_enviado' => 'info', 'agendado' => 'accent',
        'concluido' => 'success', 'no_procede' => 'danger', 'cancelado' => 'metal',
    ];

    public const FINALES = ['concluido', 'no_procede', 'cancelado'];

    /** Estatus en los que la unidad asignada queda ocupada ese día */
    public const OCUPAN_UNIDAD = ['pago_pendiente', 'pago_enviado', 'agendado', 'concluido'];

    /** Grupos de la bandeja del personal */
    public const VISTAS = [
        'atender'  => ['Por atender', ['recibido', 'verificacion_programada', 'respuesta_enviada', 'por_agendar', 'pago_enviado']],
        'espera'   => ['En espera del solicitante', ['con_observaciones', 'opinion_emitida', 'pago_pendiente']],
        'agenda'   => ['Agendados', ['agendado']],
        'cerrados' => ['Cerrados', ['concluido', 'no_procede', 'cancelado']],
        'todos'    => ['Todos', []],
    ];

    /** Qué sube el solicitante en cada estatus: tipo de archivo → estatus al que pasa */
    public const CARGAS_SOLICITANTE = [
        'con_observaciones' => ['documento', 'recibido'],
        'opinion_emitida'   => ['respuesta', 'respuesta_enviada'],
        'pago_pendiente'    => ['comprobante_pago', 'pago_enviado'],
    ];

    public const TIPOS_ARCHIVO = [
        'foto' => 'Fotografía del árbol', 'historial' => 'Historial clínico', 'alta' => 'Alta del paciente',
        'documento' => 'Documento del solicitante', 'opinion' => 'Opinión técnica', 'respuesta' => 'Respuesta de Desarrollo Urbano / CFE',
        'comprobante_pago' => 'Comprobante de pago', 'evidencia' => 'Evidencia del servicio',
    ];

    /**
     * ACCIONES DEL PERSONAL
     *   desde → estatus en que se permite · hacia → estatus resultante (null = lo decide la acción)
     *   flujos → a qué tipos aplica · comentario → 'obligatorio' | 'opcional'
     */
    public const ACCIONES = [
        'programar_verificacion' => ['etiqueta' => 'Programar verificación', 'desde' => ['recibido', 'verificacion_programada'],
                                     'hacia' => 'verificacion_programada', 'flujos' => ['poda'], 'comentario' => 'opcional'],
        'registrar_verificacion' => ['etiqueta' => 'Registrar resultado de la verificación', 'desde' => ['verificacion_programada'],
                                     'hacia' => null, 'flujos' => ['poda'], 'comentario' => 'opcional'],
        'aceptar_respuesta'      => ['etiqueta' => 'Respuesta correcta: procede', 'desde' => ['respuesta_enviada'],
                                     'hacia' => 'por_agendar', 'flujos' => ['poda'], 'comentario' => 'opcional'],
        'observar_respuesta'     => ['etiqueta' => 'Observar la respuesta', 'desde' => ['respuesta_enviada'],
                                     'hacia' => 'opinion_emitida', 'flujos' => ['poda'], 'comentario' => 'obligatorio'],
        'agendar'                => ['etiqueta' => 'Agendar servicio', 'desde' => ['por_agendar', 'recibido'],
                                     'hacia' => null, 'flujos' => ['poda', 'traslado', 'evento'], 'comentario' => 'opcional'],
        'observar'               => ['etiqueta' => 'Pedir que complete información', 'desde' => ['recibido'],
                                     'hacia' => 'con_observaciones', 'flujos' => ['poda', 'traslado', 'evento'], 'comentario' => 'obligatorio'],
        'validar_pago'           => ['etiqueta' => 'Validar pago', 'desde' => ['pago_enviado'],
                                     'hacia' => 'agendado', 'flujos' => ['poda', 'traslado', 'evento'], 'comentario' => 'opcional'],
        'observar_pago'          => ['etiqueta' => 'Observar comprobante de pago', 'desde' => ['pago_enviado'],
                                     'hacia' => 'pago_pendiente', 'flujos' => ['poda', 'traslado', 'evento'], 'comentario' => 'obligatorio'],
        'reagendar'              => ['etiqueta' => 'Cambiar fecha o unidad', 'desde' => ['pago_pendiente', 'pago_enviado', 'agendado'],
                                     'hacia' => null, 'flujos' => ['poda', 'traslado', 'evento'], 'comentario' => 'obligatorio'],
        'concluir'               => ['etiqueta' => 'Concluir: servicio realizado', 'desde' => ['agendado'],
                                     'hacia' => 'concluido', 'flujos' => ['poda', 'traslado', 'evento'], 'comentario' => 'opcional'],
        'no_procede'             => ['etiqueta' => 'No procede', 'desde' => ['recibido', 'con_observaciones', 'verificacion_programada',
                                     'opinion_emitida', 'respuesta_enviada', 'por_agendar'],
                                     'hacia' => 'no_procede', 'flujos' => ['poda', 'traslado', 'evento'], 'comentario' => 'obligatorio'],
        'cancelar'               => ['etiqueta' => 'Cancelar servicio', 'desde' => ['pago_pendiente', 'pago_enviado', 'agendado'],
                                     'hacia' => 'cancelado', 'flujos' => ['poda', 'traslado', 'evento'], 'comentario' => 'obligatorio'],
        'nota'                   => ['etiqueta' => 'Agregar nota interna', 'desde' => ['*'],
                                     'hacia' => null, 'flujos' => ['poda', 'traslado', 'evento'], 'comentario' => 'obligatorio'],
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::conectar();
    }

    // ------------------------------------------------------------------
    //  Catálogo de tipos
    // ------------------------------------------------------------------

    public function tipos(bool $soloActivos = false): array
    {
        return $this->db->query('SELECT * FROM servicio_tipos' . ($soloActivos ? ' WHERE activo = 1' : '') . ' ORDER BY orden, id')->fetchAll();
    }

    public function tipo(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM servicio_tipos WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function tipoPorClave(string $clave): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM servicio_tipos WHERE clave = :c');
        $stmt->execute([':c' => $clave]);
        return $stmt->fetch() ?: null;
    }

    /** El director ajusta nombre, textos, si lleva pago, días de respuesta y si está activo */
    public function guardarTipo(int $id, array $d): array
    {
        $errores = [];
        $nombre = trim((string) ($d['nombre'] ?? ''));
        if ($nombre === '') $errores[] = 'El nombre del servicio no puede quedar vacío.';
        $dias = (int) ($d['dias_respuesta'] ?? 0);
        if ($dias < 1 || $dias > 30) $errores[] = 'Los días de respuesta deben estar entre 1 y 30.';
        if ($errores) return $errores;
        $this->db->prepare(
            'UPDATE servicio_tipos SET nombre = :n, descripcion = :d, requisitos = :r, requiere_pago = :p,
                    dias_respuesta = :dias, activo = :a WHERE id = :id'
        )->execute([':n' => mb_substr($nombre, 0, 150), ':d' => trim((string) ($d['descripcion'] ?? '')) ?: null,
                    ':r' => trim(str_replace("\r", '', (string) ($d['requisitos'] ?? ''))) ?: null,
                    ':p' => !empty($d['requiere_pago']) ? 1 : 0, ':dias' => $dias, ':a' => !empty($d['activo']) ? 1 : 0, ':id' => $id]);
        return [];
    }

    // ------------------------------------------------------------------
    //  Registro (folio + clave)
    // ------------------------------------------------------------------

    /**
     * Registra la solicitud con sus archivos ya guardados en storage.
     * $archivos = [[tipo, rutaRelativa, nombreOriginal, mime, tamaño], ...]
     * Devuelve ['id', 'folio', 'clave']; la clave solo se conoce aquí (en la BD queda su hash).
     */
    public function registrar(array $d, array $tipo, array $archivos): array
    {
        $this->db->beginTransaction();
        try {
            $folio = $this->siguienteFolio($tipo);
            $clave = self::generarClave();
            $cols = ['sol_nombre', 'sol_telefono', 'sol_correo', 'domicilio', 'colonia', 'referencias', 'descripcion', 'hay_cables',
                     'sobre_techo', 'evento_nombre', 'afluencia', 'fecha_servicio', 'hora_inicio', 'hora_fin', 'paciente_nombre',
                     'paciente_edad', 'paciente_condicion', 'contacto_nombre', 'contacto_telefono', 'origen', 'destino'];
            $p = [':folio' => $folio, ':clave' => password_hash($clave, PASSWORD_DEFAULT), ':tipo' => $tipo['id']];
            foreach ($cols as $c) $p[":$c"] = $d[$c] ?? null;
            $this->db->prepare(
                'INSERT INTO servicios (folio, clave_acceso, servicio_tipo_id, estatus, ' . implode(', ', $cols) . ')
                 VALUES (:folio, :clave, :tipo, \'recibido\', :' . implode(', :', $cols) . ')'
            )->execute($p);
            $id = (int) $this->db->lastInsertId();
            $this->insertarArchivos($id, $archivos, null);
            $this->agregarSeguimiento($id, null, null, 'recibido', 'Solicitud registrada con el folio ' . $folio . '.');
            $this->db->commit();
            return ['id' => $id, 'folio' => $folio, 'clave' => $clave];
        } catch (Throwable $ex) {
            $this->db->rollBack();
            throw $ex;
        }
    }

    /** Consecutivo propio de la DAE por año: DAE-POD-2026-00001, DAE-TRA-2026-00002, ... */
    private function siguienteFolio(array $tipo): string
    {
        $anio = (int) date('Y');
        $this->db->prepare(
            'INSERT INTO servicio_folios (anio, ultimo) VALUES (:a, LAST_INSERT_ID(1))
             ON DUPLICATE KEY UPDATE ultimo = LAST_INSERT_ID(ultimo + 1)'
        )->execute([':a' => $anio]);
        $n = (int) $this->db->query('SELECT LAST_INSERT_ID()')->fetchColumn();
        return sprintf('DAE-%s-%d-%05d', $tipo['clave'], $anio, $n);
    }

    /** Clave de 8 caracteres sin letras/números que se confundan (0/O, 1/I/L) */
    private static function generarClave(): string
    {
        $alfabeto = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
        $clave = '';
        for ($i = 0; $i < 8; $i++) $clave .= $alfabeto[random_int(0, strlen($alfabeto) - 1)];
        return $clave;
    }

    /** Fecha límite de respuesta: N días hábiles (lunes a viernes) después del registro */
    public static function fechaLimite(string $creado, int $dias): string
    {
        $f = new DateTime(substr($creado, 0, 10));
        while ($dias > 0) {
            $f->modify('+1 day');
            if ((int) $f->format('N') < 6) $dias--;
        }
        return $f->format('Y-m-d');
    }

    // ------------------------------------------------------------------
    //  Consulta
    // ------------------------------------------------------------------

    private const SELECT = 'SELECT s.*, t.clave AS tipo_clave, t.nombre AS tipo_nombre, t.flujo, t.requiere_pago, t.dias_respuesta,
                                   un.numero_economico AS unidad_economico, un.descripcion AS unidad_descripcion
                            FROM servicios s
                            JOIN servicio_tipos t ON t.id = s.servicio_tipo_id
                            LEFT JOIN unidades un ON un.id = s.unidad_id';

    public function porFolio(string $folio): ?array
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE s.folio = :f');
        $stmt->execute([':f' => $folio]);
        return $stmt->fetch() ?: null;
    }

    public function porId(int $id): ?array
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE s.id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function verificarAcceso(string $folio, string $clave): ?array
    {
        $s = $this->porFolio($folio);
        return $s && password_verify($clave, $s['clave_acceso']) ? $s : null;
    }

    /** Bandeja del personal */
    public function listar(string $vista, int $tipoId = 0, string $texto = ''): array
    {
        $where = ['1 = 1'];
        $p = [];
        $estatus = self::VISTAS[$vista][1] ?? [];
        if ($estatus) {
            $in = [];
            foreach ($estatus as $i => $e) { $in[] = ":e$i"; $p[":e$i"] = $e; }
            $where[] = 's.estatus IN (' . implode(',', $in) . ')';
        }
        if ($tipoId) { $where[] = 's.servicio_tipo_id = :t'; $p[':t'] = $tipoId; }
        if ($texto !== '') {
            $where[] = '(s.folio LIKE :x1 OR s.sol_nombre LIKE :x2 OR s.domicilio LIKE :x3 OR s.evento_nombre LIKE :x4 OR s.paciente_nombre LIKE :x5)';
            foreach (['x1', 'x2', 'x3', 'x4', 'x5'] as $k) $p[":$k"] = "%$texto%";
        }
        $orden = $vista === 'agenda' ? 's.agenda_fecha, s.id' : 's.creado_en DESC, s.id DESC';
        $stmt = $this->db->prepare(self::SELECT . ' WHERE ' . implode(' AND ', $where) . " ORDER BY $orden LIMIT 300");
        $stmt->execute($p);
        return $stmt->fetchAll();
    }

    /** Cuántos hay en cada vista de la bandeja */
    public function conteos(): array
    {
        $porEstatus = $this->db->query('SELECT estatus, COUNT(*) n FROM servicios GROUP BY estatus')->fetchAll(PDO::FETCH_KEY_PAIR);
        $res = [];
        foreach (self::VISTAS as $k => [, $estatus]) {
            $res[$k] = $estatus ? array_sum(array_intersect_key($porEstatus, array_flip($estatus))) : array_sum($porEstatus);
        }
        return $res;
    }

    /** Servicios agendados de hoy en adelante (lista lateral de la bandeja) */
    public function proximos(int $limite = 12): array
    {
        $stmt = $this->db->prepare(self::SELECT . " WHERE s.estatus IN ('agendado', 'pago_pendiente', 'pago_enviado')
                                     AND s.agenda_fecha >= CURDATE() ORDER BY s.agenda_fecha LIMIT $limite");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // ------------------------------------------------------------------
    //  Archivos
    // ------------------------------------------------------------------

    public function archivos(int $servicioId): array
    {
        $stmt = $this->db->prepare(
            'SELECT a.*, u.nombre AS usuario FROM servicio_archivos a LEFT JOIN usuarios u ON u.id = a.subido_por
             WHERE a.servicio_id = :id ORDER BY a.id'
        );
        $stmt->execute([':id' => $servicioId]);
        return $stmt->fetchAll();
    }

    public function archivo(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM servicio_archivos WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    private function insertarArchivos(int $servicioId, array $archivos, ?int $uid): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO servicio_archivos (servicio_id, tipo, archivo, nombre, mime, tamano, subido_por)
             VALUES (:s, :t, :a, :n, :m, :z, :u)'
        );
        foreach ($archivos as [$tipo, $rel, $nombre, $mime, $tamano]) {
            $stmt->execute([':s' => $servicioId, ':t' => $tipo, ':a' => $rel, ':n' => $nombre, ':m' => $mime, ':z' => $tamano, ':u' => $uid]);
        }
    }

    /** El personal adjunta un documento (opinión técnica corregida, oficio...) que el solicitante puede descargar */
    public function adjuntarPersonal(array $s, string $tipo, array $archivo, int $uid): void
    {
        $this->db->beginTransaction();
        try {
            $this->insertarArchivos((int) $s['id'], [$archivo], $uid);
            $this->agregarSeguimiento((int) $s['id'], $uid, $s['estatus'], $s['estatus'],
                'Se adjuntó: ' . self::TIPOS_ARCHIVO[$tipo] . ' (' . $archivo[2] . ').');
            $this->db->commit();
        } catch (Throwable $ex) {
            $this->db->rollBack();
            throw $ex;
        }
    }

    /**
     * El solicitante sube archivos en su estatus (observaciones, respuesta de DU/CFE, comprobante de pago)
     * y el servicio avanza. Devuelve false si en este estatus no le toca subir nada.
     */
    public function cargaSolicitante(array $s, array $archivos, string $comentario): bool
    {
        $carga = self::CARGAS_SOLICITANTE[$s['estatus']] ?? null;
        if (!$carga) return false;
        $this->db->beginTransaction();
        try {
            $this->insertarArchivos((int) $s['id'], $archivos, null);
            $this->db->prepare('UPDATE servicios SET estatus = :e WHERE id = :id')->execute([':e' => $carga[1], ':id' => $s['id']]);
            $txt = count($archivos) . ' archivo(s) enviado(s): ' . self::TIPOS_ARCHIVO[$carga[0]] . '.';
            $this->agregarSeguimiento((int) $s['id'], null, $s['estatus'], $carga[1], $comentario !== '' ? $txt . "\n" . $comentario : $txt);
            $this->db->commit();
            return true;
        } catch (Throwable $ex) {
            $this->db->rollBack();
            throw $ex;
        }
    }

    // ------------------------------------------------------------------
    //  Calendario de ambulancias (disponibilidad por unidad y por día)
    // ------------------------------------------------------------------

    /** Ambulancias que se pueden asignar */
    public function totalAmbulancias(): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM unidades WHERE es_ambulancia = 1 AND (estado IS NULL OR estado = 'activa')")->fetchColumn();
    }

    /** Por día del rango: cuántas ambulancias ya están ocupadas → ['2026-12-14' => 2, ...] */
    public function ocupacionAmbulancias(string $desde, string $hasta): array
    {
        $in = "'" . implode("','", self::OCUPAN_UNIDAD) . "'";
        $stmt = $this->db->prepare(
            "SELECT DATE(s.agenda_fecha) dia, COUNT(DISTINCT s.unidad_id) n
             FROM servicios s JOIN unidades u ON u.id = s.unidad_id
             WHERE u.es_ambulancia = 1 AND (u.estado IS NULL OR u.estado = 'activa')
               AND s.estatus IN ($in) AND s.agenda_fecha >= :d AND s.agenda_fecha < :h + INTERVAL 1 DAY
             GROUP BY DATE(s.agenda_fecha)"
        );
        $stmt->execute([':d' => $desde, ':h' => $hasta]);
        return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    /** ¿Hay al menos una ambulancia libre ese día? */
    public function diaDisponible(string $fecha): bool
    {
        $ocupadas = (int) ($this->ocupacionAmbulancias($fecha, $fecha)[$fecha] ?? 0);
        return $ocupadas < $this->totalAmbulancias();
    }

    /** Servicio que ya ocupa la unidad ese día (sin contar el servicio $excepto), o null */
    public function unidadOcupada(int $unidadId, string $fecha, int $excepto = 0): ?array
    {
        $in = "'" . implode("','", self::OCUPAN_UNIDAD) . "'";
        $stmt = $this->db->prepare(
            "SELECT folio, agenda_fecha FROM servicios WHERE unidad_id = :u AND id <> :x AND estatus IN ($in)
               AND agenda_fecha >= :f AND agenda_fecha < :f2 + INTERVAL 1 DAY LIMIT 1"
        );
        $stmt->execute([':u' => $unidadId, ':x' => $excepto, ':f' => $fecha, ':f2' => $fecha]);
        return $stmt->fetch() ?: null;
    }

    /** Unidades ocupadas en una fecha → [unidad_id => folio] (para marcar el selector del personal) */
    public function unidadesOcupadasEl(string $fecha, int $excepto = 0): array
    {
        $in = "'" . implode("','", self::OCUPAN_UNIDAD) . "'";
        $stmt = $this->db->prepare(
            "SELECT unidad_id, folio FROM servicios WHERE unidad_id IS NOT NULL AND id <> :x AND estatus IN ($in)
               AND agenda_fecha >= :f AND agenda_fecha < :f2 + INTERVAL 1 DAY"
        );
        $stmt->execute([':x' => $excepto, ':f' => $fecha, ':f2' => $fecha]);
        return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    // ------------------------------------------------------------------
    //  Acciones del personal
    // ------------------------------------------------------------------

    public static function accionesDisponibles(array $s): array
    {
        $disp = [];
        foreach (self::ACCIONES as $clave => $a) {
            if (!in_array($s['flujo'], $a['flujos'], true)) continue;
            if ($a['desde'] !== ['*'] && !in_array($s['estatus'], $a['desde'], true)) continue;
            // Agendar: la poda solo cuando ya procede; la ambulancia directo desde "recibido"
            if ($clave === 'agendar' && $s['estatus'] !== ($s['flujo'] === 'poda' ? 'por_agendar' : 'recibido')) continue;
            if ($clave === 'programar_verificacion' && $s['estatus'] === 'verificacion_programada') {
                $a['etiqueta'] = 'Reprogramar verificación';
            }
            $disp[$clave] = $a;
        }
        return $disp;
    }

    /**
     * Ejecuta una acción. Devuelve [] si todo bien o la lista de errores.
     * $d: datos del formulario · $archivos: [[tipo, rel, nombre, mime, tamaño], ...] ya guardados en storage
     */
    public function ejecutarAccion(array $s, string $accion, array $usuario, array $d, array $archivos = []): array
    {
        $disp = self::accionesDisponibles($s);
        if (!isset($disp[$accion])) return ['Esta acción no está permitida en el estatus actual.'];
        $a = $disp[$accion];
        $comentario = trim((string) ($d['comentario'] ?? ''));
        $errores = [];
        $nuevo = $a['hacia'];
        $campos = [];
        $uid = (int) $usuario['id'];

        switch ($accion) {
            case 'programar_verificacion':
                $cuando = DateTime::createFromFormat('Y-m-d H:i', trim($d['fecha'] ?? '') . ' ' . trim($d['hora'] ?? ''));
                if (!$cuando) $errores[] = 'Indica la fecha y la hora de la verificación.';
                elseif ($cuando < new DateTime('today')) $errores[] = 'La fecha de la verificación no puede ser anterior a hoy.';
                if ($s['estatus'] === 'verificacion_programada' && $comentario === '') $errores[] = 'Escribe el motivo del cambio de fecha.';
                if ($cuando) {
                    $campos['verificacion_fecha'] = $cuando->format('Y-m-d H:i:00');
                    $aviso = 'Verificación ' . ($s['estatus'] === 'verificacion_programada' ? 'reprogramada' : 'programada')
                           . ' para el ' . $cuando->format('d/m/Y') . ' a las ' . $cuando->format('H:i') . ' h.';
                    $comentario = $comentario === '' ? $aviso : $aviso . "\n" . $comentario;
                }
                break;

            case 'registrar_verificacion':
                $r = $d['resultado'] ?? '';
                if ($r === 'procede') {
                    $nuevo = 'por_agendar';
                    if ($comentario === '') $comentario = 'Se realizó la verificación: procede. En breve se te asignará fecha de atención.';
                } elseif ($r === 'requiere_opinion') {
                    $nuevo = 'opinion_emitida';
                    if (!array_filter($archivos, fn($x) => $x[0] === 'opinion')) $errores[] = 'Sube el PDF firmado de la opinión técnica.';
                    if ($comentario === '') {
                        $comentario = 'Se emitió la opinión técnica. Descárgala y acude a Desarrollo Urbano por el permiso de tala si es árbol maderable, '
                                    . 'y a CFE si hay cables de media tensión. Después sube aquí la respuesta que te den.';
                    }
                } elseif ($r === 'no_procede') {
                    $nuevo = 'no_procede';
                    if ($comentario === '') $errores[] = 'Explica al solicitante por qué no procede.';
                } else {
                    $errores[] = 'Indica el resultado de la verificación.';
                }
                break;

            case 'aceptar_respuesta':
                if ($comentario === '') $comentario = 'Se revisó la respuesta: procede. En breve se te asignará fecha de atención.';
                break;

            case 'agendar':
            case 'reagendar':
                $cuando = DateTime::createFromFormat('Y-m-d H:i', trim($d['fecha'] ?? '') . ' ' . trim($d['hora'] ?? ''));
                if (!$cuando) $errores[] = 'Indica la fecha y la hora del servicio.';
                elseif ($cuando < new DateTime('today')) $errores[] = 'La fecha del servicio no puede ser anterior a hoy.';
                $unidad = (int) ($d['unidad_id'] ?? 0);
                $esAmbulancia = $s['flujo'] !== 'poda';
                $validas = array_column($esAmbulancia ? (new Unidad())->ambulanciasDisponibles() : (new Unidad())->operativas(), 'id');
                if ($esAmbulancia && !$unidad) $errores[] = 'Asigna la ambulancia que dará el servicio.';
                if ($unidad && !in_array($unidad, array_map('intval', $validas), true)) $errores[] = 'La unidad elegida no está disponible (revisa su estado en Unidades).';
                if ($unidad && $cuando && ($otro = $this->unidadOcupada($unidad, $cuando->format('Y-m-d'), (int) $s['id']))) {
                    $errores[] = 'Esa unidad ya está asignada ese día al folio ' . $otro['folio'] . '. Elige otra unidad u otra fecha.';
                }
                if ($cuando) $campos['agenda_fecha'] = $cuando->format('Y-m-d H:i:00');
                $campos['unidad_id'] = $unidad ?: null;
                if ($accion === 'agendar') {
                    if ((int) $s['requiere_pago'] === 1) {
                        $monto = str_replace([',', '$', ' '], '', (string) ($d['pago_monto'] ?? ''));
                        if (!is_numeric($monto) || (float) $monto <= 0) $errores[] = 'Indica el monto a pagar.';
                        if (trim($d['pago_concepto'] ?? '') === '') $errores[] = 'Indica el concepto del pago.';
                        $limite = trim($d['pago_limite'] ?? '');
                        if ($limite !== '' && !DateTime::createFromFormat('Y-m-d', $limite)) $errores[] = 'La fecha límite de pago no es válida.';
                        $campos += ['pago_monto' => round((float) $monto, 2), 'pago_concepto' => mb_substr(trim($d['pago_concepto'] ?? ''), 0, 250),
                                    'pago_referencia' => mb_substr(trim($d['pago_referencia'] ?? ''), 0, 60) ?: null, 'pago_limite' => $limite ?: null];
                        $nuevo = 'pago_pendiente';
                    } else {
                        $nuevo = 'agendado';
                    }
                } else {
                    $nuevo = $s['estatus'];
                }
                if ($cuando) {
                    $aviso = ($accion === 'agendar' ? 'Servicio agendado' : 'Cambio de fecha o unidad') . ' para el '
                           . $cuando->format('d/m/Y') . ' a las ' . $cuando->format('H:i') . ' h.'
                           . ($nuevo === 'pago_pendiente' ? ' Para confirmarlo realiza tu pago y sube el comprobante.' : '');
                    $comentario = $comentario === '' ? $aviso : $aviso . "\n" . $comentario;
                }
                break;

            case 'validar_pago':
                $campos['pago_validado_por'] = $uid;
                $campos['pago_validado_en'] = date('Y-m-d H:i:s');
                if ($comentario === '') $comentario = 'Pago validado. Tu servicio queda confirmado.';
                break;

            case 'concluir':
                $campos['concluido_por'] = $uid;
                $campos['concluido_en'] = date('Y-m-d H:i:s');
                if ($comentario === '') $comentario = 'Servicio realizado.';
                break;
        }
        if ($comentario === '') $comentario = $a['etiqueta'] . '.';
        if ($errores) return $errores;

        $this->db->beginTransaction();
        try {
            if ($nuevo !== null || $campos) {
                $sets = [];
                $p = [':id' => $s['id']];
                if ($nuevo !== null) { $sets[] = 'estatus = :estatus'; $p[':estatus'] = $nuevo; }
                foreach ($campos as $col => $v) { $sets[] = "$col = :$col"; $p[":$col"] = $v; }   // $col viene de este código
                $this->db->prepare('UPDATE servicios SET ' . implode(', ', $sets) . ' WHERE id = :id')->execute($p);
            }
            $this->insertarArchivos((int) $s['id'], $archivos, $uid);
            $this->agregarSeguimiento((int) $s['id'], $uid, $s['estatus'], $nuevo ?? $s['estatus'], $comentario, $accion === 'nota' ? 0 : 1);
            $this->db->commit();
        } catch (Throwable $ex) {
            $this->db->rollBack();
            throw $ex;
        }
        return [];
    }

    /** Avisa por correo al solicitante (si dejó correo) que su solicitud cambió */
    public static function notificar(array $s, string $mensaje): void
    {
        if (empty($s['sol_correo'])) return;
        Correo::enviar($s['sol_correo'], 'Tu solicitud ' . $s['folio'] . ': ' . (self::CORTO[$s['estatus']] ?? $s['estatus']),
            '<p>Hola ' . e($s['sol_nombre']) . ':</p>'
            . '<p>Tu solicitud <b>' . e($s['folio']) . '</b> (' . e($s['tipo_nombre']) . ') está en: <b>' . e(self::ESTATUS[$s['estatus']] ?? $s['estatus']) . '</b>.</p>'
            . '<p style="white-space:pre-line">' . e($mensaje) . '</p>'
            . '<p>Consulta el detalle con tu folio y tu clave de acceso en ' . e(BASE_URL) . 'index.php?r=tramite/consulta</p>');
    }

    // ------------------------------------------------------------------
    //  Historial
    // ------------------------------------------------------------------

    public function seguimiento(int $servicioId, bool $soloPublico = false): array
    {
        $stmt = $this->db->prepare(
            'SELECT s.*, u.nombre AS usuario FROM servicio_seguimiento s LEFT JOIN usuarios u ON u.id = s.usuario_id
             WHERE s.servicio_id = :id' . ($soloPublico ? ' AND s.visible_solicitante = 1' : '') . '
             ORDER BY s.creado_en DESC, s.id DESC'
        );
        $stmt->execute([':id' => $servicioId]);
        return $stmt->fetchAll();
    }

    /** Último comentario visible con el que el servicio llegó a su estatus actual (observaciones, motivo de no procede...) */
    public function ultimoAviso(array $s): ?string
    {
        $stmt = $this->db->prepare(
            'SELECT comentario FROM servicio_seguimiento WHERE servicio_id = :id AND estatus_nuevo = :e AND visible_solicitante = 1
             AND usuario_id IS NOT NULL ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute([':id' => $s['id'], ':e' => $s['estatus']]);
        return $stmt->fetchColumn() ?: null;
    }

    private function agregarSeguimiento(int $id, ?int $uid, ?string $anterior, ?string $nuevo, string $comentario, int $visible = 1): void
    {
        $this->db->prepare(
            'INSERT INTO servicio_seguimiento (servicio_id, usuario_id, estatus_anterior, estatus_nuevo, comentario, visible_solicitante)
             VALUES (:s, :u, :a, :n, :c, :v)'
        )->execute([':s' => $id, ':u' => $uid, ':a' => $anterior, ':n' => $nuevo, ':c' => $comentario, ':v' => $visible]);
    }
}
