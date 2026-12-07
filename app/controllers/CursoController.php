<?php
/**
 * CURSOS (panel interno) — personal con el permiso "Administra cursos" y el administrador.
 * Alta del curso, módulos 1 y 2 con su guía de estudio, preguntas de opción múltiple,
 * participantes con sus resultados, nueva oportunidad, certificado y envío del resultado por correo.
 * Rutas: capacitacion/...  (el portal público usa cursos/...).
 */
class CursoController extends Controller
{
    /** Guía de estudio y archivo del curso */
    public const TIPOS_MATERIAL = [
        'pdf'  => ['application/pdf'],
        'doc'  => ['application/msword'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
        'ppt'  => ['application/vnd.ms-powerpoint'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip', 'application/octet-stream'],
        'jpg'  => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png'],
    ];
    /** Certificado o constancia */
    public const TIPOS_CERTIFICADO = ['pdf' => ['application/pdf'], 'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png']];

    private Curso $cursos;
    private array $u;

    public function __construct()
    {
        $this->requiereLogin();
        $this->u = usuario_actual();
        if ($this->u['rol'] !== 'admin' && empty($this->u['administra_cursos'])) {
            flash('danger', 'No tienes permiso para administrar cursos.');
            $this->redirigir(inicio_panel($this->u));
        }
        $this->cursos = new Curso();
    }

    // ------------------------------------------------------------------
    //  Cursos
    // ------------------------------------------------------------------

    public function index(): void
    {
        $this->vista('capacitacion/lista', ['activo' => 'capacitacion', 'titulo' => 'Cursos', 'lista' => $this->cursos->listar()], 'panel');
    }

    public function nuevo(): void
    {
        $this->formulario(null);
    }

    public function editar(): void
    {
        $this->formulario($this->cursoDelRequest());
    }

    private function formulario(?array $curso): void
    {
        $d = $_SESSION['curso_form'] ?? ($curso ?? ['calificacion_minima' => 80, 'activo' => 1]);
        $errores = $_SESSION['curso_errores'] ?? [];
        unset($_SESSION['curso_form'], $_SESSION['curso_errores']);
        $this->vista('capacitacion/form', [
            'activo' => 'capacitacion', 'titulo' => $curso ? 'Editar curso' : 'Nuevo curso',
            'curso' => $curso, 'd' => $d, 'errores' => $errores,
            'modulos' => $curso ? $this->cursos->modulos((int) $curso['id']) : [],
            'scripts' => ['js/capacitacion.js'],
        ], 'panel');
    }

    /** POST: datos del curso y, opcionalmente, su archivo */
    public function guardar(): void
    {
        $this->soloPost();
        $id = (int) ($_POST['id'] ?? 0) ?: null;
        if ($id) $this->cursoDelRequest();
        [$nuevoId, $errores] = $this->cursos->guardar($_POST, (int) $this->u['id'], $id);
        if ($errores) {
            $_SESSION['curso_form'] = $_POST;
            $_SESSION['curso_errores'] = $errores;
            $this->redirigir($id ? 'capacitacion/editar' : 'capacitacion/nuevo', $id ? ['id' => $id] : []);
        }
        $aviso = '';
        if (($_FILES['archivo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $r = subir_archivo($_FILES['archivo'], 'cursos/' . $nuevoId, self::TIPOS_MATERIAL, 'curso_');
            if (is_string($r)) {
                $aviso = ' El archivo no se guardó: ' . $r;
            } else {
                $antes = $this->cursos->ponerArchivo($nuevoId, ...$r);
                if ($antes) @unlink(STORAGE_PATH . '/' . $antes);
            }
        }
        Bitacora::registrar((int) $this->u['id'], $id ? 'curso.editar' : 'curso.crear', trim($_POST['nombre'] ?? ''));
        flash($aviso ? 'warning' : 'success', ($id ? 'Curso actualizado.' : 'Curso creado. Ahora agrega sus módulos.') . $aviso);
        $this->redirigir('capacitacion/editar', ['id' => $nuevoId]);
    }

    // ------------------------------------------------------------------
    //  Módulos y preguntas
    // ------------------------------------------------------------------

    /** Módulo 1 o 2: datos, guía de estudio y preguntas */
    public function modulo(): void
    {
        $curso = $this->cursoDelRequest();
        $numero = (int) ($_GET['n'] ?? 1);
        if ($numero < 1 || $numero > Curso::MAX_MODULOS) $this->redirigir('capacitacion/editar', ['id' => $curso['id']]);
        $mod = $this->cursos->modulos((int) $curso['id'])[$numero] ?? null;
        $editar = isset($_GET['pregunta']) && $mod ? $this->cursos->pregunta((int) $_GET['pregunta']) : null;
        $this->vista('capacitacion/modulo', [
            'activo' => 'capacitacion', 'titulo' => 'Módulo ' . $numero . ' · ' . $curso['nombre'],
            'curso' => $curso, 'numero' => $numero, 'mod' => $mod,
            'preguntas' => $mod ? $this->cursos->preguntas((int) $mod['id']) : [],
            'editar' => $editar && (int) $editar['modulo_id'] === (int) ($mod['id'] ?? 0) ? $editar : null,
            'pform' => $_SESSION['pregunta_form'] ?? null,
            'errores' => $_SESSION['modulo_errores'] ?? [],
            'scripts' => ['js/capacitacion.js'],
        ], 'panel');
        unset($_SESSION['modulo_errores'], $_SESSION['pregunta_form']);
    }

    /** POST: título, descripción y guía de estudio del módulo */
    public function guardarModulo(): void
    {
        $this->soloPost();
        $curso = $this->cursoDelRequest();
        $numero = (int) ($_POST['n'] ?? 0);
        [$modId, $errores] = $this->cursos->guardarModulo((int) $curso['id'], $numero, $_POST);
        if ($errores) {
            $_SESSION['modulo_errores'] = $errores;
            $this->redirigir('capacitacion/modulo', ['id' => $curso['id'], 'n' => $numero]);
        }
        $aviso = '';
        if (($_FILES['guia']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $r = subir_archivo($_FILES['guia'], 'cursos/' . $curso['id'], self::TIPOS_MATERIAL, 'modulo' . $numero . '_');
            if (is_string($r)) {
                $aviso = ' La guía no se guardó: ' . $r;
            } else {
                $antes = $this->cursos->ponerArchivoModulo($modId, ...$r);
                if ($antes) @unlink(STORAGE_PATH . '/' . $antes);
            }
        }
        Bitacora::registrar((int) $this->u['id'], 'curso.modulo', $curso['nombre'] . ' · módulo ' . $numero);
        flash($aviso ? 'warning' : 'success', 'Módulo ' . $numero . ' guardado.' . $aviso);
        $this->redirigir('capacitacion/modulo', ['id' => $curso['id'], 'n' => $numero]);
    }

    /** POST: alta o cambio de una pregunta con sus opciones */
    public function guardarPregunta(): void
    {
        $this->soloPost();
        $curso = $this->cursoDelRequest();
        $numero = (int) ($_POST['n'] ?? 0);
        $mod = $this->cursos->modulos((int) $curso['id'])[$numero] ?? null;
        if (!$mod) {
            flash('warning', 'Guarda primero el título del módulo.');
            $this->redirigir('capacitacion/modulo', ['id' => $curso['id'], 'n' => $numero]);
        }
        $pid = (int) ($_POST['pregunta_id'] ?? 0) ?: null;
        $errores = $this->cursos->guardarPregunta((int) $mod['id'], (string) ($_POST['texto'] ?? ''),
                                                  (array) ($_POST['opciones'] ?? []), $_POST['correcta'] ?? null, $pid);
        $volver = ['id' => $curso['id'], 'n' => $numero];
        if ($errores) {
            $_SESSION['modulo_errores'] = $errores;
            $_SESSION['pregunta_form'] = $_POST;
            $this->redirigir('capacitacion/modulo', $volver + ($pid ? ['pregunta' => $pid] : []));
        }
        flash('success', $pid ? 'Pregunta actualizada.' : 'Pregunta agregada.');
        $this->redirigir('capacitacion/modulo', $volver);
    }

    public function quitarPregunta(): void
    {
        $this->soloPost();
        $curso = $this->cursoDelRequest();
        $this->cursos->quitarPregunta((int) ($_POST['pregunta_id'] ?? 0));
        flash('success', 'Pregunta quitada.');
        $this->redirigir('capacitacion/modulo', ['id' => $curso['id'], 'n' => (int) ($_POST['n'] ?? 1)]);
    }

    /** GET: archivo del curso (?id=) o guía de un módulo (?id=&n=) */
    public function archivo(): void
    {
        $curso = $this->cursoDelRequest();
        $src = isset($_GET['n']) ? ($this->cursos->modulos((int) $curso['id'])[(int) $_GET['n']] ?? null) : $curso;
        if (!$src || !$src['archivo']) {
            http_response_code(404);
            exit('Archivo no disponible.');
        }
        servir_archivo($src['archivo'], $src['archivo_mime'], $src['archivo_nombre'], !empty($_GET['ver']));
    }

    // ------------------------------------------------------------------
    //  Participantes y resultados
    // ------------------------------------------------------------------

    public function participantes(): void
    {
        $curso = $this->cursoDelRequest();
        $this->vista('capacitacion/participantes', [
            'activo' => 'capacitacion', 'titulo' => 'Participantes · ' . $curso['nombre'],
            'curso' => $curso, 'lista' => $this->cursos->participantes((int) $curso['id']),
            'modulos' => $this->cursos->modulos((int) $curso['id']),
        ], 'panel');
    }

    /** Resultado de un cursante: exámenes, respuestas, nueva oportunidad, certificado y envío */
    public function inscripcion(): void
    {
        $i = $this->inscripcionDelRequest();
        $this->vista('capacitacion/inscripcion', [
            'activo' => 'capacitacion', 'titulo' => $i['nombre'],
            'i' => $i, 'intentos' => $this->cursos->intentos((int) $i['id']),
            'scripts' => ['js/capacitacion.js'],
        ], 'panel');
    }

    /** POST: el cursante podrá volver a presentar los exámenes */
    public function habilitar(): void
    {
        $this->soloPost();
        $i = $this->inscripcionDelRequest();
        $this->cursos->habilitarIntento((int) $i['id']);
        Bitacora::registrar((int) $this->u['id'], 'curso.nuevo_intento', $i['correo'] . ' · ' . $i['curso']);
        Correo::enviar($i['correo'], 'Nueva oportunidad en el curso ' . $i['curso'],
            '<p>Hola ' . e($i['nombre']) . ':</p><p>Se te habilitó una nueva oportunidad para presentar los exámenes del curso <b>'
            . e($i['curso']) . '</b>.</p><p>Entra con tu correo y contraseña en <a href="' . e(url('cursos/acceso')) . '">' . e(url('cursos/acceso')) . '</a>.</p>');
        flash('success', 'Se habilitó una nueva oportunidad y se le avisó por correo.');
        $this->redirigir('capacitacion/inscripcion', ['id' => $i['id']]);
    }

    /** POST: subir (o reemplazar) el certificado o constancia */
    public function certificado(): void
    {
        $this->soloPost();
        $i = $this->inscripcionDelRequest();
        $r = subir_archivo($_FILES['certificado'] ?? null, 'certificados/' . $i['id'], self::TIPOS_CERTIFICADO, 'constancia_');
        if (is_string($r)) {
            flash('danger', $r);
        } else {
            $antes = $this->cursos->ponerCertificado((int) $i['id'], $r[0], $r[1], (int) $this->u['id']);
            if ($antes) @unlink(STORAGE_PATH . '/' . $antes);
            Bitacora::registrar((int) $this->u['id'], 'curso.certificado', $i['correo'] . ' · ' . $i['curso']);
            flash('success', 'Constancia guardada. Ahora puedes enviar el resultado por correo.');
        }
        $this->redirigir('capacitacion/inscripcion', ['id' => $i['id']]);
    }

    /** POST: envía al cursante su resultado (y su certificado, si ya se subió) */
    public function enviarResultado(): void
    {
        $this->soloPost();
        $i = $this->inscripcionDelRequest();
        if ($i['estatus'] !== 'concluido') {
            flash('warning', 'El cursante aún no termina el curso.');
            $this->redirigir('capacitacion/inscripcion', ['id' => $i['id']]);
        }
        $nota = trim((string) ($_POST['mensaje'] ?? ''));
        $aprobado = (int) $i['aprobado'] === 1;
        $html = '<p>Hola ' . e($i['nombre']) . ':</p>'
              . '<p>Este es el resultado de tu curso <b>' . e($i['curso']) . '</b>:</p>'
              . '<p style="font-size:18px"><b>Calificación: ' . number_format((float) $i['calificacion'], 1) . '</b> · '
              . ($aprobado ? '<span style="color:#1b8a5a">Aprobado</span>' : '<span style="color:#c0392b">No aprobado</span>')
              . ' <span style="color:#9a9caa;font-size:13px">(mínimo ' . (int) $i['calificacion_minima'] . ')</span></p>'
              . ($nota !== '' ? '<p>' . nl2br(e(mb_substr($nota, 0, 2000))) . '</p>' : '')
              . ($i['certificado'] ? '<p>Adjuntamos tu constancia. También puedes descargarla en <a href="' . e(url('cursos/mis-cursos')) . '">Mis cursos</a>.</p>' : '');
        $adjuntos = $i['certificado'] ? [STORAGE_PATH . '/' . $i['certificado'] => 'Constancia - ' . $i['curso'] . '.' . pathinfo($i['certificado'], PATHINFO_EXTENSION)] : [];
        if (Correo::enviar($i['correo'], 'Resultado del curso ' . $i['curso'], $html, $adjuntos)) {
            $this->cursos->marcarResultadoEnviado((int) $i['id']);
            Bitacora::registrar((int) $this->u['id'], 'curso.resultado_enviado', $i['correo'] . ' · ' . $i['curso']);
            flash('success', 'Resultado enviado a ' . $i['correo'] . '.');
        } else {
            flash('danger', 'No se pudo enviar el correo. Revisa la configuración en app/config/correo.php.');
        }
        $this->redirigir('capacitacion/inscripcion', ['id' => $i['id']]);
    }

    public function descargarCertificado(): void
    {
        $i = $this->inscripcionDelRequest();
        if (!$i['certificado']) $this->redirigir('capacitacion/inscripcion', ['id' => $i['id']]);
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file(STORAGE_PATH . '/' . $i['certificado']) ?: 'application/octet-stream';
        servir_archivo($i['certificado'], $mime, $i['certificado_nombre'], !empty($_GET['ver']));
    }

    // ------------------------------------------------------------------

    private function soloPost(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirigir('capacitacion');
        verificar_csrf();
    }

    private function cursoDelRequest(): array
    {
        $c = $this->cursos->porId((int) ($_GET['id'] ?? ($_POST['id'] ?? 0)));
        if (!$c) {
            flash('danger', 'El curso no existe.');
            $this->redirigir('capacitacion');
        }
        return $c;
    }

    private function inscripcionDelRequest(): array
    {
        $i = $this->cursos->inscripcion((int) ($_GET['id'] ?? ($_POST['id'] ?? 0)));
        if (!$i) {
            flash('danger', 'El registro no existe.');
            $this->redirigir('capacitacion');
        }
        return $i;
    }
}
