<?php
/**
 * Modelo Reduccion: solicitudes a la Dirección de Reducción de Riesgos (DRR) desde el portal.
 *   capacitacion → DRR-CAP-2026-00001 · comite → DRR-COM-2026-00001
 * Folio y clave de acceso, archivos, máquina de estados, participantes y constancias, integrantes del comité,
 * catálogo de tipos de capacitación, ajustes de la dirección e historial. Los flujos están en sql/15_drr.sql.
 */
class Reduccion
{
    public const TIPOS = [
        'capacitacion' => ['clave' => 'CAP', 'nombre' => 'Capacitación', 'icono' => 'fas fa-chalkboard-teacher'],
        'comite'       => ['clave' => 'COM', 'nombre' => 'Comité de Protección Civil en la colonia', 'icono' => 'fas fa-users'],
    ];

    /** Lo que ve el solicitante */
    public const ESTATUS = [
        'recibido'             => 'Recibida: en revisión',
        'con_observaciones'    => 'Con observaciones: completa tu información',
        'pago_pendiente'       => 'Autorizada: realiza tu pago y sube el comprobante',
        'pago_enviado'         => 'Comprobante de pago enviado: en revisión',
        'por_agendar'          => 'Pago validado: en espera de fecha',
        'agendado'             => 'Capacitación agendada',
        'impartida'            => 'Capacitación impartida: constancias en preparación',
        'constancias_emitidas' => 'Constancias entregadas',
        'visita_programada'    => 'Visita programada',
        'en_validacion'        => 'Acta en validación',
        'validado'             => 'Documento validado: descárgalo',
        'concluido'            => 'Concluido',
        'no_procede'           => 'No procede',
        'cancelado'            => 'Cancelado',
    ];

    /** Nombre corto para el personal */
    public const CORTO = [
        'recibido' => 'Recibida', 'con_observaciones' => 'Con observaciones', 'pago_pendiente' => 'Pago pendiente',
        'pago_enviado' => 'Pago por validar', 'por_agendar' => 'Por agendar', 'agendado' => 'Agendada',
        'impartida' => 'Impartida', 'constancias_emitidas' => 'Constancias entregadas', 'visita_programada' => 'Visita programada',
        'en_validacion' => 'En validación', 'validado' => 'Validado', 'concluido' => 'Concluido',
        'no_procede' => 'No procede', 'cancelado' => 'Cancelado',
    ];

    public const COLOR = [
        'recibido' => 'info', 'con_observaciones' => 'warning', 'pago_pendiente' => 'warning', 'pago_enviado' => 'info',
        'por_agendar' => 'primary', 'agendado' => 'accent', 'impartida' => 'brand', 'constancias_emitidas' => 'success',
        'visita_programada' => 'accent', 'en_validacion' => 'focus', 'validado' => 'success', 'concluido' => 'success',
        'no_procede' => 'danger', 'cancelado' => 'metal',
    ];

    /** Pestañas de la bandeja del personal */
    public const VISTAS = [
        'atender'  => ['Por atender', ['recibido', 'pago_enviado', 'por_agendar', 'impartida', 'validado']],
        'curso'    => ['En curso', ['agendado', 'visita_programada', 'en_validacion', 'constancias_emitidas']],
        'espera'   => ['En espera del solicitante', ['con_observaciones', 'pago_pendiente']],
        'cerrados' => ['Cerrados', ['concluido', 'no_procede', 'cancelado']],
        'todos'    => ['Todos', []],
    ];

    /** Lo que el solicitante sube en cada estatus: [tipo de archivo, estatus al que pasa] */
    public const CARGAS_SOLICITANTE = [
        'con_observaciones' => ['documento', 'recibido'],
        'pago_pendiente'    => ['comprobante_pago', 'pago_enviado'],
    ];

    public const TIPOS_ARCHIVO = [
        'oficio' => 'Oficio de solicitud', 'ine' => 'INE', 'documento' => 'Documento del solicitante',
        'comprobante_pago' => 'Comprobante de pago', 'evidencia' => 'Evidencia', 'acta' => 'Acta del comité',
        'validacion' => 'Documento validado', 'documento_area' => 'Documento de la DRR', 'formato_pago' => 'Formato de pago',
    ];

    /** Archivos que el área sube y el solicitante también puede descargar */
    public const ARCHIVOS_PUBLICOS_AREA = ['validacion', 'documento_area', 'formato_pago'];

