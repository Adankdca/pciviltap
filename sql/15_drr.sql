-- =====================================================================
--  PCIVILTAP · Migración 15: DIRECCIÓN DE REDUCCIÓN DE RIESGOS (DRR)
--
--  Dos solicitudes que el ciudadano hace en el portal (folio + clave de acceso):
--
--  CAPACITACIÓN (DRR-CAP-2026-00001)
--    recibido → [con_observaciones ↔ recibido] → pago_pendiente → pago_enviado → por_agendar
--             → agendado (se puede reagendar) → impartida (evidencias, participantes, datos de la constancia)
--             → constancias_emitidas (el solicitante las descarga en PDF) → concluido
--    El costo = precio por persona del tipo × número de personas (el área puede ajustarlo).
--
--  COMITÉ EN LA COLONIA (DRR-COM-2026-00001)
--    recibido → [con_observaciones ↔ recibido] → visita_programada (se puede reprogramar)
--             → en_validacion (el área subió el acta y la envió a validar fuera del sistema)
--             → validado (el área sube el documento validado: el solicitante lo descarga;
--               puede avisarle dónde recogerlo en físico) → concluido
--    Integrantes: nombre, teléfono e INE de cada uno, hasta el máximo que fije el área.
--
--  En cualquiera: no_procede, cancelado.
--  Se puede ejecutar más de una vez.
-- =====================================================================
SET NAMES utf8mb4;
USE pciviltap_db;

