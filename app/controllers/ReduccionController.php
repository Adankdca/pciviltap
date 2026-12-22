<?php
/**
 * PANEL DRR · Capacitaciones y comités: bandeja, detalle con acciones, evidencias, participantes,
 * datos y emisión de constancias (PDF), y catálogo (tipos de capacitación, precios, máximos, requisitos, firmante).
 * Lo usan el revisor y el director de la DRR, y el administrador (o quien tenga "También atiende" DRR).
 * El catálogo lo ajusta el director de la DRR (y el administrador).
 */
class ReduccionController extends Controller
{
    private const MAX_EVIDENCIAS = 20;

    private Reduccion $drr;
    private array $u;

    public function __construct()
    {
        $this->requiereRoles(['revisor', 'director', 'admin']);
        $this->u = usuario_actual();
        if (!puede_atender('DRR', $this->u)) {
            $this->redirigir(inicio_panel($this->u));
        }
        $this->drr = new Reduccion();
    }

    /** Bandeja: ?vista=atender|curso|espera|cerrados|todos, &tipo=capacitacion|comite, &q= */
    public function index(): void
    {
        $vista = isset(Reduccion::VISTAS[$_GET['vista'] ?? '']) ? $_GET['vista'] : 'atender';
        $tipo = isset(Reduccion::TIPOS[$_GET['tipo'] ?? '']) ? $_GET['tipo'] : '';
        $texto = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 80);
        $this->vista('drr/solicitudes', [
            'activo' => 'drr/solicitudes', 'titulo' => 'Capacitaciones y comités',
            'lista' => $this->drr->listar($vista, $tipo, $texto), 'conteos' => $this->drr->conteos(),
            'proximos' => $this->drr->proximos(), 'aj' => $this->drr->ajustes(), 'puedeCatalogo' => $this->administra(),
            'vistaActual' => $vista, 'tipo' => $tipo, 'texto' => $texto,   // no 'vista': choca con el parámetro de Controller::vista()
        ], 'panel');
    }

    public function ver(): void
    {
        $s = $this->solicitudDelRequest();
        $this->vista('drr/solicitud', [
            'activo' => 'drr/solicitudes', 'titulo' => $s['folio'],
            's' => $s, 'archivos' => $this->drr->archivos((int) $s['id']),
            'integrantes' => $this->drr->integrantes((int) $s['id']),
            'participantes' => $this->drr->participantes((int) $s['id']),
            'cons' => $this->drr->datosConstancia($s), 'aj' => $this->drr->ajustes(),
            'historial' => $this->drr->seguimiento((int) $s['id']),
            'acciones' => Reduccion::accionesDisponibles($s),
            'estilos' => ['vendors/glightbox/glightbox.min.css'],
            'scripts' => ['vendors/glightbox/glightbox.min.js', 'js/panel.js', 'js/drr.js'],
        ], 'panel');
    }

    /** POST: acción del personal (con archivos: evidencias, acta, documento validado) */
    public function accion(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirigir('drr/solicitudes');
        verificar_csrf();
        $s = $this->solicitudDelRequest();
        $accion = (string) ($_POST['accion'] ?? '');
        $archivos = [];
        $error = null;
        $porAccion = ['autorizar' => ['formato', 'formato_pago'],
                      'registrar_imparticion' => ['evidencias', 'evidencia'], 'enviar_validacion' => ['acta', 'acta'],
                      'registrar_validacion' => ['validacion', 'validacion']];
        if (isset($porAccion[$accion])) {
            [$campo, $tipoArchivo] = $porAccion[$accion];
            $lista = array_slice(archivos_multiples($_FILES[$campo] ?? null), 0, self::MAX_EVIDENCIAS);
            foreach ($lista as $f) {
                $r = $this->guardar($f, $tipoArchivo);
                if (is_string($r)) { $error = $f['name'] . ': ' . $r; break; }
                $archivos[] = $r;
            }
        }
        $errores = $error ? [$error] : $this->drr->ejecutarAccion($s, $accion, $this->u, $_POST, $archivos);
        if ($errores) {
            foreach ($archivos as $a) @unlink(STORAGE_PATH . '/' . $a[1]);
            flash('danger', implode(' ', $errores));
            $this->redirigir('drr/solicitud', ['id' => $s['id']]);
        }
        $nuevo = $this->drr->porId((int) $s['id']);
        if ($accion !== 'nota') {
            Reduccion::notificar($nuevo, $this->drr->seguimiento((int) $s['id'], true)[0]['comentario'] ?? '');
        }
        if ($accion === 'emitir_constancias') {
            Bitacora::registrar((int) $this->u['id'], 'drr.constancias', $s['folio'] . ' · ' . (int) $s['num_participantes'] . ' constancia(s) · '
                . ($nuevo['cons_digital'] ? 'digital' : '') . ($nuevo['cons_digital'] && $nuevo['cons_recoger'] ? ' y ' : '') . ($nuevo['cons_recoger'] ? 'para recoger' : ''));
        }
        flash('success', $accion === 'nota' ? 'Nota agregada.' : 'Listo: ' . Reduccion::CORTO[$nuevo['estatus']] . '.');
        $this->redirigir('drr/solicitud', ['id' => $s['id']]);
    }

    /** POST: el personal agrega evidencias o un documento para el solicitante, sin cambiar el estatus */
    public function adjuntar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirigir('drr/solicitudes');
        verificar_csrf();
        $s = $this->solicitudDelRequest();
        $tipo = in_array($_POST['tipo'] ?? '', ['evidencia', 'documento_area'], true) ? $_POST['tipo'] : 'evidencia';
        $lista = array_slice(archivos_multiples($_FILES['archivos'] ?? null), 0, self::MAX_EVIDENCIAS);
        $guardados = [];
        $error = $lista ? null : 'Selecciona al menos un archivo.';
        foreach ($error ? [] : $lista as $f) {
            $r = $this->guardar($f, $tipo);
            if (is_string($r)) { $error = $f['name'] . ': ' . $r; break; }
            $guardados[] = $r;
        }
        if ($error) {
            foreach ($guardados as $g) @unlink(STORAGE_PATH . '/' . $g[1]);
            flash('danger', $error);
        } else {
            $desc = mb_substr(trim((string) ($_POST['descripcion'] ?? '')), 0, 300) ?: null;
            $this->drr->adjuntarPersonal($s, $tipo, $guardados, (int) $this->u['id'], $desc);
            flash('success', count($guardados) . ' archivo(s) agregado(s)' . ($tipo === 'documento_area' ? '. El solicitante ya puede descargarlo.' : '.'));
        }
        $this->redirigir('drr/solicitud', ['id' => $s['id'], '#' => 'archivos']);
    }

    /** POST: quitar una evidencia o documento que subió el personal (no los del solicitante) */
    public function quitarArchivo(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirigir('drr/solicitudes');
        verificar_csrf();
        $s = $this->solicitudDelRequest();
        $a = $this->drr->archivo((int) ($_POST['archivo'] ?? 0));
        if (!$a || (int) $a['solicitud_id'] !== (int) $s['id'] || $a['subido_por'] === null || !in_array($a['tipo'], ['evidencia', 'documento_area'], true)) {
            flash('warning', 'Ese archivo no se puede quitar.');
        } else {
            $this->drr->quitarArchivo($s, $a, (int) $this->u['id']);
            flash('success', 'Archivo quitado.');
        }
        $this->redirigir('drr/solicitud', ['id' => $s['id'], '#' => 'archivos']);
    }

    /** GET: archivo de una solicitud (?id=archivo, &ver=1) */
    public function archivo(): void
    {
        $a = $this->drr->archivo((int) ($_GET['id'] ?? 0));
        if (!$a) {
            http_response_code(404);
            exit('Archivo no disponible.');
        }
        servir_archivo($a['archivo'], $a['mime'], $a['nombre'], !empty($_GET['ver']));
    }

    /** POST: lista de personas capacitadas (un nombre por renglón) */
    public function participantes(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirigir('drr/solicitudes');
        verificar_csrf();
        $s = $this->solicitudDelRequest();
        $nombres = explode("\n", str_replace("\r", '', (string) ($_POST['nombres'] ?? '')));
        $errores = $this->drr->guardarParticipantes($s, $nombres, (int) $this->u['id']);
        flash($errores ? 'danger' : 'success', $errores ? implode(' ', $errores) : 'Lista de participantes guardada.');
        $this->redirigir('drr/solicitud', ['id' => $s['id'], '#' => 'constancias']);
    }

    /** POST: datos que llevan las constancias */
    public function datosConstancia(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirigir('drr/solicitudes');
        verificar_csrf();
        $s = $this->solicitudDelRequest();
        $errores = $this->drr->guardarDatosConstancia($s, $_POST, (int) $this->u['id']);
        flash($errores ? 'danger' : 'success', $errores ? implode(' ', $errores) : 'Datos de la constancia guardados.');
        $this->redirigir('drr/solicitud', ['id' => $s['id'], '#' => 'constancias']);
    }

    /** GET: PDF de las constancias (?id=, &p=participante, &vista=1 para verlo en el navegador como vista previa) */
    public function constancias(): void
    {
        $s = $this->solicitudDelRequest();
        ReduccionPublicoController::enviarConstancias($this->drr, $s, (int) ($_GET['p'] ?? 0), empty($_GET['vista']));
    }

    /** POST: sube o sustituye la constancia ya firmada de un participante (PDF o imagen) */
    public function firmada(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirigir('drr/solicitudes');
        verificar_csrf();
        $s = $this->solicitudDelRequest();
        $p = $this->participanteDe($s);
        if (!Reduccion::firmadasEditables($s)) {
            flash('warning', 'Las constancias firmadas se suben cuando la capacitación está impartida o con constancias entregadas.');
        } else {
            $r = subir_archivo($_FILES['firmada'] ?? null, 'drr/' . date('Y'), ReduccionPublicoController::DOCUMENTOS, 'constancia_');
            if (is_string($r)) {
                flash('danger', $p['nombre'] . ': ' . $r);
            } else {
                if (in_array($r[2], ['image/jpeg', 'image/png'], true)) reducir_imagen(STORAGE_PATH . '/' . $r[0], $r[2], 2400);
                $this->drr->guardarFirmada($s, $p, $r, (int) $this->u['id']);
                flash('success', 'Constancia firmada de ' . $p['nombre'] . ($p['firmada_archivo'] ? ' sustituida.' : ' guardada.'));
            }
        }
        $this->redirigir('drr/solicitud', ['id' => $s['id'], '#' => 'constancias']);
    }

    /** POST: quita la constancia firmada de un participante (por si tenía un error) */
    public function quitarFirmada(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirigir('drr/solicitudes');
        verificar_csrf();
        $s = $this->solicitudDelRequest();
        $p = $this->participanteDe($s);
        if (!Reduccion::firmadasEditables($s) || !$p['firmada_archivo']) {
            flash('warning', 'Esa constancia no se puede quitar.');
        } else {
            $this->drr->quitarFirmada($s, $p, (int) $this->u['id']);
            flash('success', 'Se quitó la constancia firmada de ' . $p['nombre'] . '.');
        }
        $this->redirigir('drr/solicitud', ['id' => $s['id'], '#' => 'constancias']);
    }

    /** GET: ver o descargar la constancia firmada (?id=solicitud&p=participante&ver=1) */
    public function verFirmada(): void
    {
        $s = $this->solicitudDelRequest();
        $p = $this->participanteDe($s);
        if (!$p['firmada_archivo']) {
            http_response_code(404);
            exit('Aún no se sube la constancia firmada.');
        }
        servir_archivo($p['firmada_archivo'], $p['firmada_mime'], $p['firmada_nombre'], !empty($_GET['ver']));
    }

    /** Catálogo: tipos de capacitación y ajustes de la dirección */
    public function catalogo(): void
    {
        $puede = $this->administra();
        $errores = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verificar_csrf();
            if (!$puede) {
                http_response_code(403);
                exit('Solo el director de la DRR ajusta el catálogo.');
            }
            $que = $_POST['que'] ?? '';
            $errores = $que === 'ajustes' ? $this->drr->guardarAjustes($_POST) : $this->drr->guardarTipoCapacitacion($_POST);
            if (!$errores) {
                flash('success', $que === 'ajustes' ? 'Ajustes guardados.' : 'Capacitación guardada.');
                $this->redirigir('drr/catalogo', ['#' => $que === 'ajustes' ? 'ajustes' : 'tipos']);
            }
        }
        $this->vista('drr/catalogo', ['activo' => 'drr/solicitudes', 'titulo' => 'Catálogo de la DRR',
                                      'tipos' => $this->drr->tiposCapacitacion(), 'aj' => $this->drr->ajustes(),
                                      'puede' => $puede, 'errores' => $errores, 'enviado' => $_POST], 'panel');
    }

    // ------------------------------------------------------------------

    private function administra(): bool
    {
        return $this->u['rol'] === 'admin' || ($this->u['rol'] === 'director' && $this->u['direccion'] === 'DRR');
    }

    private function participanteDe(array $s): array
    {
        $p = $this->drr->participante((int) ($_POST['p'] ?? ($_GET['p'] ?? 0)));
        if (!$p || (int) $p['solicitud_id'] !== (int) $s['id']) {
            flash('warning', 'No se encontró a esa persona en la lista.');
            $this->redirigir('drr/solicitud', ['id' => $s['id'], '#' => 'constancias']);
        }
        return $p;
    }

    private function guardar(?array $f, string $tipo)
    {
        $tipos = in_array($tipo, ['evidencia', 'documento_area', 'formato_pago'], true) ? Documento::TIPOS : ReduccionPublicoController::DOCUMENTOS;
        $r = subir_archivo($f, 'drr/' . date('Y'), $tipos, $tipo . '_');
        if (is_string($r)) return $r;
        $ruta = STORAGE_PATH . '/' . $r[0];
        if (in_array($r[2], ['image/jpeg', 'image/png'], true)) reducir_imagen($ruta, $r[2], 1920);
        clearstatcache(true, $ruta);
        return [$tipo, $r[0], $r[1], $r[2], (int) filesize($ruta)];
    }

    private function solicitudDelRequest(): array
    {
        $s = $this->drr->porId((int) ($_GET['id'] ?? ($_POST['id'] ?? 0)));
        if (!$s) {
            flash('warning', 'No se encontró la solicitud.');
            $this->redirigir('drr/solicitudes');
        }
        return $s;
    }
}
