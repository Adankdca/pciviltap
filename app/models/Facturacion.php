<?php
/**
 * Datos de facturación de la orden de pago (los tres módulos con pago: trámites DIAR, servicios DAE, capacitaciones DRR).
 *
 * El solicitante, donde recibe los datos para pagar en Tesorería, puede marcar "Requiere factura" y capturar
 * RFC, nombre o razón social, tipo de persona, domicilio y su constancia de situación fiscal (PDF).
 * Después imprime la orden de pago: con esos datos si requiere factura, o solo con los del pago si no.
 *
 * Cada controlador del portal solo valida el acceso a su solicitud y arma $pago (datos de la orden);
 * lo demás (guardar, imprimir) está aquí para que los tres se comporten igual.
 */
class Facturacion
{
    public const MODULOS = ['tramite' => 'DIAR', 'servicio' => 'DAE', 'drr' => 'DRR'];
    public const PERSONAS = ['fisica' => 'Persona física', 'moral' => 'Persona moral'];
    private const PDF = ['pdf' => ['application/pdf']];
    private const MAX_MB = 5;

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::conectar();
    }

    public function obtener(string $modulo, int $solicitudId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM facturacion WHERE modulo = :m AND solicitud_id = :s');
        $stmt->execute([':m' => $modulo, ':s' => $solicitudId]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Guarda lo que manda el formulario. Si no requiere factura solo se apaga la marca (los datos se conservan
     * por si la vuelve a marcar). Devuelve la lista de errores (vacía = guardado).
     */
    public function guardar(string $modulo, int $solicitudId, array $p, ?array $archivo): array
    {
        $actual = $this->obtener($modulo, $solicitudId);
        if (empty($p['requiere_factura'])) {
            if ($actual) {
                $this->db->prepare('UPDATE facturacion SET requiere = 0 WHERE modulo = :m AND solicitud_id = :s')
                    ->execute([':m' => $modulo, ':s' => $solicitudId]);
            }
            return [];
        }

        $persona = (string) ($p['fac_persona'] ?? '');
        $rfc = strtoupper(preg_replace('/\s+/', '', (string) ($p['fac_rfc'] ?? '')));
        $razon = mb_substr(trim(preg_replace('/\s+/u', ' ', (string) ($p['fac_razon_social'] ?? ''))), 0, 250);
        $domicilio = mb_substr(trim(preg_replace('/\s+/u', ' ', (string) ($p['fac_domicilio'] ?? ''))), 0, 500);
        $e = [];
        if (!isset(self::PERSONAS[$persona])) $e[] = 'Elige si eres persona física o persona moral.';
        $largo = $persona === 'moral' ? 12 : 13;
        if ($rfc === '') {
            $e[] = 'Escribe tu RFC.';
        } elseif (isset(self::PERSONAS[$persona]) && !preg_match('/^[A-ZÑ&]{' . ($largo - 9) . '}\d{6}[A-Z0-9]{3}$/u', $rfc)) {
            $e[] = 'El RFC ' . $rfc . ' no corresponde a una persona ' . ($persona === 'moral' ? 'moral: lleva 12 caracteres (ej. ABC120315XY1)' : 'física: lleva 13 caracteres (ej. ABCD800101XY1)')
                 . (strlen($rfc) === ($persona === 'moral' ? 13 : 12) ? '. ¿Elegiste bien el tipo de persona?' : '.');
        }
        if ($razon === '') $e[] = 'Escribe tu nombre o razón social (como aparece en tu constancia de situación fiscal).';
        if ($domicilio === '') $e[] = 'Escribe tu domicilio fiscal.';

        // La constancia se guarda aunque otro dato tenga error, para no tener que elegirla otra vez
        $hayArchivo = $archivo && ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        if ($hayArchivo) {
            $r = subir_archivo($archivo, 'facturacion/' . date('Y'), self::PDF, 'csf_', self::MAX_MB);
            if (is_string($r)) {
                $e[] = 'Constancia de situación fiscal: ' . $r;
            } else {
                $this->db->prepare(
                    'INSERT INTO facturacion (modulo, solicitud_id, requiere, csf_archivo, csf_nombre) VALUES (:m, :s, 0, :a, :n)
                     ON DUPLICATE KEY UPDATE csf_archivo = VALUES(csf_archivo), csf_nombre = VALUES(csf_nombre)'
                )->execute([':m' => $modulo, ':s' => $solicitudId, ':a' => $r[0], ':n' => $r[1]]);
                if (!empty($actual['csf_archivo'])) @unlink(STORAGE_PATH . '/' . $actual['csf_archivo']);
                $actual = $this->obtener($modulo, $solicitudId);
            }
        } elseif (empty($actual['csf_archivo'])) {
            $e[] = 'Sube tu constancia de situación fiscal en PDF.';
        }
        if ($e) return $e;

        $this->db->prepare(
            'INSERT INTO facturacion (modulo, solicitud_id, requiere, persona, rfc, razon_social, domicilio, csf_archivo, csf_nombre)
             VALUES (:m, :s, 1, :p, :r, :rs, :d, :a, :n)
             ON DUPLICATE KEY UPDATE requiere = 1, persona = VALUES(persona), rfc = VALUES(rfc), razon_social = VALUES(razon_social),
                                     domicilio = VALUES(domicilio), csf_archivo = VALUES(csf_archivo), csf_nombre = VALUES(csf_nombre)'
        )->execute([':m' => $modulo, ':s' => $solicitudId, ':p' => $persona, ':r' => $rfc, ':rs' => $razon, ':d' => $domicilio,
                    ':a' => $actual['csf_archivo'], ':n' => $actual['csf_nombre']]);
        return [];
    }

    /** Valores para el formulario: lo guardado, lo recién capturado (si hubo error) o lo que ya dio en su solicitud */
    public static function valoresFormulario(?array $fac, array $sugerido): array
    {
        $viejo = $_SESSION['fac_capturado'] ?? null;
        $errores = $_SESSION['fac_errores'] ?? [];
        unset($_SESSION['fac_capturado'], $_SESSION['fac_errores']);
        if ($viejo) {
            return ['requiere' => !empty($viejo['requiere_factura']), 'persona' => (string) ($viejo['fac_persona'] ?? ''),
                    'rfc' => (string) ($viejo['fac_rfc'] ?? ''), 'razon_social' => (string) ($viejo['fac_razon_social'] ?? ''),
                    'domicilio' => (string) ($viejo['fac_domicilio'] ?? ''), 'csf_nombre' => $fac['csf_nombre'] ?? null, 'errores' => $errores];
        }
        if ($fac) {
            return ['requiere' => (bool) $fac['requiere'], 'persona' => (string) $fac['persona'], 'rfc' => (string) $fac['rfc'],
                    'razon_social' => (string) $fac['razon_social'], 'domicilio' => (string) $fac['domicilio'], 'csf_nombre' => $fac['csf_nombre']];
        }
        return ['requiere' => false, 'persona' => $sugerido['persona'] ?? '', 'rfc' => $sugerido['rfc'] ?? '',
                'razon_social' => $sugerido['razon_social'] ?? '', 'domicilio' => $sugerido['domicilio'] ?? '', 'csf_nombre' => null];
    }

    /**
     * POST del portal (botón "Imprimir orden de pago"): guarda la decisión de factura y manda a la hoja para imprimir.
     * Si hay errores regresa a la solicitud con lo capturado. Devuelve la URL a la que se redirige.
     */
    public function recibir(string $modulo, array $s, bool $editable, string $rutaVer, string $rutaImprimir): string
    {
        $volver = url($rutaVer, ['folio' => $s['folio'], '#' => 'orden-pago-imprimir']);
        if (!$editable) {
            return url($rutaImprimir, ['folio' => $s['folio']]);
        }
        $errores = $this->guardar($modulo, (int) $s['id'], $_POST, $_FILES['fac_csf'] ?? null);
        if ($errores) {
            $_SESSION['fac_capturado'] = array_intersect_key($_POST, array_flip(['requiere_factura', 'fac_persona', 'fac_rfc', 'fac_razon_social', 'fac_domicilio']));
            $_SESSION['fac_errores'] = $errores;      // se muestran dentro del recuadro de factura, no arriba de la página
            return $volver;
        }
        return url($rutaImprimir, ['folio' => $s['folio']]);
    }

    /** Datos de la orden de pago de una solicitud, iguales para el portal y el panel. $volver: URL del botón "Volver" */
    public static function datosPago(string $modulo, array $s, string $volver, string $textoVolver = 'Volver a mi solicitud'): array
    {
        $d = ['folio' => $s['folio'], 'monto' => $s['pago_monto'], 'concepto' => $s['pago_concepto'], 'referencia' => $s['pago_referencia'],
              'limite' => $s['pago_limite'], 'donde' => 'Tesorería Municipal', 'volver' => $volver, 'texto_volver' => $textoVolver];
        if ($modulo === 'tramite') {
            $d['donde'] = $s['instancia_pago'] ?: 'Tesorería Municipal';
            return $d + ['direccion' => 'Dirección de Inspección y Análisis de Riesgos (DIAR)', 'tramite' => $s['categoria'] . ' · ' . $s['tipo_nombre'],
                         'solicitante' => trim($s['sol_razon_social'] ?: $s['sol_nombre']) . ($s['nombre_evento_establecimiento'] ? ' · ' . $s['nombre_evento_establecimiento'] : '')];
        }
        if ($modulo === 'servicio') {
            return $d + ['direccion' => 'Dirección de Atención a Emergencias (DAE)', 'tramite' => $s['tipo_nombre'], 'solicitante' => $s['sol_nombre']];
        }
        return $d + ['direccion' => 'Dirección de Reducción de Riesgos (DRR)', 'tramite' => Reduccion::titulo($s),
                     'solicitante' => $s['sol_nombre'] ?: $s['contacto_nombre'],
                     'detalle' => (int) $s['personas'] . ' persona(s) × $' . number_format((float) $s['pago_precio'], 2)];
    }

    /**
     * Hoja para imprimir la orden de pago (página sola, sin el diseño del portal).
     * $pago: folio, direccion, tramite, solicitante, monto, concepto, referencia, limite, donde, detalle (opcional), volver (URL)
     */
    public static function imprimir(array $pago, ?array $fac): void
    {
        $fac = $fac && (int) $fac['requiere'] === 1 ? $fac : null;
        require __DIR__ . '/../views/pago/imprimir.php';
        exit;
    }
}
