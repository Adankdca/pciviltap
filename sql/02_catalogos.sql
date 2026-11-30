-- =====================================================================
--  PCIVILTAP — 02_catalogos.sql : datos iniciales
--  Ejecutar DESPUÉS de 01_estructura.sql
--  Requisitos tomados de "REQUISITOS CARTELES" y "DIAR PLATAFORMA"
-- =====================================================================
SET NAMES utf8mb4;   -- los textos del script están en UTF-8 (acentos y ñ)
USE pciviltap_db;

-- ---------------- Direcciones ----------------
INSERT INTO direcciones (id, siglas, nombre) VALUES
(1, 'DIAR', 'Dirección de Identificación y Análisis de Riesgo'),
(2, 'DRR',  'Dirección de Reducción de Riesgos'),
(3, 'DAE',  'Dirección Administración de la Emergencia'),
(4, 'DDSR', 'Dirección de Desarrollo Sostenible y Resiliencia'),
(5, 'DAT',  'Dirección de Administración Tecnológica'),
(6, 'DG',   'Dirección General');

-- ---------------- Roles ----------------
INSERT INTO roles (id, clave, nombre) VALUES
(1, 'admin',    'Administrador del sistema'),
(2, 'director', 'Director'),
(3, 'revisor',  'Revisor');

-- ---------------- Usuarios de PRUEBA (cambiar contraseñas en producción) ----------------
--   admin@pciviltap.test       / Admin2026!
--   director.diar@pciviltap.test / Director2026!
--   revisor.diar@pciviltap.test  / Revisor2026!
--   (el solicitante no tiene usuario: consulta su trámite con folio + clave de acceso)
INSERT INTO usuarios (id, nombre, correo, password, rol_id, direccion_id) VALUES
(1, 'Administrador',          'admin@pciviltap.test',         '$2y$10$A.9vmNp3jW0RsXMghnymWeWO3.fND.ExKxY.XLGcNq.SGddWsy8dq', 1, NULL),
(2, 'Director DIAR (prueba)', 'director.diar@pciviltap.test', '$2y$10$Gh8lMBzuqakqUad931TEh.avo/5T5AnsHuoR8i.7ZY8/oiGcNKGPy', 2, 1),
(3, 'Revisor DIAR (prueba)',  'revisor.diar@pciviltap.test',  '$2y$10$stRnsQUr/5Bi5wevWbCAiecxRrvMqHHdcUfHlam4dwftnTkckbMHu', 3, 1);

-- ---------------- Categorías de trámite (DIAR) ----------------
INSERT INTO tramite_categorias (id, direccion_id, nombre, orden) VALUES
(1, 1, 'Permisos de eventos',      1),
(2, 1, 'Dictamen de cumplimiento', 2),
(3, 1, 'Opiniones técnicas',       3),
(4, 1, 'Otros servicios',          4);

-- ---------------- Tipos de trámite ----------------
-- requiere_pago: 1 = se genera orden de pago y el solicitante sube su comprobante;
--                0 = se autoriza / dictamina directo, sin pago (p. ej. programa interno).
-- AJUSTAR con DIAR los tipos que no llevan pago.
INSERT INTO tramite_tipos (id, categoria_id, clave, nombre, documento_emitido, requiere_pago, requiere_visita, requiere_evidencias, dias_anticipacion) VALUES
-- Eventos
( 1, 1, 'ENM', 'Eventos no masivos',                                   'dictamen', 1, 0, 0, 30),
( 2, 1, 'EMA', 'Eventos masivos (ferias, palenques)',                  'dictamen', 1, 0, 0, 30),
( 3, 1, 'CAR', 'Carreras',                                             'dictamen', 1, 0, 0, 30),
( 4, 1, 'CAV', 'Caravanas, peregrinaciones y desfiles de carros alegóricos', 'dictamen', 1, 0, 0, 30),
( 5, 1, 'ESO', 'Eventos socio-organizativos',                          'dictamen', 1, 0, 0, 30),
-- Dictamen de cumplimiento (empresas y tortillerías: se programa visita a la empresa)
( 6, 2, 'E13', 'Empresas de 1 a 3 empleados',                          'dictamen', 1, 1, 0, NULL),
( 7, 2, 'E4A', 'Empresas de 4 empleados en adelante',                  'dictamen', 1, 1, 0, NULL),
( 8, 2, 'TOR', 'Tortillerías',                                         'dictamen', 1, 1, 0, NULL),
( 9, 2, 'PIN', 'Programa interno (guarderías, centros comerciales, escuelas, dependencias, restaurantes, empresas, industria)', 'dictamen', 0, 0, 0, NULL),
-- Opiniones técnicas (se calendariza visita y el solicitante envía evidencias de cumplimiento)
(10, 3, 'OEM', 'Opinión técnica: empresas',          'opinion_tecnica', 1, 1, 1, NULL),
(11, 3, 'OCH', 'Opinión técnica: casa habitación',   'opinion_tecnica', 1, 1, 1, NULL),
(12, 3, 'OPL', 'Opinión técnica: plazas',            'opinion_tecnica', 1, 1, 1, NULL),
(13, 3, 'OBO', 'Opinión técnica: bodegas',           'opinion_tecnica', 1, 1, 1, NULL),
(14, 3, 'OPR', 'Opinión técnica: predios',           'opinion_tecnica', 1, 1, 1, NULL),
(15, 3, 'OEP', 'Opinión técnica: escuelas privadas', 'opinion_tecnica', 1, 1, 1, NULL),
(16, 3, 'OEU', 'Opinión técnica: escuelas públicas', 'opinion_tecnica', 1, 1, 1, NULL),
-- Otros (autorizados por sus respectivas direcciones)
(17, 4, 'CAP', 'Capacitaciones', 'autorizacion', 1, 0, 0, NULL),
(18, 4, 'AMB', 'Ambulancia',     'autorizacion', 1, 0, 0, NULL);

