<?php
/**
 * Modelo Tramite: registro, folio, clave de acceso, expediente e historial.
 */
class Tramite
{
    /** Nombre que ve el solicitante para cada estatus */
    public const ESTATUS = [
        'registrado'        => 'Registrado: falta subir el expediente',
        'enviado'           => 'Expediente enviado: en espera de revisión',
        'en_revision'       => 'En revisión',
        'con_observaciones' => 'Con observaciones',
        'visita_programada' => 'Visita de inspección programada',
        'evidencias_pendientes' => 'Visita con observaciones: sube tus evidencias',
        'evidencias_enviadas'   => 'Evidencias enviadas: en revisión',
        'validado'          => 'Revisado: en espera de autorización',
        'autorizado'        => 'Autorizado',
        'pago_enviado'      => 'Comprobante de pago enviado',
        'pago_observado'    => 'Comprobante de pago observado',
        'pago_validado'     => 'Pago validado',
        'concluido'         => 'Concluido',
        'rechazado'         => 'Rechazado',
        'cancelado'         => 'Cancelado',
    ];

    /** Color de Metronic (m-badge--X) para cada estatus */
    public const COLORES = [
        'registrado' => 'metal',   'enviado' => 'info',          'en_revision' => 'primary',
        'con_observaciones' => 'warning', 'validado' => 'focus', 'autorizado' => 'accent',
        'pago_enviado' => 'info',  'pago_observado' => 'warning', 'pago_validado' => 'success',
        'concluido' => 'success',  'rechazado' => 'danger',       'cancelado' => 'metal',
        'visita_programada' => 'brand', 'evidencias_pendientes' => 'warning', 'evidencias_enviadas' => 'info',
    ];

    /** Nombre corto del estatus para el personal */
    public const ESTATUS_CORTO = [
        'registrado' => 'Registrado', 'enviado' => 'Enviado', 'en_revision' => 'En revisión',
        'con_observaciones' => 'Con observaciones', 'validado' => 'Por autorizar', 'autorizado' => 'Autorizado',
        'pago_enviado' => 'Pago por validar', 'pago_observado' => 'Pago observado', 'pago_validado' => 'Pago validado',
        'concluido' => 'Concluido', 'rechazado' => 'Rechazado', 'cancelado' => 'Cancelado',
        'visita_programada' => 'Visita programada', 'evidencias_pendientes' => 'Evidencias pendientes',
        'evidencias_enviadas' => 'Evidencias por revisar',
    ];

    /** Estatus en los que el solicitante puede subir sus evidencias fotográficas (después de la visita) */
    public const PUEDE_SUBIR_EVIDENCIAS = ['evidencias_pendientes'];

    /** Formatos del documento digital que emite la DIAR al concluir (dictamen, opinión técnica, autorización) */
    public const EXT_DOCUMENTO = ['pdf', 'jpg', 'jpeg', 'png'];

    /** Nombre del documento que se emite según el tipo de trámite: "dictamen", "opinión técnica" o "autorización" */
    public static function nombreDocumento(array $t): string
    {
        return ['opinion_tecnica' => 'opinión técnica', 'autorizacion' => 'autorización'][$t['documento_emitido'] ?? ''] ?? 'dictamen';
    }

    /** Estatus en los que el solicitante puede (re)subir su expediente */
    public const PUEDE_SUBIR_EXPEDIENTE = ['registrado', 'con_observaciones'];

    /** Estatus en los que el solicitante puede subir su comprobante de pago */
    public const PUEDE_SUBIR_PAGO = ['autorizado', 'pago_observado'];

