<?php
/**
 * MÓDULO DE EVENTOS (panel interno): tablero con indicadores, lista con filtros,
 * captura con texto enriquecido, fotos y PDF. Lo usa la DRR; sirve para cualquier dirección
 * que tenga tipos de evento en la tabla evento_tipos.
 */
class EventoController extends Controller
{
    private const EXT_IMAGEN = ['jpg', 'jpeg', 'png'];
    private const EXT_DOC    = ['pdf'];
    private const MAX_ARCHIVOS = 10;          // por cada guardado
    private const LADO_MAX_FOTO = 1920;       // px: las fotos del celular se reducen al guardarlas

    private Evento $eventos;
    private array $u;
    private int $dir;                         // dirección con la que se trabaja

    public function __construct()
    {
        $this->requiereLogin();
        $this->u = usuario_actual();
        $this->eventos = new Evento();

        if ($this->u['rol'] === 'admin') {
            // el administrador elige la dirección (por defecto la primera que tenga eventos)
            $dirs = array_column($this->eventos->direccionesConEventos(), 'id');
            $pedida = (int) ($_GET['dir'] ?? ($_POST['dir'] ?? 0));
            $this->dir = in_array($pedida, array_map('intval', $dirs), true) ? $pedida : (int) ($dirs[0] ?? 0);
        } else {
            // los demás: solo su dirección, y solo si su dirección tiene este módulo
            $tieneModulo = isset(menu_panel($this->u)['eventos']);
            $this->dir = (int) $this->eventos->direccionId($this->u['direccion']);
            if (!$tieneModulo || !$this->dir) {
                $this->redirigir(inicio_panel($this->u));
            }
        }
    }

    // =================================================================
    //  Tablero y lista
    // =================================================================

    /** Tablero: indicadores, eventos por tipo, por mes y los más recientes */
    public function tablero(): void
    {
        $f = $this->filtros();
        $this->vista('eventos/tablero', $this->datosComunes($f) + [
            'activo'  => 'eventos',
            'titulo'  => 'Tablero de eventos',
            'resumen' => $this->eventos->resumen($f),
            'porTipo' => $this->eventos->porTipo($f),
            'porMes'  => $this->eventos->porMes($f),
            'lista'   => array_slice($this->eventos->listar($f, 8), 0, 8),
            'ruta'    => 'eventos',
        ], 'panel');
    }

    public function lista(): void
    {
        $f = $this->filtros();
        $this->vista('eventos/lista', $this->datosComunes($f) + [
            'activo' => 'eventos/lista',
            'titulo' => 'Eventos registrados',
            'lista'  => $this->eventos->listar($f),
            'ruta'   => 'eventos/lista',
        ], 'panel');
    }