-- ---------------- Requisitos ----------------
-- Solo los tipos con relación de requisitos documentada. Los demás quedan
-- PENDIENTES hasta que DIAR entregue su lista (se capturan después desde el panel).

-- 3) Carreras
INSERT INTO requisitos (tramite_tipo_id, orden, nombre, descripcion) VALUES
(3, 1, 'Oficio dirigido al Secretario de Protección Civil',
 'Solicitando la revisión del plan específico y la autorización de dictamen de cumplimiento de evento.'),
(3, 2, 'Plan específico',
 'Introducción; objetivo del plan específico; objetivo general del evento; datos generales del evento (aforo de personas); datos generales del organizador (nombre completo, teléfono); croquis de la ruta señalando salida y meta; descripción de la ruta; señalización de los kilómetros; señalización de los puntos de hidratación; marco jurídico (reglas internas del evento); evaluación de riesgos; líneas de acción para prevenir, reducir y eliminar riesgos; dependencias que participarán (tránsito, ambulancia, etc.); organigrama del personal del evento; agradecimiento. Presentarlo con 30 días de anticipación.'),
(3, 3, 'Identificación oficial del organizador', 'Copia legible.');

-- 4) Caravanas, peregrinaciones, desfiles
INSERT INTO requisitos (tramite_tipo_id, orden, nombre, descripcion) VALUES
(4, 1, 'Oficio dirigido al Secretario de Protección Civil',
 'Solicitando la revisión del plan específico y la autorización de dictamen de cumplimiento de evento.'),
(4, 2, 'Plan específico',
 'Introducción; objetivo del plan específico; objetivo general del evento; datos generales del evento (número de unidades o, si es caminata, número de personas); tipo de unidades (camionetas, motos, automóviles, etc.); datos generales del organizador (nombre completo, teléfono); ruta de la caravana; ubicación de salida y llegada; marco jurídico (reglas internas); evaluación de riesgos; líneas de acción para prevenir, reducir y eliminar riesgos; dependencias que participarán (tránsito, ambulancia, etc.); organigrama del personal del evento (logística y control); agradecimiento. Presentarlo con 30 días de anticipación.'),
(4, 3, 'Identificación oficial del organizador', 'Copia legible.');

-- 5) Eventos socio-organizativos
INSERT INTO requisitos (tramite_tipo_id, orden, nombre, descripcion) VALUES
(5, 1, 'Oficio dirigido al Secretario de Protección Civil',
 'Solicitando la revisión del plan específico y la autorización de dictamen de cumplimiento de evento.'),
(5, 2, 'Plan específico',
 'Introducción; objetivo del plan específico; objetivo general del evento; datos generales del evento (aforo de personas); datos generales del organizador; datos geográficos del evento; marco jurídico; evaluación de riesgos; líneas de acción para prevenir, reducir y eliminar riesgos; dependencias que participarán (tránsito, ambulancia, etc.); organigrama del personal del evento; agradecimiento. Presentarlo con 30 días de anticipación.');

