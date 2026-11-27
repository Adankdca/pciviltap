-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 27-11-2026 a las 06:19:43
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `pciviltap_db`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `bitacora`
--

CREATE TABLE `bitacora` (
  `id` bigint(20) NOT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `accion` varchar(60) NOT NULL,
  `detalle` varchar(500) DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `bitacora`
--

INSERT INTO `bitacora` (`id`, `usuario_id`, `accion`, `detalle`, `ip`, `creado_en`) VALUES
(1, 3, 'login', NULL, '::1', '2026-11-26 19:11:23'),
(2, 3, 'logout', NULL, '::1', '2026-11-26 19:21:10'),
(3, 3, 'login', NULL, '::1', '2026-11-26 19:22:14'),
(4, 3, 'logout', NULL, '::1', '2026-11-26 19:22:30'),
(5, 2, 'login', NULL, '::1', '2026-11-26 19:22:59'),
(6, 2, 'archivo.descargar', 'tramite 1 · LOS MOMENTOS DE LA INVESTIGACIÓN (1).pdf', '::1', '2026-11-26 20:35:36'),
(7, 2, 'tramite.nota', 'DIAR-CAV-2026-00001', '::1', '2026-11-26 20:36:20'),
(8, 2, 'tramite.tomar', 'DIAR-CAV-2026-00001', '::1', '2026-11-26 20:36:48'),
(9, 2, 'tramite.observar', 'DIAR-CAV-2026-00001', '::1', '2026-11-26 20:37:40'),
(10, 2, 'archivo.descargar', 'tramite 1 · Fichas obras (1).pdf', '::1', '2026-11-26 20:39:45'),
(11, 2, 'tramite.tomar', 'DIAR-CAV-2026-00001', '::1', '2026-11-26 20:40:18'),
(12, 2, 'tramite.validar', 'DIAR-CAV-2026-00001', '::1', '2026-11-26 20:40:31'),
(13, 2, 'tramite.autorizar', 'DIAR-CAV-2026-00001', '::1', '2026-11-26 20:41:16'),
(14, 2, 'archivo.descargar', 'tramite 1 · Fichas obras (1).pdf', '::1', '2026-11-26 20:43:16'),
(15, 2, 'archivo.descargar', 'tramite 1 · WhatsApp Image 2026-11-16 at 4.09.16 PM.jpeg', '::1', '2026-11-26 20:43:27'),
(16, 2, 'archivo.descargar', 'tramite 1 · WhatsApp Image 2026-11-16 at 4.09.16 PM.jpeg', '::1', '2026-11-26 20:43:41'),
(17, 2, 'tramite.validar_pago', 'DIAR-CAV-2026-00001', '::1', '2026-11-26 20:44:16'),
(18, 2, 'tramite.concluir', 'DIAR-CAV-2026-00001', '::1', '2026-11-26 20:45:19');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `direcciones`
--

CREATE TABLE `direcciones` (
  `id` int(11) NOT NULL,
  `siglas` varchar(10) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `direcciones`
--

INSERT INTO `direcciones` (`id`, `siglas`, `nombre`, `activo`) VALUES
(1, 'DIAR', 'Dirección de Identificación y Análisis de Riesgo', 1),
(2, 'DRR', 'Dirección de Reducción de Riesgos', 1),
(3, 'DAE', 'Dirección Administración de la Emergencia', 1),
(4, 'DDSR', 'Dirección de Desarrollo Sostenible y Resiliencia', 1),
(5, 'DAT', 'Dirección de Administración Tecnológica', 1),
(6, 'DG', 'Dirección General', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `folios`
--

CREATE TABLE `folios` (
  `anio` int(11) NOT NULL,
  `ultimo` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `folios`
--

INSERT INTO `folios` (`anio`, `ultimo`) VALUES
(2026, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `requisitos`
--

CREATE TABLE `requisitos` (
  `id` int(11) NOT NULL,
  `tramite_tipo_id` int(11) NOT NULL,
  `orden` int(11) NOT NULL,
  `nombre` varchar(250) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `obligatorio` tinyint(1) NOT NULL DEFAULT 1,
  `activo` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `requisitos`
--

INSERT INTO `requisitos` (`id`, `tramite_tipo_id`, `orden`, `nombre`, `descripcion`, `obligatorio`, `activo`) VALUES
(1, 3, 1, 'Oficio dirigido al Secretario de Protección Civil', 'Solicitando la revisión del plan específico y la autorización de dictamen de cumplimiento de evento.', 1, 1),
(2, 3, 2, 'Plan específico', 'Introducción; objetivo del plan específico; objetivo general del evento; datos generales del evento (aforo de personas); datos generales del organizador (nombre completo, teléfono); croquis de la ruta señalando salida y meta; descripción de la ruta; señalización de los kilómetros; señalización de los puntos de hidratación; marco jurídico (reglas internas del evento); evaluación de riesgos; líneas de acción para prevenir, reducir y eliminar riesgos; dependencias que participarán (tránsito, ambulancia, etc.); organigrama del personal del evento; agradecimiento. Presentarlo con 30 días de anticipación.', 1, 1),
(3, 3, 3, 'Identificación oficial del organizador', 'Copia legible.', 1, 1),
(4, 4, 1, 'Oficio dirigido al Secretario de Protección Civil', 'Solicitando la revisión del plan específico y la autorización de dictamen de cumplimiento de evento.', 1, 1),
(5, 4, 2, 'Plan específico', 'Introducción; objetivo del plan específico; objetivo general del evento; datos generales del evento (número de unidades o, si es caminata, número de personas); tipo de unidades (camionetas, motos, automóviles, etc.); datos generales del organizador (nombre completo, teléfono); ruta de la caravana; ubicación de salida y llegada; marco jurídico (reglas internas); evaluación de riesgos; líneas de acción para prevenir, reducir y eliminar riesgos; dependencias que participarán (tránsito, ambulancia, etc.); organigrama del personal del evento (logística y control); agradecimiento. Presentarlo con 30 días de anticipación.', 1, 1),
(6, 4, 3, 'Identificación oficial del organizador', 'Copia legible.', 1, 1),
(7, 5, 1, 'Oficio dirigido al Secretario de Protección Civil', 'Solicitando la revisión del plan específico y la autorización de dictamen de cumplimiento de evento.', 1, 1),
(8, 5, 2, 'Plan específico', 'Introducción; objetivo del plan específico; objetivo general del evento; datos generales del evento (aforo de personas); datos generales del organizador; datos geográficos del evento; marco jurídico; evaluación de riesgos; líneas de acción para prevenir, reducir y eliminar riesgos; dependencias que participarán (tránsito, ambulancia, etc.); organigrama del personal del evento; agradecimiento. Presentarlo con 30 días de anticipación.', 1, 1),
(9, 8, 1, 'Oficio dirigido al Secretario de Protección Civil', 'Solicitando la revisión del programa interno y la autorización de dictamen de cumplimiento.', 1, 1),
(10, 8, 2, 'Programa interno: introducción, objetivo general, objetivo específico y datos del inmueble', NULL, 1, 1),
(11, 8, 3, 'Carta de corresponsabilidad', NULL, 1, 1),
(12, 8, 4, 'Marco jurídico que regula los establecimientos en materia de protección civil', NULL, 1, 1),
(13, 8, 5, 'Inventario de recursos materiales', 'Extintores, botiquín de primeros auxilios, de acuerdo a la NOM-003-SEGOB-2011 y NOM-026-STPS-2008.', 1, 1),
(14, 8, 6, 'Análisis de riesgos internos y circundantes', NULL, 1, 1),
(15, 8, 7, 'Directorio de instituciones de emergencia externas disponibles en la zona', NULL, 1, 1),
(16, 8, 8, 'Acta constitutiva de la unidad interna de protección civil', NULL, 1, 1),
(17, 8, 9, 'Directorio de la unidad interna de protección civil y personal brigadista', NULL, 1, 1),
(18, 8, 10, 'Dictamen eléctrico', 'Emitido por profesional acreditado con UVIE, con base en la NOM-001-SEDE-2012.', 1, 1),
(19, 8, 11, 'Dictamen técnico de instalaciones de aprovechamiento de gas L.P.', 'De acuerdo a la NOM-004-SEDG-2004 y NOM-013-SEDG-2002.', 1, 1),
(20, 8, 12, 'Macro y micro localización del inmueble', NULL, 1, 1),
(21, 8, 13, 'Reporte fotográfico de las áreas del inmueble y señalética', 'Señalética de acuerdo a la NOM-003-SEGOB-2011.', 1, 1),
(22, 8, 14, 'Constancias de capacitación en uso y manejo de extintores', NULL, 1, 1),
(23, 8, 15, 'Constancias de capacitación de primeros auxilios', NULL, 1, 1),
(24, 8, 16, 'Evidencia de extintores de PQS y CO2 disponibles', NULL, 1, 1),
(25, 8, 17, 'Constancia de personal acreditado en protección civil', NULL, 1, 1),
(26, 9, 0, 'Oficio dirigido al Secretario de Protección Civil', 'Solicitando la revisión del programa interno y la autorización de dictamen de cumplimiento.', 1, 1),
(27, 9, 1, 'Carta de corresponsabilidad firmada por ambas partes y su vigencia', NULL, 1, 1),
(28, 9, 2, 'Registro y certificado vigente del profesional acreditado en materia de protección civil', NULL, 1, 1),
(29, 9, 3, 'Datos generales de la empresa y/o establecimiento', NULL, 1, 1),
(30, 9, 4, 'Marco jurídico que regula a los establecimientos en materia de protección civil', NULL, 1, 1),
(31, 9, 5, 'Inventario de recursos materiales y humanos', 'Extintores, hidrantes, botiquines, lámparas de emergencia, cascos, chalecos, etc.; empleados, brigadistas y otros.', 1, 1),
(32, 9, 6, 'Análisis de riesgos internos y circundantes', NULL, 1, 1),
(33, 9, 7, 'Directorio de cuerpos de emergencia externos disponibles en la zona', NULL, 1, 1),
(34, 9, 8, 'Programas anuales de capacitaciones, simulacros y mantenimiento de instalaciones y equipos de emergencia', NULL, 1, 1),
(35, 9, 9, 'Plan de emergencia y procedimientos específicos de respuesta', NULL, 1, 1),
(36, 9, 10, 'Acta constitutiva de la unidad interna de protección civil', 'Debidamente firmada, con identificaciones de los brigadistas.', 1, 1),
(37, 9, 11, 'Directorio del personal brigadista de la unidad interna', NULL, 1, 1),
(38, 9, 12, 'Plano arquitectónico del inmueble', 'Debe observarse la distribución de las áreas del centro de trabajo.', 1, 1),
(39, 9, 13, 'Plano de ubicación de señalamientos y equipos de emergencia', NULL, 1, 1),
(40, 9, 14, 'Dictamen técnico de seguridad estructural', 'Emitido por director responsable de obra o perito acreditado con registro vigente.', 1, 1),
(41, 9, 15, 'Dictamen técnico de instalaciones eléctricas', 'Emitido por unidad de verificación o perito acreditado, con base en la NOM-001-SEDE-2012.', 1, 1),
(42, 9, 16, 'Dictamen técnico de instalaciones de aprovechamiento de gas L.P.', 'Emitido por unidad de verificación, con base en la NOM-004-SEDG-2004.', 1, 1),
(43, 9, 17, 'Mapa de riesgos internos y externos del inmueble', NULL, 1, 1),
(44, 9, 18, 'Macro y micro localización del inmueble', NULL, 1, 1),
(45, 9, 19, 'Reporte fotográfico del inmueble', 'Donde se observen señalamientos, salidas de emergencia, puntos de reunión y equipos de emergencia.', 1, 1),
(46, 9, 20, 'Póliza de seguro de cobertura amplia de daños a terceros vigente', 'Con fundamento en el art. 156 de la Ley para la Gestión Integral de Riesgo de Desastres y Protección Civil del Estado de Chiapas.', 1, 1),
(47, 9, 21, 'Evidencia documental y fotográfica de simulacros recientes', 'Cédula de evaluación y fotografías.', 1, 1),
(48, 9, 22, 'Evidencia de capacitaciones a las brigadas', 'Fotografías, listas de asistencia y constancias vigentes, impartidas por profesional acreditado.', 1, 1),
(49, 9, 23, 'Bitácora de revisiones periódicas de equipos de emergencia', 'Extintores, hidrantes, planta de emergencia, sensores de gas L.P., etc.', 1, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `roles`
--

CREATE TABLE `roles` (
  `id` int(11) NOT NULL,
  `clave` varchar(30) NOT NULL,
  `nombre` varchar(80) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `roles`
--

INSERT INTO `roles` (`id`, `clave`, `nombre`) VALUES
(1, 'admin', 'Administrador del sistema'),
(2, 'director', 'Director'),
(3, 'revisor', 'Revisor');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tramites`
--

CREATE TABLE `tramites` (
  `id` int(11) NOT NULL,
  `folio` varchar(25) NOT NULL,
  `clave_acceso` varchar(255) NOT NULL,
  `tramite_tipo_id` int(11) NOT NULL,
  `estatus` enum('registrado','enviado','en_revision','con_observaciones','validado','autorizado','pago_enviado','pago_observado','pago_validado','concluido','rechazado','cancelado') NOT NULL DEFAULT 'registrado',
  `sol_tipo_persona` enum('fisica','moral') NOT NULL DEFAULT 'fisica',
  `sol_nombre` varchar(200) NOT NULL,
  `sol_razon_social` varchar(200) DEFAULT NULL,
  `sol_rfc` varchar(13) DEFAULT NULL,
  `sol_telefono` varchar(20) NOT NULL,
  `sol_correo` varchar(150) NOT NULL,
  `nombre_evento_establecimiento` varchar(200) NOT NULL,
  `domicilio` varchar(250) NOT NULL,
  `colonia` varchar(120) DEFAULT NULL,
  `fecha_evento` date DEFAULT NULL,
  `aforo` int(11) DEFAULT NULL,
  `num_empleados` int(11) DEFAULT NULL,
  `comentarios_solicitante` text DEFAULT NULL,
  `revisor_id` int(11) DEFAULT NULL,
  `autorizado_por` int(11) DEFAULT NULL,
  `autorizado_en` datetime DEFAULT NULL,
  `pago_monto` decimal(10,2) DEFAULT NULL,
  `pago_concepto` varchar(250) DEFAULT NULL,
  `pago_referencia` varchar(60) DEFAULT NULL,
  `pago_limite` date DEFAULT NULL,
  `pago_validado_por` int(11) DEFAULT NULL,
  `pago_validado_en` datetime DEFAULT NULL,
  `requiere_voucher_fisico` tinyint(1) NOT NULL DEFAULT 0,
  `voucher_recibido_en` datetime DEFAULT NULL,
  `documento_numero` varchar(40) DEFAULT NULL,
  `indicaciones_cierre` text DEFAULT NULL,
  `concluido_por` int(11) DEFAULT NULL,
  `concluido_en` datetime DEFAULT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  `actualizado_en` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `tramites`
--

INSERT INTO `tramites` (`id`, `folio`, `clave_acceso`, `tramite_tipo_id`, `estatus`, `sol_tipo_persona`, `sol_nombre`, `sol_razon_social`, `sol_rfc`, `sol_telefono`, `sol_correo`, `nombre_evento_establecimiento`, `domicilio`, `colonia`, `fecha_evento`, `aforo`, `num_empleados`, `comentarios_solicitante`, `revisor_id`, `autorizado_por`, `autorizado_en`, `pago_monto`, `pago_concepto`, `pago_referencia`, `pago_limite`, `pago_validado_por`, `pago_validado_en`, `requiere_voucher_fisico`, `voucher_recibido_en`, `documento_numero`, `indicaciones_cierre`, `concluido_por`, `concluido_en`, `creado_en`, `actualizado_en`) VALUES
(1, 'DIAR-CAV-2026-00001', '$2y$10$zyWyq/Bg/02qmRX7zXoySuwSwxs2Vin6tv5Gk/qIiEfp1HsoB8RBu', 4, 'concluido', 'fisica', 'Jose alfredo Estrada Montesinos', NULL, NULL, '9612589308', 'adankdca1980@gmail.com', 'feria chiapas', 'av. gardenias 20', 'el bosque', '2027-01-01', 100, NULL, 'sera un evento que sera de alegria para la comunidad', 2, 2, '2026-11-26 20:41:16', 3000.00, 'Dictamen de cumplimiento · Caravanas, peregrinaciones y desfiles de carros alegóricos', '12545221225', '2026-12-02', 2, '2026-11-26 20:44:16', 1, '2026-11-26 20:45:19', 'dic-001', 'pase a recoger su tramite', 2, '2026-11-26 20:45:19', '2026-11-26 20:30:46', '2026-11-26 20:45:19');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tramite_archivos`
--

CREATE TABLE `tramite_archivos` (
  `id` int(11) NOT NULL,
  `tramite_id` int(11) NOT NULL,
  `tipo` enum('expediente','evidencia','comprobante_pago','orden_pago','documento_emitido') NOT NULL,
  `archivo` varchar(255) NOT NULL,
  `nombre_original` varchar(255) NOT NULL,
  `mime` varchar(100) NOT NULL,
  `tamano` int(11) NOT NULL,
  `version` int(11) NOT NULL DEFAULT 1,
  `vigente` tinyint(1) NOT NULL DEFAULT 1,
  `subido_por` int(11) DEFAULT NULL,
  `subido_en` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `tramite_archivos`
--

INSERT INTO `tramite_archivos` (`id`, `tramite_id`, `tipo`, `archivo`, `nombre_original`, `mime`, `tamano`, `version`, `vigente`, `subido_por`, `subido_en`) VALUES
(1, 1, 'expediente', '1/20261126_203255_1ca53cbded38.pdf', 'LOS MOMENTOS DE LA INVESTIGACIÓN (1).pdf', 'application/pdf', 110978, 1, 0, NULL, '2026-11-26 20:32:55'),
(2, 1, 'expediente', '1/20261126_203910_4fe022e62d0b.pdf', 'Fichas obras (1).pdf', 'application/pdf', 4742, 2, 1, NULL, '2026-11-26 20:39:10'),
(3, 1, 'comprobante_pago', '1/20261126_204233_bfbe90fbdf81.jpeg', 'WhatsApp Image 2026-11-16 at 4.09.16 PM.jpeg', 'image/jpeg', 210726, 1, 1, NULL, '2026-11-26 20:42:33');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tramite_categorias`
--

CREATE TABLE `tramite_categorias` (
  `id` int(11) NOT NULL,
  `direccion_id` int(11) NOT NULL,
  `nombre` varchar(120) NOT NULL,
  `orden` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `tramite_categorias`
--

INSERT INTO `tramite_categorias` (`id`, `direccion_id`, `nombre`, `orden`) VALUES
(1, 1, 'Permisos de eventos', 1),
(2, 1, 'Dictamen de cumplimiento', 2),
(3, 1, 'Opiniones técnicas', 3),
(4, 1, 'Otros servicios', 4);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tramite_seguimiento`
--

CREATE TABLE `tramite_seguimiento` (
  `id` int(11) NOT NULL,
  `tramite_id` int(11) NOT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `estatus_anterior` varchar(30) DEFAULT NULL,
  `estatus_nuevo` varchar(30) DEFAULT NULL,
  `comentario` text NOT NULL,
  `visible_solicitante` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `tramite_seguimiento`
--

INSERT INTO `tramite_seguimiento` (`id`, `tramite_id`, `usuario_id`, `estatus_anterior`, `estatus_nuevo`, `comentario`, `visible_solicitante`, `creado_en`) VALUES
(1, 1, NULL, NULL, 'registrado', 'Trámite registrado. Se generó el folio DIAR-CAV-2026-00001.', 1, '2026-11-26 20:30:46'),
(2, 1, NULL, 'registrado', 'enviado', 'Expediente enviado para revisión.', 1, '2026-11-26 20:32:55'),
(3, 1, 2, 'enviado', 'enviado', 'se determinara el alcance', 0, '2026-11-26 20:36:20'),
(4, 1, 2, 'enviado', 'en_revision', 'se revisara los documentos a la brevedad', 1, '2026-11-26 20:36:48'),
(5, 1, 2, 'en_revision', 'con_observaciones', 'no cumple con el documento 3 identificacion oficial para su revision y envio nuevamente', 1, '2026-11-26 20:37:40'),
(6, 1, NULL, 'con_observaciones', 'enviado', 'Expediente corregido enviado (versión 2).', 1, '2026-11-26 20:39:10'),
(7, 1, 2, 'enviado', 'en_revision', 'revision nuevamente', 1, '2026-11-26 20:40:18'),
(8, 1, 2, 'en_revision', 'validado', 'documentos correctos', 1, '2026-11-26 20:40:31'),
(9, 1, 2, 'validado', 'autorizado', 'favor de subir comprobante de pago', 1, '2026-11-26 20:41:16'),
(10, 1, NULL, 'autorizado', 'pago_enviado', 'Comprobante de pago enviado.', 1, '2026-11-26 20:42:33'),
(11, 1, 2, 'pago_enviado', 'pago_validado', 'pago correctamente', 1, '2026-11-26 20:44:16'),
(12, 1, 2, 'pago_validado', 'concluido', 'sin comentario', 1, '2026-11-26 20:45:19');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tramite_tipos`
--

CREATE TABLE `tramite_tipos` (
  `id` int(11) NOT NULL,
  `categoria_id` int(11) NOT NULL,
  `clave` varchar(10) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `documento_emitido` enum('dictamen','opinion_tecnica','autorizacion') NOT NULL DEFAULT 'dictamen',
  `requiere_pago` tinyint(1) NOT NULL DEFAULT 1,
  `instancia_pago` varchar(120) DEFAULT 'Tesorería Municipal',
  `requiere_visita` tinyint(1) NOT NULL DEFAULT 0,
  `requiere_evidencias` tinyint(1) NOT NULL DEFAULT 0,
  `dias_anticipacion` int(11) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `tramite_tipos`
--

INSERT INTO `tramite_tipos` (`id`, `categoria_id`, `clave`, `nombre`, `descripcion`, `documento_emitido`, `requiere_pago`, `instancia_pago`, `requiere_visita`, `requiere_evidencias`, `dias_anticipacion`, `activo`) VALUES
(1, 1, 'ENM', 'Eventos no masivos', NULL, 'dictamen', 1, 'Tesorería Municipal', 0, 0, 30, 1),
(2, 1, 'EMA', 'Eventos masivos (ferias, palenques)', NULL, 'dictamen', 1, 'Tesorería Municipal', 0, 0, 30, 1),
(3, 1, 'CAR', 'Carreras', NULL, 'dictamen', 1, 'Tesorería Municipal', 0, 0, 30, 1),
(4, 1, 'CAV', 'Caravanas, peregrinaciones y desfiles de carros alegóricos', NULL, 'dictamen', 1, 'Tesorería Municipal', 0, 0, 30, 1),
(5, 1, 'ESO', 'Eventos socio-organizativos', NULL, 'dictamen', 1, 'Tesorería Municipal', 0, 0, 30, 1),
(6, 2, 'E13', 'Empresas de 1 a 3 empleados', NULL, 'dictamen', 1, 'Tesorería Municipal', 0, 0, NULL, 1),
(7, 2, 'E4A', 'Empresas de 4 empleados en adelante', NULL, 'dictamen', 1, 'Tesorería Municipal', 1, 0, NULL, 1),
(8, 2, 'TOR', 'Tortillerías', NULL, 'dictamen', 1, 'Tesorería Municipal', 0, 0, NULL, 1),
(9, 2, 'PIN', 'Programa interno (guarderías, centros comerciales, escuelas, dependencias, restaurantes, empresas, industria)', NULL, 'dictamen', 0, 'Tesorería Municipal', 0, 0, NULL, 1),
(10, 3, 'OEM', 'Opinión técnica: empresas', NULL, 'opinion_tecnica', 1, 'Tesorería Municipal', 1, 1, NULL, 1),
(11, 3, 'OCH', 'Opinión técnica: casa habitación', NULL, 'opinion_tecnica', 1, 'Tesorería Municipal', 1, 1, NULL, 1),
(12, 3, 'OPL', 'Opinión técnica: plazas', NULL, 'opinion_tecnica', 1, 'Tesorería Municipal', 1, 1, NULL, 1),
(13, 3, 'OBO', 'Opinión técnica: bodegas', NULL, 'opinion_tecnica', 1, 'Tesorería Municipal', 1, 1, NULL, 1),
(14, 3, 'OPR', 'Opinión técnica: predios', NULL, 'opinion_tecnica', 1, 'Tesorería Municipal', 1, 1, NULL, 1),
(15, 3, 'OEP', 'Opinión técnica: escuelas privadas', NULL, 'opinion_tecnica', 1, 'Tesorería Municipal', 1, 1, NULL, 1),
(16, 3, 'OEU', 'Opinión técnica: escuelas públicas', NULL, 'opinion_tecnica', 1, 'Tesorería Municipal', 1, 1, NULL, 1),
(17, 4, 'CAP', 'Capacitaciones', NULL, 'autorizacion', 1, 'Tesorería Municipal', 0, 0, NULL, 1),
(18, 4, 'AMB', 'Ambulancia', NULL, 'autorizacion', 1, 'Tesorería Municipal', 0, 0, NULL, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tramite_visitas`
--

CREATE TABLE `tramite_visitas` (
  `id` int(11) NOT NULL,
  `tramite_id` int(11) NOT NULL,
  `fecha_programada` datetime NOT NULL,
  `inspector_id` int(11) DEFAULT NULL,
  `realizada` tinyint(1) NOT NULL DEFAULT 0,
  `resultado` enum('sin_observaciones','con_observaciones') DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `creado_por` int(11) NOT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `correo` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `rol_id` int(11) NOT NULL,
  `direccion_id` int(11) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `ultimo_acceso` datetime DEFAULT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `nombre`, `correo`, `password`, `rol_id`, `direccion_id`, `activo`, `ultimo_acceso`, `creado_en`) VALUES
(1, 'Administrador', 'admin@pciviltap.test', '$2y$10$A.9vmNp3jW0RsXMghnymWeWO3.fND.ExKxY.XLGcNq.SGddWsy8dq', 1, NULL, 1, NULL, '2026-11-26 14:17:04'),
(2, 'Director DIAR ', 'director.diar@pciviltap.test', '$2y$10$Gh8lMBzuqakqUad931TEh.avo/5T5AnsHuoR8i.7ZY8/oiGcNKGPy', 2, 1, 1, '2026-11-26 19:22:59', '2026-11-26 14:17:04'),
(3, 'Revisor DIAR', 'revisor.diar@pciviltap.test', '$2y$10$stRnsQUr/5Bi5wevWbCAiecxRrvMqHHdcUfHlam4dwftnTkckbMHu', 3, 1, 1, '2026-11-26 19:22:14', '2026-11-26 14:17:04');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `bitacora`
--
ALTER TABLE `bitacora`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_bitacora_usuario` (`usuario_id`,`creado_en`);

--
-- Indices de la tabla `direcciones`
--
ALTER TABLE `direcciones`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `siglas` (`siglas`);

--
-- Indices de la tabla `folios`
--
ALTER TABLE `folios`
  ADD PRIMARY KEY (`anio`);

--
-- Indices de la tabla `requisitos`
--
ALTER TABLE `requisitos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_requisito_tipo` (`tramite_tipo_id`);

--
-- Indices de la tabla `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `clave` (`clave`);

--
-- Indices de la tabla `tramites`
--
ALTER TABLE `tramites`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `folio` (`folio`),
  ADD KEY `idx_tramite_estatus` (`estatus`),
  ADD KEY `idx_tramite_correo` (`sol_correo`),
  ADD KEY `fk_tramite_tipo` (`tramite_tipo_id`),
  ADD KEY `fk_tramite_revisor` (`revisor_id`),
  ADD KEY `fk_tramite_autorizo` (`autorizado_por`),
  ADD KEY `fk_tramite_valido` (`pago_validado_por`),
  ADD KEY `fk_tramite_concluyo` (`concluido_por`);

--
-- Indices de la tabla `tramite_archivos`
--
ALTER TABLE `tramite_archivos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_archivo_tramite` (`tramite_id`,`tipo`,`vigente`),
  ADD KEY `fk_archivo_usuario` (`subido_por`);

--
-- Indices de la tabla `tramite_categorias`
--
ALTER TABLE `tramite_categorias`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_categoria_direccion` (`direccion_id`);

--
-- Indices de la tabla `tramite_seguimiento`
--
ALTER TABLE `tramite_seguimiento`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_seg_tramite` (`tramite_id`,`creado_en`),
  ADD KEY `fk_seg_usuario` (`usuario_id`);

--
-- Indices de la tabla `tramite_tipos`
--
ALTER TABLE `tramite_tipos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `clave` (`clave`),
  ADD KEY `fk_tipo_categoria` (`categoria_id`);

--
-- Indices de la tabla `tramite_visitas`
--
ALTER TABLE `tramite_visitas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_visita_tramite` (`tramite_id`),
  ADD KEY `fk_visita_inspector` (`inspector_id`),
  ADD KEY `fk_visita_creador` (`creado_por`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `correo` (`correo`),
  ADD KEY `fk_usuario_rol` (`rol_id`),
  ADD KEY `fk_usuario_direccion` (`direccion_id`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `bitacora`
--
ALTER TABLE `bitacora`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT de la tabla `direcciones`
--
ALTER TABLE `direcciones`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `requisitos`
--
ALTER TABLE `requisitos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=50;

--
-- AUTO_INCREMENT de la tabla `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `tramites`
--
ALTER TABLE `tramites`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `tramite_archivos`
--
ALTER TABLE `tramite_archivos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `tramite_categorias`
--
ALTER TABLE `tramite_categorias`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `tramite_seguimiento`
--
ALTER TABLE `tramite_seguimiento`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT de la tabla `tramite_tipos`
--
ALTER TABLE `tramite_tipos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT de la tabla `tramite_visitas`
--
ALTER TABLE `tramite_visitas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `requisitos`
--
ALTER TABLE `requisitos`
  ADD CONSTRAINT `fk_requisito_tipo` FOREIGN KEY (`tramite_tipo_id`) REFERENCES `tramite_tipos` (`id`);

--
-- Filtros para la tabla `tramites`
--
ALTER TABLE `tramites`
  ADD CONSTRAINT `fk_tramite_autorizo` FOREIGN KEY (`autorizado_por`) REFERENCES `usuarios` (`id`),
  ADD CONSTRAINT `fk_tramite_concluyo` FOREIGN KEY (`concluido_por`) REFERENCES `usuarios` (`id`),
  ADD CONSTRAINT `fk_tramite_revisor` FOREIGN KEY (`revisor_id`) REFERENCES `usuarios` (`id`),
  ADD CONSTRAINT `fk_tramite_tipo` FOREIGN KEY (`tramite_tipo_id`) REFERENCES `tramite_tipos` (`id`),
  ADD CONSTRAINT `fk_tramite_valido` FOREIGN KEY (`pago_validado_por`) REFERENCES `usuarios` (`id`);

--
-- Filtros para la tabla `tramite_archivos`
--
ALTER TABLE `tramite_archivos`
  ADD CONSTRAINT `fk_archivo_tramite` FOREIGN KEY (`tramite_id`) REFERENCES `tramites` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_archivo_usuario` FOREIGN KEY (`subido_por`) REFERENCES `usuarios` (`id`);

--
-- Filtros para la tabla `tramite_categorias`
--
ALTER TABLE `tramite_categorias`
  ADD CONSTRAINT `fk_categoria_direccion` FOREIGN KEY (`direccion_id`) REFERENCES `direcciones` (`id`);

--
-- Filtros para la tabla `tramite_seguimiento`
--
ALTER TABLE `tramite_seguimiento`
  ADD CONSTRAINT `fk_seg_tramite` FOREIGN KEY (`tramite_id`) REFERENCES `tramites` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_seg_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`);

--
-- Filtros para la tabla `tramite_tipos`
--
ALTER TABLE `tramite_tipos`
  ADD CONSTRAINT `fk_tipo_categoria` FOREIGN KEY (`categoria_id`) REFERENCES `tramite_categorias` (`id`);

--
-- Filtros para la tabla `tramite_visitas`
--
ALTER TABLE `tramite_visitas`
  ADD CONSTRAINT `fk_visita_creador` FOREIGN KEY (`creado_por`) REFERENCES `usuarios` (`id`),
  ADD CONSTRAINT `fk_visita_inspector` FOREIGN KEY (`inspector_id`) REFERENCES `usuarios` (`id`),
  ADD CONSTRAINT `fk_visita_tramite` FOREIGN KEY (`tramite_id`) REFERENCES `tramites` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD CONSTRAINT `fk_usuario_direccion` FOREIGN KEY (`direccion_id`) REFERENCES `direcciones` (`id`),
  ADD CONSTRAINT `fk_usuario_rol` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
