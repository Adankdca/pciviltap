<?php
// =====================================================
//  Configuración general — PCIVILTAP
// =====================================================

define('APP_NAME',   'PCIVILTAP');
define('APP_TITULO', 'Sistema Integral de Protección Civil');
define('DEPENDENCIA','Secretaría de Protección Civil Tapachula');

// Base de datos (se usará cuando empecemos la parte dinámica)
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'pciviltap_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// URL base detectada automáticamente (incluye puerto y carpeta)
$protocolo = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
define('BASE_URL', $protocolo . '://' . $_SERVER['HTTP_HOST']
    . rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/') . '/');

date_default_timezone_set('America/Mexico_City');

// Archivos que sube el solicitante (fuera de public/: no se pueden abrir por URL directa)
define('STORAGE_PATH', __DIR__ . '/../../storage');

// Errores: se muestran solo cuando se entra desde el mismo equipo (localhost).
// Desde internet (No-IP, dominio) se ocultan y se guardan en storage/logs/php_errores.log
$hostSinPuerto = strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? 'localhost'));
define('MODO_LOCAL', in_array($hostSinPuerto, ['localhost', '127.0.0.1', '[::1]'], true));
error_reporting(E_ALL);
ini_set('display_errors', MODO_LOCAL ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', STORAGE_PATH . '/logs/php_errores.log');
define('MAX_UPLOAD_MB', 25);
define('EXTENSIONES_PERMITIDAS', ['pdf', 'zip', 'rar', '7z', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png']);
