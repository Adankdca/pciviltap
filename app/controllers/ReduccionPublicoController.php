<?php
/**
 * PORTAL · Dirección de Reducción de Riesgos (DRR): capacitaciones y comités de Protección Civil en las colonias.
 * El ciudadano ve los requisitos, solicita, recibe folio y clave, y da seguimiento: sube lo que se le pide,
 * paga, y descarga sus constancias (capacitación) o el documento validado (comité).
 * La consulta con folio + clave es la misma de los trámites (tramite/consulta reconoce los folios DRR-).
 */
class ReduccionPublicoController extends Controller
{
    public const IMAGENES = ['jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png']];
    public const DOCUMENTOS = self::IMAGENES + ['pdf' => ['application/pdf']];
    private const LADO_MAX_FOTO = 1920;

    private Reduccion $drr;

    public function __construct()
    {
        $this->drr = new Reduccion();
    }

    /** Las dos solicitudes con sus requisitos y los tipos de capacitación */
    public function index(): void
    {
        $this->vista('reduccion/index', [
            'activo' => 'tramites', 'titulo' => 'Capacitaciones y comités',
            'tipos' => $this->drr->tiposCapacitacion(true), 'aj' => $this->drr->ajustes(),
        ]);
    }

    /** Formulario ?tipo=capacitacion|comite y su registro */
    public function solicitar(): void
    {
        $tipo = (string) ($_GET['tipo'] ?? ($_POST['tipo'] ?? ''));
        if (!isset(Reduccion::TIPOS[$tipo])) {
            flash('warning', 'Elige lo que quieres solicitar.');
            $this->redirigir('reduccion');
        }
        $aj = $this->drr->ajustes();
        $tipos = $this->drr->tiposCapacitacion(true);
        $errores = [];
        $d = ['capacitacion_tipo_id' => (int) ($_GET['capacitacion'] ?? 0), 'municipio' => 'Tapachula', 'sol_persona' => 'moral'];
        $integrantes = [];
        $ret = ['oficio' => null, 'ine' => [], 'errores' => []];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verificar_csrf();
            // Primero se guardan los archivos que vienen (o los que ya se habían adjuntado), así un error
            // de captura no obliga a volver a subirlos.
            $ret = $this->retenerArchivos($tipo);
            [$d, $integrantes, $errores] = $this->validar($_POST, $tipo, $tipos, (int) $aj['comite_max_integrantes'], $ret);
            $errores = array_merge($ret['errores'], $errores);
            if (!$errores) {
                $guardados = [];
                if ($tipo === 'capacitacion') {
                    $guardados[] = $ret['oficio'][1];
                } else {
                    foreach ($integrantes as $i => $it) {
                        $g = $ret['ine'][$it['fila']][1];
                        $g[5] = $i;
                        $guardados[] = $g;
                    }
                }
                $usados = array_merge($ret['oficio'] ? [$ret['oficio'][0]] : [], array_column(array_values($ret['ine']), 0));
                $this->soltarRetenidos($usados);
                $r = $this->drr->registrar($tipo, $d, $integrantes, $guardados);
                session_regenerate_id(true);
                $_SESSION['drr'][$r['folio']] = true;
                $_SESSION['clave_drr'] = $r['clave'];
                $s = $this->drr->porId($r['id']);
                Correo::enviar($s['contacto_correo'], 'Solicitud registrada ' . $s['folio'],
                    '<p>Hola ' . e($s['contacto_nombre']) . ':</p><p>Registramos tu solicitud de <b>' . e(Reduccion::titulo($s)) . '</b>.</p>'
                    . '<table cellpadding="6"><tr><td>Folio</td><td><b style="font-size:17px">' . e($s['folio']) . '</b></td></tr>'
                    . '<tr><td>Clave de acceso</td><td><b style="font-size:17px;letter-spacing:1px">' . e($r['clave']) . '</b></td></tr></table>'
                    . '<p>' . e(Reduccion::avisoEnProceso($s)) . '</p>'
                    . '<p>Consulta el avance en ' . e(BASE_URL) . 'index.php?r=tramite/consulta</p>');
                $this->redirigir('reduccion/registrado', ['folio' => $r['folio']]);
            }
        } else {
            $this->soltarRetenidos();      // formulario nuevo: se borran los adjuntos de un intento anterior
        }
        // Para la vista: qué archivo quedó adjunto en el oficio y en cada renglón de integrantes
        $adjuntos = ['oficio' => $ret['oficio'] ? [$ret['oficio'][0], $ret['oficio'][1][2]] : null, 'ine' => []];
        foreach ($integrantes as $i => $it) {
            if (isset($ret['ine'][$it['fila']])) $adjuntos['ine'][$i] = [$ret['ine'][$it['fila']][0], $ret['ine'][$it['fila']][1][2]];
        }
        $this->vista('reduccion/solicitar', [
            'activo' => 'tramites', 'titulo' => $tipo === 'capacitacion' ? 'Solicitud de capacitación' : 'Solicitud para conformar un comité',
            'miga' => ['Capacitaciones y comités', url('reduccion')],
            'tipo' => $tipo, 'tipos' => $tipos, 'aj' => $aj, 'd' => $d, 'integrantes' => $integrantes, 'errores' => $errores, 'adjuntos' => $adjuntos,
            'scripts' => ['js/reduccion.js'],
        ]);
    }

    /** Acuse: folio y clave (la clave solo se ve en este momento) */
    public function registrado(): void
    {
        $s = $this->conAcceso();
        $clave = $_SESSION['clave_drr'] ?? null;
        unset($_SESSION['clave_drr']);
        $this->vista('reduccion/registrado', ['activo' => 'tramites', 'titulo' => 'Solicitud registrada', 's' => $s, 'clave' => $clave,
                                              'aj' => $this->drr->ajustes(), 'integrantes' => $this->drr->integrantes((int) $s['id'])]);
    }

    /** Seguimiento del solicitante */
    public function ver(): void
    {
        $s = $this->conAcceso();
        $this->vista('reduccion/ver', [
            'activo' => 'tramites', 'titulo' => 'Mi solicitud ' . $s['folio'],
            's' => $s, 'archivos' => array_values(array_filter($this->drr->archivos((int) $s['id']), [Reduccion::class, 'archivoPublico'])),
            'integrantes' => $this->drr->integrantes((int) $s['id']),
            'participantes' => $s['cons_emitidas_en'] ? $this->drr->participantes((int) $s['id']) : [],
            'historial' => $this->drr->seguimiento((int) $s['id'], true),
            'aviso' => in_array($s['estatus'], ['con_observaciones', 'pago_pendiente', 'no_procede', 'cancelado'], true) ? $this->drr->ultimoAviso($s) : null,
            'carga' => Reduccion::CARGAS_SOLICITANTE[$s['estatus']] ?? null,
            'aj' => $this->drr->ajustes(),
        ]);
    }

    /** POST: el solicitante sube lo que le toca (correcciones, comprobante de pago) */
    public function subir(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirigir('reduccion');
        verificar_csrf();
        $s = $this->conAcceso();
        $carga = Reduccion::CARGAS_SOLICITANTE[$s['estatus']] ?? null;
        if (!$carga) {
            flash('warning', 'En este momento tu solicitud no necesita archivos.');
            $this->redirigir('reduccion/ver', ['folio' => $s['folio']]);
        }
        $lista = archivos_multiples($_FILES['archivos'] ?? null);
        $comentario = mb_substr(trim((string) ($_POST['comentario'] ?? '')), 0, 2000);
        $error = null;
        if (!$lista && !($carga[0] === 'documento' && $comentario !== '')) $error = 'Selecciona al menos un archivo.';
        if (count($lista) > 10) $error = 'Puedes subir hasta 10 archivos a la vez.';
        $guardados = [];
        foreach ($error ? [] : $lista as $f) {
            $r = $this->guardar($f, $carga[0]);
            if (is_string($r)) { $error = $f['name'] . ': ' . $r; break; }
            $guardados[] = $r;
        }
        if ($error) {
            foreach ($guardados as $g) @unlink(STORAGE_PATH . '/' . $g[1]);
            flash('danger', $error);
            $this->redirigir('reduccion/ver', ['folio' => $s['folio']]);
        }
        $this->drr->cargaSolicitante($s, $guardados, $comentario);
        flash('success', 'Listo, se envió a la Dirección de Reducción de Riesgos.');
        $this->redirigir('reduccion/ver', ['folio' => $s['folio']]);
    }

    /** GET: archivo de la solicitud que el solicitante puede ver (?folio=&id=, &ver=1) */
    public function archivo(): void
    {
        $s = $this->conAcceso();
        $a = $this->drr->archivo((int) ($_GET['id'] ?? 0));
        if (!$a || (int) $a['solicitud_id'] !== (int) $s['id'] || !Reduccion::archivoPublico($a)) {
            http_response_code(404);
            exit('Archivo no disponible.');
        }
        servir_archivo($a['archivo'], $a['mime'], $a['nombre'], !empty($_GET['ver']));
    }

    /** GET: constancias en PDF (?folio=, &p=participante para una sola) — solo ya emitidas */
    public function constancias(): void
    {
        // Solo las constancias YA FIRMADAS que el área subió y decidió entregar en digital, una por persona.
        $s = $this->conAcceso();
        $p = $this->drr->participante((int) ($_GET['p'] ?? 0));
        if (!$s['cons_emitidas_en'] || !(int) $s['cons_digital'] || !in_array($s['estatus'], ['constancias_emitidas', 'concluido'], true)
            || !$p || (int) $p['solicitud_id'] !== (int) $s['id'] || !$p['firmada_archivo']) {
            flash('warning', 'Esa constancia no está disponible.');
            $this->redirigir('reduccion/ver', ['folio' => $s['folio']]);
        }
        $ext = pathinfo($p['firmada_nombre'], PATHINFO_EXTENSION) ?: 'pdf';
        $nombre = preg_replace('/[^\p{L}\p{N} ._-]/u', '', 'Constancia ' . $s['folio'] . ' - ' . $p['nombre']) . '.' . $ext;
        servir_archivo($p['firmada_archivo'], $p['firmada_mime'], $nombre, false);
    }

    public function salir(): void
    {
        unset($_SESSION['drr']);
        flash('success', 'Cerraste la consulta de tu solicitud.');
        $this->redirigir('tramite/consulta');
    }

    // ------------------------------------------------------------------

    /** Genera y envía el PDF de las constancias (todas o la del participante $pid). Lo usa también el panel */
    public static function enviarConstancias(Reduccion $drr, array $s, int $pid = 0, bool $descargar = true): void
    {
        $lista = $drr->participantes((int) $s['id']);
        if ($pid) $lista = array_values(array_filter($lista, fn($p) => (int) $p['id'] === $pid));
        if (!$lista) {
            http_response_code(404);
            exit('No hay participantes capturados.');
        }
        $pdf = ConstanciaPdf::generar($drr->datosConstancia($s), array_column($lista, 'nombre'));
        $nombre = 'Constancia' . (count($lista) > 1 ? 's' : '') . ' ' . $s['folio'] . (count($lista) === 1 ? ' - ' . $lista[0]['nombre'] : '') . '.pdf';
        $nombre = preg_replace('/[^\p{L}\p{N} ._-]/u', '', $nombre);
        header('Content-Type: application/pdf');
        header('Content-Length: ' . strlen($pdf));
        header('Content-Disposition: ' . ($descargar ? 'attachment' : 'inline') . '; filename="' . $nombre . '"; filename*=UTF-8\'\'' . rawurlencode($nombre));
        header('Cache-Control: private, no-store');
        echo $pdf;
        exit;
    }

    /** Valida los datos. Devuelve [datos limpios, integrantes, errores] */
    private function validar(array $p, string $tipo, array $tipos, int $maxIntegrantes, array $ret): array
    {
        $t = fn($k, $max = 250) => mb_substr(trim(preg_replace('/\s+/u', ' ', (string) ($p[$k] ?? ''))), 0, $max);
        $d = ['sol_nombre' => $t('sol_nombre', 200), 'sol_rfc' => strtoupper(str_replace([' ', '-'], '', $t('sol_rfc', 20))) ?: null,
              'domicilio' => $t('domicilio'), 'colonia' => $t('colonia', 120) ?: null, 'localidad' => $t('localidad', 120) ?: null,
              'contacto_nombre' => $t('contacto_nombre', 200), 'contacto_telefono' => preg_replace('/\D/', '', (string) ($p['contacto_telefono'] ?? '')),
              'contacto_correo' => mb_strtolower($t('contacto_correo', 150)),
              'descripcion' => mb_substr(trim(str_replace("\r", '', (string) ($p['descripcion'] ?? ''))), 0, 3000) ?: null];
        $e = [];
        $rfcValido = fn($r) => (bool) preg_match('/^[A-ZÑ&]{3,4}\d{6}[A-Z0-9]{3}$/u', (string) $r);
        if (mb_strlen($d['contacto_nombre']) < 5) $e[] = 'Escribe el nombre completo de la persona de contacto.';
        if (strlen($d['contacto_telefono']) !== 10) $e[] = 'El teléfono debe tener 10 dígitos.';
        if (!filter_var($d['contacto_correo'], FILTER_VALIDATE_EMAIL)) $e[] = 'Escribe un correo electrónico válido: ahí te avisaremos del avance.';
        if ($d['domicilio'] === '') $e[] = 'Escribe la dirección.';
        if (empty($p['acepto'])) $e[] = 'Debes aceptar el aviso de privacidad.';
        $integrantes = [];

        if ($tipo === 'capacitacion') {
            $d['sol_persona'] = ($p['sol_persona'] ?? '') === 'fisica' ? 'fisica' : 'moral';
            $d['capacitacion_tipo_id'] = (int) ($p['capacitacion_tipo_id'] ?? 0);
            $d['personas'] = ctype_digit((string) ($p['personas'] ?? '')) ? (int) $p['personas'] : 0;
            $d['municipio'] = null;
            if (mb_strlen($d['sol_nombre']) < 3) $e[] = $d['sol_persona'] === 'moral' ? 'Escribe la razón social de la empresa o institución.' : 'Escribe el nombre completo de la persona física.';
            if (!$d['sol_rfc']) $e[] = 'Escribe el RFC.';
            elseif (!$rfcValido($d['sol_rfc']) || strlen($d['sol_rfc']) !== ($d['sol_persona'] === 'moral' ? 12 : 13)) {
                $e[] = 'El RFC no es válido (' . ($d['sol_persona'] === 'moral' ? '12 caracteres para persona moral' : '13 caracteres para persona física') . ').';
            }
            if ($d['localidad'] === null) $e[] = 'Indica la localidad.';
            $elegido = null;
            foreach ($tipos as $tc) if ((int) $tc['id'] === $d['capacitacion_tipo_id']) $elegido = $tc;
            if (!$elegido) $e[] = 'Elige el tipo de capacitación.';
            if ($d['personas'] < 1) $e[] = 'Indica cuántas personas recibirán la capacitación.';
            elseif ($elegido && $elegido['max_personas'] && $d['personas'] > (int) $elegido['max_personas']) {
                $e[] = 'Esta capacitación es para un máximo de ' . (int) $elegido['max_personas'] . ' personas por grupo.';
            }
            if (!$ret['oficio'] && !$this->tieneErrorDe($ret, 'Oficio')) $e[] = 'Sube el oficio dirigido al titular de la Secretaría.';
            return [$d, $integrantes, $e];
        }

        // Comité
        $d['sol_persona'] = null;
        $d['sol_nombre'] = $d['contacto_nombre'];
        $d['municipio'] = $t('municipio', 100);
        $d['capacitacion_tipo_id'] = null;
        $d['personas'] = null;
        if ($d['sol_rfc'] && !$rfcValido($d['sol_rfc'])) $e[] = 'El RFC no es válido.';
        if (!$d['colonia']) $e[] = 'Escribe la colonia donde se conformará el comité.';
        if ($d['municipio'] === '') $e[] = 'Escribe el municipio.';
        if (!$d['descripcion']) $e[] = 'Describe tu solicitud: por qué quieren conformar el comité.';
        $nombres = (array) ($p['int_nombre'] ?? []);
        $tels = (array) ($p['int_telefono'] ?? []);
        foreach ($nombres as $i => $n) {
            $n = mb_substr(trim(preg_replace('/\s+/u', ' ', (string) $n)), 0, 200);
            $tel = preg_replace('/\D/', '', (string) ($tels[$i] ?? ''));
            $tieneIne = isset($ret['ine'][$i]);
            $ineConError = !empty($_FILES['int_ine']['name'][$i]) && !$tieneIne;
            if ($n === '' && $tel === '' && !$tieneIne) continue;          // renglón vacío
            $integrantes[] = ['nombre' => $n, 'telefono' => $tel, 'fila' => $i];
            $num = count($integrantes);
            if (mb_strlen($n) < 5) $e[] = "Integrante $num: escribe su nombre completo.";
            if ($tel !== '' && strlen($tel) !== 10) $e[] = "Integrante $num: el teléfono debe tener 10 dígitos.";
            if (!$tieneIne && !$ineConError) $e[] = "Integrante $num: sube su INE.";
        }
        if (!$integrantes) $e[] = 'Agrega a los integrantes del comité con su INE.';
        if (count($integrantes) > $maxIntegrantes) $e[] = "El comité puede tener como máximo $maxIntegrantes integrantes.";
        return [$d, $integrantes, $e];
    }

    /** Guarda los archivos del formulario. Devuelve [guardados, errores]; cada guardado lleva al final el índice del integrante */
    /**
     * Guarda en storage los archivos del formulario y los "retiene" en la sesión con una ficha (token).
     * Si el formulario regresa con errores, cada ficha viaja en un campo oculto y el archivo no se vuelve a subir.
     * Devuelve ['oficio' => [token, archivo]|null, 'ine' => [fila => [token, archivo]], 'errores' => [...]]
     */
    private function retenerArchivos(string $tipo): array
    {
        $_SESSION['drr_retenidos'] ??= [];
        $res = ['oficio' => null, 'ine' => [], 'errores' => []];
        $tomar = function (?array $f, string $previo, string $tipoArchivo, string $etiqueta) use (&$res) {
            if ($f && ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $g = $this->guardar($f, $tipoArchivo);
                if (is_string($g)) {
                    $res['errores'][] = $etiqueta . ': ' . $g;
                    return null;
                }
                if ($previo !== '' && isset($_SESSION['drr_retenidos'][$previo])) $this->soltarRetenidos([], [$previo]);
                $token = bin2hex(random_bytes(12));
                $_SESSION['drr_retenidos'][$token] = $g;
                return [$token, $g];
            }
            return ($previo !== '' && isset($_SESSION['drr_retenidos'][$previo])) ? [$previo, $_SESSION['drr_retenidos'][$previo]] : null;
        };
        if ($tipo === 'capacitacion') {
            $res['oficio'] = $tomar($_FILES['oficio'] ?? null, (string) ($_POST['oficio_tmp'] ?? ''), 'oficio', 'Oficio');
            return $res;
        }
        $previos = (array) ($_POST['int_ine_tmp'] ?? []);
        foreach ((array) ($_POST['int_nombre'] ?? []) as $i => $nombre) {
            $f = isset($_FILES['int_ine']['name'][$i]) ? [
                'name' => $_FILES['int_ine']['name'][$i], 'type' => $_FILES['int_ine']['type'][$i], 'tmp_name' => $_FILES['int_ine']['tmp_name'][$i],
                'error' => $_FILES['int_ine']['error'][$i], 'size' => $_FILES['int_ine']['size'][$i]] : null;
            $etiqueta = 'INE' . (trim((string) $nombre) !== '' ? ' de ' . trim((string) $nombre) : ' del integrante ' . ($i + 1));
            $t = $tomar($f, (string) ($previos[$i] ?? ''), 'ine', $etiqueta);
            if ($t) $res['ine'][$i] = $t;
        }
        return $res;
    }

    /**
     * Libera archivos retenidos en la sesión. Sin $soloEstos: borra del disco todos los que no estén en $conservar
     * (los conservados ya pasaron a la solicitud). Con $soloEstos: borra solo esos.
     */
    private function soltarRetenidos(array $conservar = [], ?array $soloEstos = null): void
    {
        foreach ($soloEstos ?? array_keys($_SESSION['drr_retenidos'] ?? []) as $token) {
            $g = $_SESSION['drr_retenidos'][$token] ?? null;
            if ($g && !in_array($token, $conservar, true)) @unlink(STORAGE_PATH . '/' . $g[1]);
            unset($_SESSION['drr_retenidos'][$token]);
        }
    }

    private function tieneErrorDe(array $ret, string $etiqueta): bool
    {
        foreach ($ret['errores'] as $e) if (str_starts_with($e, $etiqueta . ':')) return true;
        return false;
    }

    /** Guarda un archivo en storage/drr/AAAA. Devuelve [tipo, rel, nombre, mime, tamaño] o el error */
    private function guardar(array $f, string $tipo)
    {
        $r = subir_archivo($f, 'drr/' . date('Y'), self::DOCUMENTOS, $tipo . '_');
        if (is_string($r)) return $r;
        $ruta = STORAGE_PATH . '/' . $r[0];
        if (in_array($r[2], ['image/jpeg', 'image/png'], true)) reducir_imagen($ruta, $r[2], self::LADO_MAX_FOTO);
        clearstatcache(true, $ruta);
        return [$tipo, $r[0], $r[1], $r[2], (int) filesize($ruta)];
    }

    /** Solicitud del ?folio= si esta sesión tiene acceso; si no, a la consulta */
    /** POST: guarda "Requiere factura" y lleva a la orden de pago para imprimir */
    public function factura(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirigir('tramite/consulta');
        verificar_csrf();
        $s = $this->conAcceso();
        $editable = in_array($s['estatus'], ['pago_pendiente', 'pago_enviado'], true) && $s['pago_monto'] !== null;
        header('Location: ' . (new Facturacion())->recibir('drr', $s, $editable, 'reduccion/ver', 'reduccion/orden-pago'));
        exit;
    }

    /** GET: orden de pago para imprimir */
    public function ordenPago(): void
    {
        $s = $this->conAcceso();
        if ($s['pago_monto'] === null || !in_array($s['estatus'], ['pago_pendiente', 'pago_enviado'], true)) {
            $this->redirigir('reduccion/ver', ['folio' => $s['folio']]);
        }
        Facturacion::imprimir(Facturacion::datosPago('drr', $s, url('reduccion/ver', ['folio' => $s['folio'], '#' => 'orden-pago'])),
            (new Facturacion())->obtener('drr', (int) $s['id']));
    }

    private function conAcceso(): array
    {
        $folio = strtoupper(trim((string) ($_GET['folio'] ?? ($_POST['folio'] ?? ''))));
        if ($folio === '' || empty($_SESSION['drr'][$folio])) {
            $this->redirigir('tramite/consulta', $folio !== '' ? ['folio' => $folio] : []);
        }
        $s = $this->drr->porFolio($folio);
        if (!$s) {
            unset($_SESSION['drr'][$folio]);
            $this->redirigir('tramite/consulta');
        }
        return $s;
    }
}