    /**
     * ACCIONES DEL PERSONAL (máquina de estados).
     *   desde      → estatus en los que se permite
     *   hacia      → estatus resultante (null = no cambia, p. ej. nota interna)
     *   roles      → quién puede ejecutarla
     *   comentario → 'obligatorio' | 'opcional'
     *   pago       → true = solo si el tipo requiere pago; false = solo si NO; null = siempre
     *   visita     → igual que pago, pero con requiere_visita (opiniones técnicas, empresas, tortillerías)
     */
    public const ACCIONES = [
        'tomar'         => ['etiqueta' => 'Tomar para revisión',          'desde' => ['enviado'],
                            'hacia' => 'en_revision',       'roles' => ['revisor', 'director', 'admin'], 'comentario' => 'opcional', 'pago' => null],
        'observar'      => ['etiqueta' => 'Devolver con observaciones',   'desde' => ['en_revision'],
                            'hacia' => 'con_observaciones', 'roles' => ['revisor', 'director', 'admin'], 'comentario' => 'obligatorio', 'pago' => null],
        'validar'       => ['etiqueta' => 'Expediente correcto: enviar a autorización', 'desde' => ['en_revision'],
                            'hacia' => 'validado',          'roles' => ['revisor', 'director', 'admin'], 'comentario' => 'opcional', 'pago' => null, 'visita' => false],
        'programar_visita'   => ['etiqueta' => 'Expediente correcto: programar visita', 'desde' => ['en_revision'],
                            'hacia' => 'visita_programada', 'roles' => ['revisor', 'director', 'admin'], 'comentario' => 'opcional', 'pago' => null, 'visita' => true],
        'reprogramar_visita' => ['etiqueta' => 'Reprogramar visita',       'desde' => ['visita_programada'],
                            'hacia' => 'visita_programada', 'roles' => ['revisor', 'director', 'admin'], 'comentario' => 'obligatorio', 'pago' => null, 'visita' => true],
        'registrar_visita'   => ['etiqueta' => 'Registrar resultado de la visita', 'desde' => ['visita_programada'],
                            'hacia' => null,                'roles' => ['revisor', 'director', 'admin'], 'comentario' => 'opcional', 'pago' => null, 'visita' => true],
        'validar_evidencias' => ['etiqueta' => 'Evidencias correctas: enviar a autorización', 'desde' => ['evidencias_enviadas'],
                            'hacia' => 'validado',          'roles' => ['revisor', 'director', 'admin'], 'comentario' => 'opcional', 'pago' => null, 'visita' => true],
        'observar_evidencias' => ['etiqueta' => 'Observar evidencias',     'desde' => ['evidencias_enviadas'],
                            'hacia' => 'evidencias_pendientes', 'roles' => ['revisor', 'director', 'admin'], 'comentario' => 'obligatorio', 'pago' => null, 'visita' => true],
        'autorizar'     => ['etiqueta' => 'Autorizar',                    'desde' => ['validado'],
                            'hacia' => 'autorizado',        'roles' => ['revisor', 'director', 'admin'],            'comentario' => 'opcional', 'pago' => null],
        'observar_pago' => ['etiqueta' => 'Observar comprobante de pago', 'desde' => ['pago_enviado'],
                            'hacia' => 'pago_observado',    'roles' => ['revisor', 'director', 'admin'], 'comentario' => 'obligatorio', 'pago' => true],
        'validar_pago'  => ['etiqueta' => 'Validar pago',                 'desde' => ['pago_enviado'],
                            'hacia' => 'pago_validado',     'roles' => ['revisor', 'director', 'admin'], 'comentario' => 'opcional', 'pago' => true],
        'concluir'      => ['etiqueta' => 'Concluir trámite',             'desde' => ['pago_validado', 'autorizado'],
                            'hacia' => 'concluido',         'roles' => ['revisor', 'director', 'admin'], 'comentario' => 'opcional', 'pago' => null],
        'rechazar'      => ['etiqueta' => 'Rechazar trámite',             'desde' => ['enviado', 'en_revision', 'validado', 'visita_programada', 'evidencias_enviadas'],
                            'hacia' => 'rechazado',         'roles' => ['revisor', 'director', 'admin'], 'comentario' => 'obligatorio', 'pago' => null],
        'nota'          => ['etiqueta' => 'Agregar nota interna',         'desde' => ['*'],
                            'hacia' => null,                'roles' => ['revisor', 'director', 'admin'], 'comentario' => 'obligatorio', 'pago' => null],
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::conectar();
    }

    // ------------------------------------------------------------------
    //  PASO 1: registro, folio y clave
    // ------------------------------------------------------------------

    /**
     * Registra el trámite y devuelve ['id', 'folio', 'clave'].
     * La clave se devuelve en claro SOLO aquí; en la BD se guarda su hash.
     */
    public function registrar(array $d, array $tipo): array
    {
        $this->db->beginTransaction();
        try {
            $folio = $this->siguienteFolio($tipo);
            $clave = self::generarClave();

            $stmt = $this->db->prepare(
                'INSERT INTO tramites
                   (folio, clave_acceso, tramite_tipo_id, estatus,
                    sol_tipo_persona, sol_nombre, sol_razon_social, sol_rfc, sol_telefono, sol_correo,
                    nombre_evento_establecimiento, domicilio, colonia, fecha_evento, aforo, num_empleados,
                    comentarios_solicitante)
                 VALUES
                   (:folio, :clave, :tipo, :estatus,
                    :tipo_persona, :nombre, :razon_social, :rfc, :telefono, :correo,
                    :evento, :domicilio, :colonia, :fecha_evento, :aforo, :num_empleados,
                    :comentarios)'
            );
            $stmt->execute([
                ':folio'         => $folio,
                ':clave'         => password_hash($clave, PASSWORD_DEFAULT),
                ':tipo'          => $tipo['id'],
                ':estatus'       => 'registrado',
                ':tipo_persona'  => $d['sol_tipo_persona'],
                ':nombre'        => $d['sol_nombre'],
                ':razon_social'  => $d['sol_razon_social'] ?: null,
                ':rfc'           => $d['sol_rfc'] ?: null,
                ':telefono'      => $d['sol_telefono'],
                ':correo'        => $d['sol_correo'],
                ':evento'        => $d['nombre_evento_establecimiento'],
                ':domicilio'     => $d['domicilio'],
                ':colonia'       => $d['colonia'] ?: null,
                ':fecha_evento'  => $d['fecha_evento'] ?: null,
                ':aforo'         => $d['aforo'] !== '' ? (int) $d['aforo'] : null,
                ':num_empleados' => $d['num_empleados'] !== '' ? (int) $d['num_empleados'] : null,
                ':comentarios'   => $d['comentarios_solicitante'] ?: null,
            ]);
            $id = (int) $this->db->lastInsertId();

            $this->agregarSeguimiento($id, null, null, 'registrado',
                'Trámite registrado. Se generó el folio ' . $folio . '.');

            $this->db->commit();
            return ['id' => $id, 'folio' => $folio, 'clave' => $clave];
        } catch (Throwable $ex) {
            $this->db->rollBack();
            throw $ex;
        }
    }

