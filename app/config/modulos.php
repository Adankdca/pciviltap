<?php
/**
 * MÓDULOS DEL PANEL POR DIRECCIÓN
 * Qué menú ve cada dirección y a qué página llega al iniciar sesión.
 * Todas las direcciones tienen el módulo de COMUNICADOS (en el código: eventos), cada una con los suyos;
 * la DIAR además tiene los trámites. El administrador ve los menús de todas.
 * La Dirección General (DG) y el administrador pueden consultar los eventos de todas las direcciones.
 */
$eventos = ['eventos' => ['Comunicado', 'flaticon-speech-bubble-1']];   // ruta interna "eventos"; se muestra como Comunicado

return [
    'DIAR' => [
        'inicio' => 'panel',
        'menu'   => [
            'panel'       => ['Bandeja de trámites', 'flaticon-list-3'],
            'panel/todos' => ['Todos los trámites',  'flaticon-folder-1'],
        ] + $eventos,
    ],
    'DRR'  => ['inicio' => 'eventos', 'menu' => $eventos],
    'DAE'  => ['inicio' => 'eventos', 'menu' => $eventos],
    'DDSR' => ['inicio' => 'eventos', 'menu' => $eventos],
    'DAT'  => ['inicio' => 'eventos', 'menu' => $eventos],
    'DG'   => ['inicio' => 'eventos', 'menu' => $eventos],
];
