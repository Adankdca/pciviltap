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
 *   php herramientas/importar_documentos.php "C:\DOCUMENTOS DDSR\DDSR" DDSR --con-carpeta --simular
 *
 * Opciones:
 *   --con-carpeta  la carpeta indicada también se crea (queda como carpeta principal con todo adentro);
 *                  sin esta opción solo se importa lo que tiene adentro.
 *   --simular      muestra lo que se crearía, sin guardar nada.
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

$opciones = array_values(array_filter(array_slice($argv, 1), fn($a) => str_starts_with($a, '--')));
$posicionales = array_values(array_filter(array_slice($argv, 1), fn($a) => !str_starts_with($a, '--')));
[$origen, $siglas] = $posicionales + [null, null];
$simular = in_array('--simular', $opciones, true);
$conCarpeta = in_array('--con-carpeta', $opciones, true);
if (!$origen || !$siglas) {
    fwrite(STDERR, "Uso: php herramientas/importar_documentos.php \"RUTA_DE_LA_CARPETA_O_ZIP\" SIGLAS_DIRECCION [--con-carpeta] [--simular]\n");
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
// En simulación las carpetas nuevas reciben un id 0: su contenido se cuenta como nuevo.
$carpeta = function (string $nombreDisco, ?int $padreId, int $nivel) use ($doc, $dirId, &$cuenta, $simular): ?int {
    $nombre = Documento::nombreLegible($nombreDisco);
    $c = $padreId === 0 ? null : $doc->carpetaPorNombre($dirId, $padreId, $nombre);
    if ($c) {
        echo str_repeat('  ', $nivel) . "[carpeta] $nombre (ya existe)\n";
        return (int) $c['id'];
    }
    $cuenta['carpetas']++;
    echo str_repeat('  ', $nivel) . "[carpeta] $nombre" . ($simular ? ' (nueva)' : '') . "\n";
    if ($simular) return 0;
    [$id, $err] = $doc->guardarCarpeta($dirId, $padreId, $nombre, '', null, null, Documento::ordenDe($nombreDisco));
    if ($err) {
        echo str_repeat('  ', $nivel) . "! $nombreDisco: " . implode(' ', $err) . "\n";
        $cuenta['carpetas']--;
        return null;
    }
    return $id;
};

$importar = function (string $ruta, ?int $padreId, int $nivel) use (&$importar, $carpeta, $doc, &$cuenta, $simular) {
    $entradas = array_diff(scandir($ruta), ['.', '..']);
    natcasesort($entradas);
    foreach ($entradas as $e) {
        $completa = $ruta . DIRECTORY_SEPARATOR . $e;
        if ($e[0] === '.' || in_array(strtolower($e), ['desktop.ini', 'thumbs.db', '__macosx'], true)) continue;
        if (is_dir($completa)) {
            $id = $carpeta($e, $padreId, $nivel);
            if ($id !== null) $importar($completa, $id, $nivel + 1);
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
        if ($tamano > Documento::MAX_MB * 1048576) {
            echo str_repeat('  ', $nivel) . "! $original: pesa " . Documento::tamano($tamano) . ", más de " . Documento::MAX_MB . " MB; se omite.\n";
            $cuenta['omitidos']++;
            continue;
        }
        if ($padreId !== 0 && $doc->archivoRepetido($padreId, $original, $tamano)) {
            echo str_repeat('  ', $nivel) . "  = $original (ya existe)\n";
            $cuenta['repetidos']++;
            continue;
        }
        if ($simular) {
            $cuenta['archivos']++;
            $cuenta['bytes'] += $tamano;
            echo str_repeat('  ', $nivel) . "  · $original (" . Documento::tamano($tamano) . ")\n";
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

$origen = rtrim($origen, '\\/');
if ($conCarpeta) {
    $raiz = $carpeta(basename($origen), null, 0);
    if ($raiz !== null) $importar($origen, $raiz, 1);
} else {
    $importar($origen, null, 0);
}

if ($temporal) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($temporal, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $f) $f->isDir() ? rmdir($f->getPathname()) : unlink($f->getPathname());
    rmdir($temporal);
}
echo "\n" . ($simular ? 'SIMULACIÓN (no se guardó nada): se crearían' : 'Listo:') . " {$cuenta['carpetas']} carpetas nuevas, {$cuenta['archivos']} archivos (" . Documento::tamano($cuenta['bytes']) . ")"
   . ($cuenta['repetidos'] ? ", {$cuenta['repetidos']} ya existían" : '') . ($cuenta['omitidos'] ? ", {$cuenta['omitidos']} omitidos" : '') . ".\n";
