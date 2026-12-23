<?php
/**
 * Modelo Documento: explorador de carpetas y archivos de una dirección (Documentos DDSR).
 * Las carpetas forman un árbol sin límite de niveles. Como son pocas (decenas o cientos),
 * el árbol completo de la dirección se carga en una sola consulta y los totales
 * (subcarpetas, archivos y tamaño, contando todo lo de adentro) se calculan en PHP.
 */
class Documento
{
    public const MAX_MB = 100;      // por archivo; también depende de upload_max_filesize y post_max_size de php.ini

    /** Formatos permitidos: extensión → tipos MIME que puede reportar finfo */
    public const TIPOS = [
        'pdf'  => ['application/pdf'],
        'doc'  => ['application/msword', 'application/vnd.ms-office', 'application/CDFV2', 'application/octet-stream'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
        'xls'  => ['application/vnd.ms-excel', 'application/vnd.ms-office', 'application/CDFV2', 'application/octet-stream'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'],
        'ppt'  => ['application/vnd.ms-powerpoint', 'application/vnd.ms-office', 'application/CDFV2', 'application/octet-stream'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip', 'application/octet-stream'],
        'jpg'  => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png'],
    ];

    /** Tipo de archivo para el ícono y la etiqueta: [clase, etiqueta] */
    public const FAMILIAS = [
        'pdf' => ['pdf', 'PDF'], 'doc' => ['word', 'Word'], 'docx' => ['word', 'Word'], 'xls' => ['excel', 'Excel'], 'xlsx' => ['excel', 'Excel'],
        'ppt' => ['ppt', 'PowerPoint'], 'pptx' => ['ppt', 'PowerPoint'], 'jpg' => ['img', 'Imagen'], 'jpeg' => ['img', 'Imagen'], 'png' => ['img', 'Imagen'],
    ];

    /** MIME con el que se entrega cada extensión (el que detecta finfo en Office suele ser "zip") */
    public const MIME_ENTREGA = [
        'pdf' => 'application/pdf', 'doc' => 'application/msword', 'xls' => 'application/vnd.ms-excel', 'ppt' => 'application/vnd.ms-powerpoint',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::conectar();
    }

    public function direccionId(string $siglas): ?int
    {
        $stmt = $this->db->prepare('SELECT id FROM direcciones WHERE siglas = :s');
        $stmt->execute([':s' => $siglas]);
        $id = $stmt->fetchColumn();
        return $id ? (int) $id : null;
    }

    // ------------------------------------------------------------------
    //  Árbol, ruta y contenido
    // ------------------------------------------------------------------

    /**
     * Todas las carpetas de la dirección, indexadas por id, con:
     *   hijas (ids), sub_total (carpetas adentro, todos los niveles), arch (archivos directos),
     *   arch_total y bytes_total (todos los niveles), ultima (último archivo subido adentro)
     */
    public function arbol(int $dirId): array
    {
        $stmt = $this->db->prepare(
            'SELECT c.*, COUNT(a.id) AS arch, COALESCE(SUM(a.tamano), 0) AS bytes, MAX(a.subido_en) AS ultima
             FROM doc_carpetas c LEFT JOIN doc_archivos a ON a.carpeta_id = c.id
             WHERE c.direccion_id = :d GROUP BY c.id ORDER BY c.orden, c.nombre'
        );
        $stmt->execute([':d' => $dirId]);
        $arbol = [];
        foreach ($stmt->fetchAll() as $c) {
            $c += ['hijas' => [], 'sub_total' => 0, 'arch_total' => (int) $c['arch'], 'bytes_total' => (int) $c['bytes']];
            $arbol[(int) $c['id']] = $c;
        }
        foreach ($arbol as $id => $c) {
            if ($c['padre_id'] !== null && isset($arbol[(int) $c['padre_id']])) $arbol[(int) $c['padre_id']]['hijas'][] = $id;
        }
        // Totales hacia arriba: cada carpeta suma a todos sus ancestros
        foreach ($arbol as $id => $c) {
            $p = $c['padre_id'] !== null ? (int) $c['padre_id'] : null;
            $vistos = [];
            while ($p !== null && isset($arbol[$p]) && !isset($vistos[$p])) {
                $vistos[$p] = true;
                $arbol[$p]['sub_total']++;
                $arbol[$p]['arch_total'] += (int) $c['arch'];
                $arbol[$p]['bytes_total'] += (int) $c['bytes'];
                if ($c['ultima'] && $c['ultima'] > (string) $arbol[$p]['ultima']) $arbol[$p]['ultima'] = $c['ultima'];
                $p = $arbol[$p]['padre_id'] !== null ? (int) $arbol[$p]['padre_id'] : null;
            }
        }
        return $arbol;
    }

    /** Ids de las carpetas principales (sin padre), en orden */
    public static function raices(array $arbol): array
    {
        return array_keys(array_filter($arbol, fn($c) => $c['padre_id'] === null));
    }

    /** Migas de pan: de la carpeta principal a la carpeta $id */
    public static function ruta(array $arbol, ?int $id): array
    {
        $ruta = [];
        $vistos = [];
        while ($id !== null && isset($arbol[$id]) && !isset($vistos[$id])) {
            $vistos[$id] = true;
            array_unshift($ruta, $arbol[$id]);
            $id = $arbol[$id]['padre_id'] !== null ? (int) $arbol[$id]['padre_id'] : null;
        }
        return $ruta;
    }

    public function archivos(int $carpetaId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM doc_archivos WHERE carpeta_id = :c ORDER BY orden, nombre');
        $stmt->execute([':c' => $carpetaId]);
        return $stmt->fetchAll();
    }

    /** Archivo con la dirección de su carpeta */
    public function archivo(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT a.*, c.direccion_id FROM doc_archivos a JOIN doc_carpetas c ON c.id = a.carpeta_id WHERE a.id = :id'
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /** Busca archivos por nombre en toda la dirección (cada palabra debe aparecer) */
    public function buscar(int $dirId, string $texto, int $limite = 100): array
    {
        $palabras = array_slice(array_filter(preg_split('/\s+/u', trim($texto))), 0, 6);
        if (!$palabras) return [];
        $where = ['c.direccion_id = :d'];
        $p = [':d' => $dirId];
        foreach ($palabras as $i => $w) {
            $where[] = "(a.nombre LIKE :w$i OR a.nombre_original LIKE :o$i)";
            $p[":w$i"] = '%' . $w . '%';
            $p[":o$i"] = '%' . $w . '%';
        }
        $stmt = $this->db->prepare(
            'SELECT a.* FROM doc_archivos a JOIN doc_carpetas c ON c.id = a.carpeta_id
             WHERE ' . implode(' AND ', $where) . " ORDER BY a.subido_en DESC LIMIT $limite"
        );
        $stmt->execute($p);
        return $stmt->fetchAll();
    }

    /** Lo más reciente que se subió en la dirección */
    public function recientes(int $dirId, int $limite = 6): array
    {
        $stmt = $this->db->prepare(
            "SELECT a.* FROM doc_archivos a JOIN doc_carpetas c ON c.id = a.carpeta_id
             WHERE c.direccion_id = :d ORDER BY a.subido_en DESC, a.id DESC LIMIT $limite"
        );
        $stmt->execute([':d' => $dirId]);
        return $stmt->fetchAll();
    }

    public function contarDescarga(int $id): void
    {
        $this->db->prepare('UPDATE doc_archivos SET descargas = descargas + 1 WHERE id = :id')->execute([':id' => $id]);
    }

    // ------------------------------------------------------------------
    //  Administración
    // ------------------------------------------------------------------

    public function carpeta(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM doc_carpetas WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /** Carpeta por nombre dentro de un padre (para no repetir nombres y para el importador) */
    public function carpetaPorNombre(int $dirId, ?int $padreId, string $nombre): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM doc_carpetas WHERE direccion_id = :d AND nombre = :n AND ' . ($padreId ? 'padre_id = :p' : 'padre_id IS NULL')
        );
        $p = [':d' => $dirId, ':n' => $nombre];
        if ($padreId) $p[':p'] = $padreId;
        $stmt->execute($p);
        return $stmt->fetch() ?: null;
    }

    /** Crea (o renombra si $id) una carpeta. Devuelve [id, errores] */
    public function guardarCarpeta(int $dirId, ?int $padreId, string $nombre, string $descripcion, ?int $uid, ?int $id = null, ?int $orden = null): array
    {
        $nombre = self::limpiarNombre($nombre, 200);
        if ($nombre === '') return [null, ['Escribe el nombre de la carpeta.']];
        if (preg_match('#[\\\\/<>:"|?*]#', $nombre)) return [null, ['El nombre no puede llevar los caracteres \\ / < > : " | ? *']];
        $otra = $this->carpetaPorNombre($dirId, $padreId, $nombre);
        if ($otra && (int) $otra['id'] !== (int) $id) return [null, ['Ya hay una carpeta llamada "' . $nombre . '" en este lugar.']];
        $desc = mb_substr(trim($descripcion), 0, 500) ?: null;
        if ($id) {
            $this->db->prepare('UPDATE doc_carpetas SET nombre = :n, descripcion = :d' . ($orden !== null ? ', orden = :o' : '') . ' WHERE id = :id')
                ->execute([':n' => $nombre, ':d' => $desc, ':id' => $id] + ($orden !== null ? [':o' => $orden] : []));
            return [$id, []];
        }
        if ($orden === null) {
            $stmt = $this->db->prepare('SELECT COALESCE(MAX(orden), 0) + 1 FROM doc_carpetas WHERE direccion_id = :d AND ' . ($padreId ? 'padre_id = :p' : 'padre_id IS NULL'));
            $stmt->execute([':d' => $dirId] + ($padreId ? [':p' => $padreId] : []));
            $orden = (int) $stmt->fetchColumn();
        }
        $this->db->prepare(
            'INSERT INTO doc_carpetas (direccion_id, padre_id, nombre, descripcion, orden, creado_por) VALUES (:dir, :p, :n, :d, :o, :u)'
        )->execute([':dir' => $dirId, ':p' => $padreId, ':n' => $nombre, ':d' => $desc, ':o' => $orden, ':u' => $uid]);
        return [(int) $this->db->lastInsertId(), []];
    }

    /** Quita una carpeta solo si está vacía (sin subcarpetas ni archivos) */
    public function quitarCarpeta(int $id): ?string
    {
        $stmt = $this->db->prepare('SELECT (SELECT COUNT(*) FROM doc_carpetas WHERE padre_id = :a) + (SELECT COUNT(*) FROM doc_archivos WHERE carpeta_id = :b)');
        $stmt->execute([':a' => $id, ':b' => $id]);
        if ((int) $stmt->fetchColumn() > 0) return 'La carpeta tiene contenido. Quita primero sus subcarpetas y archivos.';
        $this->db->prepare('DELETE FROM doc_carpetas WHERE id = :id')->execute([':id' => $id]);
        @rmdir(STORAGE_PATH . '/documentos/' . $id);
        return null;
    }

    /** Registra un archivo ya guardado en storage. $a = [rel, nombreOriginal, mime, tamaño, fechaDocumento|null] */
    public function agregarArchivo(int $carpetaId, array $a, ?int $uid): int
    {
        [$rel, $original, $mime, $tamano] = $a;
        $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        $this->db->prepare(
            'INSERT INTO doc_archivos (carpeta_id, nombre, archivo, nombre_original, extension, mime, tamano, subido_por, fecha_documento)
             VALUES (:c, :n, :a, :o, :e, :m, :t, :u, :f)'
        )->execute([':c' => $carpetaId, ':n' => self::nombreLegible(pathinfo($original, PATHINFO_FILENAME)), ':a' => $rel,
                    ':o' => mb_substr($original, 0, 255), ':e' => $ext, ':m' => self::MIME_ENTREGA[$ext] ?? $mime, ':t' => $tamano,
                    ':u' => $uid, ':f' => $a[4] ?? null]);
        return (int) $this->db->lastInsertId();
    }

    /** ¿Ya existe en la carpeta un archivo con ese nombre original y tamaño? (para no duplicar al reimportar) */
    public function archivoRepetido(int $carpetaId, string $original, int $tamano): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM doc_archivos WHERE carpeta_id = :c AND nombre_original = :o AND tamano = :t');
        $stmt->execute([':c' => $carpetaId, ':o' => $original, ':t' => $tamano]);
        return (bool) $stmt->fetchColumn();
    }

    public function renombrarArchivo(int $id, string $nombre): ?string
    {
        $nombre = self::limpiarNombre($nombre, 250);
        if ($nombre === '') return 'Escribe el nombre del archivo.';
        $this->db->prepare('UPDATE doc_archivos SET nombre = :n WHERE id = :id')->execute([':n' => $nombre, ':id' => $id]);
        return null;
    }

    public function quitarArchivo(array $a): void
    {
        $this->db->prepare('DELETE FROM doc_archivos WHERE id = :id')->execute([':id' => $a['id']]);
        @unlink(STORAGE_PATH . '/' . $a['archivo']);
    }

    // ------------------------------------------------------------------
    //  Nombres
    // ------------------------------------------------------------------

    /** Palabras que en los nombres de carpeta/archivo suelen venir sin acento */
    private const ACENTOS = [
        'sesion' => 'sesión', 'sesiones' => 'sesiones', 'instalacion' => 'instalación', 'proteccion' => 'protección',
        'informacion' => 'información', 'prevencion' => 'prevención', 'atencion' => 'atención', 'organizacion' => 'organización',
        'evaluacion' => 'evaluación', 'poblacion' => 'población', 'situacion' => 'situación', 'reunion' => 'reunión',
        'dia' => 'día', 'dias' => 'días', 'ciclon' => 'ciclón', 'region' => 'región', 'operacion' => 'operación',
        'planeacion' => 'planeación', 'capacitacion' => 'capacitación', 'resiliencia' => 'resiliencia', 'tecnico' => 'técnico',
        'tecnica' => 'técnica', 'comision' => 'comisión', 'tecnologico' => 'tecnológico', 'mexico' => 'méxico', 'publico' => 'público', 'publica' => 'pública', 'numero' => 'número', 'anexo' => 'anexo',
    ];

    /**
     * Nombre para mostrar a partir del nombre de carpeta o archivo:
     *   "05_V_Sesion_Fiestas_Patrias" → "V Sesión Fiestas Patrias"
     *   "Acta de la VII Sesi#U00f3n Ordinaria" → "Acta de la VII Sesión Ordinaria" (así codifica Google Drive los acentos)
     *   "06_VI_Sesion_DiaMuertos_Invernal" → "VI Sesión Día Muertos Invernal"
     *   "03_Programas Especiales-20261211T173427Z-1-001" → "Programas Especiales"
     */
    public static function nombreLegible(string $nombre): string
    {
        $n = preg_replace_callback('/#U([0-9a-fA-F]{4})/', fn($m) => mb_chr(hexdec($m[1]), 'UTF-8'), $nombre);
        $n = preg_replace('/-\d{8}T\d{6}Z(-\d+)*$/', '', $n);         // sufijo de descarga de Google Drive "-20261211T173419Z-1-001"
        $n = preg_replace('/^(\d{4}_\d{1,2}_|\d{1,3}_)\s*_*/', '', $n);  // prefijo de orden "05_" o "2026_09_" (no toca "1.3.1.4 ...")                       // prefijo de orden "05_" (no toca "1.3.1.4 ...")
        $n = str_replace(['_', '+'], ' ', $n);
        $n = preg_replace('/(?<=\p{Ll})(?=\p{Lu}\p{Ll})/u', ' ', $n);   // "DiaMuertos" → "Dia Muertos"
        $n = trim(preg_replace('/\s+/u', ' ', $n));
        $n = preg_replace_callback('/\b\p{L}+\b/u', function ($m) {
            $w = $m[0];
            $sin = mb_strtolower($w);
            if (!isset(self::ACENTOS[$sin])) return $w;
            $con = self::ACENTOS[$sin];
            if ($w === mb_strtoupper($w) && mb_strlen($w) > 1) return mb_strtoupper($con);
            return mb_strtoupper(mb_substr($w, 0, 1)) === mb_substr($w, 0, 1) ? mb_strtoupper(mb_substr($con, 0, 1)) . mb_substr($con, 1) : $con;
        }, $n);
        return $n !== '' ? mb_substr($n, 0, 250) : 'Sin nombre';
    }

    /** Orden tomado del prefijo numérico ("05_..." → 5), o null */
    public static function ordenDe(string $nombre): ?int
    {
        if (preg_match('/^(\d{4})_(\d{1,2})_/', $nombre, $m)) return (int) $m[1] * 100 + (int) $m[2];   // "2026_09_" → 202609
        return preg_match('/^(\d{1,3})_/', $nombre, $m) ? (int) $m[1] : null;
    }

    private static function limpiarNombre(string $n, int $max): string
    {
        return mb_substr(trim(preg_replace('/\s+/u', ' ', $n)), 0, $max);
    }

    /** "6.6 MB", "820 KB" */
    public static function tamano(int $bytes): string
    {
        if ($bytes >= 1073741824) return number_format($bytes / 1073741824, 1) . ' GB';
        if ($bytes >= 1048576) return number_format($bytes / 1048576, 1) . ' MB';
        return $bytes > 0 ? max(1, (int) round($bytes / 1024)) . ' KB' : '0 KB';
    }
}
