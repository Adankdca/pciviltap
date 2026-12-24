<?php
/**
 * MÓDULOS DEL PANEL POR DIRECCIÓN
 * Qué menú ve cada dirección y a qué página llega al iniciar sesión.
 * Todas las direcciones tienen el módulo de COMUNICADOS (en el código: eventos), cada una con los suyos;
 * la DIAR además tiene los trámites, la DAE sus servicios (poda, ambulancia), la Bitácora de emergencias y el registro de unidades,
 * la DDSR el explorador de documentos que se publica en el portal, la DAT su inventario tecnológico (Tecnologías), y la DRR las capacitaciones y los comités
 * que el ciudadano solicita en el portal (con constancias en PDF). El administrador ve los menús de todas.
 * La Dirección General (DG) y el administrador pueden consultar los eventos de todas las direcciones.
 *
 * 'atencion' = las opciones de trámites/servicios de la dirección. Solo las ven sus usuarios
 * (revisor y director); el administrador puede dar a un usuario de otra dirección acceso a ellas
 * (Usuarios → "También atiende"). Una dirección sin 'atencion' solo tiene Comunicado.
 */
$eventos = ['eventos' => ['Comunicado', 'flaticon-speech-bubble-1']];   // ruta interna "eventos"; se muestra como Comunicado

return [
    'DIAR' => [
        'inicio' => 'panel',
        'menu'   => [
            'panel'       => ['Bandeja de trámites', 'flaticon-list-3'],
            'panel/todos' => ['Todos los trámites',  'flaticon-folder-1'],
        ] + $eventos,
        'atencion' => ['panel', 'panel/todos'],
    ],
    'DRR'  => [
        'inicio'   => 'drr/solicitudes',
        'menu'     => ['drr/solicitudes' => ['Capacitaciones y comités', 'flaticon-presentation-1']] + $eventos,
        'atencion' => ['drr/solicitudes'],
    ],
    'DAE'  => [
        'inicio' => 'dae/servicios',
        'menu'   => [
            'dae/servicios' => ['Servicios', 'flaticon-alarm'],
            'bitacora'      => ['Eventos',   'flaticon-list-3'],
            'unidades'      => ['Unidades',  'flaticon-truck'],
        ] + $eventos,
        'atencion' => ['dae/servicios', 'bitacora', 'unidades'],
    ],
    'DDSR' => [
        'inicio'   => 'eventos',
        'menu'     => ['ddsr/documentos' => ['Documentos', 'flaticon-folder-1']] + $eventos,
        'atencion' => ['ddsr/documentos'],
    ],
    'DAT'  => [
        'inicio'   => 'dat',
        'menu'     => ['dat' => ['Tecnologías', 'flaticon-dashboard']] + $eventos,
        'atencion' => ['dat'],
    ],
    'DG'   => ['inicio' => 'eventos', 'menu' => $eventos],
];