    /**
     * Consecutivo GENERAL por año (todos los tipos comparten la numeración), sin repetidos aunque dos personas registren al mismo tiempo:
     * LAST_INSERT_ID(expr) deja el nuevo número "guardado" para esta conexión.
     * Formato: DIAR-CAR-2026-00001, luego DIAR-ENM-2026-00002, ...
     */
    private function siguienteFolio(array $tipo): string
    {
        $anio = (int) date('Y');
        $this->db->prepare(
            'INSERT INTO folios (anio, ultimo) VALUES (:a, LAST_INSERT_ID(1))
             ON DUPLICATE KEY UPDATE ultimo = LAST_INSERT_ID(ultimo + 1)'
        )->execute([':a' => $anio]);   // un solo consecutivo para todos los tipos de trámite

        $n = (int) $this->db->query('SELECT LAST_INSERT_ID()')->fetchColumn();
        return sprintf('%s-%s-%d-%05d', $tipo['direccion'], $tipo['clave'], $anio, $n);
    }

    /** Clave de 8 caracteres sin letras/números que se confundan (0/O, 1/I/L) */
    private static function generarClave(): string
    {
        $alfabeto = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
        $clave = '';
        for ($i = 0; $i < 8; $i++) {
            $clave .= $alfabeto[random_int(0, strlen($alfabeto) - 1)];
        }
        return $clave;
    }

    // ------------------------------------------------------------------
    //  Consulta del solicitante (folio + clave)
    // ------------------------------------------------------------------

