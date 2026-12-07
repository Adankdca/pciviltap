<?php
/**
 * CURSOS EN EL PORTAL (público) — cursantes.
 * Catálogo → registro (usuario = correo; la contraseña se genera y se envía por correo) →
 * inicio de sesión → inscripción → guía de estudio y examen de cada módulo (una sola vez) →
 * al terminar, calificación por correo. El personal envía después el resultado y la constancia.
 * La sesión del cursante ($_SESSION['cursante']) es independiente de la del personal.
 */
class CursoPublicoController extends Controller
{
    private Curso $cursos;

    public function __construct()
    {
        $this->cursos = new Curso();
    }

    // ------------------------------------------------------------------
    //  Catálogo
    // ------------------------------------------------------------------

    public function index(): void
    {
        $c = $this->cursante();
        $mis = $c ? array_column($this->cursos->misCursos((int) $c['id']), null, 'curso_id') : [];
        $this->vista('cursos/index', [
            'activo' => 'cursos', 'titulo' => 'Cursos', 'lista' => $this->cursos->cursosPublicos(), 'cursante' => $c, 'mis' => $mis,
        ]);
    }

    public function ver(): void
    {
        $curso = $this->cursoPublico();
        $c = $this->cursante();
        $this->vista('cursos/ver', [
            'activo' => 'cursos', 'titulo' => $curso['nombre'], 'miga' => ['Cursos', url('cursos')],
            'curso' => $curso, 'modulos' => $this->modulosConPreguntas((int) $curso['id']), 'cursante' => $c,
            'insc' => $c ? $this->cursos->inscripcionDe((int) $curso['id'], (int) $c['id']) : null,
        ]);
    }

    // ------------------------------------------------------------------
    //  Cuenta del cursante
    // ------------------------------------------------------------------

