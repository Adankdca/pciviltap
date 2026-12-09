<?php
/**
 * MÓDULOS DEL PANEL POR DIRECCIÓN
 * Qué menú ve cada dirección y a qué página llega al iniciar sesión.
 * Todas las direcciones tienen el módulo de COMUNICADOS (en el código: eventos), cada una con los suyos;
 * la DIAR además tiene los trámites y la DAE sus servicios (poda, ambulancia) y el registro de unidades. El administrador ve los menús de todas.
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
    'DRR'  => ['inicio' => 'eventos', 'menu' => $eventos],
    'DAE'  => [
        'inicio' => 'dae/servicios',
        'menu'   => [
            'dae/servicios' => ['Servicios', 'flaticon-alarm'],
            'unidades'      => ['Unidades',  'flaticon-truck'],
        ] + $eventos,
        'atencion' => ['dae/servicios', 'unidades'],
    ],
    'DDSR' => ['inicio' => 'eventos', 'menu' => $eventos],
    'DAT'  => ['inicio' => 'eventos', 'menu' => $eventos],
    'DG'   => ['inicio' => 'eventos', 'menu' => $eventos],
];
