<?php
/**
 * MÓDULO DE EVENTOS (panel interno): tablero con indicadores, lista con filtros,
 * captura con texto enriquecido, fotos y PDF, y catálogo de tipos de evento.
 * Lo tienen TODAS las direcciones, cada una con sus propios eventos y tipos.
 *
 * Quién ve qué:
 *  - Cada usuario trabaja con los eventos de SU dirección.
 *  - Los usuarios con "puede consultar todas las direcciones" (la Dirección General) y el administrador
 *    pueden consultar cualquier dirección o todas juntas (?dir=0), pero solo capturan y editan en la suya
 *    (el admin, en la que elija).
 *  - Editar: quien capturó el evento o el director de esa dirección. Eliminar y administrar
 *    los tipos de evento: el director de esa dirección.
 */
class EventoController extends Controller
{
    private const EXT_IMAGEN = ['jpg', 'jpeg', 'png'];
    private const EXT_DOC    = ['pdf'];
    private const MAX_ARCHIVOS = 10;          // por cada guardado
    private const LADO_MAX_FOTO = 1920;       // px: las fotos del celular se reducen al guardarlas

    private Evento $eventos;
    private array $u;
    private bool $esAdmin;
    private bool $supervisa;                  // consulta todas las direcciones (usuarios.ver_todas o administrador)
    private ?int $propia;                     // dirección del usuario (null = administrador)
    private int $dir;                         // dirección que se está consultando (0 = todas)

    public function __construct()
    {
        $this->requiereLogin();
        $this->u = usuario_actual();
        $this->eventos = new Evento();
        $this->esAdmin = $this->u['rol'] === 'admin';
        $this->propia = $this->esAdmin ? null : $this->eventos->direccionId($this->u['direccion']);
        $this->supervisa = $this->esAdmin || !empty($this->u['ver_todas']);   // se marca por usuario en Usuarios

        if (!$this->esAdmin && (!$this->propia || !isset(menu_panel($this->u)['eventos']))) {
            $this->redirigir(inicio_panel($this->u));
        }

        if ($this->supervisa) {
            // ?dir=N una dirección, ?dir=0 o sin parámetro: todas
            $ids = array_map('intval', array_column($this->eventos->direcciones(), 'id'));
            $pedida = (int) ($_GET['dir'] ?? ($_POST['dir'] ?? 0));
            $this->dir = in_array($pedida, $ids, true) ? $pedida : 0;
        } else {
            $this->dir = $this->propia;
        }
    }

    /** Dirección donde se captura: la propia; el administrador, la que tenga elegida (no "todas") */
    private function dirEscritura(): int
    {
        if (!$this->esAdmin) {
            return $this->propia;
        }
        if (!$this->dir) {
            flash('warning', 'Elige primero una dirección en el filtro para capturar en ella.');
            $this->redirigir('eventos');
        }
        return $this->dir;
    }