    /** GET formulario / POST alta: se genera la contraseña y se envía por correo */
    public function registro(): void
    {
        if ($this->cursante()) $this->redirigir('cursos/mis-cursos');
        $d = ['nombre' => '', 'curp' => '', 'correo' => '', 'telefono' => '', 'institucion' => '', 'municipio' => ''];
        $errores = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verificar_csrf();
            $d = array_merge($d, array_intersect_key($_POST, $d));
            if (empty($_POST['acepto'])) {
                $errores[] = 'Debes aceptar el aviso de privacidad.';
            } else {
                $clave = Usuario::passwordTemporal();
                [$id, $errores] = $this->cursos->registrarCursante($d, password_hash($clave, PASSWORD_BCRYPT));
                if ($id) {
                    $c = $this->cursos->cursante($id);
                    Correo::enviar($c['correo'], 'Tu cuenta para los cursos de Protección Civil',
                        '<p>Hola ' . e($c['nombre']) . ':</p><p>Tu cuenta quedó registrada. Con estos datos entras a tus cursos:</p>'
                        . '<table style="border-collapse:collapse;margin:10px 0"><tr><td style="padding:4px 12px 4px 0;color:#9a9caa">Usuario</td><td><b>' . e($c['correo']) . '</b></td></tr>'
                        . '<tr><td style="padding:4px 12px 4px 0;color:#9a9caa">Contraseña</td><td><b style="font-size:17px;letter-spacing:1px">' . e($clave) . '</b></td></tr></table>'
                        . '<p><a href="' . e(url('cursos/acceso')) . '" style="background:#8c1d24;color:#fff;padding:10px 18px;border-radius:20px;text-decoration:none">Entrar a mis cursos</a></p>'
                        . '<p style="color:#9a9caa;font-size:13px">Te recomendamos cambiar la contraseña en "Mi cuenta" al entrar.</p>');
                    Bitacora::registrar(null, 'cursante.registro', $c['correo']);
                    $_SESSION['cursante_aviso'] = $c['correo'];
                    $this->redirigir('cursos/acceso', isset($_GET['curso']) ? ['curso' => (int) $_GET['curso']] : []);
                }
            }
        }
        $this->vista('cursos/registro', ['activo' => 'cursos', 'titulo' => 'Registro para cursos', 'miga' => ['Cursos', url('cursos')],
                                         'd' => $d, 'errores' => $errores]);
    }

    /** GET formulario / POST inicio de sesión (con límite de intentos) */
    public function acceso(): void
    {
        if ($this->cursante()) $this->redirigir('cursos/mis-cursos');
        $error = null;
        $correo = '';
        $bloqueo = $_SESSION['cursante_bloqueo'] ?? ['n' => 0, 'hasta' => 0];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verificar_csrf();
            $correo = strtolower(trim((string) ($_POST['correo'] ?? '')));
            if ($bloqueo['hasta'] > time()) {
                $error = 'Demasiados intentos. Espera unos minutos e inténtalo de nuevo.';
            } else {
                $c = $this->cursos->cursantePorCorreo($correo);
                if ($c && (int) $c['activo'] && password_verify((string) ($_POST['password'] ?? ''), $c['password'])) {
                    session_regenerate_id(true);
                    unset($_SESSION['cursante_bloqueo']);
                    $_SESSION['cursante'] = ['id' => (int) $c['id'], 'nombre' => $c['nombre'], 'correo' => $c['correo']];
                    $this->cursos->registrarAccesoCursante((int) $c['id']);
                    $cursoId = (int) ($_POST['curso'] ?? 0);
                    $this->redirigir($cursoId ? 'cursos/ver' : 'cursos/mis-cursos', $cursoId ? ['id' => $cursoId] : []);
                }
                $bloqueo['n']++;
                if ($bloqueo['n'] >= 5) $bloqueo = ['n' => 0, 'hasta' => time() + 300];
                $_SESSION['cursante_bloqueo'] = $bloqueo;
                $error = 'Correo o contraseña incorrectos.';
            }
        }
        $aviso = $_SESSION['cursante_aviso'] ?? null;
        unset($_SESSION['cursante_aviso']);
        $this->vista('cursos/acceso', ['activo' => 'cursos', 'titulo' => 'Entrar a mis cursos', 'miga' => ['Cursos', url('cursos')],
                                       'error' => $error, 'correo' => $correo ?: ($aviso ?? ''), 'aviso' => $aviso,
                                       'cursoId' => (int) ($_GET['curso'] ?? ($_POST['curso'] ?? 0))]);
    }

    /** POST: genera una contraseña nueva y la envía (no revela si el correo existe) */
    public function recuperar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirigir('cursos/acceso');
        verificar_csrf();
        $c = $this->cursos->cursantePorCorreo((string) ($_POST['correo'] ?? ''));
        if ($c && (int) $c['activo']) {
            $clave = Usuario::passwordTemporal();
            $this->cursos->cambiarPasswordCursante((int) $c['id'], password_hash($clave, PASSWORD_BCRYPT));
            Correo::enviar($c['correo'], 'Tu nueva contraseña para los cursos',
                '<p>Hola ' . e($c['nombre']) . ':</p><p>Generamos una contraseña nueva para tu cuenta:</p>'
                . '<p style="font-size:18px"><b style="letter-spacing:1px">' . e($clave) . '</b></p>'
                . '<p>Entra en <a href="' . e(url('cursos/acceso')) . '">' . e(url('cursos/acceso')) . '</a>. Si no la pediste, avísanos.</p>');
            Bitacora::registrar(null, 'cursante.recuperar', $c['correo']);
        }
        flash('success', 'Si el correo está registrado, te enviamos una contraseña nueva. Revisa también la carpeta de spam.');
        $this->redirigir('cursos/acceso');
    }

    public function salir(): void
    {
        unset($_SESSION['cursante']);
        $this->redirigir('cursos');
    }

    /** Mi cuenta: datos y cambio de contraseña */
    public function cuenta(): void
    {
        $c = $this->exigirCursante();
        $errores = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verificar_csrf();
            $db = $this->cursos->cursante((int) $c['id']);
            $nueva = (string) ($_POST['nueva'] ?? '');
            if (!password_verify((string) ($_POST['actual'] ?? ''), $db['password'])) $errores[] = 'La contraseña actual no es correcta.';
            if ($e = Usuario::validarPassword($nueva)) $errores[] = $e;
            if ($nueva !== ($_POST['confirmar'] ?? '')) $errores[] = 'La confirmación no coincide.';
            if (!$errores) {
                $this->cursos->cambiarPasswordCursante((int) $c['id'], password_hash($nueva, PASSWORD_BCRYPT));
                flash('success', 'Tu contraseña se cambió correctamente.');
                $this->redirigir('cursos/mis-cursos');
            }
        }
        $this->vista('cursos/cuenta', ['activo' => 'cursos', 'titulo' => 'Mi cuenta', 'miga' => ['Mis cursos', url('cursos/mis-cursos')],
                                       'datos' => $this->cursos->cursante((int) $c['id']), 'errores' => $errores, 'cursante' => $c]);
    }

    // ------------------------------------------------------------------
    //  Estudio y examen
    // ------------------------------------------------------------------

    public function misCursos(): void
    {
        $c = $this->exigirCursante();
        $this->vista('cursos/mis_cursos', ['activo' => 'cursos', 'titulo' => 'Mis cursos', 'miga' => ['Cursos', url('cursos')],
                                           'lista' => $this->cursos->misCursos((int) $c['id']), 'cursante' => $c]);
    }

    /** POST: inscribirse a un curso */
    public function inscribir(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirigir('cursos');
        verificar_csrf();
        $c = $this->exigirCursante();
        $curso = $this->cursoPublico();
        $id = $this->cursos->inscribir((int) $curso['id'], (int) $c['id']);
        flash('success', 'Te inscribiste al curso. Estudia la guía de cada módulo y presenta su examen.');
        $this->redirigir('cursos/estudiar', ['id' => $id]);
    }

    /** Módulos del curso: guía de estudio, examen y calificación de cada uno */
    public function estudiar(): void
    {
        [$c, $insc, $curso] = $this->miInscripcion();
        $modulos = $this->modulosConPreguntas((int) $curso['id']);
        foreach ($modulos as &$m) $m['intento'] = $this->cursos->intentoVigente((int) $insc['id'], (int) $m['id']);
        $this->vista('cursos/estudiar', ['activo' => 'cursos', 'titulo' => $curso['nombre'], 'miga' => ['Mis cursos', url('cursos/mis-cursos')],
                                         'curso' => $curso, 'insc' => $insc, 'modulos' => $modulos, 'cursante' => $c]);
    }

    /** GET: guía de estudio de un módulo (?id=inscripción&n=) o archivo del curso (?id=) */
    public function material(): void
    {
        [, , $curso] = $this->miInscripcion();
        $src = isset($_GET['n']) ? ($this->cursos->modulos((int) $curso['id'])[(int) $_GET['n']] ?? null) : $curso;
        if (!$src || !$src['archivo']) {
            http_response_code(404);
            exit('Archivo no disponible.');
        }
        servir_archivo($src['archivo'], $src['archivo_mime'], $src['archivo_nombre'], !empty($_GET['ver']));
    }

    /** Examen del módulo n: todas las preguntas en una página */
    public function examen(): void
    {
        [$c, $insc, $curso] = $this->miInscripcion();
        $mod = $this->moduloDelCurso($curso, (int) ($_GET['n'] ?? 0), $insc);
        if ($this->cursos->intentoVigente((int) $insc['id'], (int) $mod['id'])) {
            flash('info', 'Ya presentaste el examen de este módulo.');
            $this->redirigir('cursos/estudiar', ['id' => $insc['id']]);
        }
        $this->vista('cursos/examen', ['activo' => 'cursos', 'titulo' => 'Examen · Módulo ' . $mod['numero'],
                                       'miga' => [$curso['nombre'], url('cursos/estudiar', ['id' => $insc['id']])],
                                       'curso' => $curso, 'insc' => $insc, 'mod' => $mod, 'preguntas' => $this->cursos->preguntas((int) $mod['id']),
                                       'cursante' => $c, 'scripts' => ['js/cursos.js']]);
    }

    /** POST: califica el examen; al completar el curso envía la calificación por correo */
    public function enviarExamen(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirigir('cursos/mis-cursos');
        verificar_csrf();
        [$c, $insc, $curso] = $this->miInscripcion();
        $mod = $this->moduloDelCurso($curso, (int) ($_POST['n'] ?? 0), $insc);
        $r = $this->cursos->calificar($insc, $mod, (array) ($_POST['r'] ?? []));
        if (!$r) {
            flash('info', 'Ya presentaste el examen de este módulo.');
            $this->redirigir('cursos/estudiar', ['id' => $insc['id']]);
        }
        $t = $r['intento'];
        $msg = 'Examen del módulo ' . $mod['numero'] . ' terminado: ' . $t['aciertos'] . ' de ' . $t['total'] . ' aciertos (' . number_format($t['calificacion'], 1) . ').';
        if ($r['concluyo']) {
            $fin = $this->cursos->inscripcionDe((int) $curso['id'], (int) $c['id']);
            $aprobado = (int) $fin['aprobado'] === 1;
            Correo::enviar($c['correo'], 'Concluiste el curso ' . $curso['nombre'],
                '<p>Hola ' . e($c['nombre']) . ':</p><p>Terminaste el curso <b>' . e($curso['nombre']) . '</b>.</p>'
                . '<p style="font-size:18px"><b>Calificación final: ' . number_format((float) $fin['calificacion'], 1) . '</b> · '
                . ($aprobado ? '<span style="color:#1b8a5a">Aprobado</span>' : '<span style="color:#c0392b">No aprobado</span>')
                . ' <span style="color:#9a9caa;font-size:13px">(mínimo ' . (int) $curso['calificacion_minima'] . ')</span></p>'
                . '<p>' . ($aprobado ? 'El personal de la Secretaría revisará tu resultado y te enviará tu constancia a este correo.'
                                     : 'El personal de la Secretaría revisará tu resultado y te informará si puedes presentar una nueva oportunidad.') . '</p>');
            $msg .= ' Concluiste el curso con ' . number_format((float) $fin['calificacion'], 1) . ' de calificación; te enviamos el resultado por correo.';
        }
        flash('success', $msg);
        $this->redirigir('cursos/estudiar', ['id' => $insc['id']]);
    }

    /** GET: el cursante descarga su constancia */
    public function certificado(): void
    {
        [, $insc] = $this->miInscripcion();
        if (!$insc['certificado']) $this->redirigir('cursos/mis-cursos');
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file(STORAGE_PATH . '/' . $insc['certificado']) ?: 'application/octet-stream';
        servir_archivo($insc['certificado'], $mime, $insc['certificado_nombre'], !empty($_GET['ver']));
    }

    // ------------------------------------------------------------------

    private function cursante(): ?array
    {
        $c = $_SESSION['cursante'] ?? null;
        if ($c && !(($db = $this->cursos->cursante((int) $c['id'])) && (int) $db['activo'])) {
            unset($_SESSION['cursante']);                 // cuenta desactivada
            return null;
        }
        return $c;
    }

    private function exigirCursante(): array
    {
        $c = $this->cursante();
        if (!$c) {
            flash('info', 'Entra con tu correo y contraseña para continuar.');
            $this->redirigir('cursos/acceso');
        }
        return $c;
    }

    private function cursoPublico(): array
    {
        $curso = $this->cursos->porId((int) ($_GET['id'] ?? ($_POST['curso'] ?? 0)));
        if (!$curso || !(int) $curso['activo']) {
            flash('warning', 'El curso no está disponible.');
            $this->redirigir('cursos');
        }
        return $curso;
    }

    /** Inscripción (?id=) del cursante en sesión: [cursante, inscripción, curso] */
    private function miInscripcion(): array
    {
        $c = $this->exigirCursante();
        $insc = $this->cursos->inscripcion((int) ($_GET['id'] ?? ($_POST['id'] ?? 0)));
        if (!$insc || (int) $insc['cursante_id'] !== (int) $c['id']) {
            flash('warning', 'No encontramos ese curso en tu cuenta.');
            $this->redirigir('cursos/mis-cursos');
        }
        return [$c, $insc, $this->cursos->porId((int) $insc['curso_id'])];
    }

    /** Módulos que ya tienen preguntas (los que cuentan para el curso) */
    private function modulosConPreguntas(int $cursoId): array
    {
        return array_filter($this->cursos->modulos($cursoId), fn($m) => (int) $m['preguntas'] > 0);
    }

    private function moduloDelCurso(array $curso, int $numero, array $insc): array
    {
        $mod = $this->modulosConPreguntas((int) $curso['id'])[$numero] ?? null;
        if (!$mod) {
            flash('warning', 'Ese módulo no tiene examen.');
            $this->redirigir('cursos/estudiar', ['id' => $insc['id']]);
        }
        return $mod;
    }
}
