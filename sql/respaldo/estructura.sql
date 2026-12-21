
/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `bit_catalogo`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bit_catalogo` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `catalogo` enum('lesion','condicion','tipo_unidad','dependencia') NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `orden` int(11) NOT NULL DEFAULT 0,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bitcat` (`catalogo`,`nombre`)
) ENGINE=InnoDB AUTO_INCREMENT=49 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `bit_clasificaciones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bit_clasificaciones` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tipo_id` int(10) unsigned NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bit_clasif` (`tipo_id`,`nombre`),
  CONSTRAINT `fk_bitclas_tipo` FOREIGN KEY (`tipo_id`) REFERENCES `bit_tipos` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=215 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `bit_eventos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bit_eventos` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `folio` varchar(20) NOT NULL,
  `nombre` varchar(250) NOT NULL,
  `fecha` date NOT NULL,
  `hora` time DEFAULT NULL,
  `tipo_id` int(10) unsigned NOT NULL,
  `clasificacion_id` int(10) unsigned NOT NULL,
  `domicilio` varchar(250) DEFAULT NULL,
  `localidad_id` int(11) DEFAULT NULL,
  `latitud` decimal(10,7) DEFAULT NULL,
  `longitud` decimal(10,7) DEFAULT NULL,
  `nivel_impacto` enum('municipal','estatal','federal') NOT NULL DEFAULT 'municipal',
  `reportado_por` varchar(200) DEFAULT NULL,
  `direccion_id` int(11) NOT NULL,
  `descripcion` mediumtext DEFAULT NULL,
  `hora_salida` time DEFAULT NULL,
  `hora_lugar` time DEFAULT NULL,
  `hora_traslado` time DEFAULT NULL,
  `hora_hospital` time DEFAULT NULL,
  `hora_ingreso` time DEFAULT NULL,
  `hora_retorno` time DEFAULT NULL,
  `capturado_por` int(11) NOT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  `actualizado_por` int(11) DEFAULT NULL,
  `actualizado_en` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_biteve_folio` (`folio`),
  KEY `ix_biteve_fecha` (`fecha`),
  KEY `ix_biteve_tipo` (`tipo_id`,`clasificacion_id`),
  KEY `fk_bit_clasif` (`clasificacion_id`),
  KEY `fk_bit_localidad` (`localidad_id`),
  KEY `fk_bit_direccion` (`direccion_id`),
  KEY `fk_bit_captura` (`capturado_por`),
  KEY `fk_bit_actualiza` (`actualizado_por`),
  CONSTRAINT `fk_bit_actualiza` FOREIGN KEY (`actualizado_por`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `fk_bit_captura` FOREIGN KEY (`capturado_por`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `fk_bit_clasif` FOREIGN KEY (`clasificacion_id`) REFERENCES `bit_clasificaciones` (`id`),
  CONSTRAINT `fk_bit_direccion` FOREIGN KEY (`direccion_id`) REFERENCES `direcciones` (`id`),
  CONSTRAINT `fk_bit_localidad` FOREIGN KEY (`localidad_id`) REFERENCES `localidades` (`id`),
  CONSTRAINT `fk_bit_tipo` FOREIGN KEY (`tipo_id`) REFERENCES `bit_tipos` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `bit_folios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bit_folios` (
  `anio` int(11) NOT NULL,
  `ultimo` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`anio`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `bit_fotos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bit_fotos` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `evento_id` int(10) unsigned NOT NULL,
  `archivo` varchar(255) NOT NULL,
  `nombre` varchar(255) NOT NULL,
  `mime` varchar(100) NOT NULL,
  `descripcion` varchar(300) DEFAULT NULL,
  `subido_por` int(11) NOT NULL,
  `subido_en` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_bitfoto_bit` (`evento_id`),
  KEY `fk_bitfoto_usuario` (`subido_por`),
  CONSTRAINT `fk_bitfoto_bit` FOREIGN KEY (`evento_id`) REFERENCES `bit_eventos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_bitfoto_usuario` FOREIGN KEY (`subido_por`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `bit_fuerza`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bit_fuerza` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `evento_id` int(10) unsigned NOT NULL,
  `dependencia_id` int(10) unsigned DEFAULT NULL,
  `elementos` smallint(5) unsigned NOT NULL DEFAULT 0,
  `unidades` smallint(5) unsigned NOT NULL DEFAULT 0,
  `tipo_unidad_id` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_bitfz_bit` (`evento_id`),
  KEY `fk_bitfz_dep` (`dependencia_id`),
  KEY `fk_bitfz_tu` (`tipo_unidad_id`),
  CONSTRAINT `fk_bitfz_bit` FOREIGN KEY (`evento_id`) REFERENCES `bit_eventos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_bitfz_dep` FOREIGN KEY (`dependencia_id`) REFERENCES `bit_catalogo` (`id`),
  CONSTRAINT `fk_bitfz_tu` FOREIGN KEY (`tipo_unidad_id`) REFERENCES `bit_catalogo` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `bit_lesionados`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bit_lesionados` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `evento_id` int(10) unsigned NOT NULL,
  `tipo_lesion_id` int(10) unsigned DEFAULT NULL,
  `condicion_id` int(10) unsigned DEFAULT NULL,
  `trasladado_a` varchar(200) DEFAULT NULL,
  `nombre` varchar(200) DEFAULT NULL,
  `edad` smallint(6) DEFAULT NULL,
  `sexo` enum('hombre','mujer','no_especificado') NOT NULL DEFAULT 'no_especificado',
  `nacionalidad` varchar(80) DEFAULT NULL,
  `rasgos` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_bitles_bit` (`evento_id`),
  KEY `fk_bitles_lesion` (`tipo_lesion_id`),
  KEY `fk_bitles_cond` (`condicion_id`),
  CONSTRAINT `fk_bitles_bit` FOREIGN KEY (`evento_id`) REFERENCES `bit_eventos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_bitles_cond` FOREIGN KEY (`condicion_id`) REFERENCES `bit_catalogo` (`id`),
  CONSTRAINT `fk_bitles_lesion` FOREIGN KEY (`tipo_lesion_id`) REFERENCES `bit_catalogo` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `bit_tipos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bit_tipos` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `orden` int(11) NOT NULL DEFAULT 0,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bit_tipo` (`nombre`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `bit_vehiculos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bit_vehiculos` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `evento_id` int(10) unsigned NOT NULL,
  `tipo` enum('terrestre','maritimo','aereo') NOT NULL DEFAULT 'terrestre',
  `marca` varchar(80) DEFAULT NULL,
  `color` varchar(50) DEFAULT NULL,
  `modelo` varchar(80) DEFAULT NULL,
  `placas` varchar(20) DEFAULT NULL,
  `estado` varchar(100) DEFAULT NULL,
  `causa` varchar(250) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_bitveh_bit` (`evento_id`),
  CONSTRAINT `fk_bitveh_bit` FOREIGN KEY (`evento_id`) REFERENCES `bit_eventos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `bitacora`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bitacora` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `usuario_id` int(11) DEFAULT NULL,
  `accion` varchar(60) NOT NULL,
  `detalle` varchar(500) DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_bitacora_usuario` (`usuario_id`,`creado_en`)
) ENGINE=InnoDB AUTO_INCREMENT=93 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `correos_enviados`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `correos_enviados` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `para` varchar(150) NOT NULL,
  `asunto` varchar(255) NOT NULL,
  `estado` enum('enviado','registrado','error') NOT NULL,
  `detalle` varchar(500) DEFAULT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `cursantes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cursantes` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(150) NOT NULL,
  `curp` varchar(18) DEFAULT NULL,
  `correo` varchar(150) NOT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `institucion` varchar(200) DEFAULT NULL,
  `municipio` varchar(100) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  `ultimo_acceso` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cursante_correo` (`correo`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `curso_inscripciones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `curso_inscripciones` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `curso_id` int(10) unsigned NOT NULL,
  `cursante_id` int(10) unsigned NOT NULL,
  `estatus` enum('en_curso','concluido') NOT NULL DEFAULT 'en_curso',
  `calificacion` decimal(5,2) DEFAULT NULL,
  `aprobado` tinyint(1) DEFAULT NULL,
  `inscrito_en` datetime NOT NULL DEFAULT current_timestamp(),
  `concluido_en` datetime DEFAULT NULL,
  `certificado` varchar(255) DEFAULT NULL,
  `certificado_nombre` varchar(255) DEFAULT NULL,
  `certificado_subido_por` int(11) DEFAULT NULL,
  `certificado_subido_en` datetime DEFAULT NULL,
  `resultado_enviado_en` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_inscripcion` (`curso_id`,`cursante_id`),
  KEY `fk_insc_cursante` (`cursante_id`),
  CONSTRAINT `fk_insc_cursante` FOREIGN KEY (`cursante_id`) REFERENCES `cursantes` (`id`),
  CONSTRAINT `fk_insc_curso` FOREIGN KEY (`curso_id`) REFERENCES `cursos` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `curso_intentos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `curso_intentos` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `inscripcion_id` int(10) unsigned NOT NULL,
  `modulo_id` int(10) unsigned NOT NULL,
  `aciertos` smallint(5) unsigned NOT NULL,
  `total` smallint(5) unsigned NOT NULL,
  `calificacion` decimal(5,2) NOT NULL,
  `vigente` tinyint(1) NOT NULL DEFAULT 1,
  `terminado_en` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_intento` (`inscripcion_id`,`modulo_id`,`vigente`),
  KEY `fk_intento_modulo` (`modulo_id`),
  CONSTRAINT `fk_intento_insc` FOREIGN KEY (`inscripcion_id`) REFERENCES `curso_inscripciones` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_intento_modulo` FOREIGN KEY (`modulo_id`) REFERENCES `curso_modulos` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `curso_modulos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `curso_modulos` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `curso_id` int(10) unsigned NOT NULL,
  `numero` tinyint(3) unsigned NOT NULL,
  `titulo` varchar(200) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `archivo` varchar(255) DEFAULT NULL,
  `archivo_nombre` varchar(255) DEFAULT NULL,
  `archivo_mime` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_modulo` (`curso_id`,`numero`),
  CONSTRAINT `fk_modulo_curso` FOREIGN KEY (`curso_id`) REFERENCES `cursos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `curso_opciones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `curso_opciones` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pregunta_id` int(10) unsigned NOT NULL,
  `texto` varchar(300) NOT NULL,
  `correcta` tinyint(1) NOT NULL DEFAULT 0,
  `orden` smallint(5) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `fk_opcion_pregunta` (`pregunta_id`),
  CONSTRAINT `fk_opcion_pregunta` FOREIGN KEY (`pregunta_id`) REFERENCES `curso_preguntas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `curso_preguntas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `curso_preguntas` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `modulo_id` int(10) unsigned NOT NULL,
  `texto` varchar(500) NOT NULL,
  `orden` smallint(5) unsigned NOT NULL DEFAULT 0,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `fk_pregunta_modulo` (`modulo_id`),
  CONSTRAINT `fk_pregunta_modulo` FOREIGN KEY (`modulo_id`) REFERENCES `curso_modulos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `curso_respuestas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `curso_respuestas` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `intento_id` int(10) unsigned NOT NULL,
  `pregunta_id` int(10) unsigned NOT NULL,
  `opcion_id` int(10) unsigned DEFAULT NULL,
  `correcta` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `fk_resp_intento` (`intento_id`),
  KEY `fk_resp_pregunta` (`pregunta_id`),
  CONSTRAINT `fk_resp_intento` FOREIGN KEY (`intento_id`) REFERENCES `curso_intentos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_resp_pregunta` FOREIGN KEY (`pregunta_id`) REFERENCES `curso_preguntas` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `cursos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cursos` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(200) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `archivo` varchar(255) DEFAULT NULL,
  `archivo_nombre` varchar(255) DEFAULT NULL,
  `archivo_mime` varchar(100) DEFAULT NULL,
  `calificacion_minima` tinyint(3) unsigned NOT NULL DEFAULT 80,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `creado_por` int(11) NOT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  `actualizado_en` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_curso_usuario` (`creado_por`),
  CONSTRAINT `fk_curso_usuario` FOREIGN KEY (`creado_por`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `direcciones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `direcciones` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `siglas` varchar(10) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `siglas` (`siglas`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `doc_archivos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `doc_archivos` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `carpeta_id` int(10) unsigned NOT NULL,
  `nombre` varchar(250) NOT NULL,
  `archivo` varchar(255) NOT NULL,
  `nombre_original` varchar(255) NOT NULL,
  `extension` varchar(10) NOT NULL,
  `mime` varchar(120) NOT NULL,
  `tamano` bigint(20) unsigned NOT NULL DEFAULT 0,
  `orden` int(11) NOT NULL DEFAULT 0,
  `descargas` int(10) unsigned NOT NULL DEFAULT 0,
  `subido_por` int(11) DEFAULT NULL,
  `subido_en` datetime NOT NULL DEFAULT current_timestamp(),
  `fecha_documento` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ix_docarch_carpeta` (`carpeta_id`,`orden`),
  KEY `fk_docarch_usuario` (`subido_por`),
  FULLTEXT KEY `ft_docarch_nombre` (`nombre`),
  CONSTRAINT `fk_docarch_carpeta` FOREIGN KEY (`carpeta_id`) REFERENCES `doc_carpetas` (`id`),
  CONSTRAINT `fk_docarch_usuario` FOREIGN KEY (`subido_por`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `doc_carpetas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `doc_carpetas` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `direccion_id` int(11) NOT NULL,
  `padre_id` int(10) unsigned DEFAULT NULL,
  `nombre` varchar(200) NOT NULL,
  `descripcion` varchar(500) DEFAULT NULL,
  `orden` int(11) NOT NULL DEFAULT 0,
  `creado_por` int(11) DEFAULT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  `actualizado_en` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `ix_doccarp_padre` (`direccion_id`,`padre_id`,`orden`),
  KEY `fk_doccarp_padre` (`padre_id`),
  KEY `fk_doccarp_usuario` (`creado_por`),
  CONSTRAINT `fk_doccarp_dir` FOREIGN KEY (`direccion_id`) REFERENCES `direcciones` (`id`),
  CONSTRAINT `fk_doccarp_padre` FOREIGN KEY (`padre_id`) REFERENCES `doc_carpetas` (`id`),
  CONSTRAINT `fk_doccarp_usuario` FOREIGN KEY (`creado_por`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `evento_archivos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `evento_archivos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `evento_id` int(11) NOT NULL,
  `tipo` enum('imagen','documento') NOT NULL,
  `archivo` varchar(255) NOT NULL,
  `nombre_original` varchar(255) NOT NULL,
  `mime` varchar(100) NOT NULL,
  `tamano` int(11) NOT NULL,
  `subido_por` int(11) NOT NULL,
  `subido_en` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_evarchivo` (`evento_id`),
  KEY `fk_evarchivo_usuario` (`subido_por`),
  CONSTRAINT `fk_evarchivo_evento` FOREIGN KEY (`evento_id`) REFERENCES `eventos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_evarchivo_usuario` FOREIGN KEY (`subido_por`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `evento_tipos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `evento_tipos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `direccion_id` int(11) NOT NULL,
  `clave` varchar(10) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `orden` int(11) NOT NULL DEFAULT 0,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tipo_evento` (`direccion_id`,`clave`),
  CONSTRAINT `fk_evtipo_direccion` FOREIGN KEY (`direccion_id`) REFERENCES `direcciones` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `eventos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eventos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `direccion_id` int(11) NOT NULL,
  `evento_tipo_id` int(11) NOT NULL,
  `titulo` varchar(200) NOT NULL,
  `fecha` date NOT NULL,
  `hora` time DEFAULT NULL,
  `localidad_id` int(11) DEFAULT NULL,
  `lugar_tipo` enum('escuela','inmueble','espacio_publico','otro') DEFAULT NULL,
  `lugar_nombre` varchar(200) DEFAULT NULL,
  `domicilio` varchar(250) DEFAULT NULL,
  `latitud` decimal(10,7) DEFAULT NULL,
  `longitud` decimal(10,7) DEFAULT NULL,
  `asistentes` int(11) DEFAULT NULL,
  `mujeres` int(11) DEFAULT NULL,
  `hombres` int(11) DEFAULT NULL,
  `descripcion` mediumtext DEFAULT NULL,
  `creado_por` int(11) NOT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  `actualizado_por` int(11) DEFAULT NULL,
  `actualizado_en` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `eliminado` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_evento_filtros` (`direccion_id`,`eliminado`,`fecha`),
  KEY `fk_evento_tipo` (`evento_tipo_id`),
  KEY `fk_evento_localidad` (`localidad_id`),
  KEY `fk_evento_creador` (`creado_por`),
  CONSTRAINT `fk_evento_creador` FOREIGN KEY (`creado_por`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `fk_evento_direccion` FOREIGN KEY (`direccion_id`) REFERENCES `direcciones` (`id`),
  CONSTRAINT `fk_evento_localidad` FOREIGN KEY (`localidad_id`) REFERENCES `localidades` (`id`),
  CONSTRAINT `fk_evento_tipo` FOREIGN KEY (`evento_tipo_id`) REFERENCES `evento_tipos` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `folios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `folios` (
  `anio` int(11) NOT NULL,
  `ultimo` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`anio`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `localidades`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `localidades` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(150) NOT NULL,
  `tipo` enum('colonia','comunidad') NOT NULL DEFAULT 'colonia',
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_localidad` (`nombre`,`tipo`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `requisitos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `requisitos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tramite_tipo_id` int(11) NOT NULL,
  `orden` int(11) NOT NULL,
  `nombre` varchar(250) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `obligatorio` tinyint(1) NOT NULL DEFAULT 1,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `fk_requisito_tipo` (`tramite_tipo_id`),
  CONSTRAINT `fk_requisito_tipo` FOREIGN KEY (`tramite_tipo_id`) REFERENCES `tramite_tipos` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=106 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `roles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `clave` varchar(30) NOT NULL,
  `nombre` varchar(80) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `clave` (`clave`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `servicio_archivos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `servicio_archivos` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `servicio_id` int(10) unsigned NOT NULL,
  `tipo` enum('foto','historial','alta','documento','opinion','respuesta','comprobante_pago','evidencia') NOT NULL,
  `archivo` varchar(255) NOT NULL,
  `nombre` varchar(255) NOT NULL,
  `mime` varchar(100) NOT NULL,
  `tamano` int(11) NOT NULL DEFAULT 0,
  `subido_por` int(11) DEFAULT NULL,
  `subido_en` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `ix_sarch` (`servicio_id`,`tipo`),
  KEY `fk_sarch_usuario` (`subido_por`),
  CONSTRAINT `fk_sarch_servicio` FOREIGN KEY (`servicio_id`) REFERENCES `servicios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sarch_usuario` FOREIGN KEY (`subido_por`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `servicio_folios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `servicio_folios` (
  `anio` int(11) NOT NULL,
  `ultimo` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`anio`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `servicio_seguimiento`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `servicio_seguimiento` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `servicio_id` int(10) unsigned NOT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `estatus_anterior` varchar(30) DEFAULT NULL,
  `estatus_nuevo` varchar(30) DEFAULT NULL,
  `comentario` text NOT NULL,
  `visible_solicitante` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `ix_sseg` (`servicio_id`),
  KEY `fk_sseg_usuario` (`usuario_id`),
  CONSTRAINT `fk_sseg_servicio` FOREIGN KEY (`servicio_id`) REFERENCES `servicios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sseg_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `servicio_tipos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `servicio_tipos` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `clave` varchar(10) NOT NULL,
  `flujo` enum('poda','traslado','evento') NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `requisitos` text DEFAULT NULL,
  `requiere_pago` tinyint(1) NOT NULL DEFAULT 0,
  `dias_respuesta` tinyint(3) unsigned NOT NULL DEFAULT 5,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `orden` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_servicio_tipo_clave` (`clave`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `servicios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `servicios` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `folio` varchar(25) NOT NULL,
  `clave_acceso` varchar(255) NOT NULL,
  `servicio_tipo_id` int(10) unsigned NOT NULL,
  `estatus` enum('recibido','con_observaciones','verificacion_programada','opinion_emitida','respuesta_enviada','por_agendar','pago_pendiente','pago_enviado','agendado','concluido','no_procede','cancelado') NOT NULL DEFAULT 'recibido',
  `sol_nombre` varchar(200) NOT NULL,
  `sol_telefono` varchar(20) NOT NULL,
  `sol_correo` varchar(150) DEFAULT NULL,
  `domicilio` varchar(250) DEFAULT NULL,
  `colonia` varchar(120) DEFAULT NULL,
  `referencias` varchar(250) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `hay_cables` tinyint(1) DEFAULT NULL,
  `sobre_techo` tinyint(1) DEFAULT NULL,
  `evento_nombre` varchar(200) DEFAULT NULL,
  `afluencia` int(11) DEFAULT NULL,
  `fecha_servicio` date DEFAULT NULL,
  `hora_inicio` time DEFAULT NULL,
  `hora_fin` time DEFAULT NULL,
  `paciente_nombre` varchar(200) DEFAULT NULL,
  `paciente_edad` smallint(6) DEFAULT NULL,
  `paciente_condicion` text DEFAULT NULL,
  `contacto_nombre` varchar(200) DEFAULT NULL,
  `contacto_telefono` varchar(20) DEFAULT NULL,
  `origen` varchar(250) DEFAULT NULL,
  `destino` varchar(250) DEFAULT NULL,
  `verificacion_fecha` datetime DEFAULT NULL,
  `agenda_fecha` datetime DEFAULT NULL,
  `unidad_id` int(10) unsigned DEFAULT NULL,
  `pago_monto` decimal(10,2) DEFAULT NULL,
  `pago_concepto` varchar(250) DEFAULT NULL,
  `pago_referencia` varchar(60) DEFAULT NULL,
  `pago_limite` date DEFAULT NULL,
  `pago_validado_por` int(11) DEFAULT NULL,
  `pago_validado_en` datetime DEFAULT NULL,
  `concluido_por` int(11) DEFAULT NULL,
  `concluido_en` datetime DEFAULT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  `actualizado_en` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_servicio_folio` (`folio`),
  KEY `ix_servicio_estatus` (`estatus`),
  KEY `ix_servicio_agenda` (`agenda_fecha`,`unidad_id`),
  KEY `fk_servicio_tipo` (`servicio_tipo_id`),
  KEY `fk_servicio_unidad` (`unidad_id`),
  KEY `fk_servicio_pago` (`pago_validado_por`),
  KEY `fk_servicio_cierre` (`concluido_por`),
  CONSTRAINT `fk_servicio_cierre` FOREIGN KEY (`concluido_por`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `fk_servicio_pago` FOREIGN KEY (`pago_validado_por`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `fk_servicio_tipo` FOREIGN KEY (`servicio_tipo_id`) REFERENCES `servicio_tipos` (`id`),
  CONSTRAINT `fk_servicio_unidad` FOREIGN KEY (`unidad_id`) REFERENCES `unidades` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tramite_archivos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tramite_archivos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tramite_id` int(11) NOT NULL,
  `tipo` enum('expediente','evidencia','comprobante_pago','orden_pago','documento_emitido') NOT NULL,
  `archivo` varchar(255) NOT NULL,
  `nombre_original` varchar(255) NOT NULL,
  `mime` varchar(100) NOT NULL,
  `tamano` int(11) NOT NULL,
  `version` int(11) NOT NULL DEFAULT 1,
  `vigente` tinyint(1) NOT NULL DEFAULT 1,
  `subido_por` int(11) DEFAULT NULL,
  `subido_en` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_archivo_tramite` (`tramite_id`,`tipo`,`vigente`),
  KEY `fk_archivo_usuario` (`subido_por`),
  CONSTRAINT `fk_archivo_tramite` FOREIGN KEY (`tramite_id`) REFERENCES `tramites` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_archivo_usuario` FOREIGN KEY (`subido_por`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tramite_categorias`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tramite_categorias` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `direccion_id` int(11) NOT NULL,
  `nombre` varchar(120) NOT NULL,
  `orden` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `fk_categoria_direccion` (`direccion_id`),
  CONSTRAINT `fk_categoria_direccion` FOREIGN KEY (`direccion_id`) REFERENCES `direcciones` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tramite_seguimiento`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tramite_seguimiento` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tramite_id` int(11) NOT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `estatus_anterior` varchar(30) DEFAULT NULL,
  `estatus_nuevo` varchar(30) DEFAULT NULL,
  `comentario` text NOT NULL,
  `visible_solicitante` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_seg_tramite` (`tramite_id`,`creado_en`),
  KEY `fk_seg_usuario` (`usuario_id`),
  CONSTRAINT `fk_seg_tramite` FOREIGN KEY (`tramite_id`) REFERENCES `tramites` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_seg_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=44 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tramite_tipos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tramite_tipos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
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
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `clave` (`clave`),
  KEY `fk_tipo_categoria` (`categoria_id`),
  CONSTRAINT `fk_tipo_categoria` FOREIGN KEY (`categoria_id`) REFERENCES `tramite_categorias` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tramite_visitas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tramite_visitas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tramite_id` int(11) NOT NULL,
  `fecha_programada` datetime NOT NULL,
  `inspector_id` int(11) DEFAULT NULL,
  `realizada` tinyint(1) NOT NULL DEFAULT 0,
  `resultado` enum('sin_observaciones','con_observaciones') DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `creado_por` int(11) NOT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_visita_tramite` (`tramite_id`),
  KEY `fk_visita_inspector` (`inspector_id`),
  KEY `fk_visita_creador` (`creado_por`),
  CONSTRAINT `fk_visita_creador` FOREIGN KEY (`creado_por`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `fk_visita_inspector` FOREIGN KEY (`inspector_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `fk_visita_tramite` FOREIGN KEY (`tramite_id`) REFERENCES `tramites` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tramites`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tramites` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `folio` varchar(25) NOT NULL,
  `clave_acceso` varchar(255) NOT NULL,
  `tramite_tipo_id` int(11) NOT NULL,
  `estatus` enum('registrado','enviado','en_revision','con_observaciones','visita_programada','evidencias_pendientes','evidencias_enviadas','validado','autorizado','pago_enviado','pago_observado','pago_validado','concluido','rechazado','cancelado') NOT NULL DEFAULT 'registrado',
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
  `actualizado_en` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `folio` (`folio`),
  KEY `idx_tramite_estatus` (`estatus`),
  KEY `idx_tramite_correo` (`sol_correo`),
  KEY `fk_tramite_tipo` (`tramite_tipo_id`),
  KEY `fk_tramite_revisor` (`revisor_id`),
  KEY `fk_tramite_autorizo` (`autorizado_por`),
  KEY `fk_tramite_valido` (`pago_validado_por`),
  KEY `fk_tramite_concluyo` (`concluido_por`),
  CONSTRAINT `fk_tramite_autorizo` FOREIGN KEY (`autorizado_por`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `fk_tramite_concluyo` FOREIGN KEY (`concluido_por`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `fk_tramite_revisor` FOREIGN KEY (`revisor_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `fk_tramite_tipo` FOREIGN KEY (`tramite_tipo_id`) REFERENCES `tramite_tipos` (`id`),
  CONSTRAINT `fk_tramite_valido` FOREIGN KEY (`pago_validado_por`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `unidad_fotos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `unidad_fotos` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `unidad_id` int(10) unsigned NOT NULL,
  `archivo` varchar(255) NOT NULL,
  `nombre` varchar(255) NOT NULL,
  `mime` varchar(100) NOT NULL,
  `orden` int(11) NOT NULL DEFAULT 0,
  `subido_por` int(11) DEFAULT NULL,
  `subido_en` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_ufoto_unidad` (`unidad_id`),
  KEY `fk_ufoto_usuario` (`subido_por`),
  CONSTRAINT `fk_ufoto_unidad` FOREIGN KEY (`unidad_id`) REFERENCES `unidades` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ufoto_usuario` FOREIGN KEY (`subido_por`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `unidad_mantenimientos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `unidad_mantenimientos` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `unidad_id` int(10) unsigned NOT NULL,
  `fecha` date NOT NULL,
  `tipo` enum('preventivo','correctivo') NOT NULL DEFAULT 'preventivo',
  `descripcion` varchar(500) NOT NULL,
  `taller` varchar(150) DEFAULT NULL,
  `kilometraje` int(10) unsigned DEFAULT NULL,
  `costo` decimal(10,2) NOT NULL DEFAULT 0.00,
  `factura` varchar(255) DEFAULT NULL,
  `factura_nombre` varchar(255) DEFAULT NULL,
  `factura_mime` varchar(100) DEFAULT NULL,
  `registrado_por` int(11) NOT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `ix_umtto_fecha` (`unidad_id`,`fecha`),
  KEY `fk_umtto_usuario` (`registrado_por`),
  CONSTRAINT `fk_umtto_unidad` FOREIGN KEY (`unidad_id`) REFERENCES `unidades` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_umtto_usuario` FOREIGN KEY (`registrado_por`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `unidades`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `unidades` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `numero_economico` varchar(20) NOT NULL,
  `descripcion` varchar(150) NOT NULL,
  `marca` varchar(100) DEFAULT NULL,
  `anio` smallint(6) DEFAULT NULL,
  `placas` varchar(20) DEFAULT NULL,
  `es_ambulancia` tinyint(1) NOT NULL DEFAULT 0,
  `estado` enum('activa','en_taller','inactiva','baja') DEFAULT NULL,
  `tc_vigencia` date DEFAULT NULL,
  `poliza_numero` varchar(60) DEFAULT NULL,
  `poliza_aseguradora` varchar(100) DEFAULT NULL,
  `poliza_vigencia` date DEFAULT NULL,
  `seguro_costo` decimal(10,2) DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  `actualizado_en` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_unidad_economico` (`numero_economico`)
) ENGINE=InnoDB AUTO_INCREMENT=39 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `usuarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(150) NOT NULL,
  `correo` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `rol_id` int(11) NOT NULL,
  `direccion_id` int(11) DEFAULT NULL,
  `ver_todas` tinyint(1) NOT NULL DEFAULT 0,
  `administra_cursos` tinyint(1) NOT NULL DEFAULT 0,
  `atiende_extra` varchar(60) DEFAULT NULL,
  `captura_bitacora` tinyint(1) NOT NULL DEFAULT 0,
  `debe_cambiar` tinyint(1) NOT NULL DEFAULT 0,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `ultimo_acceso` datetime DEFAULT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  `actualizado_en` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `correo` (`correo`),
  KEY `fk_usuario_rol` (`rol_id`),
  KEY `fk_usuario_direccion` (`direccion_id`),
  CONSTRAINT `fk_usuario_direccion` FOREIGN KEY (`direccion_id`) REFERENCES `direcciones` (`id`),
  CONSTRAINT `fk_usuario_rol` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