-- Tipos de capacitación (catálogo del área)
CREATE TABLE IF NOT EXISTS drr_capacitacion_tipos (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre           VARCHAR(150) NOT NULL,
    temas            TEXT NULL,                       -- un tema por línea
    precio_persona   DECIMAL(10,2) NOT NULL DEFAULT 0,
    max_personas     INT NULL,                        -- NULL = sin límite
    texto_constancia TEXT NULL,                       -- **negritas**, [[guinda]], {capacitacion}
    orden            INT NOT NULL DEFAULT 0,
    activo           TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY uq_drr_cap_tipo (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ajustes de la dirección (requisitos, máximo de integrantes, firmante de las constancias, pago)
CREATE TABLE IF NOT EXISTS drr_ajustes (
    clave VARCHAR(60) PRIMARY KEY,
    valor TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Consecutivo por tipo (CAP / COM) y año
CREATE TABLE IF NOT EXISTS drr_folios (
    tipo   CHAR(3) NOT NULL,
    anio   SMALLINT UNSIGNED NOT NULL,
    ultimo INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (tipo, anio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS drr_solicitudes (
    id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    folio                VARCHAR(30) NOT NULL,
    clave_acceso         VARCHAR(255) NOT NULL,
    tipo                 ENUM('capacitacion','comite') NOT NULL,
    estatus              VARCHAR(30) NOT NULL DEFAULT 'recibido',
    -- Solicitante
    sol_persona          ENUM('fisica','moral') NULL,
    sol_nombre           VARCHAR(200) NOT NULL,      -- persona física o razón social
    sol_rfc              VARCHAR(13) NULL,
    domicilio            VARCHAR(250) NOT NULL,
    colonia              VARCHAR(120) NULL,
    localidad            VARCHAR(120) NULL,
    municipio            VARCHAR(100) NULL,
    contacto_nombre      VARCHAR(200) NOT NULL,
    contacto_telefono    VARCHAR(10) NOT NULL,
    contacto_correo      VARCHAR(150) NOT NULL,
    descripcion          TEXT NULL,
    -- Capacitación
    capacitacion_tipo_id INT UNSIGNED NULL,
    personas             INT NULL,
    -- Pago
    pago_precio          DECIMAL(10,2) NULL,         -- precio por persona al autorizar
    pago_monto           DECIMAL(10,2) NULL,
    pago_concepto        VARCHAR(250) NULL,
    pago_referencia      VARCHAR(60) NULL,
    pago_limite          DATE NULL,
    pago_validado_por    INT NULL,
    pago_validado_en     DATETIME NULL,
    -- Agenda (capacitación) o visita (comité)
    agenda_inicio        DATETIME NULL,
    agenda_fin           DATE NULL,
    agenda_lugar         VARCHAR(250) NULL,
    visita_fecha         DATETIME NULL,
    -- Constancias
    cons_capacitacion    VARCHAR(250) NULL,
    cons_texto           TEXT NULL,
    cons_instructor      VARCHAR(200) NULL,
    cons_instructor_folio VARCHAR(60) NULL,
    cons_fecha           DATE NULL,
    cons_secretario      VARCHAR(200) NULL,
    cons_secretario_cargo VARCHAR(150) NULL,
    cons_emitidas_en     DATETIME NULL,
    -- Comité: aviso de entrega física del documento
    entrega_aviso        TEXT NULL,
    concluido_por        INT NULL,
    concluido_en         DATETIME NULL,
    creado_en            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en       DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_drr_folio (folio),
    KEY ix_drr_estatus (tipo, estatus),
    CONSTRAINT fk_drr_captipo FOREIGN KEY (capacitacion_tipo_id) REFERENCES drr_capacitacion_tipos(id),
    CONSTRAINT fk_drr_pagovalido FOREIGN KEY (pago_validado_por) REFERENCES usuarios(id),
    CONSTRAINT fk_drr_concluido FOREIGN KEY (concluido_por) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Integrantes del comité
CREATE TABLE IF NOT EXISTS drr_integrantes (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    solicitud_id INT UNSIGNED NOT NULL,
    nombre       VARCHAR(200) NOT NULL,
    telefono     VARCHAR(10) NULL,
    orden        INT NOT NULL DEFAULT 0,
    CONSTRAINT fk_drrint_sol FOREIGN KEY (solicitud_id) REFERENCES drr_solicitudes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Personas capacitadas (una constancia por persona)
CREATE TABLE IF NOT EXISTS drr_participantes (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    solicitud_id INT UNSIGNED NOT NULL,
    nombre       VARCHAR(200) NOT NULL,
    orden        INT NOT NULL DEFAULT 0,
    CONSTRAINT fk_drrpar_sol FOREIGN KEY (solicitud_id) REFERENCES drr_solicitudes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Archivos: oficio, ine, documento, comprobante_pago (solicitante) · evidencia, acta, validacion, documento_area (área)
CREATE TABLE IF NOT EXISTS drr_archivos (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    solicitud_id  INT UNSIGNED NOT NULL,
    integrante_id INT UNSIGNED NULL,
    tipo          VARCHAR(30) NOT NULL,
    archivo       VARCHAR(255) NOT NULL,
    nombre        VARCHAR(255) NOT NULL,
    mime          VARCHAR(100) NOT NULL,
    tamano        INT UNSIGNED NOT NULL DEFAULT 0,
    descripcion   VARCHAR(300) NULL,
    subido_por    INT NULL,                           -- NULL = el solicitante
    creado_en     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY ix_drrarch_sol (solicitud_id),
    CONSTRAINT fk_drrarch_sol FOREIGN KEY (solicitud_id) REFERENCES drr_solicitudes(id) ON DELETE CASCADE,
    CONSTRAINT fk_drrarch_int FOREIGN KEY (integrante_id) REFERENCES drr_integrantes(id) ON DELETE SET NULL,
    CONSTRAINT fk_drrarch_usuario FOREIGN KEY (subido_por) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS drr_seguimiento (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    solicitud_id        INT UNSIGNED NOT NULL,
    usuario_id          INT NULL,                     -- NULL = el solicitante o el sistema
    estatus_anterior    VARCHAR(30) NULL,
    estatus_nuevo       VARCHAR(30) NULL,
    comentario          TEXT NULL,
    visible_solicitante TINYINT(1) NOT NULL DEFAULT 1,
    creado_en           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY ix_drrseg_sol (solicitud_id),
    CONSTRAINT fk_drrseg_sol FOREIGN KEY (solicitud_id) REFERENCES drr_solicitudes(id) ON DELETE CASCADE,
    CONSTRAINT fk_drrseg_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------- DATOS INICIALES
-- Los 5 tipos del documento de la DRR. Precio y máximo de personas: los fija el área en el catálogo.
INSERT IGNORE INTO drr_capacitacion_tipos (nombre, temas, precio_persona, max_personas, texto_constancia, orden) VALUES
('Introducción a la Protección Civil',
 'Historia de la Protección Civil\nMarco jurídico\nAgentes perturbadores\nUnidad Interna de Protección Civil\nConformación de brigadas',
 0, NULL, 'Por su destacada participación en la capacitación dirigida al fortalecimiento de las capacidades de respuesta de la [[Unidad Interna de Protección Civil (UIPC)]] mediante actividades formativas en {capacitacion}.', 1),
('Evacuación de inmuebles',
 'Funciones del brigadista\nAnálisis de riesgo\nEvacuación y repliegue\nSimulacro',
 0, NULL, 'Por su destacada participación en la capacitación dirigida al fortalecimiento de las capacidades de respuesta de la [[Unidad Interna de Protección Civil (UIPC)]] mediante actividades formativas en {capacitacion}.', 2),
('Primeros auxilios',
 'Introducción\nSoporte básico de vida\nHemorragias\nEstado de shock\nHeridas y quemaduras\nFracturas\nTraslado adecuado de pacientes',
 0, NULL, 'Por su destacada participación en la capacitación dirigida al fortalecimiento de las capacidades de respuesta de la [[Unidad Interna de Protección Civil (UIPC)]] mediante actividades formativas en {capacitacion}.', 3),
('Búsqueda y rescate',
 'Introducción\nDefiniciones y perfiles\nEquipo de protección personal\nFases operacionales\nBúsqueda\nRescate',
 0, NULL, 'Por su destacada participación en la capacitación dirigida al fortalecimiento de las capacidades de respuesta de la [[Unidad Interna de Protección Civil (UIPC)]] mediante actividades formativas en {capacitacion}.', 4),
('Prevención y combate de incendios',
 'Introducción y definiciones\nQuímica del fuego\nMetodología\nNOM\nUso y manejo del extintor',
 0, NULL, 'Por su destacada participación en la capacitación dirigida al fortalecimiento de las capacidades de respuesta de la [[Unidad Interna de Protección Civil (UIPC)]] mediante actividades formativas en {capacitacion}.', 5);

INSERT IGNORE INTO drr_ajustes (clave, valor) VALUES
('requisitos_capacitacion', 'Oficio dirigido al titular de la Secretaría de Protección Civil Municipal solicitando la capacitación'),
('reglas_capacitacion', 'Se te informará el costo por persona y capacitación, y los datos para realizar el pago.\nUna vez realizado el pago en Tesorería y enviado el comprobante, se te asignará la fecha y hora de la capacitación.\nLas capacitaciones comprenden 8 horas, en 2 días como mínimo.\nLas constancias de participación se entregan a partir de 10 días hábiles después de las fechas acordadas.'),
('requisitos_comite', 'El comité debe integrarse con un máximo de 10 personas\nINE de cada integrante, del lugar donde se conformará el comité\nTener la vocación para apoyar a tu colonia'),
('comite_max_integrantes', '10'),
('dias_respuesta', '5'),
('pago_concepto', 'Capacitación en materia de Protección Civil'),
('secretario_nombre', 'C. Herbert Antonio Enrique Schroeder Bejarano'),
('secretario_cargo', 'Secretario de Protección Civil Municipal');