    public function porFolio(string $folio): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT t.*, tt.nombre AS tipo_nombre, tt.clave AS tipo_clave, tt.requiere_pago,
                    tt.requiere_visita, tt.requiere_evidencias,
                    tt.documento_emitido, tt.instancia_pago, tt.dias_anticipacion, c.nombre AS categoria
             FROM tramites t
             JOIN tramite_tipos tt ON tt.id = t.tramite_tipo_id
             JOIN tramite_categorias c ON c.id = tt.categoria_id
             WHERE t.folio = :folio'
        );
        $stmt->execute([':folio' => $folio]);
        return $stmt->fetch() ?: null;
    }

    /** Devuelve el trámite si folio y clave coinciden; si no, null */
    public function verificarAcceso(string $folio, string $clave): ?array
    {
        $t = $this->porFolio($folio);
        if ($t && password_verify($clave, $t['clave_acceso'])) {
            return $t;
        }
        return null;
    }

    // ------------------------------------------------------------------
    //  PASO 2: expediente (un solo archivo con todos los requisitos)
    // ------------------------------------------------------------------

    /** Expediente vigente (última versión) o null */
    public function expedienteVigente(int $tramiteId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM tramite_archivos
             WHERE tramite_id = :id AND tipo = 'expediente' AND vigente = 1
             ORDER BY version DESC LIMIT 1"
        );
        $stmt->execute([':id' => $tramiteId]);
        return $stmt->fetch() ?: null;
    }

    /** Registra el expediente y pasa el trámite a 'enviado' */
    public function guardarExpediente(array $tramite, array $archivo): void
    {
        $this->guardarArchivoSolicitante($tramite, 'expediente', $archivo, 'enviado',
            'Expediente enviado para revisión.', 'Expediente corregido enviado (versión %d).');
    }

    /** Registra el comprobante de pago y pasa el trámite a 'pago_enviado' */
    public function guardarComprobantePago(array $tramite, array $archivo): void
    {
        $this->guardarArchivoSolicitante($tramite, 'comprobante_pago', $archivo, 'pago_enviado',
            'Comprobante de pago enviado.', 'Comprobante de pago corregido enviado (versión %d).');
    }

    /** Archivo vigente de un tipo (expediente, comprobante_pago...) */
    public function archivoVigente(int $tramiteId, string $tipo): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM tramite_archivos WHERE tramite_id = :id AND tipo = :tipo AND vigente = 1
             ORDER BY version DESC LIMIT 1'
        );
        $stmt->execute([':id' => $tramiteId, ':tipo' => $tipo]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Guarda en BD un archivo que ya está en disco: la versión anterior queda como historial
     * (vigente = 0), el trámite cambia de estatus y se anota en el seguimiento.
     */
    private function guardarArchivoSolicitante(array $tramite, string $tipo, array $archivo, string $nuevoEstatus,
                                               string $textoPrimera, string $textoVersion): void
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'SELECT COALESCE(MAX(version), 0) + 1 FROM tramite_archivos WHERE tramite_id = :id AND tipo = :tipo'
            );
            $stmt->execute([':id' => $tramite['id'], ':tipo' => $tipo]);
            $version = (int) $stmt->fetchColumn();

            $this->db->prepare('UPDATE tramite_archivos SET vigente = 0 WHERE tramite_id = :id AND tipo = :tipo')
                     ->execute([':id' => $tramite['id'], ':tipo' => $tipo]);

            $this->db->prepare(
                'INSERT INTO tramite_archivos (tramite_id, tipo, archivo, nombre_original, mime, tamano, version, vigente)
                 VALUES (:id, :tipo, :archivo, :original, :mime, :tamano, :version, 1)'
            )->execute([
                ':id' => $tramite['id'], ':tipo' => $tipo, ':archivo' => $archivo['archivo'],
                ':original' => $archivo['nombre_original'], ':mime' => $archivo['mime'],
                ':tamano' => $archivo['tamano'], ':version' => $version,
            ]);

            $this->db->prepare('UPDATE tramites SET estatus = :e WHERE id = :id')
                     ->execute([':e' => $nuevoEstatus, ':id' => $tramite['id']]);

            $texto = $version === 1 ? $textoPrimera : sprintf($textoVersion, $version);
            $this->agregarSeguimiento($tramite['id'], null, $tramite['estatus'], $nuevoEstatus, $texto);

            $this->db->commit();
        } catch (Throwable $ex) {
            $this->db->rollBack();
            throw $ex;
        }
    }

    /**
     * El personal adjunta el documento digital que se emitió (dictamen, opinión técnica o autorización).
     * Si ya había uno, el anterior queda como versión anterior. No cambia el estatus.
     * Devuelve el número de versión.
     */
    public function guardarDocumentoEmitido(array $tramite, array $archivo, int $usuarioId): int
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "SELECT COALESCE(MAX(version), 0) + 1 FROM tramite_archivos WHERE tramite_id = :id AND tipo = 'documento_emitido'"
            );
            $stmt->execute([':id' => $tramite['id']]);
            $version = (int) $stmt->fetchColumn();

            $this->db->prepare("UPDATE tramite_archivos SET vigente = 0 WHERE tramite_id = :id AND tipo = 'documento_emitido'")
                     ->execute([':id' => $tramite['id']]);
            $this->db->prepare(
                "INSERT INTO tramite_archivos (tramite_id, tipo, archivo, nombre_original, mime, tamano, version, vigente, subido_por)
                 VALUES (:id, 'documento_emitido', :archivo, :original, :mime, :tamano, :version, 1, :uid)"
            )->execute([
                ':id' => $tramite['id'], ':archivo' => $archivo['archivo'], ':original' => $archivo['nombre_original'],
                ':mime' => $archivo['mime'], ':tamano' => $archivo['tamano'], ':version' => $version, ':uid' => $usuarioId,
            ]);

            $doc = self::nombreDocumento($tramite);
            $this->agregarSeguimiento((int) $tramite['id'], $usuarioId, $tramite['estatus'], $tramite['estatus'],
                $version === 1 ? "Tu $doc digital ya está disponible para descargar."
                               : "Se actualizó tu $doc digital (versión $version).");
            $this->db->commit();
            return $version;
        } catch (Throwable $ex) {
            $this->db->rollBack();
            throw $ex;
        }
    }

    // ------------------------------------------------------------------
    //  PANEL INTERNO: bandeja, detalle y acciones del personal
    // ------------------------------------------------------------------

    /**
     * Lista para la bandeja. Filtros: estatus (arreglo), texto (folio, solicitante o evento).
     * dias = días desde el último movimiento (para el semáforo); null si el trámite ya está cerrado.
     */
    public function listar(array $estatus = [], string $texto = '', int $limite = 200): array
    {
        $sql = "SELECT t.id, t.folio, t.estatus, t.sol_nombre, t.nombre_evento_establecimiento, t.fecha_evento,
                       t.creado_en, COALESCE(t.actualizado_en, t.creado_en) AS ultimo_movimiento,
                       CASE WHEN t.estatus IN ('concluido', 'rechazado', 'cancelado') THEN NULL   -- cerrado: ya no cuenta
                            ELSE DATEDIFF(CURDATE(), DATE(COALESCE(t.actualizado_en, t.creado_en))) END AS dias,
                       tt.nombre AS tipo_nombre, tt.clave AS tipo_clave, tt.requiere_pago, tt.requiere_visita,
                       u.nombre AS revisor
                FROM tramites t
                JOIN tramite_tipos tt ON tt.id = t.tramite_tipo_id
                LEFT JOIN usuarios u ON u.id = t.revisor_id
                WHERE 1 = 1";
        $params = [];
        if ($estatus) {
            $marcas = [];
            foreach (array_values($estatus) as $i => $e) {
                $marcas[] = ":e$i";
                $params[":e$i"] = $e;
            }
            $sql .= ' AND t.estatus IN (' . implode(',', $marcas) . ')';
        }
        if ($texto !== '') {
            $sql .= ' AND t.folio LIKE :folio';          // búsqueda por folio (parcial)
            $params[':folio'] = '%' . $texto . '%';
        }
        // primero los que siguen en proceso (el más atrasado arriba); los cerrados al final, el más reciente primero
        $sql .= " ORDER BY t.estatus IN ('concluido', 'rechazado', 'cancelado'),
                  CASE WHEN t.estatus IN ('concluido', 'rechazado', 'cancelado') THEN NULL ELSE ultimo_movimiento END ASC,
                  ultimo_movimiento DESC LIMIT " . (int) $limite;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Cuántos trámites hay en cada estatus: ['enviado' => 3, ...] */
    public function conteoPorEstatus(): array
    {
        $filas = $this->db->query('SELECT estatus, COUNT(*) total FROM tramites GROUP BY estatus')->fetchAll();
        $conteo = array_fill_keys(array_keys(self::ESTATUS), 0);
        foreach ($filas as $f) {
            $conteo[$f['estatus']] = (int) $f['total'];
        }
        return $conteo;
    }

    public function porId(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT folio FROM tramites WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $folio = $stmt->fetchColumn();
        return $folio ? $this->porFolio($folio) : null;
    }

    /** Todos los archivos del trámite, vigentes primero */
    public function archivos(int $tramiteId): array
    {
        $stmt = $this->db->prepare(
            'SELECT a.*, u.nombre AS subido_por_nombre FROM tramite_archivos a
             LEFT JOIN usuarios u ON u.id = a.subido_por
             WHERE a.tramite_id = :id ORDER BY a.tipo, a.vigente DESC, a.version DESC'
        );
        $stmt->execute([':id' => $tramiteId]);
        return $stmt->fetchAll();
    }

    public function archivo(int $archivoId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM tramite_archivos WHERE id = :id');
        $stmt->execute([':id' => $archivoId]);
        return $stmt->fetch() ?: null;
    }

    /** Historial completo (incluye notas internas) para el personal */
    public function seguimientoCompleto(int $tramiteId): array
    {
        $stmt = $this->db->prepare(
            'SELECT s.*, u.nombre AS usuario FROM tramite_seguimiento s
             LEFT JOIN usuarios u ON u.id = s.usuario_id
             WHERE s.tramite_id = :id ORDER BY s.creado_en DESC, s.id DESC'
        );
        $stmt->execute([':id' => $tramiteId]);
        return $stmt->fetchAll();
    }

    /** Acciones que este rol puede ejecutar en el estatus actual del trámite */
    public static function accionesDisponibles(array $t, string $rol): array
    {
        $conPago = (int) $t['requiere_pago'] === 1;
        $conVisita = (int) ($t['requiere_visita'] ?? 0) === 1;
        $disp = [];
        foreach (self::ACCIONES as $clave => $a) {
            if (!in_array($rol, $a['roles'], true)) continue;
            if ($a['desde'] !== ['*'] && !in_array($t['estatus'], $a['desde'], true)) continue;
            if ($a['pago'] === true && !$conPago) continue;
            if (($a['visita'] ?? null) === true && !$conVisita) continue;
            if (($a['visita'] ?? null) === false && $conVisita) continue;
            // Concluir: con pago solo desde 'pago_validado'; sin pago solo desde 'autorizado'
            if ($clave === 'concluir' && $t['estatus'] !== ($conPago ? 'pago_validado' : 'autorizado')) continue;
            if (in_array($t['estatus'], ['concluido', 'rechazado', 'cancelado'], true) && $clave !== 'nota') continue;
            $disp[$clave] = $a;
        }
        return $disp;
    }

    /**
     * Ejecuta una acción del personal. Devuelve [] si todo bien o la lista de errores.
     * $d = datos del formulario (comentario, pago_monto, documento_numero, ...)
     */
    public function ejecutarAccion(array $t, string $accion, array $usuario, array $d): array
    {
        $disp = self::accionesDisponibles($t, $usuario['rol']);
        if (!isset($disp[$accion])) {
            return ['Esta acción no está permitida en el estatus actual o para tu rol.'];
        }
        $a = $disp[$accion];
        $comentario = trim((string) ($d['comentario'] ?? ''));
        $errores = [];
        if ($a['comentario'] === 'obligatorio' && $comentario === '') {
            $errores[] = 'Escribe el comentario u observación.';
        }

        $campos = [];      // columnas extra que se actualizan en tramites
        $uid = (int) $usuario['id'];
        $nuevo = $a['hacia'];
        $visita = null;    // ['nueva' => [...]] o ['resultado' => [...]]: se guarda dentro de la transacción
        switch ($accion) {
            case 'programar_visita':
            case 'reprogramar_visita':
                $fecha = trim($d['visita_fecha'] ?? '');
                $hora  = trim($d['visita_hora'] ?? '');
                $cuando = DateTime::createFromFormat('Y-m-d H:i', "$fecha $hora");
                if (!$cuando) {
                    $errores[] = 'Indica la fecha y la hora de la visita.';
                } elseif ($cuando < new DateTime('today')) {
                    $errores[] = 'La fecha de la visita no puede ser anterior a hoy.';
                }
                $inspector = (int) ($d['inspector_id'] ?? 0) ?: null;
                if ($inspector && !$this->esPersonalActivo($inspector)) {
                    $errores[] = 'El inspector elegido no es válido.';
                }
                if ($cuando) {
                    $visita = ['nueva' => ['fecha' => $cuando->format('Y-m-d H:i:00'), 'inspector' => $inspector,
                                           'motivo' => $comentario]];
                    $aviso = sprintf('Visita de inspección %s para el %s a las %s h.',
                        $accion === 'programar_visita' ? 'programada' : 'reprogramada',
                        $cuando->format('d/m/Y'), $cuando->format('H:i'));
                    $comentario = $comentario === '' ? $aviso : $aviso . "\n" . $comentario;
                }
                break;

            case 'registrar_visita':
                $resultado = $d['visita_resultado'] ?? '';
                if (!in_array($resultado, ['sin_observaciones', 'con_observaciones'], true)) {
                    $errores[] = 'Indica el resultado de la visita.';
                } elseif ($resultado === 'con_observaciones' && $comentario === '') {
                    $errores[] = 'Escribe las observaciones de la visita: el solicitante las verá para corregirlas.';
                }
                $nuevo = $resultado === 'con_observaciones' ? 'evidencias_pendientes' : 'validado';
                $visita = ['resultado' => ['resultado' => $resultado, 'observaciones' => $comentario]];
                if ($resultado === 'sin_observaciones' && $comentario === '') {
                    $comentario = 'Visita de inspección realizada sin observaciones. Tu trámite pasa a autorización.';
                }
                break;

            case 'validar_evidencias':
                if ($comentario === '') {
                    $comentario = 'Evidencias revisadas y aceptadas. Tu trámite pasa a autorización.';
                }
                break;

            case 'tomar':
                $campos['revisor_id'] = $uid;
                break;

            case 'autorizar':
                $campos['autorizado_por'] = $uid;
                $campos['autorizado_en']  = date('Y-m-d H:i:s');
                if ((int) $t['requiere_pago'] === 1) {
                    $monto = str_replace([',', '$', ' '], '', (string) ($d['pago_monto'] ?? ''));
                    if (!is_numeric($monto) || (float) $monto <= 0) $errores[] = 'Indica el monto a pagar.';
                    if (trim($d['pago_concepto'] ?? '') === '')     $errores[] = 'Indica el concepto del pago.';
                    $limite = trim($d['pago_limite'] ?? '');
                    if ($limite !== '' && !DateTime::createFromFormat('Y-m-d', $limite)) $errores[] = 'La fecha límite no es válida.';
                    $campos['pago_monto']      = round((float) $monto, 2);
                    $campos['pago_concepto']   = mb_substr(trim($d['pago_concepto'] ?? ''), 0, 250);
                    $campos['pago_referencia'] = mb_substr(trim($d['pago_referencia'] ?? ''), 0, 60) ?: null;
                    $campos['pago_limite']     = $limite ?: null;
                    if ($comentario === '') {
                        $comentario = 'Trámite autorizado. Realiza tu pago y sube el comprobante.';
                    }
                } elseif ($comentario === '') {
                    $comentario = 'Trámite autorizado.';
                }
                break;

            case 'validar_pago':
                $campos['pago_validado_por']       = $uid;
                $campos['pago_validado_en']        = date('Y-m-d H:i:s');
                $campos['requiere_voucher_fisico'] = !empty($d['requiere_voucher_fisico']) ? 1 : 0;
                if ($comentario === '') {
                    $comentario = $campos['requiere_voucher_fisico']
                        ? 'Pago validado. Presenta el voucher original en la Secretaría para concluir tu trámite.'
                        : 'Pago validado.';
                }
                break;

            case 'concluir':
                if (trim($d['indicaciones_cierre'] ?? '') === '') $errores[] = 'Escribe las indicaciones para el solicitante.';
                if ((int) $t['requiere_voucher_fisico'] === 1 && empty($d['voucher_recibido'])) {
                    $errores[] = 'Confirma que se recibió el voucher original.';
                }
                $campos['documento_numero']    = mb_substr(trim($d['documento_numero'] ?? ''), 0, 40) ?: null;
                $campos['indicaciones_cierre'] = trim($d['indicaciones_cierre'] ?? '');
                $campos['concluido_por']       = $uid;
                $campos['concluido_en']        = date('Y-m-d H:i:s');
                if ((int) $t['requiere_voucher_fisico'] === 1) {
                    $campos['voucher_recibido_en'] = date('Y-m-d H:i:s');
                }
                if ($comentario === '') {
                    $comentario = 'Trámite concluido' . ($campos['documento_numero'] ? ' (documento ' . $campos['documento_numero'] . ')' : '') . '.';
                }
                break;

        }
        if ($comentario === '') {
            $comentario = $a['etiqueta'] . '.';
        }
        if ($errores) {
            return $errores;
        }

        $visible = $accion === 'nota' ? 0 : 1;

        $this->db->beginTransaction();
        try {
            if (isset($visita['nueva'])) {
                // al reprogramar, la visita anterior queda en el historial como no realizada
                $this->db->prepare("UPDATE tramite_visitas SET observaciones = CONCAT('Reprogramada: ', :motivo)
                                    WHERE tramite_id = :id AND realizada = 0 AND observaciones IS NULL")
                         ->execute([':motivo' => $visita['nueva']['motivo'] ?: 'sin motivo', ':id' => $t['id']]);
                $this->db->prepare('INSERT INTO tramite_visitas (tramite_id, fecha_programada, inspector_id, creado_por)
                                    VALUES (:id, :fecha, :inspector, :uid)')
                         ->execute([':id' => $t['id'], ':fecha' => $visita['nueva']['fecha'],
                                    ':inspector' => $visita['nueva']['inspector'], ':uid' => $uid]);
            }
            if (isset($visita['resultado'])) {
                $this->db->prepare('UPDATE tramite_visitas SET realizada = 1, resultado = :r, observaciones = :o
                                    WHERE id = (SELECT id FROM (SELECT MAX(id) id FROM tramite_visitas
                                                WHERE tramite_id = :id AND realizada = 0) x)')
                         ->execute([':r' => $visita['resultado']['resultado'],
                                    ':o' => $visita['resultado']['observaciones'] ?: null, ':id' => $t['id']]);
            }
            if ($nuevo !== null || $campos) {
                $sets = [];
                $params = [':id' => $t['id']];
                if ($nuevo !== null) {
                    $sets[] = 'estatus = :estatus';
                    $params[':estatus'] = $nuevo;
                }
                foreach ($campos as $col => $val) {          // $col viene de este código, nunca del usuario
                    $sets[] = "$col = :$col";
                    $params[":$col"] = $val;
                }
                $this->db->prepare('UPDATE tramites SET ' . implode(', ', $sets) . ' WHERE id = :id')->execute($params);
            }
            $this->agregarSeguimiento((int) $t['id'], $uid, $t['estatus'], $nuevo ?? $t['estatus'], $comentario, $visible);
            $this->db->commit();
        } catch (Throwable $ex) {
            $this->db->rollBack();
            throw $ex;
        }
        return [];
    }

    // ------------------------------------------------------------------
    //  Visitas de inspección y evidencias
    // ------------------------------------------------------------------

    /** Visitas del trámite, la más reciente primero */
    public function visitas(int $tramiteId): array
    {
        $stmt = $this->db->prepare(
            'SELECT v.*, u.nombre AS inspector FROM tramite_visitas v
             LEFT JOIN usuarios u ON u.id = v.inspector_id
             WHERE v.tramite_id = :id ORDER BY v.id DESC'
        );
        $stmt->execute([':id' => $tramiteId]);
        return $stmt->fetchAll();
    }

    /** Visitas pendientes de realizar (para la agenda de la bandeja), de la más próxima a la más lejana */
    public function proximasVisitas(int $limite = 15): array
    {
        $stmt = $this->db->query(
            "SELECT v.fecha_programada, t.id, t.folio, t.nombre_evento_establecimiento, t.domicilio, t.colonia,
                    tt.nombre AS tipo_nombre, u.nombre AS inspector
             FROM tramite_visitas v
             JOIN tramites t ON t.id = v.tramite_id AND t.estatus = 'visita_programada'
             JOIN tramite_tipos tt ON tt.id = t.tramite_tipo_id
             LEFT JOIN usuarios u ON u.id = v.inspector_id
             WHERE v.realizada = 0 AND v.observaciones IS NULL
             ORDER BY v.fecha_programada LIMIT " . (int) $limite
        );
        return $stmt->fetchAll();
    }

    /** Personal que puede asignarse como inspector */
    public function personalActivo(): array
    {
        return $this->db->query(
            "SELECT u.id, u.nombre FROM usuarios u JOIN roles r ON r.id = u.rol_id
             WHERE u.activo = 1 AND r.clave IN ('revisor', 'director') ORDER BY u.nombre"
        )->fetchAll();
    }

    private function esPersonalActivo(int $id): bool
    {
        return in_array($id, array_map('intval', array_column($this->personalActivo(), 'id')), true);
    }

    /** Evidencias vigentes (la última entrega) */
    public function evidenciasVigentes(int $tramiteId): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM tramite_archivos WHERE tramite_id = :id AND tipo = 'evidencia' AND vigente = 1 ORDER BY id"
        );
        $stmt->execute([':id' => $tramiteId]);
        return $stmt->fetchAll();
    }

    /**
     * Guarda una entrega de evidencias (varias fotos/PDF). Todas comparten número de entrega (version);
     * la entrega anterior queda como no vigente. El trámite pasa a 'evidencias_enviadas'.
     */
    public function guardarEvidencias(array $tramite, array $archivos): void
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "SELECT COALESCE(MAX(version), 0) + 1 FROM tramite_archivos WHERE tramite_id = :id AND tipo = 'evidencia'"
            );
            $stmt->execute([':id' => $tramite['id']]);
            $entrega = (int) $stmt->fetchColumn();

            $this->db->prepare("UPDATE tramite_archivos SET vigente = 0 WHERE tramite_id = :id AND tipo = 'evidencia'")
                     ->execute([':id' => $tramite['id']]);
            $ins = $this->db->prepare(
                "INSERT INTO tramite_archivos (tramite_id, tipo, archivo, nombre_original, mime, tamano, version, vigente)
                 VALUES (:id, 'evidencia', :archivo, :original, :mime, :tamano, :version, 1)"
            );
            foreach ($archivos as $a) {
                $ins->execute([':id' => $tramite['id'], ':archivo' => $a['archivo'], ':original' => $a['nombre_original'],
                               ':mime' => $a['mime'], ':tamano' => $a['tamano'], ':version' => $entrega]);
            }
            $this->db->prepare("UPDATE tramites SET estatus = 'evidencias_enviadas' WHERE id = :id")
                     ->execute([':id' => $tramite['id']]);
            $n = count($archivos);
            $this->agregarSeguimiento((int) $tramite['id'], null, $tramite['estatus'], 'evidencias_enviadas',
                sprintf('El solicitante envió %d %s de cumplimiento%s.', $n, $n === 1 ? 'evidencia' : 'evidencias',
                        $entrega > 1 ? " (entrega $entrega)" : ''));
            $this->db->commit();
        } catch (Throwable $ex) {
            $this->db->rollBack();
            throw $ex;
        }
    }

    // ------------------------------------------------------------------
    //  Historial
    // ------------------------------------------------------------------

    /** Movimientos que el solicitante puede ver (sin notas internas) */
    public function seguimientoPublico(int $tramiteId): array
    {
        $stmt = $this->db->prepare(
            'SELECT s.estatus_nuevo, s.comentario, s.creado_en, u.nombre AS usuario
             FROM tramite_seguimiento s
             LEFT JOIN usuarios u ON u.id = s.usuario_id
             WHERE s.tramite_id = :id AND s.visible_solicitante = 1
             ORDER BY s.creado_en DESC, s.id DESC'
        );
        $stmt->execute([':id' => $tramiteId]);
        return $stmt->fetchAll();
    }

    /** Última observación del revisor (cuando el trámite está con observaciones) */
    public function ultimaObservacion(int $tramiteId, string $estatus): ?string
    {
        $stmt = $this->db->prepare(
            'SELECT comentario FROM tramite_seguimiento
             WHERE tramite_id = :id AND estatus_nuevo = :e AND visible_solicitante = 1
             ORDER BY creado_en DESC, id DESC LIMIT 1'
        );
        $stmt->execute([':id' => $tramiteId, ':e' => $estatus]);
        $c = $stmt->fetchColumn();
        return $c === false ? null : $c;
    }

    private function agregarSeguimiento(int $tramiteId, ?int $usuarioId, ?string $anterior, ?string $nuevo,
                                        string $comentario, int $visible = 1): void
    {
        $this->db->prepare(
            'INSERT INTO tramite_seguimiento (tramite_id, usuario_id, estatus_anterior, estatus_nuevo, comentario, visible_solicitante)
             VALUES (:t, :u, :a, :n, :c, :v)'
        )->execute([':t' => $tramiteId, ':u' => $usuarioId, ':a' => $anterior, ':n' => $nuevo, ':c' => $comentario, ':v' => $visible]);
    }

    // ------------------------------------------------------------------
    //  Pasos del wizard (para mostrar en qué paso va el trámite)
    // ------------------------------------------------------------------

    /**
     * Devuelve los pasos con su estado: 'hecho', 'actual', 'pendiente' (o 'alerta' si hay observaciones).
     * El paso de pago solo aparece si el tipo de trámite lo requiere.
     */
    public static function pasos(array $t): array
    {
        $e = $t['estatus'];
        $conPago   = (int) $t['requiere_pago'] === 1;
        $conVisita = (int) ($t['requiere_visita'] ?? 0) === 1;

        $pasos = ['registro'     => ['titulo' => 'Registro',     'texto' => 'Datos, folio y clave'],
                  'expediente'   => ['titulo' => 'Expediente',   'texto' => 'Subir requisitos'],
                  'revision'     => ['titulo' => 'Revisión',     'texto' => 'Revisa DIAR']];
        if ($conVisita) {
            $pasos['visita'] = ['titulo' => 'Visita', 'texto' => 'Inspección y evidencias'];
        }
        $pasos['autorizacion'] = ['titulo' => 'Autorización', 'texto' => 'Autoriza la DIAR'];
        if ($conPago) {
            $pasos['pago']       = ['titulo' => 'Pago',       'texto' => 'Subir comprobante'];
            $pasos['validacion'] = ['titulo' => 'Validación', 'texto' => 'Se valida el pago'];
        }
        $pasos['concluido'] = ['titulo' => 'Concluido', 'texto' => ucfirst(self::nombreDocumento($t)) . ' e indicaciones'];

        // En qué paso va cada estatus
        $enPaso = [
            'registrado' => 'expediente', 'con_observaciones' => 'expediente', 'enviado' => 'revision', 'en_revision' => 'revision',
            'rechazado' => 'revision', 'visita_programada' => 'visita', 'evidencias_pendientes' => 'visita',
            'evidencias_enviadas' => 'visita', 'validado' => 'autorizacion', 'autorizado' => $conPago ? 'pago' : 'concluido',
            'pago_observado' => 'pago', 'pago_enviado' => 'validacion', 'pago_validado' => 'validacion',
            'concluido' => 'concluido', 'cancelado' => 'registro',
        ];
        $claves = array_keys($pasos);
        $actual = array_search($enPaso[$e] ?? 'registro', $claves, true);
        $alertas = ['con_observaciones', 'pago_observado', 'rechazado', 'evidencias_pendientes'];

        $resultado = [];
        foreach ($claves as $i => $clave) {
            $estado = $i < $actual ? 'hecho' : ($i === $actual ? 'actual' : 'pendiente');
            if ($e === 'concluido') {
                $estado = 'hecho';
            } elseif ($i === $actual && in_array($e, $alertas, true)) {
                $estado = 'alerta';
            }
            $resultado[] = $pasos[$clave] + ['numero' => $i + 1, 'estado' => $estado];
        }
        return $resultado;
    }
}