    /**
     * ACCIONES DEL PERSONAL
     *   desde → estatus en que se permite · hacia → estatus resultante (null = lo decide la acción)
     *   tipos → a qué solicitudes aplica · comentario → 'obligatorio' | 'opcional'
     */
    public const ACCIONES = [
        'observar'              => ['etiqueta' => 'Devolver con observaciones', 'desde' => ['recibido'], 'hacia' => 'con_observaciones',
                                    'tipos' => ['capacitacion', 'comite'], 'comentario' => 'obligatorio'],
        'autorizar'             => ['etiqueta' => 'Autorizar y enviar costo', 'desde' => ['recibido'], 'hacia' => null,
                                    'tipos' => ['capacitacion'], 'comentario' => 'opcional'],
        'validar_pago'          => ['etiqueta' => 'Validar pago', 'desde' => ['pago_enviado'], 'hacia' => 'por_agendar',
                                    'tipos' => ['capacitacion'], 'comentario' => 'opcional'],
        'observar_pago'         => ['etiqueta' => 'Observar comprobante de pago', 'desde' => ['pago_enviado'], 'hacia' => 'pago_pendiente',
                                    'tipos' => ['capacitacion'], 'comentario' => 'obligatorio'],
        'agendar'               => ['etiqueta' => 'Asignar fecha de la capacitación', 'desde' => ['por_agendar'], 'hacia' => 'agendado',
                                    'tipos' => ['capacitacion'], 'comentario' => 'opcional'],
        'reagendar'             => ['etiqueta' => 'Cambiar fecha', 'desde' => ['agendado'], 'hacia' => 'agendado',
                                    'tipos' => ['capacitacion'], 'comentario' => 'obligatorio'],
        'registrar_imparticion' => ['etiqueta' => 'Capacitación impartida: subir evidencias', 'desde' => ['agendado'], 'hacia' => 'impartida',
                                    'tipos' => ['capacitacion'], 'comentario' => 'opcional'],
        'emitir_constancias'    => ['etiqueta' => 'Entregar constancias', 'desde' => ['impartida'], 'hacia' => 'constancias_emitidas',
                                    'tipos' => ['capacitacion'], 'comentario' => 'opcional'],
        'corregir_constancias'  => ['etiqueta' => 'Corregir constancias', 'desde' => ['constancias_emitidas'], 'hacia' => 'impartida',
                                    'tipos' => ['capacitacion'], 'comentario' => 'obligatorio'],
        'programar_visita'      => ['etiqueta' => 'Documentación correcta: programar visita', 'desde' => ['recibido'], 'hacia' => 'visita_programada',
                                    'tipos' => ['comite'], 'comentario' => 'opcional'],
        'reprogramar_visita'    => ['etiqueta' => 'Reprogramar visita', 'desde' => ['visita_programada'], 'hacia' => 'visita_programada',
                                    'tipos' => ['comite'], 'comentario' => 'obligatorio'],
        'enviar_validacion'     => ['etiqueta' => 'Subir acta y enviar a validación', 'desde' => ['visita_programada'], 'hacia' => 'en_validacion',
                                    'tipos' => ['comite'], 'comentario' => 'opcional'],
        'registrar_validacion'  => ['etiqueta' => 'Subir documento validado', 'desde' => ['en_validacion'], 'hacia' => 'validado',
                                    'tipos' => ['comite'], 'comentario' => 'opcional'],
        'avisar_entrega'        => ['etiqueta' => 'Avisar entrega física', 'desde' => ['validado'], 'hacia' => 'validado',
                                    'tipos' => ['comite'], 'comentario' => 'obligatorio'],
        'concluir'              => ['etiqueta' => 'Concluir', 'desde' => ['constancias_emitidas', 'validado'], 'hacia' => 'concluido',
                                    'tipos' => ['capacitacion', 'comite'], 'comentario' => 'opcional'],
        'no_procede'            => ['etiqueta' => 'No procede', 'desde' => ['recibido', 'con_observaciones', 'visita_programada', 'en_validacion'],
                                    'hacia' => 'no_procede', 'tipos' => ['capacitacion', 'comite'], 'comentario' => 'obligatorio'],
        'cancelar'              => ['etiqueta' => 'Cancelar', 'desde' => ['pago_pendiente', 'pago_enviado', 'por_agendar', 'agendado'],
                                    'hacia' => 'cancelado', 'tipos' => ['capacitacion'], 'comentario' => 'obligatorio'],
        'nota'                  => ['etiqueta' => 'Agregar nota interna', 'desde' => ['*'], 'hacia' => null,
                                    'tipos' => ['capacitacion', 'comite'], 'comentario' => 'obligatorio'],
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::conectar();
    }

    // ------------------------------------------------------------------
    //  Catálogo de capacitaciones y ajustes de la dirección
    // ------------------------------------------------------------------

    public function tiposCapacitacion(bool $soloActivos = false): array
    {
        return $this->db->query('SELECT * FROM drr_capacitacion_tipos' . ($soloActivos ? ' WHERE activo = 1' : '') . ' ORDER BY orden, id')->fetchAll();
    }