-- 8) Tortillerías (programa interno)
INSERT INTO requisitos (tramite_tipo_id, orden, nombre, descripcion) VALUES
(8,  1, 'Oficio dirigido al Secretario de Protección Civil', 'Solicitando la revisión del programa interno y la autorización de dictamen de cumplimiento.'),
(8,  2, 'Programa interno: introducción, objetivo general, objetivo específico y datos del inmueble', NULL),
(8,  3, 'Carta de corresponsabilidad', NULL),
(8,  4, 'Marco jurídico que regula los establecimientos en materia de protección civil', NULL),
(8,  5, 'Inventario de recursos materiales', 'Extintores, botiquín de primeros auxilios, de acuerdo a la NOM-003-SEGOB-2011 y NOM-026-STPS-2008.'),
(8,  6, 'Análisis de riesgos internos y circundantes', NULL),
(8,  7, 'Directorio de instituciones de emergencia externas disponibles en la zona', NULL),
(8,  8, 'Acta constitutiva de la unidad interna de protección civil', NULL),
(8,  9, 'Directorio de la unidad interna de protección civil y personal brigadista', NULL),
(8, 10, 'Dictamen eléctrico', 'Emitido por profesional acreditado con UVIE, con base en la NOM-001-SEDE-2012.'),
(8, 11, 'Dictamen técnico de instalaciones de aprovechamiento de gas L.P.', 'De acuerdo a la NOM-004-SEDG-2004 y NOM-013-SEDG-2002.'),
(8, 12, 'Macro y micro localización del inmueble', NULL),
(8, 13, 'Reporte fotográfico de las áreas del inmueble y señalética', 'Señalética de acuerdo a la NOM-003-SEGOB-2011.'),
(8, 14, 'Constancias de capacitación en uso y manejo de extintores', NULL),
(8, 15, 'Constancias de capacitación de primeros auxilios', NULL),
(8, 16, 'Evidencia de extintores de PQS y CO2 disponibles', NULL),
(8, 17, 'Constancia de personal acreditado en protección civil', NULL);

-- 9) Programa interno (23 requisitos + oficio)
INSERT INTO requisitos (tramite_tipo_id, orden, nombre, descripcion) VALUES
(9,  0, 'Oficio dirigido al Secretario de Protección Civil', 'Solicitando la revisión del programa interno y la autorización de dictamen de cumplimiento.'),
(9,  1, 'Carta de corresponsabilidad firmada por ambas partes y su vigencia', NULL),
(9,  2, 'Registro y certificado vigente del profesional acreditado en materia de protección civil', NULL),
(9,  3, 'Datos generales de la empresa y/o establecimiento', NULL),
(9,  4, 'Marco jurídico que regula a los establecimientos en materia de protección civil', NULL),
(9,  5, 'Inventario de recursos materiales y humanos', 'Extintores, hidrantes, botiquines, lámparas de emergencia, cascos, chalecos, etc.; empleados, brigadistas y otros.'),
(9,  6, 'Análisis de riesgos internos y circundantes', NULL),
(9,  7, 'Directorio de cuerpos de emergencia externos disponibles en la zona', NULL),
(9,  8, 'Programas anuales de capacitaciones, simulacros y mantenimiento de instalaciones y equipos de emergencia', NULL),
(9,  9, 'Plan de emergencia y procedimientos específicos de respuesta', NULL),
(9, 10, 'Acta constitutiva de la unidad interna de protección civil', 'Debidamente firmada, con identificaciones de los brigadistas.'),
(9, 11, 'Directorio del personal brigadista de la unidad interna', NULL),
(9, 12, 'Plano arquitectónico del inmueble', 'Debe observarse la distribución de las áreas del centro de trabajo.'),
(9, 13, 'Plano de ubicación de señalamientos y equipos de emergencia', NULL),
(9, 14, 'Dictamen técnico de seguridad estructural', 'Emitido por director responsable de obra o perito acreditado con registro vigente.'),
(9, 15, 'Dictamen técnico de instalaciones eléctricas', 'Emitido por unidad de verificación o perito acreditado, con base en la NOM-001-SEDE-2012.'),
(9, 16, 'Dictamen técnico de instalaciones de aprovechamiento de gas L.P.', 'Emitido por unidad de verificación, con base en la NOM-004-SEDG-2004.'),
(9, 17, 'Mapa de riesgos internos y externos del inmueble', NULL),
(9, 18, 'Macro y micro localización del inmueble', NULL),
(9, 19, 'Reporte fotográfico del inmueble', 'Donde se observen señalamientos, salidas de emergencia, puntos de reunión y equipos de emergencia.'),
(9, 20, 'Póliza de seguro de cobertura amplia de daños a terceros vigente', 'Con fundamento en el art. 156 de la Ley para la Gestión Integral de Riesgo de Desastres y Protección Civil del Estado de Chiapas.'),
(9, 21, 'Evidencia documental y fotográfica de simulacros recientes', 'Cédula de evaluación y fotografías.'),
(9, 22, 'Evidencia de capacitaciones a las brigadas', 'Fotografías, listas de asistencia y constancias vigentes, impartidas por profesional acreditado.'),
(9, 23, 'Bitácora de revisiones periódicas de equipos de emergencia', 'Extintores, hidrantes, planta de emergencia, sensores de gas L.P., etc.');
