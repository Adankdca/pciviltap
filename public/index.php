<?php
/**
 * PUNTO DE ENTRADA ÚNICO — PCIVILTAP
 * Todas las peticiones pasan por aquí: index.php?r=conocenos
 */
session_start();

require __DIR__ . '/../app/config/config.php';
require __DIR__ . '/../app/core/helpers.php';

spl_autoload_register(function (string $clase) {
    foreach (['core', 'models', 'controllers'] as $carpeta) {
        $archivo = __DIR__ . "/../app/$carpeta/$clase.php";
        if (is_file($archivo)) {
            require $archivo;
            return;
        }
    }
});

// Lista blanca de rutas: ruta => [Controlador, método]
$rutas = [
    // Portal público
    'inicio'           => ['PortalController', 'inicio'],
    'conocenos'        => ['PortalController', 'conocenos'],
    'normatividad'     => ['PortalController', 'normatividad'],
    'spcm'             => ['PortalController', 'spcm'],
    'prensa'           => ['PortalController', 'prensa'],
    'datos-personales' => ['PortalController', 'datosPersonales'],
    'acceso'           => ['PortalController', 'acceso'],
];

$ruta = $_GET['r'] ?? 'inicio';

if (!isset($rutas[$ruta])) {
    http_response_code(404);
    exit('Página no encontrada.');
}

[$controlador, $metodo] = $rutas[$ruta];

try {
    (new $controlador())->$metodo();
} catch (PDOException $ex) {
    http_response_code(500);
    exit('Error de base de datos: ' . e($ex->getMessage()));
}
