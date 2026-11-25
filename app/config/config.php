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

ini_set('display_errors', 1);
error_reporting(E_ALL);