    /** Parámetro ?dir= que deben llevar los enlaces (solo DG y administrador) */
    private function qdir(?int $dir = null): array
    {
        return $this->supervisa ? ['dir' => $dir ?? $this->dir] : [];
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
            'tab'     => 'tablero',
            'titulo'  => 'Tablero de eventos',
            'resumen' => $this->eventos->resumen($f),
            'porTipo' => $this->dir ? $this->eventos->porTipo($f) : $this->eventos->porDireccion($f),
            'porMes'  => $this->eventos->porMes($f),
            'lista'   => array_slice($this->eventos->listar($f, 8), 0, 8),
            'ruta'    => 'eventos',
        ], 'panel');
    }

    public function lista(): void
    {
        $f = $this->filtros();
        $this->vista('eventos/lista', $this->datosComunes($f) + [
            'activo' => 'eventos',
            'tab'    => 'lista',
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
        fputcsv($out, ['Folio', 'Dirección', 'Fecha', 'Tipo', 'Título', 'Colonia / comunidad', 'Tipo de lugar', 'Lugar', 'Asistentes', 'Fotos', 'Documentos', 'Capturó']);
        foreach ($filas as $r) {
            fputcsv($out, ['EV-' . str_pad($r['id'], 5, '0', STR_PAD_LEFT), $r['direccion'], $r['fecha'], $r['tipo'], $r['titulo'],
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
        $this->dir = $this->dirEscritura();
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
            'activo'      => 'eventos',
            'tab'         => $ev ? 'lista' : 'nuevo',
            'qdir'        => $this->qdir(),
            'puedeTipos'  => $this->puedeTipos(),
            'nombreDir'   => $this->nombreDireccion($this->dir),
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
            $this->exigirEdicion($this->eventoDelRequest());     // fija $this->dir a la dirección del evento
        } else {
            $this->dir = $this->dirEscritura();
        }
        $volver = $id ? ['eventos/editar', ['id' => $id] + $this->qdir()] : ['eventos/nuevo', $this->qdir()];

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
        $this->redirigir('eventos/ver', ['id' => $nuevoId] + $this->qdir());
    }

    public function ver(): void
    {
        $ev = $this->eventoDelRequest();
        $archivos = $this->eventos->archivos((int) $ev['id']);
        $this->vista('eventos/ver', [
            'activo'    => 'eventos',
            'tab'       => 'lista',
            'qdir'      => $this->qdir(),
            'puedeTipos' => $this->puedeTipos(),
            'nombreDir' => $this->nombreDireccion($this->dir),
            'titulo'    => $ev['titulo'],
            'evento'    => $ev,
            'fotos'     => array_values(array_filter($archivos, fn($a) => $a['tipo'] === 'imagen')),
            'docs'      => array_values(array_filter($archivos, fn($a) => $a['tipo'] === 'documento')),
            'puedeEditar' => $this->puedeEditar($ev),
            'puedeEliminar' => $this->puedeEliminar($ev),
            'dir'       => $this->dir,
            'estilos'   => ['vendors/glightbox/glightbox.min.css'],
            'scripts'   => ['vendors/glightbox/glightbox.min.js', 'js/eventos.js'],
        ], 'panel');
    }

    /** Muestra (fotos y PDF) o descarga un archivo del evento */
    public function archivo(): void
    {
        $a = $this->eventos->archivo((int) ($_GET['id'] ?? 0));
        if (!$a || ((int) $a['direccion_id'] !== $this->propia && !$this->supervisa)) {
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
        if (!$ev) {
            $this->redirigir('eventos');
        }
        $this->dir = (int) $ev['direccion_id'];
        $this->exigirEdicion($ev);
        $this->eventos->quitarArchivo((int) $a['id']);
        @unlink(STORAGE_PATH . '/eventos/' . $a['archivo']);
        Bitacora::registrar((int) $this->u['id'], 'evento.quitar_archivo', 'EV-' . $ev['id'] . ' · ' . $a['nombre_original']);
        flash('success', 'Archivo quitado.');
        $this->redirigir('eventos/editar', ['id' => $ev['id']] + $this->qdir());
    }

    /** POST: borrado lógico (solo director o administrador) */
    public function eliminar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirigir('eventos');
        }
        verificar_csrf();
        $ev = $this->eventoDelRequest();
        if (!$this->puedeEliminar($ev)) {
            http_response_code(403);
            exit('Solo el director de la dirección puede eliminar sus eventos.');
        }
        $this->eventos->eliminar((int) $ev['id'], (int) $this->u['id']);
        Bitacora::registrar((int) $this->u['id'], 'evento.eliminar', 'EV-' . $ev['id'] . ' · ' . $ev['titulo']);
        flash('success', 'Evento eliminado.');
        $this->redirigir('eventos/lista', $this->qdir());
    }

    // =================================================================
    //  Tipos de evento (los administra el director de cada dirección)
    // =================================================================

    public function tipos(): void
    {
        $this->exigirTipos();
        $dir = $this->dirEscritura();
        $this->vista('eventos/tipos', [
            'activo' => 'eventos', 'tab' => 'tipos', 'titulo' => 'Tipos de evento',
            'tipos'  => $this->eventos->tiposAdmin($dir), 'dir' => $dir, 'qdir' => $this->qdir($dir),
            'puedeTipos' => true, 'nombreDir' => $this->nombreDireccion($dir),
            'errores' => $_SESSION['tipo_errores'] ?? [],
        ], 'panel');
        unset($_SESSION['tipo_errores']);
    }

    /** POST: alta o cambio de un tipo de evento */
    public function guardarTipo(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirigir('eventos/tipos', $this->qdir());
        }
        verificar_csrf();
        $this->exigirTipos();
        $dir = $this->dirEscritura();
        $id = (int) ($_POST['id'] ?? 0) ?: null;
        $errores = $this->eventos->guardarTipo($dir, $_POST, $id);
        if ($errores) {
            $_SESSION['tipo_errores'] = $errores;
        } else {
            Bitacora::registrar((int) $this->u['id'], $id ? 'evento_tipo.editar' : 'evento_tipo.crear', trim($_POST['nombre'] ?? ''));
            flash('success', $id ? 'Tipo de evento actualizado.' : 'Tipo de evento agregado.');
        }
        $this->redirigir('eventos/tipos', $this->qdir($dir));
    }

    private function puedeTipos(): bool
    {
        return $this->esAdmin || $this->u['rol'] === 'director';
    }

    private function exigirTipos(): void
    {
        if (!$this->puedeTipos()) {
            flash('danger', 'Solo el director de la dirección administra los tipos de evento.');
            $this->redirigir('eventos', $this->qdir());
        }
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
            'direcciones' => $this->supervisa ? $this->eventos->direcciones() : [],
            'qdir' => $this->qdir(),
            'puedeTipos' => $this->puedeTipos(),
            'nombreDir' => $this->nombreDireccion($this->dir),
            // ¿se puede capturar aquí? (DG: en la suya; admin: en la que elija)
            'puedeCapturar' => $this->esAdmin ? $this->dir > 0 : true,
            'sinTipos' => $this->dir > 0 && !$this->eventos->tipos($this->dir),
        ];
    }

    private function nombreDireccion(int $dir): string
    {
        foreach ($this->eventos->direcciones() as $d) {
            if ((int) $d['id'] === $dir) return $d['siglas'] . ' · ' . $d['nombre'];
        }
        return 'Todas las direcciones';
    }

    private function eventoDelRequest(): array
    {
        $id = (int) ($_GET['id'] ?? ($_POST['id'] ?? 0));
        $ev = $id ? $this->eventos->porId($id) : null;
        if (!$ev || ((int) $ev['direccion_id'] !== $this->propia && !$this->supervisa)) {
            flash('danger', 'El evento no existe.');
            $this->redirigir('eventos/lista', $this->qdir());
        }
        $this->dir = (int) $ev['direccion_id'];
        return $ev;
    }

    /** Edita quien lo capturó o el director de ESA dirección; el administrador, cualquiera */
    private function puedeEditar(array $ev): bool
    {
        if ($this->esAdmin) return true;
        if ((int) $ev['direccion_id'] !== $this->propia) return false;     // DG consulta otras direcciones, no las edita
        return $this->u['rol'] === 'director' || (int) $ev['creado_por'] === (int) $this->u['id'];
    }

    /** Elimina el director de ESA dirección o el administrador */
    private function puedeEliminar(array $ev): bool
    {
        return $this->esAdmin || ($this->u['rol'] === 'director' && (int) $ev['direccion_id'] === $this->propia);
    }

    private function exigirEdicion(array $ev): void
    {
        if (!$this->puedeEditar($ev)) {
            flash('danger', 'Solo quien capturó el evento o el director de su dirección pueden modificarlo.');
            $this->redirigir('eventos/ver', ['id' => $ev['id']] + $this->qdir());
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