    /** Descarga la lista filtrada en CSV (se abre en Excel) */
    public function exportar(): void
    {
        $f = $this->filtros();
        $filas = $this->eventos->listar($f, 10000);
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="eventos_' . $f['desde'] . '_' . $f['hasta'] . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");      // BOM: Excel reconoce los acentos
        fputcsv($out, ['Folio', 'Fecha', 'Tipo', 'Título', 'Colonia / comunidad', 'Tipo de lugar', 'Lugar', 'Asistentes', 'Fotos', 'Documentos', 'Capturó']);
        foreach ($filas as $r) {
            fputcsv($out, ['EV-' . str_pad($r['id'], 5, '0', STR_PAD_LEFT), $r['fecha'], $r['tipo'], $r['titulo'],
                $r['localidad'], Evento::LUGARES[$r['lugar_tipo']] ?? '', $r['lugar_nombre'], $r['asistentes'],
                $r['fotos'], $r['documentos'], $r['capturo']]);
        }
        fclose($out);
        exit;
    }

    // =================================================================
    //  Captura
    // =================================================================

    public function nuevo(): void
    {
        $this->formulario(null, $_SESSION['evento_form'] ?? ['fecha' => date('Y-m-d'), 'localidad_tipo' => 'colonia']);
    }

    public function editar(): void
    {
        $ev = $this->eventoDelRequest();
        $this->exigirEdicion($ev);
        $datos = $_SESSION['evento_form'] ?? array_merge($ev, ['hora' => $ev['hora'] ? substr($ev['hora'], 0, 5) : '']);
        $this->formulario($ev, $datos);
    }

    private function formulario(?array $ev, array $datos): void
    {
        $errores = $_SESSION['evento_errores'] ?? [];
        unset($_SESSION['evento_form'], $_SESSION['evento_errores']);
        $this->vista('eventos/form', [
            'activo'      => $ev ? 'eventos/lista' : 'eventos/nuevo',
            'titulo'      => $ev ? 'Editar evento' : 'Registrar evento',
            'evento'      => $ev,
            'd'           => $datos,
            'errores'     => $errores,
            'tipos'       => $this->eventos->tipos($this->dir),
            'localidades' => $this->eventos->localidades(),
            'archivos'    => $ev ? $this->eventos->archivos((int) $ev['id']) : [],
            'dir'         => $this->dir,
            'estilos'     => ['vendors/quill/quill.snow.css'],
            'scripts'     => ['vendors/quill/quill.min.js', 'js/eventos.js'],
        ], 'panel');
    }

    /** POST: alta o edición, con sus archivos */
    public function guardar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirigir('eventos');
        }
        verificar_csrf();
        $id = (int) ($_POST['id'] ?? 0) ?: null;
        if ($id) {
            $this->exigirEdicion($this->eventoDelRequest());
        }
        $volver = $id ? ['eventos/editar', ['id' => $id, 'dir' => $this->dir]] : ['eventos/nuevo', ['dir' => $this->dir]];

        // Archivos: se validan ANTES de guardar el evento
        [$lista, $error] = $this->archivosRecibidos();
        if ($error) {
            $_SESSION['evento_form'] = $_POST;
            $_SESSION['evento_errores'] = [$error];
            $this->redirigir(...$volver);
        }

        [$nuevoId, $errores] = $this->eventos->guardar($_POST, $this->dir, (int) $this->u['id'], $id);
        if ($errores) {
            $_SESSION['evento_form'] = $_POST;
            $_SESSION['evento_errores'] = $errores;
            $this->redirigir(...$volver);
        }

        $guardados = $this->guardarArchivos($nuevoId, $lista);
        Bitacora::registrar((int) $this->u['id'], $id ? 'evento.editar' : 'evento.crear',
            'EV-' . str_pad($nuevoId, 5, '0', STR_PAD_LEFT) . ($guardados ? " · $guardados archivo(s)" : ''));
        flash('success', $id ? 'Evento actualizado.' : 'Evento registrado.');
        $this->redirigir('eventos/ver', ['id' => $nuevoId, 'dir' => $this->dir]);
    }

    public function ver(): void
    {
        $ev = $this->eventoDelRequest();
        $archivos = $this->eventos->archivos((int) $ev['id']);
        $this->vista('eventos/ver', [
            'activo'    => 'eventos/lista',
            'titulo'    => $ev['titulo'],
            'evento'    => $ev,
            'fotos'     => array_values(array_filter($archivos, fn($a) => $a['tipo'] === 'imagen')),
            'docs'      => array_values(array_filter($archivos, fn($a) => $a['tipo'] === 'documento')),
            'puedeEditar' => $this->puedeEditar($ev),
            'puedeEliminar' => in_array($this->u['rol'], ['director', 'admin'], true),
            'dir'       => $this->dir,
            'estilos'   => ['vendors/glightbox/glightbox.min.css'],
            'scripts'   => ['vendors/glightbox/glightbox.min.js', 'js/eventos.js'],
        ], 'panel');
    }

    /** Muestra (fotos y PDF) o descarga un archivo del evento */
    public function archivo(): void
    {
        $a = $this->eventos->archivo((int) ($_GET['id'] ?? 0));
        if (!$a || ((int) $a['direccion_id'] !== $this->dir && $this->u['rol'] !== 'admin')) {
            http_response_code(404);
            exit('Archivo no encontrado.');
        }
        $base = realpath(STORAGE_PATH . '/eventos');
        $ruta = realpath(STORAGE_PATH . '/eventos/' . $a['archivo']);
        if (!$base || !$ruta || strpos($ruta, $base) !== 0 || !is_file($ruta)) {
            http_response_code(404);
            exit('Archivo no encontrado.');
        }
        $nombre = preg_replace('/[^\w.\- ]+/u', '_', $a['nombre_original']);
        header('Content-Type: ' . $a['mime']);
        header('Content-Length: ' . filesize($ruta));
        header('Content-Disposition: ' . (empty($_GET['descargar']) ? 'inline' : 'attachment') . '; filename="' . $nombre . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=86400');
        readfile($ruta);
        exit;
    }

    /** POST: quita una foto o PDF del evento */
    public function quitarArchivo(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirigir('eventos');
        }
        verificar_csrf();
        $a = $this->eventos->archivo((int) ($_POST['archivo_id'] ?? 0));
        $ev = $a ? $this->eventos->porId((int) $a['evento_id']) : null;
        if (!$ev || (int) $ev['direccion_id'] !== $this->dir) {
            $this->redirigir('eventos');
        }
        $this->exigirEdicion($ev);
        $this->eventos->quitarArchivo((int) $a['id']);
        @unlink(STORAGE_PATH . '/eventos/' . $a['archivo']);
        Bitacora::registrar((int) $this->u['id'], 'evento.quitar_archivo', 'EV-' . $ev['id'] . ' · ' . $a['nombre_original']);
        flash('success', 'Archivo quitado.');
        $this->redirigir('eventos/editar', ['id' => $ev['id'], 'dir' => $this->dir]);
    }

    /** POST: borrado lógico (solo director o administrador) */
    public function eliminar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirigir('eventos');
        }
        verificar_csrf();
        $ev = $this->eventoDelRequest();
        if (!in_array($this->u['rol'], ['director', 'admin'], true)) {
            http_response_code(403);
            exit('Solo el director puede eliminar eventos.');
        }
        $this->eventos->eliminar((int) $ev['id'], (int) $this->u['id']);
        Bitacora::registrar((int) $this->u['id'], 'evento.eliminar', 'EV-' . $ev['id'] . ' · ' . $ev['titulo']);
        flash('success', 'Evento eliminado.');
        $this->redirigir('eventos/lista', ['dir' => $this->dir]);
    }

    // =================================================================
    //  Apoyo
    // =================================================================

    /** Filtros de la URL; por omisión, del 1 de enero del año en curso a hoy */
    private function filtros(): array
    {
        $fecha = fn($v, $def) => DateTime::createFromFormat('!Y-m-d', (string) $v) ? $v : $def;
        $desde = $fecha($_GET['desde'] ?? '', date('Y-01-01'));
        $hasta = $fecha($_GET['hasta'] ?? '', date('Y-m-d'));
        if ($desde > $hasta) {
            [$desde, $hasta] = [$hasta, $desde];
        }
        return [
            'direccion' => $this->dir, 'desde' => $desde, 'hasta' => $hasta,
            'tipo' => (int) ($_GET['tipo'] ?? 0), 'localidad' => (int) ($_GET['localidad'] ?? 0),
            'q' => mb_substr(trim($_GET['q'] ?? ''), 0, 100),
        ];
    }

    private function datosComunes(array $f): array
    {
        return [
            'f' => $f, 'dir' => $this->dir,
            'tipos' => $this->eventos->tipos($this->dir),
            'localidades' => $this->eventos->localidades(),
            'direcciones' => $this->u['rol'] === 'admin' ? $this->eventos->direccionesConEventos() : [],
        ];
    }

    private function eventoDelRequest(): array
    {
        $id = (int) ($_GET['id'] ?? ($_POST['id'] ?? 0));
        $ev = $id ? $this->eventos->porId($id) : null;
        if (!$ev || ((int) $ev['direccion_id'] !== $this->dir && $this->u['rol'] !== 'admin')) {
            flash('danger', 'El evento no existe.');
            $this->redirigir('eventos/lista', ['dir' => $this->dir]);
        }
        $this->dir = (int) $ev['direccion_id'];
        return $ev;
    }

    /** Edita quien lo capturó, el director de la dirección o el administrador */
    private function puedeEditar(array $ev): bool
    {
        return in_array($this->u['rol'], ['director', 'admin'], true) || (int) $ev['creado_por'] === (int) $this->u['id'];
    }

    private function exigirEdicion(array $ev): void
    {
        if (!$this->puedeEditar($ev)) {
            flash('danger', 'Solo quien capturó el evento o el director pueden modificarlo.');
            $this->redirigir('eventos/ver', ['id' => $ev['id'], 'dir' => $this->dir]);
        }
    }

    /** Lee $_FILES['archivos'][] (varios) y los valida. Devuelve [lista, error] */
    private function archivosRecibidos(): array
    {
        $f = $_FILES['archivos'] ?? null;
        $lista = [];
        if ($f && is_array($f['name'])) {
            foreach ($f['name'] as $i => $nombre) {
                if ($f['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
                $lista[] = ['name' => $nombre, 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
            }
        }
        if (count($lista) > self::MAX_ARCHIVOS) {
            return [[], 'Puedes subir como máximo ' . self::MAX_ARCHIVOS . ' archivos a la vez.'];
        }
        if (array_sum(array_column($lista, 'size')) > MAX_UPLOAD_MB * 1048576) {
            return [[], 'Entre todos los archivos superan los ' . MAX_UPLOAD_MB . ' MB permitidos.'];
        }
        foreach ($lista as $a) {
            $ext = strtolower(pathinfo($a['name'], PATHINFO_EXTENSION));
            if ($a['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($a['tmp_name'])) {
                return [[], 'Uno de los archivos no se recibió correctamente (' . basename($a['name']) . ').'];
            }
            if (!in_array($ext, array_merge(self::EXT_IMAGEN, self::EXT_DOC), true)) {
                return [[], 'Formato no permitido (' . basename($a['name']) . '). Usa JPG, PNG o PDF.'];
            }
        }
        return [$lista, null];
    }

    /** Guarda los archivos en storage/eventos/<id>/; las fotos grandes se reducen. Devuelve cuántos guardó */
    private function guardarArchivos(int $eventoId, array $lista): int
    {
        if (!$lista) {
            return 0;
        }
        $carpeta = STORAGE_PATH . '/eventos/' . $eventoId;
        if (!is_dir($carpeta) && !mkdir($carpeta, 0775, true)) {
            flash('warning', 'El evento se guardó, pero no se pudo crear la carpeta de archivos.');
            return 0;
        }
        $n = 0;
        foreach ($lista as $a) {
            $ext = strtolower(pathinfo($a['name'], PATHINFO_EXTENSION));
            $ext = $ext === 'jpeg' ? 'jpg' : $ext;
            $nombre = date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
            $destino = $carpeta . '/' . $nombre;
            if (!move_uploaded_file($a['tmp_name'], $destino)) {
                continue;
            }
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($destino) ?: 'application/octet-stream';
            $esImagen = in_array($mime, ['image/jpeg', 'image/png'], true);
            if (!$esImagen && $mime !== 'application/pdf') {
                @unlink($destino);                 // la extensión decía una cosa y el contenido otra
                continue;
            }
            if ($esImagen) {
                reducir_imagen($destino, $mime, self::LADO_MAX_FOTO);
                clearstatcache(true, $destino);
            }
            $this->eventos->agregarArchivo($eventoId, [
                'tipo' => $esImagen ? 'imagen' : 'documento', 'archivo' => $eventoId . '/' . $nombre,
                'nombre_original' => mb_substr(basename($a['name']), 0, 250), 'mime' => $mime, 'tamano' => (int) filesize($destino),
            ], (int) $this->u['id']);
            $n++;
        }
        return $n;
    }
}
