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
    ];

    /** Nombre corto del estatus para el personal */
    public const ESTATUS_CORTO = [
        'registrado' => 'Registrado', 'enviado' => 'Enviado', 'en_revision' => 'En revisión',
        'con_observaciones' => 'Con observaciones', 'validado' => 'Por autorizar', 'autorizado' => 'Autorizado',
        'pago_enviado' => 'Pago por validar', 'pago_observado' => 'Pago observado', 'pago_validado' => 'Pago validado',
        'concluido' => 'Concluido', 'rechazado' => 'Rechazado', 'cancelado' => 'Cancelado',
    ];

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
     */
    public const ACCIONES = [
        'tomar'         => ['etiqueta' => 'Tomar para revisión',          'desde' => ['enviado'],
                            'hacia' => 'en_revision',       'roles' => ['revisor', 'director', 'admin'], 'comentario' => 'opcional', 'pago' => null],
        'observar'      => ['etiqueta' => 'Devolver con observaciones',   'desde' => ['en_revision'],
                            'hacia' => 'con_observaciones', 'roles' => ['revisor', 'director', 'admin'], 'comentario' => 'obligatorio', 'pago' => null],
        'validar'       => ['etiqueta' => 'Expediente correcto: enviar a autorización', 'desde' => ['en_revision'],
                            'hacia' => 'validado',          'roles' => ['revisor', 'director', 'admin'], 'comentario' => 'opcional', 'pago' => null],
        'autorizar'     => ['etiqueta' => 'Autorizar',                    'desde' => ['validado'],
                            'hacia' => 'autorizado',        'roles' => ['revisor', 'director', 'admin'],            'comentario' => 'opcional', 'pago' => null],
        'observar_pago' => ['etiqueta' => 'Observar comprobante de pago', 'desde' => ['pago_enviado'],
                            'hacia' => 'pago_observado',    'roles' => ['revisor', 'director', 'admin'], 'comentario' => 'obligatorio', 'pago' => true],
        'validar_pago'  => ['etiqueta' => 'Validar pago',                 'desde' => ['pago_enviado'],
                            'hacia' => 'pago_validado',     'roles' => ['revisor', 'director', 'admin'], 'comentario' => 'opcional', 'pago' => true],
        'concluir'      => ['etiqueta' => 'Concluir trámite',             'desde' => ['pago_validado', 'autorizado'],
                            'hacia' => 'concluido',         'roles' => ['revisor', 'director', 'admin'], 'comentario' => 'opcional', 'pago' => null],
        'rechazar'      => ['etiqueta' => 'Rechazar trámite',             'desde' => ['enviado', 'en_revision', 'validado'],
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
                    tt.documento_emitido, tt.instancia_pago, c.nombre AS categoria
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

    // ------------------------------------------------------------------
    //  PANEL INTERNO: bandeja, detalle y acciones del personal
    // ------------------------------------------------------------------

    /**
     * Lista para la bandeja. Filtros: estatus (arreglo), texto (folio, solicitante o evento).
     * dias = días desde el último movimiento (para el semáforo).
     */
    public function listar(array $estatus = [], string $texto = '', int $limite = 200): array
    {
        $sql = "SELECT t.id, t.folio, t.estatus, t.sol_nombre, t.nombre_evento_establecimiento, t.fecha_evento,
                       t.creado_en, COALESCE(t.actualizado_en, t.creado_en) AS ultimo_movimiento,
                       DATEDIFF(CURDATE(), DATE(COALESCE(t.actualizado_en, t.creado_en))) AS dias,
                       tt.nombre AS tipo_nombre, tt.clave AS tipo_clave, tt.requiere_pago,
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
        $sql .= ' ORDER BY ultimo_movimiento ASC LIMIT ' . (int) $limite;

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
        $disp = [];
        foreach (self::ACCIONES as $clave => $a) {
            if (!in_array($rol, $a['roles'], true)) continue;
            if ($a['desde'] !== ['*'] && !in_array($t['estatus'], $a['desde'], true)) continue;
            if ($a['pago'] === true && !$conPago) continue;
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
        switch ($accion) {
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

        $nuevo = $a['hacia'];
        $visible = $accion === 'nota' ? 0 : 1;

        $this->db->beginTransaction();
        try {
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
        $conPago = (int) $t['requiere_pago'] === 1;

        // En qué número de paso va cada estatus
        $orden = [
            'registrado' => 2, 'enviado' => 3, 'en_revision' => 3, 'con_observaciones' => 2,
            'validado' => 4, 'autorizado' => 5, 'pago_enviado' => 6, 'pago_observado' => 5,
            'pago_validado' => 6, 'concluido' => 7, 'rechazado' => 3, 'cancelado' => 1,
        ];
        $pasos = [
            1 => ['titulo' => 'Registro',     'texto' => 'Datos, folio y clave'],
            2 => ['titulo' => 'Expediente',   'texto' => 'Subir requisitos'],
            3 => ['titulo' => 'Revisión',     'texto' => 'Revisa DIAR'],
            4 => ['titulo' => 'Autorización', 'texto' => 'Autoriza el director'],
            5 => ['titulo' => 'Pago',         'texto' => 'Subir comprobante'],
            6 => ['titulo' => 'Validación',   'texto' => 'Se valida el pago'],
            7 => ['titulo' => 'Concluido',    'texto' => 'Dictamen e indicaciones'],
        ];
        if (!$conPago) {
            unset($pasos[5], $pasos[6]);
            $orden['autorizado'] = 7;
        }

        $actual = $orden[$e] ?? 1;
        $resultado = [];
        $n = 1;
        foreach ($pasos as $num => $p) {
            $estado = $num < $actual ? 'hecho' : ($num === $actual ? 'actual' : 'pendiente');
            if ($e === 'concluido') {
                $estado = 'hecho';
            }
            if ($num === $actual && in_array($e, ['con_observaciones', 'pago_observado', 'rechazado'], true)) {
                $estado = 'alerta';
            }
            $resultado[] = $p + ['numero' => $n++, 'estado' => $estado];
        }
        return $resultado;
    }
}
