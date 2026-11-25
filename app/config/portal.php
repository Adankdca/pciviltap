<?php
/**
 * CONTENIDO DEL PORTAL PÚBLICO
 * --------------------------------------------------------------
 * Aquí vive el menú y los textos de cada sección. Para agregar o
 * cambiar una opción del menú solo se edita este arreglo; el header
 * y las páginas se construyen solos a partir de él.
 *
 * Textos tomados de los Términos de Referencia (09/11/2026).
 */

return [

    // ---------------- Menú principal ----------------
    // 'ruta' => ruta del router; 'items' => submenú
    'menu' => [
        ['texto' => 'Inicio',      'ruta' => 'inicio', 'icono' => 'flaticon-home-2'],
        ['texto' => 'Conócenos',   'ruta' => 'conocenos', 'icono' => 'flaticon-users'],
        ['texto' => 'Normatividad','ruta' => 'normatividad', 'icono' => 'flaticon-file-1'],
        ['texto' => 'SPCM', 'icono' => 'flaticon-security', 'items' => 'spcm'],   // toma los items de 'spcm'
        ['texto' => 'Prensa',      'ruta' => 'prensa', 'icono' => 'flaticon-speech-bubble-1'],
        ['texto' => 'Datos personales', 'ruta' => 'datos-personales', 'icono' => 'flaticon-lock'],
    ],

    // ---------------- Conócenos ----------------
    'conocenos' => [
        'resumen' => 'La Secretaría de Protección Civil Tapachula es una Secretaría Municipal, que tiene como objeto principal conducir las acciones tendientes a salvaguardar la integridad física de los habitantes, frente a la eventualidad de riesgo, emergencias, siniestros o desastres, en consecuencia implementa acciones de prevención, mitigación, auxilio, restablecimiento y recuperación; por lo tanto incorpora la participación ciudadana a través de los Comités Humanistas de Protección Civil para promover la cultura de la protección civil.',
        'mision'  => 'Proteger la vida, el patrimonio y el medio ambiente ante los riesgos de desastres, a través del manejo integral de éstos con oportunidad y pertinencia observando la aplicación de la ley, el respeto a los derechos humanos, la diversidad cultural y la equidad de género, impulsando el desarrollo sostenible.',
        'vision'  => 'Ser una Secretaría que promueva y coordine el establecimiento de políticas públicas y acciones destinadas a la Gestión integral de riesgos de desastres con una alta participación ciudadana y de instancias de los diversos órdenes de gobierno, además de la colaboración de los tres niveles de gobierno para actuar siempre de manera anticipada, eficiente y oportuna.',
    ],

    // ---------------- Normatividad (PDF en public/docs/) ----------------
    'normatividad' => [
        ['titulo' => 'Ley para la Gestión Integral del Riesgo de Desastres y Protección Civil del Estado de Chiapas', 'archivo' => 'ley-gestion-integral-riesgo-chiapas.pdf'],
        ['titulo' => 'Ley General de Protección Civil', 'archivo' => 'ley-general-proteccion-civil.pdf'],
        ['titulo' => 'Ley de Ingresos Tapachula', 'archivo' => 'ley-ingresos-tapachula.pdf'],
        ['titulo' => 'Bando Municipal y Buen Gobierno', 'archivo' => 'bando-municipal.pdf'],
        ['titulo' => 'Atlas de Riesgos del Municipio de Tapachula', 'archivo' => 'atlas-riesgos-tapachula.pdf'],
    ],

    // ---------------- SPCM (servicios) ----------------
    // slug => datos. Cada uno se abre en index.php?r=spcm&s=slug
    'spcm' => [
        'tramites'      => ['titulo' => 'Trámites y Servicios', 'icono' => 'flaticon-list-3',
                            'descripcion' => 'Consulta los trámites y servicios que ofrece la Secretaría y sus requisitos.'],
        'refugios'      => ['titulo' => 'Refugios Temporales', 'icono' => 'flaticon-home',
                            'descripcion' => 'Formatos, mapa de ubicación, información general y contactos de los refugios temporales.'],
        'estaciones'    => ['titulo' => 'Red de Estaciones Hidrometeorológicas', 'icono' => 'flaticon-dashboard',
                            'descripcion' => 'Información de las estaciones de la red PCIVILTAP para alertas tempranas.'],
        'comites'       => ['titulo' => 'Comités Humanistas de Protección Civil', 'icono' => 'flaticon-network',
                            'descripcion' => 'Mapas y directorio de los Comités Humanistas de Protección Civil.'],
        'voluntad'      => ['titulo' => 'Servicios con Voluntad para Transformar', 'icono' => 'flaticon-like',
                            'descripcion' => 'Carta descriptiva del programa y solicitud.'],
        'cineconciencia'=> ['titulo' => 'Cineconciencia', 'icono' => 'flaticon-presentation',
                            'descripcion' => 'Carta descriptiva del programa y solicitud.'],
        'cursos'        => ['titulo' => 'Cursos para Unidades Internas y Protección Civil', 'icono' => 'flaticon-medal',
                            'descripcion' => 'Fichas descriptivas de los cursos y solicitudes.'],
        'mapas'         => ['titulo' => 'Mapas de Vulnerabilidad del Atlas de Riesgos', 'icono' => 'flaticon-map-location',
                            'descripcion' => 'Consulta los mapas de vulnerabilidad del Atlas de Riesgos del municipio.'],
    ],

    // ---------------- Páginas sencillas ----------------
    'paginas' => [
        'prensa' => ['titulo' => 'Prensa', 'icono' => 'flaticon-speech-bubble-1',
                     'descripcion' => 'Comunicados de prensa de la Secretaría de Protección Civil Tapachula.'],
        'datos-personales' => ['titulo' => 'Protección de Datos Personales', 'icono' => 'flaticon-lock',
                     'descripcion' => 'Consulta la información institucional sobre el tratamiento de los datos personales, el ejercicio de los derechos ARCO y los documentos aplicables.'],
    ],

    // ---------------- Direcciones (sección "Nuestras áreas") ----------------
    'areas' => [
        ['siglas' => 'DIAR', 'nombre' => 'Dirección de Identificación y Análisis de Riesgo', 'logo' => 'diar.png'],
        ['siglas' => 'DRR',  'nombre' => 'Dirección de Reducción de Riesgos',                'logo' => 'drr.png'],
        ['siglas' => 'DAE',  'nombre' => 'Dirección Administración de la Emergencia',        'logo' => 'dae.png'],
        ['siglas' => 'DDSR', 'nombre' => 'Dirección de Desarrollo Sostenible y Resiliencia',  'logo' => 'ddsr.png'],
        ['siglas' => 'DAT',  'nombre' => 'Dirección de Administración Tecnológica',           'logo' => 'dat.png'],
    ],
];
