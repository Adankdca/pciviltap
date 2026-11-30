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
    'atlas'            => ['PortalController', 'atlas'],
    'prensa'           => ['PortalController', 'prensa'],
    'datos-personales' => ['PortalController', 'datosPersonales'],

    // Acceso del personal
    'acceso'           => ['AuthController', 'login'],
    'salir'            => ['AuthController', 'logout'],

    // Panel interno (revisor, director, administrador)
    'panel'            => ['PanelController', 'bandeja'],
    'panel/todos'      => ['PanelController', 'todos'],
    'panel/ver'        => ['PanelController', 'ver'],
    'panel/accion'     => ['PanelController', 'accion'],
    'panel/descargar'  => ['PanelController', 'descargar'],

    // Trámites en línea (solicitante, sin cuenta: folio + clave)
    'tramite/nuevo'      => ['TramiteController', 'nuevo'],
    'tramite/registrado' => ['TramiteController', 'registrado'],
    'tramite/consulta'   => ['TramiteController', 'consulta'],
    'tramite/ver'        => ['TramiteController', 'ver'],
    'tramite/subir'      => ['TramiteController', 'subir'],
    // Panel · módulo de eventos (DRR)
    'eventos'                => ['EventoController', 'tablero'],
    'eventos/lista'          => ['EventoController', 'lista'],
    'eventos/exportar'       => ['EventoController', 'exportar'],
    'eventos/nuevo'          => ['EventoController', 'nuevo'],
    'eventos/editar'         => ['EventoController', 'editar'],
    'eventos/guardar'        => ['EventoController', 'guardar'],
    'eventos/ver'            => ['EventoController', 'ver'],
    'eventos/archivo'        => ['EventoController', 'archivo'],
    'eventos/quitar-archivo' => ['EventoController', 'quitarArchivo'],
    'eventos/eliminar'       => ['EventoController', 'eliminar'],
    'tramite/evidencias' => ['TramiteController', 'subirEvidencias'],
    'tramite/pago'       => ['TramiteController', 'subirPago'],
    'tramite/salir'      => ['TramiteController', 'salir'],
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