    public function tipoCapacitacion(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM drr_capacitacion_tipos WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /** Alta o edición de un tipo de capacitación. Devuelve los errores */
    public function guardarTipoCapacitacion(array $d): array
    {
        $e = [];
        $nombre = mb_substr(trim(preg_replace('/\s+/u', ' ', (string) ($d['nombre'] ?? ''))), 0, 150);
        $precio = str_replace([',', '$', ' '], '', (string) ($d['precio_persona'] ?? '0'));
        $max = trim((string) ($d['max_personas'] ?? ''));
        if ($nombre === '') $e[] = 'Escribe el nombre de la capacitación.';
        if (!is_numeric($precio) || (float) $precio < 0) $e[] = 'El precio por persona no es válido.';
        if ($max !== '' && (!ctype_digit($max) || (int) $max < 1)) $e[] = 'El máximo de personas debe ser un número mayor a cero, o dejarse vacío.';
        if ($e) return $e;
        $p = [':n' => $nombre, ':t' => trim(str_replace("\r", '', (string) ($d['temas'] ?? ''))) ?: null,
              ':p' => round((float) $precio, 2), ':m' => $max === '' ? null : (int) $max,
              ':x' => trim(str_replace("\r", '', (string) ($d['texto_constancia'] ?? ''))) ?: null,
              ':o' => (int) ($d['orden'] ?? 0), ':a' => !empty($d['activo']) ? 1 : 0];
        $id = (int) ($d['id'] ?? 0);
        try {
            if ($id) {
                $p[':id'] = $id;
                $this->db->prepare('UPDATE drr_capacitacion_tipos SET nombre = :n, temas = :t, precio_persona = :p, max_personas = :m,
                                    texto_constancia = :x, orden = :o, activo = :a WHERE id = :id')->execute($p);
            } else {
                $this->db->prepare('INSERT INTO drr_capacitacion_tipos (nombre, temas, precio_persona, max_personas, texto_constancia, orden, activo)
                                    VALUES (:n, :t, :p, :m, :x, :o, :a)')->execute($p);
            }
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') return ['Ya existe una capacitación con ese nombre.'];
            throw $ex;
        }
        return [];
    }

    /** Valores por omisión de los ajustes (si alguien borra uno en la BD) */
    private const AJUSTES = [
        'requisitos_capacitacion' => '', 'reglas_capacitacion' => '', 'requisitos_comite' => '',
        'comite_max_integrantes' => '10', 'dias_respuesta' => '5', 'pago_concepto' => 'Capacitación en materia de Protección Civil',
        'secretario_nombre' => '', 'secretario_cargo' => 'Secretario de Protección Civil Municipal',
    ];

    public function ajustes(): array
    {
        return array_merge(self::AJUSTES, $this->db->query('SELECT clave, valor FROM drr_ajustes')->fetchAll(PDO::FETCH_KEY_PAIR));
    }

    public function guardarAjustes(array $d): array
    {
        $e = [];
        $max = trim((string) ($d['comite_max_integrantes'] ?? ''));
        $dias = trim((string) ($d['dias_respuesta'] ?? ''));
        if (!ctype_digit($max) || (int) $max < 1 || (int) $max > 50) $e[] = 'El máximo de integrantes del comité debe estar entre 1 y 50.';
        if (!ctype_digit($dias) || (int) $dias < 1 || (int) $dias > 30) $e[] = 'Los días de respuesta deben estar entre 1 y 30.';
        if (trim((string) ($d['secretario_nombre'] ?? '')) === '') $e[] = 'Escribe el nombre del Secretario que firma las constancias.';
        if ($e) return $e;
        $stmt = $this->db->prepare('INSERT INTO drr_ajustes (clave, valor) VALUES (:c, :v) ON DUPLICATE KEY UPDATE valor = VALUES(valor)');
        foreach (array_keys(self::AJUSTES) as $k) {
            $stmt->execute([':c' => $k, ':v' => mb_substr(trim(str_replace("\r", '', (string) ($d[$k] ?? ''))), 0, 3000)]);
        }
        return [];
    }

    /** Texto de varias líneas → lista sin líneas vacías */
    public static function lineas(?string $t): array
    {
        return array_values(array_filter(array_map('trim', explode("\n", (string) $t)), fn($l) => $l !== ''));
    }

    // ------------------------------------------------------------------
    //  Registro (folio + clave)
    // ------------------------------------------------------------------

    /**
     * Registra la solicitud con sus archivos ya guardados en storage.
     * $archivos = [[tipo, rutaRelativa, nombreOriginal, mime, tamaño, índiceDeIntegrante|null], ...]
     * $integrantes = [['nombre', 'telefono'], ...] (comité)
     * Devuelve ['id', 'folio', 'clave']; la clave solo se conoce aquí (en la BD queda su hash).
     */
    public function registrar(string $tipo, array $d, array $integrantes, array $archivos): array
    {
        $this->db->beginTransaction();
        try {
            $folio = $this->siguienteFolio($tipo);
            $clave = self::generarClave();
            $cols = ['sol_persona', 'sol_nombre', 'sol_rfc', 'domicilio', 'colonia', 'localidad', 'municipio', 'contacto_nombre',
                     'contacto_telefono', 'contacto_correo', 'descripcion', 'capacitacion_tipo_id', 'personas'];
            $p = [':folio' => $folio, ':clave' => password_hash($clave, PASSWORD_DEFAULT), ':tipo' => $tipo];
            foreach ($cols as $c) $p[":$c"] = $d[$c] ?? null;
            $this->db->prepare(
                'INSERT INTO drr_solicitudes (folio, clave_acceso, tipo, estatus, ' . implode(', ', $cols) . ')
                 VALUES (:folio, :clave, :tipo, \'recibido\', :' . implode(', :', $cols) . ')'
            )->execute($p);
            $id = (int) $this->db->lastInsertId();
            $ids = [];
            $ins = $this->db->prepare('INSERT INTO drr_integrantes (solicitud_id, nombre, telefono, orden) VALUES (:s, :n, :t, :o)');
            foreach ($integrantes as $i => $it) {
                $ins->execute([':s' => $id, ':n' => $it['nombre'], ':t' => $it['telefono'] ?: null, ':o' => $i]);
                $ids[$i] = (int) $this->db->lastInsertId();
            }
            foreach ($archivos as &$a) $a[5] = isset($a[5]) ? ($ids[$a[5]] ?? null) : null;
            unset($a);
            $this->insertarArchivos($id, $archivos, null);
            $this->agregarSeguimiento($id, null, null, 'recibido', 'Solicitud registrada con el folio ' . $folio . '.');
            $this->db->commit();
            return ['id' => $id, 'folio' => $folio, 'clave' => $clave];
        } catch (Throwable $ex) {
            $this->db->rollBack();
            throw $ex;
        }
    }

    /** Consecutivo de la DRR por tipo y año: DRR-CAP-2026-00001, DRR-COM-2026-00001 */
    private function siguienteFolio(string $tipo): string
    {
        $clave = self::TIPOS[$tipo]['clave'];
        $anio = (int) date('Y');
        $this->db->prepare(
            'INSERT INTO drr_folios (tipo, anio, ultimo) VALUES (:t, :a, LAST_INSERT_ID(1))
             ON DUPLICATE KEY UPDATE ultimo = LAST_INSERT_ID(ultimo + 1)'
        )->execute([':t' => $clave, ':a' => $anio]);
        $n = (int) $this->db->query('SELECT LAST_INSERT_ID()')->fetchColumn();
        return sprintf('DRR-%s-%d-%05d', $clave, $anio, $n);
    }

    /** Clave de 8 caracteres sin letras/números que se confundan (0/O, 1/I/L) */
    private static function generarClave(): string
    {
        $alfabeto = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
        $clave = '';
        for ($i = 0; $i < 8; $i++) $clave .= $alfabeto[random_int(0, strlen($alfabeto) - 1)];
        return $clave;
    }

    // ------------------------------------------------------------------
    //  Consulta
    // ------------------------------------------------------------------

    private const SELECT = 'SELECT s.*, t.nombre AS capacitacion_nombre, t.temas AS capacitacion_temas, t.precio_persona AS tipo_precio,
                                   t.texto_constancia AS tipo_texto,
                                   (SELECT COUNT(*) FROM drr_participantes p WHERE p.solicitud_id = s.id) AS num_participantes
                            FROM drr_solicitudes s
                            LEFT JOIN drr_capacitacion_tipos t ON t.id = s.capacitacion_tipo_id';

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

    /** Nombre del trámite para mostrar: "Capacitación · Primeros auxilios" o "Comité de Protección Civil en la colonia" */
    /** Mensaje que ve el solicitante mientras su solicitud está recibida (acuse, consulta y correo) */
    public static function avisoEnProceso(array $s): string
    {
        return 'Tu solicitud se encuentra en proceso de atención. ' . ($s['tipo'] === 'capacitacion'
            ? 'Posteriormente te proporcionaremos el costo de la capacitación.'
            : 'Posteriormente nos comunicaremos contigo para programar la visita.');
    }

    public static function titulo(array $s): string
    {
        return $s['tipo'] === 'capacitacion' ? 'Capacitación · ' . ($s['capacitacion_nombre'] ?? '') : self::TIPOS['comite']['nombre'];
    }

    /** Bandeja del personal */
    public function listar(string $vista, string $tipo = '', string $texto = ''): array
    {
        $where = ['1 = 1'];
        $p = [];
        $estatus = self::VISTAS[$vista][1] ?? [];
        if ($estatus) {
            $in = [];
            foreach ($estatus as $i => $e) { $in[] = ":e$i"; $p[":e$i"] = $e; }
            $where[] = 's.estatus IN (' . implode(',', $in) . ')';
        }
        if (isset(self::TIPOS[$tipo])) { $where[] = 's.tipo = :tipo'; $p[':tipo'] = $tipo; }
        if ($texto !== '') {
            $where[] = '(s.folio LIKE :x1 OR s.sol_nombre LIKE :x2 OR s.contacto_nombre LIKE :x3 OR s.colonia LIKE :x4)';
            foreach (['x1', 'x2', 'x3', 'x4'] as $k) $p[":$k"] = "%$texto%";
        }
        $stmt = $this->db->prepare(self::SELECT . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY s.creado_en DESC, s.id DESC LIMIT 300');
        $stmt->execute($p);
        return $stmt->fetchAll();
    }

    public function conteos(): array
    {
        $porEstatus = $this->db->query('SELECT estatus, COUNT(*) n FROM drr_solicitudes GROUP BY estatus')->fetchAll(PDO::FETCH_KEY_PAIR);
        $res = [];
        foreach (self::VISTAS as $k => [, $estatus]) {
            $res[$k] = $estatus ? array_sum(array_intersect_key($porEstatus, array_flip($estatus))) : array_sum($porEstatus);
        }
        return $res;
    }

    /** Capacitaciones agendadas y visitas programadas de hoy en adelante (lista lateral) */
    public function proximos(int $limite = 12): array
    {
        $stmt = $this->db->prepare(self::SELECT . " WHERE (s.estatus = 'agendado' AND s.agenda_inicio >= CURDATE())
                                       OR (s.estatus = 'visita_programada' AND s.visita_fecha >= CURDATE())
                                     ORDER BY COALESCE(s.agenda_inicio, s.visita_fecha) LIMIT $limite");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // ------------------------------------------------------------------
    //  Integrantes, participantes y archivos
    // ------------------------------------------------------------------

    public function integrantes(int $id): array
    {
        $stmt = $this->db->prepare('SELECT * FROM drr_integrantes WHERE solicitud_id = :id ORDER BY orden, id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetchAll();
    }

    public function participantes(int $id): array
    {
        $stmt = $this->db->prepare('SELECT * FROM drr_participantes WHERE solicitud_id = :id ORDER BY orden, id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetchAll();
    }

    /** Reemplaza la lista de personas capacitadas (solo mientras la capacitación está "impartida") */
    public function guardarParticipantes(array $s, array $nombres, int $uid): array
    {
        if ($s['estatus'] !== 'impartida') return ['La lista de participantes solo se edita mientras la capacitación está impartida y sin constancias emitidas.'];
        $limpios = [];
        foreach ($nombres as $n) {
            $n = mb_substr(trim(preg_replace('/\s+/u', ' ', (string) $n)), 0, 200);
            if ($n !== '' && !in_array(mb_strtolower($n), array_map('mb_strtolower', $limpios), true)) $limpios[] = $n;
        }
        if (count($limpios) > 500) return ['Son demasiados nombres (máximo 500).'];
        // Se conservan los renglones (y su constancia firmada) de los nombres que siguen en la lista
        $actuales = [];
        foreach ($this->participantes((int) $s['id']) as $p) $actuales[mb_strtolower($p['nombre'])] = $p;
        $borrarArchivos = [];
        $this->db->beginTransaction();
        try {
            $upd = $this->db->prepare('UPDATE drr_participantes SET nombre = :n, orden = :o WHERE id = :id');
            $ins = $this->db->prepare('INSERT INTO drr_participantes (solicitud_id, nombre, orden) VALUES (:s, :n, :o)');
            foreach ($limpios as $i => $n) {
                $k = mb_strtolower($n);
                if (isset($actuales[$k])) {
                    $upd->execute([':n' => $n, ':o' => $i, ':id' => $actuales[$k]['id']]);
                    unset($actuales[$k]);
                } else {
                    $ins->execute([':s' => $s['id'], ':n' => $n, ':o' => $i]);
                }
            }
            $del = $this->db->prepare('DELETE FROM drr_participantes WHERE id = :id');
            foreach ($actuales as $p) {
                $del->execute([':id' => $p['id']]);
                if ($p['firmada_archivo']) $borrarArchivos[] = $p['firmada_archivo'];
            }
            $this->agregarSeguimiento((int) $s['id'], $uid, $s['estatus'], $s['estatus'], 'Lista de participantes actualizada: ' . count($limpios) . ' persona(s).', 0);
            $this->db->commit();
        } catch (Throwable $ex) {
            $this->db->rollBack();
            throw $ex;
        }
        foreach ($borrarArchivos as $rel) @unlink(STORAGE_PATH . '/' . $rel);
        return [];
    }

    public function participante(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM drr_participantes WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /** ¿Se pueden subir / cambiar / quitar constancias firmadas en este estatus? */
    public static function firmadasEditables(array $s): bool
    {
        return in_array($s['estatus'], ['impartida', 'constancias_emitidas'], true);
    }

    /** Guarda (o sustituye) la constancia firmada de un participante. $archivo = [rel, nombre, mime] */
    public function guardarFirmada(array $s, array $p, array $archivo, int $uid): void
    {
        $this->db->prepare(
            'UPDATE drr_participantes SET firmada_archivo = :a, firmada_nombre = :n, firmada_mime = :m, firmada_en = NOW(), firmada_por = :u WHERE id = :id'
        )->execute([':a' => $archivo[0], ':n' => $archivo[1], ':m' => $archivo[2], ':u' => $uid, ':id' => $p['id']]);
        if ($p['firmada_archivo'] && $p['firmada_archivo'] !== $archivo[0]) @unlink(STORAGE_PATH . '/' . $p['firmada_archivo']);
        $this->agregarSeguimiento((int) $s['id'], $uid, $s['estatus'], $s['estatus'],
            ($p['firmada_archivo'] ? 'Se sustituyó' : 'Se subió') . ' la constancia firmada de ' . $p['nombre'] . '.', 0);
    }

    public function quitarFirmada(array $s, array $p, int $uid): void
    {
        $this->db->prepare(
            'UPDATE drr_participantes SET firmada_archivo = NULL, firmada_nombre = NULL, firmada_mime = NULL, firmada_en = NULL, firmada_por = NULL WHERE id = :id'
        )->execute([':id' => $p['id']]);
        if ($p['firmada_archivo']) @unlink(STORAGE_PATH . '/' . $p['firmada_archivo']);
        $this->agregarSeguimiento((int) $s['id'], $uid, $s['estatus'], $s['estatus'], 'Se quitó la constancia firmada de ' . $p['nombre'] . '.', 0);
    }

    /** Cuántos participantes ya tienen su constancia firmada */
    public function numFirmadas(int $id): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM drr_participantes WHERE solicitud_id = :id AND firmada_archivo IS NOT NULL');
        $stmt->execute([':id' => $id]);
        return (int) $stmt->fetchColumn();
    }

    /** Datos que llevan las constancias. Devuelve los errores */
    public function guardarDatosConstancia(array $s, array $d, int $uid): array
    {
        if ($s['estatus'] !== 'impartida') return ['Los datos de la constancia solo se editan mientras la capacitación está impartida.'];
        $t = fn($k, $max) => mb_substr(trim(preg_replace('/[ \t]+/u', ' ', str_replace("\r", '', (string) ($d[$k] ?? '')))), 0, $max);
        $c = ['cons_capacitacion' => $t('cons_capacitacion', 250), 'cons_texto' => $t('cons_texto', 1200),
              'cons_instructor' => $t('cons_instructor', 200), 'cons_instructor_folio' => $t('cons_instructor_folio', 60),
              'cons_fecha' => $t('cons_fecha', 10), 'cons_secretario' => $t('cons_secretario', 200),
              'cons_secretario_cargo' => $t('cons_secretario_cargo', 150)];
        $e = [];
        if ($c['cons_capacitacion'] === '') $e[] = 'Escribe el nombre de la capacitación como aparecerá en la constancia.';
        if ($c['cons_texto'] === '') $e[] = 'Escribe el texto de la constancia.';
        if ($c['cons_instructor'] === '') $e[] = 'Escribe el nombre del instructor.';
        if (!DateTime::createFromFormat('!Y-m-d', $c['cons_fecha'])) $e[] = 'Indica la fecha de emisión.';
        if ($c['cons_secretario'] === '') $e[] = 'Escribe el nombre del Secretario.';
        if ($e) return $e;
        $sets = [];
        $p = [':id' => $s['id']];
        foreach ($c as $k => $v) { $sets[] = "$k = :$k"; $p[":$k"] = $v === '' ? null : $v; }
        $this->db->prepare('UPDATE drr_solicitudes SET ' . implode(', ', $sets) . ' WHERE id = :id')->execute($p);
        $this->agregarSeguimiento((int) $s['id'], $uid, $s['estatus'], $s['estatus'], 'Datos de la constancia actualizados.', 0);
        return [];
    }

    /** Lo que se necesita para generar las constancias (con los valores sugeridos si aún no se capturan) */
    public function datosConstancia(array $s): array
    {
        $aj = $this->ajustes();
        return [
            'capacitacion' => $s['cons_capacitacion'] ?: ($s['capacitacion_nombre'] ?? ''),
            'texto' => $s['cons_texto'] ?: ($s['tipo_texto'] ?: 'Por su destacada participación en la capacitación {capacitacion}.'),
            'instructor_nombre' => (string) $s['cons_instructor'], 'instructor_folio' => (string) $s['cons_instructor_folio'],
            'fecha' => $s['cons_fecha'] ?: date('Y-m-d'),
            'secretario_nombre' => $s['cons_secretario'] ?: $aj['secretario_nombre'],
            'secretario_cargo' => $s['cons_secretario_cargo'] ?: $aj['secretario_cargo'],
        ];
    }

    /** ¿Ya están capturados los datos obligatorios de la constancia? */
    public static function constanciaCompleta(array $s): bool
    {
        return $s['cons_capacitacion'] && $s['cons_texto'] && $s['cons_instructor'] && $s['cons_fecha'] && $s['cons_secretario'];
    }

    public function archivos(int $id): array
    {
        $stmt = $this->db->prepare(
            'SELECT a.*, u.nombre AS usuario, i.nombre AS integrante FROM drr_archivos a
             LEFT JOIN usuarios u ON u.id = a.subido_por LEFT JOIN drr_integrantes i ON i.id = a.integrante_id
             WHERE a.solicitud_id = :id ORDER BY a.id'
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetchAll();
    }

    public function archivo(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM drr_archivos WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /** ¿El solicitante puede descargar este archivo? (los suyos y los documentos que el área le entrega) */
    public static function archivoPublico(array $a): bool
    {
        return $a['subido_por'] === null || in_array($a['tipo'], self::ARCHIVOS_PUBLICOS_AREA, true);
    }

    private function insertarArchivos(int $id, array $archivos, ?int $uid, ?string $descripcion = null): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO drr_archivos (solicitud_id, integrante_id, tipo, archivo, nombre, mime, tamano, descripcion, subido_por)
             VALUES (:s, :i, :t, :a, :n, :m, :z, :d, :u)'
        );
        foreach ($archivos as $a) {
            $stmt->execute([':s' => $id, ':i' => $a[5] ?? null, ':t' => $a[0], ':a' => $a[1], ':n' => $a[2], ':m' => $a[3],
                            ':z' => $a[4], ':d' => $descripcion, ':u' => $uid]);
        }
    }

    /** El personal adjunta un archivo (evidencia, acta, documento para el solicitante) sin cambiar el estatus */
    public function adjuntarPersonal(array $s, string $tipo, array $archivos, int $uid, ?string $descripcion): void
    {
        $this->db->beginTransaction();
        try {
            $this->insertarArchivos((int) $s['id'], $archivos, $uid, $descripcion);
            $publico = in_array($tipo, self::ARCHIVOS_PUBLICOS_AREA, true);
            $this->agregarSeguimiento((int) $s['id'], $uid, $s['estatus'], $s['estatus'],
                'Se adjuntó: ' . self::TIPOS_ARCHIVO[$tipo] . ' (' . count($archivos) . ' archivo(s)).', $publico ? 1 : 0);
            $this->db->commit();
        } catch (Throwable $ex) {
            $this->db->rollBack();
            throw $ex;
        }
    }

    /** El personal quita una evidencia o un documento suyo */
    public function quitarArchivo(array $s, array $a, int $uid): void
    {
        $this->db->prepare('DELETE FROM drr_archivos WHERE id = :id AND solicitud_id = :s')->execute([':id' => $a['id'], ':s' => $s['id']]);
        @unlink(STORAGE_PATH . '/' . $a['archivo']);
        $this->agregarSeguimiento((int) $s['id'], $uid, $s['estatus'], $s['estatus'], 'Se quitó el archivo ' . $a['nombre'] . '.', 0);
    }

    /** El solicitante sube lo que le toca en su estatus y la solicitud avanza */
    public function cargaSolicitante(array $s, array $archivos, string $comentario): bool
    {
        $carga = self::CARGAS_SOLICITANTE[$s['estatus']] ?? null;
        if (!$carga) return false;
        $this->db->beginTransaction();
        try {
            $this->insertarArchivos((int) $s['id'], $archivos, null);
            $this->db->prepare('UPDATE drr_solicitudes SET estatus = :e WHERE id = :id')->execute([':e' => $carga[1], ':id' => $s['id']]);
            $txt = $archivos ? count($archivos) . ' archivo(s) enviado(s): ' . self::TIPOS_ARCHIVO[$carga[0]] . '.' : 'Información enviada.';
            $this->agregarSeguimiento((int) $s['id'], null, $s['estatus'], $carga[1], $comentario !== '' ? $txt . "\n" . $comentario : $txt);
            $this->db->commit();
            return true;
        } catch (Throwable $ex) {
            $this->db->rollBack();
            throw $ex;
        }
    }

    // ------------------------------------------------------------------
    //  Acciones del personal
    // ------------------------------------------------------------------

    public static function accionesDisponibles(array $s): array
    {
        $disp = [];
        foreach (self::ACCIONES as $clave => $a) {
            if (!in_array($s['tipo'], $a['tipos'], true)) continue;
            if ($a['desde'] !== ['*'] && !in_array($s['estatus'], $a['desde'], true)) continue;
            $disp[$clave] = $a;
        }
        return $disp;
    }

    /** Monto sugerido: precio por persona del tipo × personas */
    public static function montoSugerido(array $s): float
    {
        return round((float) ($s['tipo_precio'] ?? 0) * (int) ($s['personas'] ?? 0), 2);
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
        if ($a['comentario'] === 'obligatorio' && $comentario === '') {
            $errores[] = match ($accion) {
                'observar' => 'Escribe las observaciones para el solicitante.',
                'observar_pago' => 'Explica qué está mal en el comprobante.',
                'reagendar', 'reprogramar_visita' => 'Escribe el motivo del cambio de fecha.',
                'avisar_entrega' => 'Escribe dónde y cuándo puede recoger el documento.',
                'corregir_constancias' => 'Escribe qué se va a corregir.',
                'no_procede', 'cancelar' => 'Explica el motivo al solicitante.',
                default => 'Escribe un comentario.',
            };
        }

        switch ($accion) {
            case 'autorizar':
                $precio = str_replace([',', '$', ' '], '', (string) ($d['pago_precio'] ?? ''));
                $monto = str_replace([',', '$', ' '], '', (string) ($d['pago_monto'] ?? ''));
                if (!is_numeric($precio) || (float) $precio < 0) $errores[] = 'El precio por persona no es válido.';
                if (!is_numeric($monto) || (float) $monto < 0) $errores[] = 'Indica el monto total a pagar.';
                $limite = trim((string) ($d['pago_limite'] ?? ''));
                if ($limite !== '' && !DateTime::createFromFormat('!Y-m-d', $limite)) $errores[] = 'La fecha límite de pago no es válida.';
                $concepto = mb_substr(trim((string) ($d['pago_concepto'] ?? '')), 0, 250);
                $sinCosto = is_numeric($monto) && (float) $monto == 0;
                if (!$sinCosto && $concepto === '') $errores[] = 'Indica el concepto del pago.';
                $campos = ['pago_precio' => round((float) $precio, 2), 'pago_monto' => round((float) $monto, 2),
                           'pago_concepto' => $concepto ?: null, 'pago_referencia' => mb_substr(trim((string) ($d['pago_referencia'] ?? '')), 0, 60) ?: null,
                           'pago_limite' => $limite ?: null];
                $nuevo = $sinCosto ? 'por_agendar' : 'pago_pendiente';
                $aviso = $sinCosto
                    ? 'Tu solicitud fue autorizada sin costo. En breve se te asignará la fecha de la capacitación.'
                    : 'Tu solicitud fue autorizada. Total a pagar: $' . number_format((float) $monto, 2) . ' (' . (int) $s['personas'] . ' persona(s) × $'
                      . number_format((float) $precio, 2) . '). Realiza el pago en Tesorería con los datos de la ficha'
                      . ($archivos ? ' y el formato de pago (descárgalo en tu consulta)' : '') . ' y sube aquí el comprobante.';
                $comentario = $comentario === '' ? $aviso : $aviso . "\n" . $comentario;
                break;

            case 'validar_pago':
                $campos = ['pago_validado_por' => $uid, 'pago_validado_en' => date('Y-m-d H:i:s')];
                if ($comentario === '') $comentario = 'Pago validado. En breve se te asignará la fecha de la capacitación.';
                break;

            case 'agendar':
            case 'reagendar':
                $inicio = DateTime::createFromFormat('Y-m-d H:i', trim((string) ($d['fecha'] ?? '')) . ' ' . trim((string) ($d['hora'] ?? '')));
                $fin = DateTime::createFromFormat('!Y-m-d', trim((string) ($d['fecha_fin'] ?? '')));
                $lugar = mb_substr(trim((string) ($d['lugar'] ?? '')), 0, 250);
                if (!$inicio) $errores[] = 'Indica la fecha y la hora de inicio.';
                elseif ($inicio < new DateTime('today')) $errores[] = 'La fecha de inicio no puede ser anterior a hoy.';
                if (!$fin) $errores[] = 'Indica la fecha en que termina la capacitación.';
                elseif ($inicio && $fin->format('Y-m-d') < $inicio->format('Y-m-d')) $errores[] = 'La fecha de término no puede ser anterior a la de inicio.';
                if ($lugar === '') $errores[] = 'Indica el lugar de la capacitación.';
                if ($inicio && $fin) {
                    $campos = ['agenda_inicio' => $inicio->format('Y-m-d H:i:00'), 'agenda_fin' => $fin->format('Y-m-d'), 'agenda_lugar' => $lugar];
                    $dias = $fin->format('Y-m-d') === $inicio->format('Y-m-d') ? 'el ' . $inicio->format('d/m/Y')
                          : 'del ' . $inicio->format('d/m/Y') . ' al ' . $fin->format('d/m/Y');
                    $aviso = ($accion === 'agendar' ? 'Capacitación agendada ' : 'Cambio de fecha: la capacitación será ')
                           . $dias . ', a las ' . $inicio->format('H:i') . ' h, en ' . $lugar . '.';
                    $comentario = $comentario === '' ? $aviso : $aviso . "\n" . $comentario;
                }
                break;

            case 'registrar_imparticion':
                if (!$archivos) $errores[] = 'Sube al menos una evidencia (fotografías o documentos de la capacitación).';
                if ($comentario === '') $comentario = 'La capacitación se impartió. Estamos preparando las constancias de participación.';
                break;

            case 'emitir_constancias':
                $n = (int) $s['num_participantes'];
                $digital = !empty($d['cons_digital']);
                $recoger = !empty($d['cons_avisar']) ? mb_substr(trim((string) ($d['cons_recoger'] ?? '')), 0, 2000) : '';
                if ($n < 1) $errores[] = 'Captura la lista de personas capacitadas.';
                if (!$digital && empty($d['cons_avisar'])) $errores[] = 'Elige cómo se entregan: en digital, aviso para recogerlas, o ambas.';
                if (!empty($d['cons_avisar']) && $recoger === '') $errores[] = 'Escribe dónde y cuándo pueden recoger las constancias.';
                if ($digital && $n > 0 && ($firmadas = $this->numFirmadas((int) $s['id'])) < $n) {
                    $errores[] = 'Para enviarlas en digital sube la constancia firmada de cada persona (van ' . $firmadas . ' de ' . $n . ').';
                }
                $campos = ['cons_emitidas_en' => date('Y-m-d H:i:s'), 'cons_digital' => $digital ? 1 : 0, 'cons_recoger' => $recoger ?: null];
                $partes = [];
                if ($digital) $partes[] = 'Tus ' . $n . ' constancia(s) de participación firmadas ya están disponibles: descárgalas por persona en tu consulta.';
                if ($recoger !== '') $partes[] = 'Puedes recoger las constancias físicas: ' . $recoger;
                $comentario = implode("\n", $partes) . ($comentario === '' ? '' : "\n" . $comentario);
                break;

            case 'corregir_constancias':
                $campos = ['cons_emitidas_en' => null, 'cons_digital' => 0, 'cons_recoger' => null];
                break;

            case 'programar_visita':
            case 'reprogramar_visita':
                $cuando = DateTime::createFromFormat('Y-m-d H:i', trim((string) ($d['fecha'] ?? '')) . ' ' . trim((string) ($d['hora'] ?? '')));
                if (!$cuando) $errores[] = 'Indica la fecha y la hora de la visita.';
                elseif ($cuando < new DateTime('today')) $errores[] = 'La fecha de la visita no puede ser anterior a hoy.';
                if ($cuando) {
                    $campos = ['visita_fecha' => $cuando->format('Y-m-d H:i:00')];
                    $aviso = 'Visita ' . ($accion === 'programar_visita' ? 'programada' : 'reprogramada') . ' para el '
                           . $cuando->format('d/m/Y') . ' a las ' . $cuando->format('H:i') . ' h, para conformar el comité.';
                    $comentario = $comentario === '' ? $aviso : $aviso . "\n" . $comentario;
                }
                break;

            case 'enviar_validacion':
                if (!array_filter($archivos, fn($x) => $x[0] === 'acta')) $errores[] = 'Sube el acta del comité.';
                if ($comentario === '') $comentario = 'Se levantó el acta del comité y se envió a validación.';
                break;

            case 'registrar_validacion':
                if (!array_filter($archivos, fn($x) => $x[0] === 'validacion')) $errores[] = 'Sube el documento validado.';
                if ($comentario === '') $comentario = 'El comité fue validado. Ya puedes descargar el documento.';
                break;

            case 'avisar_entrega':
                $campos = ['entrega_aviso' => mb_substr($comentario, 0, 2000)];
                break;

            case 'concluir':
                $campos = ['concluido_por' => $uid, 'concluido_en' => date('Y-m-d H:i:s')];
                if ($comentario === '') $comentario = 'Solicitud concluida.';
                break;
        }
        if ($comentario === '') $comentario = $a['etiqueta'] . '.';
        if ($errores) return $errores;

        $this->db->beginTransaction();
        try {
            $sets = [];
            $p = [':id' => $s['id']];
            if ($nuevo !== null) { $sets[] = 'estatus = :estatus'; $p[':estatus'] = $nuevo; }
            foreach ($campos as $col => $v) { $sets[] = "$col = :$col"; $p[":$col"] = $v; }   // $col viene de este código
            if ($sets) $this->db->prepare('UPDATE drr_solicitudes SET ' . implode(', ', $sets) . ' WHERE id = :id')->execute($p);
            $this->insertarArchivos((int) $s['id'], $archivos, $uid);
            $this->agregarSeguimiento((int) $s['id'], $uid, $s['estatus'], $nuevo ?? $s['estatus'], $comentario, $accion === 'nota' ? 0 : 1);
            $this->db->commit();
        } catch (Throwable $ex) {
            $this->db->rollBack();
            throw $ex;
        }
        return [];
    }

    /** Avisa por correo al solicitante que su solicitud cambió */
    public static function notificar(array $s, string $mensaje): void
    {
        if (empty($s['contacto_correo'])) return;
        Correo::enviar($s['contacto_correo'], 'Tu solicitud ' . $s['folio'] . ': ' . (self::CORTO[$s['estatus']] ?? $s['estatus']),
            '<p>Hola ' . e($s['contacto_nombre']) . ':</p>'
            . '<p>Tu solicitud <b>' . e($s['folio']) . '</b> (' . e(self::titulo($s)) . ') está en: <b>' . e(self::ESTATUS[$s['estatus']] ?? $s['estatus']) . '</b>.</p>'
            . '<p style="white-space:pre-line">' . e($mensaje) . '</p>'
            . '<p>Consulta el detalle con tu folio y tu clave de acceso en ' . e(BASE_URL) . 'index.php?r=tramite/consulta</p>');
    }

    // ------------------------------------------------------------------
    //  Historial
    // ------------------------------------------------------------------

    public function seguimiento(int $id, bool $soloPublico = false): array
    {
        $stmt = $this->db->prepare(
            'SELECT s.*, u.nombre AS usuario FROM drr_seguimiento s LEFT JOIN usuarios u ON u.id = s.usuario_id
             WHERE s.solicitud_id = :id' . ($soloPublico ? ' AND s.visible_solicitante = 1' : '') . '
             ORDER BY s.creado_en DESC, s.id DESC'
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetchAll();
    }

    /** Último comentario del personal con el que la solicitud llegó a su estatus actual (observaciones, motivo...) */
    public function ultimoAviso(array $s): ?string
    {
        $stmt = $this->db->prepare(
            'SELECT comentario FROM drr_seguimiento WHERE solicitud_id = :id AND estatus_nuevo = :e AND visible_solicitante = 1
             AND usuario_id IS NOT NULL ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute([':id' => $s['id'], ':e' => $s['estatus']]);
        return $stmt->fetchColumn() ?: null;
    }

    private function agregarSeguimiento(int $id, ?int $uid, ?string $anterior, ?string $nuevo, string $comentario, int $visible = 1): void
    {
        $this->db->prepare(
            'INSERT INTO drr_seguimiento (solicitud_id, usuario_id, estatus_anterior, estatus_nuevo, comentario, visible_solicitante)
             VALUES (:s, :u, :a, :n, :c, :v)'
        )->execute([':s' => $id, ':u' => $uid, ':a' => $anterior, ':n' => $nuevo, ':c' => $comentario, ':v' => $visible]);
    }
}
