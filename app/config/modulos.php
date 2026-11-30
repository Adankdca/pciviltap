<?php
/**
 * MÓDULOS DEL PANEL POR DIRECCIÓN
 * Qué menú ve cada dirección y a qué página llega al iniciar sesión.
 * Para dar panel a otra dirección (DAE, DDSR...) basta con agregarla aquí.
 * El administrador ve los menús de todas las direcciones.
 */
return [
    'DIAR' => [
        'inicio' => 'panel',
        'menu'   => [
            'panel'       => ['Bandeja de trámites', 'flaticon-list-3'],
            'panel/todos' => ['Todos los trámites',  'flaticon-folder-1'],
        ],
    ],
    'DRR' => [
        'inicio' => 'eventos',
        'menu'   => [
            'eventos'       => ['Tablero de eventos', 'flaticon-analytics'],
            'eventos/lista' => ['Eventos registrados', 'flaticon-list-1'],
            'eventos/nuevo' => ['Registrar evento',    'flaticon-add'],
        ],
    ],
];
