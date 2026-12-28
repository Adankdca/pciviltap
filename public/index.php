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
    'tramites'         => ['PortalController', 'tramites'],
    'prensa'           => ['PortalController', 'prensa'],          // redirige a comunicados
    'comunicados'        => ['PortalController', 'comunicados'],
    'comunicados/imagen' => ['PortalController', 'comunicadoImagen'],

    // Portal · cursos para el público (cursantes)
    'cursos'                => ['CursoPublicoController', 'index'],
    'cursos/ver'            => ['CursoPublicoController', 'ver'],
    'cursos/registro'       => ['CursoPublicoController', 'registro'],
    'cursos/acceso'         => ['CursoPublicoController', 'acceso'],
    'cursos/recuperar'      => ['CursoPublicoController', 'recuperar'],
    'cursos/salir'          => ['CursoPublicoController', 'salir'],
    'cursos/cuenta'         => ['CursoPublicoController', 'cuenta'],
    'cursos/mis-cursos'     => ['CursoPublicoController', 'misCursos'],
    'cursos/inscribir'      => ['CursoPublicoController', 'inscribir'],
    'cursos/estudiar'       => ['CursoPublicoController', 'estudiar'],
    'cursos/material'       => ['CursoPublicoController', 'material'],
    'cursos/examen'         => ['CursoPublicoController', 'examen'],
    'cursos/examen-enviar'  => ['CursoPublicoController', 'enviarExamen'],
    'cursos/certificado'    => ['CursoPublicoController', 'certificado'],
    // Documentos DDSR (portal)
    'documentos'            => ['DocumentoPublicoController', 'index'],
    'documentos/archivo'    => ['DocumentoPublicoController', 'archivo'],
    // Servicios de la DAE (portal)
    'servicios'             => ['ServicioPublicoController', 'index'],
    'servicios/solicitar'   => ['ServicioPublicoController', 'solicitar'],
    'servicios/registrado'  => ['ServicioPublicoController', 'registrado'],
    'servicios/ver'         => ['ServicioPublicoController', 'ver'],
    'servicios/subir'       => ['ServicioPublicoController', 'subir'],
    'servicios/archivo'     => ['ServicioPublicoController', 'archivo'],
    'servicios/salir'       => ['ServicioPublicoController', 'salir'],
    'servicios/factura'     => ['ServicioPublicoController', 'factura'],
    'servicios/orden-pago'  => ['ServicioPublicoController', 'ordenPago'],
    // Capacitaciones y comités de la DRR (portal)
    'reduccion'             => ['ReduccionPublicoController', 'index'],
    'reduccion/solicitar'   => ['ReduccionPublicoController', 'solicitar'],
    'reduccion/registrado'  => ['ReduccionPublicoController', 'registrado'],
    'reduccion/ver'         => ['ReduccionPublicoController', 'ver'],
    'reduccion/subir'       => ['ReduccionPublicoController', 'subir'],
    'reduccion/archivo'     => ['ReduccionPublicoController', 'archivo'],
    'reduccion/constancias' => ['ReduccionPublicoController', 'constancias'],
    'reduccion/salir'       => ['ReduccionPublicoController', 'salir'],
    'reduccion/factura'     => ['ReduccionPublicoController', 'factura'],
    'reduccion/orden-pago'  => ['ReduccionPublicoController', 'ordenPago'],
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
    'panel/documento'  => ['PanelController', 'documento'],

    // Trámites en línea (solicitante, sin cuenta: folio + clave)
    'tramite/nuevo'      => ['TramiteController', 'nuevo'],
    'tramite/registrado' => ['TramiteController', 'registrado'],
    'tramite/consulta'   => ['TramiteController', 'consulta'],
    'tramite/ver'        => ['TramiteController', 'ver'],
    'tramite/subir'      => ['TramiteController', 'subir'],
    // Panel · cursos y evaluaciones (permiso "Administra cursos")
    'capacitacion'                 => ['CursoController', 'index'],
    'capacitacion/nuevo'           => ['CursoController', 'nuevo'],
    'capacitacion/editar'          => ['CursoController', 'editar'],
    'capacitacion/guardar'         => ['CursoController', 'guardar'],
    'capacitacion/modulo'          => ['CursoController', 'modulo'],
    'capacitacion/modulo-guardar'  => ['CursoController', 'guardarModulo'],
    'capacitacion/pregunta-guardar'=> ['CursoController', 'guardarPregunta'],
    'capacitacion/pregunta-quitar' => ['CursoController', 'quitarPregunta'],
    'capacitacion/archivo'         => ['CursoController', 'archivo'],
    'capacitacion/participantes'   => ['CursoController', 'participantes'],
    'capacitacion/inscripcion'     => ['CursoController', 'inscripcion'],
    'capacitacion/habilitar'       => ['CursoController', 'habilitar'],
    'capacitacion/certificado'     => ['CursoController', 'certificado'],
    'capacitacion/enviar-resultado'=> ['CursoController', 'enviarResultado'],
    'capacitacion/ver-certificado' => ['CursoController', 'descargarCertificado'],

    // Panel · usuarios (solo administrador) y cuenta propia
    'usuarios'             => ['UsuarioController', 'index'],
    'usuarios/nuevo'       => ['UsuarioController', 'nuevo'],
    'usuarios/editar'      => ['UsuarioController', 'editar'],
    'usuarios/guardar'     => ['UsuarioController', 'guardar'],
    'usuarios/restablecer' => ['UsuarioController', 'restablecer'],
    'cuenta'               => ['CuentaController', 'index'],
    'cuenta/guardar'       => ['CuentaController', 'guardar'],

    // Panel · módulo de eventos (todas las direcciones)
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
    'eventos/tipos'          => ['EventoController', 'tipos'],
    'eventos/tipo-guardar'   => ['EventoController', 'guardarTipo'],
    'tramite/evidencias' => ['TramiteController', 'subirEvidencias'],
    'tramite/pago'       => ['TramiteController', 'subirPago'],
    'tramite/documento'  => ['TramiteController', 'documento'],
    'tramite/salir'      => ['TramiteController', 'salir'],
    'tramite/factura'    => ['TramiteController', 'factura'],
    'tramite/orden-pago' => ['TramiteController', 'ordenPago'],
    'factura/constancia' => ['FacturaController', 'constancia'],
    'factura/orden-pago' => ['FacturaController', 'ordenPago'],

    // Bitácora de emergencias (panel, solo interno)
    'bitacora'               => ['BitacoraController', 'index'],
    'bitacora/tablero'       => ['BitacoraController', 'tablero'],
    'bitacora/nuevo'         => ['BitacoraController', 'nuevo'],
    'bitacora/editar'        => ['BitacoraController', 'editar'],
    'bitacora/guardar'       => ['BitacoraController', 'guardar'],
    'bitacora/ver'           => ['BitacoraController', 'ver'],
    'bitacora/eliminar'      => ['BitacoraController', 'eliminar'],
    'bitacora/cronometria'   => ['BitacoraController', 'cronometria'],
    'bitacora/fila'          => ['BitacoraController', 'fila'],
    'bitacora/fila-quitar'   => ['BitacoraController', 'quitarFila'],
    'bitacora/fotos'         => ['BitacoraController', 'fotos'],
    'bitacora/foto'          => ['BitacoraController', 'foto'],
    'bitacora/foto-accion'   => ['BitacoraController', 'fotoAccion'],
    'bitacora/catalogos'     => ['BitacoraController', 'catalogos'],

    // Panel DDSR: documentos
    'ddsr/documentos'        => ['DocumentoController', 'index'],
    'ddsr/carpeta-guardar'   => ['DocumentoController', 'guardarCarpeta'],
    'ddsr/carpeta-quitar'    => ['DocumentoController', 'quitarCarpeta'],
    'ddsr/subir'             => ['DocumentoController', 'subir'],
    'ddsr/archivo-renombrar' => ['DocumentoController', 'renombrarArchivo'],
    'ddsr/archivo-quitar'    => ['DocumentoController', 'quitarArchivo'],

    // Panel DAE: servicios y unidades
    'dae/servicios'          => ['ServicioController', 'index'],
    'dae/servicio'           => ['ServicioController', 'ver'],
    'dae/accion'             => ['ServicioController', 'accion'],
    'dae/adjuntar'           => ['ServicioController', 'adjuntar'],
    'dae/archivo'            => ['ServicioController', 'archivo'],
    'dae/tipos'              => ['ServicioController', 'tipos'],

    // Panel DRR: capacitaciones y comités
    'drr/solicitudes'        => ['ReduccionController', 'index'],
    'drr/solicitud'          => ['ReduccionController', 'ver'],
    'drr/accion'             => ['ReduccionController', 'accion'],
    'drr/adjuntar'           => ['ReduccionController', 'adjuntar'],
    'drr/quitar-archivo'     => ['ReduccionController', 'quitarArchivo'],
    'drr/archivo'            => ['ReduccionController', 'archivo'],
    'drr/participantes'      => ['ReduccionController', 'participantes'],
    'drr/datos-constancia'   => ['ReduccionController', 'datosConstancia'],
    'drr/constancias'        => ['ReduccionController', 'constancias'],
    'drr/firmada'            => ['ReduccionController', 'firmada'],
    'drr/quitar-firmada'     => ['ReduccionController', 'quitarFirmada'],
    'drr/ver-firmada'        => ['ReduccionController', 'verFirmada'],
    'drr/catalogo'           => ['ReduccionController', 'catalogo'],
    'unidades'               => ['UnidadController', 'index'],
    'unidades/nueva'         => ['UnidadController', 'nueva'],
    'unidades/editar'        => ['UnidadController', 'editar'],
    'unidades/guardar'       => ['UnidadController', 'guardar'],
    'unidades/ver'           => ['UnidadController', 'ver'],
    'unidades/foto'          => ['UnidadController', 'foto'],
    'unidades/fotos'         => ['UnidadController', 'subirFotosPost'],
    'unidades/foto-accion'   => ['UnidadController', 'fotoAccion'],
    'unidades/mantenimiento' => ['UnidadController', 'mantenimiento'],
    'unidades/mantenimiento-quitar' => ['UnidadController', 'quitarMantenimiento'],
    'unidades/factura'       => ['UnidadController', 'factura'],
    'combustible'            => ['CombustibleController', 'index'],
    'combustible/nuevo'      => ['CombustibleController', 'nuevo'],
    'combustible/editar'     => ['CombustibleController', 'editar'],
    'combustible/guardar'    => ['CombustibleController', 'guardar'],
    'combustible/pdf'        => ['CombustibleController', 'pdf'],
    'combustible/quitar'     => ['CombustibleController', 'quitar'],
    'combustible/ajustes'    => ['CombustibleController', 'ajustes'],

    // Panel DAT: inventario tecnológico (PCIVILTAP, VHF, Multi-alerta, Eventos)
    'dat'                    => ['DatController', 'index'],
    'dat/nuevo'              => ['DatController', 'nuevo'],
    'dat/editar'             => ['DatController', 'editar'],
    'dat/guardar'            => ['DatController', 'guardar'],
    'dat/estacion'           => ['DatController', 'estacion'],
    'dat/estatus'            => ['DatController', 'estatus'],
    'dat/historial'          => ['DatController', 'historial'],
    'dat/resguardo'          => ['DatController', 'resguardo'],
    'dat/corregir'           => ['DatController', 'corregir'],
    'dat/mantenimiento'      => ['DatController', 'mantenimiento'],
    'dat/programado-quitar'  => ['DatController', 'cancelarProgramado'],
    'dat/mantenimiento-corregir' => ['DatController', 'corregirMantenimiento'],
    'dat/archivo'            => ['DatController', 'archivo'],
    'dat/ficha'              => ['DatController', 'ficha'],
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
    error_log('PDOException en ' . $ruta . ': ' . $ex->getMessage());
    exit(MODO_LOCAL
        ? 'Error de base de datos: ' . e($ex->getMessage())
        : 'Ocurrió un problema al consultar la información. Intenta de nuevo en unos minutos.');
}
