<?php
/**
 * IMPORTADOR DE DOCUMENTOS · carga inicial del explorador (Documentos DDSR)
 *
 * Recorre una carpeta del disco (o un .zip descargado de Google Drive) y la copia al explorador:
 * crea las carpetas y subcarpetas con nombre legible y registra cada archivo.
 * Se puede volver a ejecutar: reutiliza las carpetas que ya existen y no duplica archivos
 * (mismo nombre y tamaño en la misma carpeta).
 *
 * Uso (desde la carpeta del proyecto, en la terminal):
 *   php herramientas/importar_documentos.php "C:\Descargas\01_Actas_Sesiones_Ordinarias" DDSR
 *   php herramientas/importar_documentos.php "C:\Descargas\Programas Especiales-20261211T173427Z-1-001.zip" DDSR
 *
 * Nombres: "05_V_Sesion_Fiestas_Patrias" se muestra como "V Sesión Fiestas Patrias" y queda en el lugar 5.
 * Después se pueden renombrar desde el panel (Documentos).
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Solo desde la terminal.');
}
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
require __DIR__ . '/../app/config/config.php';
require __DIR__ . '/../app/core/helpers.php';
require __DIR__ . '/../app/core/Database.php';
require __DIR__ . '/../app/models/Documento.php';

[$script, $origen, $siglas] = $argv + [null, null, null];
if (!$origen || !$siglas) {
    fwrite(STDERR, "Uso: php herramientas/importar_documentos.php \"RUTA_DE_LA_CARPETA_O_ZIP\" SIGLAS_DIRECCION\n");
    exit(1);
}
$doc = new Documento();
$dirId = $doc->direccionId(strtoupper($siglas));
if (!$dirId) {
    fwrite(STDERR, "No existe la dirección $siglas.\n");
    exit(1);
}

// Un .zip se descomprime en una carpeta temporal
$temporal = null;
if (is_file($origen) && strtolower(pathinfo($origen, PATHINFO_EXTENSION)) === 'zip') {
    $temporal = sys_get_temp_dir() . '/pciviltap_import_' . bin2hex(random_bytes(4));
    $zip = new ZipArchive();
    if ($zip->open($origen) !== true || !$zip->extractTo($temporal)) {
        fwrite(STDERR, "No se pudo abrir el zip.\n");
        exit(1);
    }
    $zip->close();
    $origen = $temporal;
}
if (!is_dir($origen)) {
    fwrite(STDERR, "No existe la carpeta: $origen\n");
    exit(1);
}

$cuenta = ['carpetas' => 0, 'archivos' => 0, 'repetidos' => 0, 'omitidos' => 0, 'bytes' => 0];

/** Importa el contenido de $ruta dentro de la carpeta $padreId (null = principal) */
$importar = function (string $ruta, ?int $padreId, int $nivel) use (&$importar, $doc, $dirId, &$cuenta) {
    $entradas = array_diff(scandir($ruta), ['.', '..']);
    natcasesort($entradas);
    foreach ($entradas as $e) {
        $completa = $ruta . DIRECTORY_SEPARATOR . $e;
        if ($e[0] === '.' || in_array(strtolower($e), ['desktop.ini', 'thumbs.db', '__macosx'], true)) continue;
        if (is_dir($completa)) {
            $nombre = Documento::nombreLegible($e);
            $c = $doc->carpetaPorNombre($dirId, $padreId, $nombre);
            if ($c) {
                $id = (int) $c['id'];
            } else {
                [$id, $err] = $doc->guardarCarpeta($dirId, $padreId, $nombre, '', null, null, Documento::ordenDe($e));
                if ($err) { echo str_repeat('  ', $nivel) . "! $e: " . implode(' ', $err) . "\n"; continue; }
                $cuenta['carpetas']++;
            }
            echo str_repeat('  ', $nivel) . "[carpeta] $nombre\n";
            $importar($completa, $id, $nivel + 1);
            continue;
        }
        if ($padreId === null) {
            echo "! $e: los archivos deben ir dentro de una carpeta; se omite.\n";
            $cuenta['omitidos']++;
            continue;
        }
        $original = preg_replace_callback('/#U([0-9a-fA-F]{4})/', fn($m) => mb_chr(hexdec($m[1]), 'UTF-8'), $e);
        $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($completa);
        if (!isset(Documento::TIPOS[$ext]) || !in_array($mime, Documento::TIPOS[$ext], true)) {
            echo str_repeat('  ', $nivel) . "! $original: formato no permitido ($mime); se omite.\n";
            $cuenta['omitidos']++;
            continue;
        }
        $tamano = filesize($completa);
        if ($doc->archivoRepetido($padreId, $original, $tamano)) {
            $cuenta['repetidos']++;
            continue;
        }
        $destDir = STORAGE_PATH . '/documentos/' . $padreId;
        if (!is_dir($destDir)) mkdir($destDir, 0775, true);
        $nombreFisico = 'doc_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        if (!copy($completa, "$destDir/$nombreFisico")) {
            echo str_repeat('  ', $nivel) . "! $original: no se pudo copiar.\n";
            continue;
        }
        $doc->agregarArchivo($padreId, ["documentos/$padreId/$nombreFisico", $original, $mime, $tamano, date('Y-m-d', filemtime($completa))], null);
        $cuenta['archivos']++;
        $cuenta['bytes'] += $tamano;
        echo str_repeat('  ', $nivel) . "  · $original (" . Documento::tamano($tamano) . ")\n";
    }
};

$importar($origen, null, 0);

if ($temporal) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($temporal, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $f) $f->isDir() ? rmdir($f->getPathname()) : unlink($f->getPathname());
    rmdir($temporal);
}
echo "\nListo: {$cuenta['carpetas']} carpetas nuevas, {$cuenta['archivos']} archivos (" . Documento::tamano($cuenta['bytes']) . ")"
   . ($cuenta['repetidos'] ? ", {$cuenta['repetidos']} ya existían" : '') . ($cuenta['omitidos'] ? ", {$cuenta['omitidos']} omitidos" : '') . ".\n";
