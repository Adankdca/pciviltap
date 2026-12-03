<?php
/**
 * Presentación pública del catálogo de trámites de la DIAR (página "Trámites y servicios").
 * Los trámites, requisitos, pago y visita salen de la base de datos; aquí solo van
 * los íconos y los textos cortos de cada categoría y de cada trámite.
 *
 * FOTOS: si existe public/img/tramites/<CLAVE>.jpg (p. ej. CAR.jpg) se usa como portada
 * de la tarjeta; si no, se muestra la portada ilustrada con el ícono.
 * Tamaño recomendado de la foto: 800 × 500 px, JPG de menos de 150 KB.
 */
return [
    'categorias' => [
        'Permisos de eventos' => [
            'icono' => 'fas fa-calendar-check',
            'descripcion' => 'Carreras, caravanas, eventos masivos y no masivos, y eventos socio-organizativos.',
        ],
        'Dictamen de cumplimiento' => [
            'icono' => 'fas fa-file-signature',
            'descripcion' => 'Empresas, tortillerías y programas internos de protección civil.',
        ],
        'Opiniones técnicas' => [
            'icono' => 'fas fa-clipboard-list',
            'descripcion' => 'Empresas, casa habitación, plazas, bodegas, predios y escuelas. Incluyen visita de inspección.',
        ],
        'Otros servicios' => [
            'icono' => 'fas fa-hands-helping',
            'descripcion' => 'Capacitaciones y servicio de ambulancia.',
        ],
    ],

    'tramites' => [
        'ENM' => ['icono' => 'fas fa-users',               'resumen' => 'Eventos con asistencia reducida: reuniones, presentaciones y celebraciones.'],
        'EMA' => ['icono' => 'fas fa-ticket-alt',          'resumen' => 'Ferias, palenques, conciertos y otros eventos con gran afluencia de personas.'],
        'CAR' => ['icono' => 'fas fa-flag-checkered',      'resumen' => 'Carreras atléticas y recreativas en la vía pública.'],
        'CAV' => ['icono' => 'fas fa-car-side',            'resumen' => 'Caravanas, peregrinaciones y desfiles de carros alegóricos.'],
        'ESO' => ['icono' => 'fas fa-handshake',           'resumen' => 'Eventos sociales y organizativos con presencia de público.'],
        'E13' => ['icono' => 'fas fa-store-alt',           'resumen' => 'Negocios y empresas de 1 a 3 empleados.'],
        'E4A' => ['icono' => 'fas fa-industry',            'resumen' => 'Empresas de 4 empleados en adelante.'],
        'TOR' => ['icono' => 'fas fa-fire',                'resumen' => 'Dictamen de cumplimiento para tortillerías.'],
        'PIN' => ['icono' => 'fas fa-clipboard-check',     'resumen' => 'Guarderías, centros comerciales, escuelas, dependencias, restaurantes, empresas e industria.'],
        'OEM' => ['icono' => 'fas fa-building',            'resumen' => 'Opinión técnica de protección civil para empresas.'],
        'OCH' => ['icono' => 'fas fa-home',                'resumen' => 'Opinión técnica para casa habitación.'],
        'OPL' => ['icono' => 'fas fa-shopping-bag',        'resumen' => 'Opinión técnica para plazas comerciales.'],
        'OBO' => ['icono' => 'fas fa-warehouse',           'resumen' => 'Opinión técnica para bodegas.'],
        'OPR' => ['icono' => 'fas fa-map-marked-alt',      'resumen' => 'Opinión técnica para predios.'],
        'OEP' => ['icono' => 'fas fa-school',              'resumen' => 'Opinión técnica para escuelas privadas.'],
        'OEU' => ['icono' => 'fas fa-graduation-cap',      'resumen' => 'Opinión técnica para escuelas públicas.'],
        'CAP' => ['icono' => 'fas fa-chalkboard-teacher',  'resumen' => 'Capacitaciones en materia de protección civil.'],
        'AMB' => ['icono' => 'fas fa-ambulance',           'resumen' => 'Servicio de ambulancia para eventos.'],
    ],
];
