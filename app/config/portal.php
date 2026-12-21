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
        ['texto' => 'Documentos DDSR', 'ruta' => 'documentos', 'icono' => 'flaticon-folder-1'],
        ['texto' => 'SPCM', 'icono' => 'flaticon-security', 'items' => 'spcm'],   // toma los items de 'spcm'
        // Submenú con opciones fijas: 'items' es un arreglo y 'clave' marca la opción activa
        ['texto' => 'Trámites en línea', 'clave' => 'tramites', 'icono' => 'flaticon-list-3', 'items' => [
            ['texto' => 'Catálogo de trámites', 'ruta' => 'tramites',         'icono' => 'flaticon-list-3'],
            ['texto' => 'Iniciar trámite',      'ruta' => 'tramite/nuevo',    'icono' => 'flaticon-add'],
            ['texto' => 'Servicios de emergencias', 'ruta' => 'servicios',    'icono' => 'flaticon-alarm'],
            ['texto' => 'Capacitaciones y comités', 'ruta' => 'reduccion',    'icono' => 'flaticon-presentation-1'],
            ['texto' => 'Consultar mi trámite', 'ruta' => 'tramite/consulta', 'icono' => 'flaticon-search'],
        ]],
        ['texto' => 'Comunicado',  'ruta' => 'comunicados', 'icono' => 'flaticon-speech-bubble-1'],
        ['texto' => 'Cursos',      'ruta' => 'cursos',      'icono' => 'flaticon-presentation'],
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
        ['titulo' => 'Ley de Ingresos para el Ejercicio Fiscal 2026 del Municipio de Tapachula, Chiapas', 'archivo' => 'ley-ingresos-tapachula.pdf'],
        ['titulo' => 'Bando de Policía y Gobierno del Municipio de Tapachula', 'archivo' => 'bando-municipal.pdf'],
        ['titulo' => 'Atlas de Peligros y Riesgos del Municipio de Tapachula, Chiapas 2025', 'archivo' => 'atlas-riesgos-tapachula.pdf'],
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
                            'descripcion' => 'Estrategia itinerante que acerca los servicios de la Secretaría a escuelas y comunidades.',
                            'contenido'   => 'Es una estrategia itinerante de proximidad social y atención integral que acerca los servicios operativos, preventivos y educativos de la Secretaría directamente a escuelas y comunidades. A través de jornadas territoriales, se despliega personal y equipamiento para impartir capacitaciones en primeros auxilios, ejecutar acciones directas de reducción de riesgos (como podas preventivas), realizar inspecciones y verificaciones de seguridad, así como ofrecer exhibiciones de ambulancias, camiones cisterna y actividades lúdicas enfocadas en la gestión integral de riesgos de desastres. Con ello, se fortalece el vínculo ciudadano y se consolida una cultura de autoprotección y prevención activa.',
                            'requisitos'  => []],   // pendientes: el documento de la Secretaría aún no los trae
        'cineconciencia'=> ['titulo' => 'Cineconciencia', 'icono' => 'flaticon-presentation',
                            'descripcion' => 'Programa comunitario que usa el cine como herramienta educativa para la prevención.',
                            'contenido'   => 'Es un programa comunitario de proximidad social y cultura de la prevención que utiliza el cine como herramienta educativa. A través de funciones itinerantes en escuelas y comunidades, el programa combina el entretenimiento con una charla introductoria sobre los fenómenos perturbadores, sismos, estiaje, temporada de lluvias e incendios, brindando a la población herramientas prácticas para la autoprotección y el fortalecimiento de la resiliencia comunitaria.',
                            'requisitos'  => [
                                'Tiempo'       => 'Disponer de al menos 2 horas para la plática introductoria y la función.',
                                'Agenda'       => 'Programar y confirmar la fecha de visita con anticipación.',
                                'Espacio'      => 'Contar con un lugar amplio, cerrado y con poca luz para instalar nuestra pantalla inflable.',
                                'Electricidad' => 'Tener acceso a una toma de energía eléctrica cercana al área de proyección.',
                                'Supervisión'  => 'Mantener a personal responsable (docentes o líderes comunitarios) vigilando y acompañando a los grupos en todo momento.',
                            ]],
        'cursos'        => ['titulo' => 'Cursos para Unidades Internas y Protección Civil', 'icono' => 'flaticon-medal',
                            'descripcion' => 'Fichas descriptivas de los cursos y solicitudes.'],
        'mapas'         => ['titulo' => 'Mapas del Atlas de Peligros y Riesgos', 'icono' => 'flaticon-map-location',
                            'descripcion' => 'Consulta y descarga los mapas del Atlas de Peligros y Riesgos del municipio.'],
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
