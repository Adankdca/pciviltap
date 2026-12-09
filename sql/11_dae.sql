-- =====================================================================
--  PCIVILTAP · Migración 11: DIRECCIÓN DE ADMINISTRACIÓN DE LA EMERGENCIA (DAE)
--
--  1) SERVICIOS que el ciudadano solicita en el portal:
--       POD  Poda o derribo de árbol    (fotos → verificación → opinión técnica si se requiere
--                                        → respuesta de Desarrollo Urbano / CFE → se agenda)
--       TRA  Ambulancia: traslado        (fecha disponible, datos del paciente, historial clínico)
--       COB  Ambulancia: cobertura de evento (fecha, horario, afluencia)
--     Cada tipo se marca si lleva pago (lo configura el director en el panel).
--     Folio propio de la DAE: DAE-POD-2026-00001.
--  2) UNIDADES (parque vehicular): fotos, tarjeta de circulación, póliza e
--     historial de mantenimientos. Se cargan las 38 unidades del Excel de la DAE.
--
--  Se puede ejecutar más de una vez.
-- =====================================================================
SET NAMES utf8mb4;
USE pciviltap_db;

-- ----------------------------------------------------------- UNIDADES
CREATE TABLE IF NOT EXISTS unidades (
    id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    numero_economico   VARCHAR(20)  NOT NULL,
    descripcion        VARCHAR(150) NOT NULL,
    marca              VARCHAR(100) NULL,           -- marca y modelo comercial (FORD F-350)
    anio               SMALLINT     NULL,           -- "MODELO" del Excel
    placas             VARCHAR(20)  NULL,           -- NULL = sin placas
    es_ambulancia      TINYINT(1)   NOT NULL DEFAULT 0,   -- se asigna a los servicios de ambulancia
    estado             ENUM('activa','en_taller','inactiva','baja') NULL,   -- NULL = sin capturar
    tc_vigencia        DATE         NULL,           -- tarjeta de circulación
    poliza_numero      VARCHAR(60)  NULL,
    poliza_aseguradora VARCHAR(100) NULL,
    poliza_vigencia    DATE         NULL,
    seguro_costo       DECIMAL(10,2) NULL,
    observaciones      TEXT         NULL,
    creado_en          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en     DATETIME NULL,
    UNIQUE KEY uq_unidad_economico (numero_economico)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS unidad_fotos (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    unidad_id   INT UNSIGNED NOT NULL,
    archivo     VARCHAR(255) NOT NULL,
    nombre      VARCHAR(255) NOT NULL,
    mime        VARCHAR(100) NOT NULL,
    orden       INT NOT NULL DEFAULT 0,             -- la de menor orden es la portada
    subido_por  INT NULL,
    subido_en   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ufoto_unidad FOREIGN KEY (unidad_id) REFERENCES unidades(id) ON DELETE CASCADE,
    CONSTRAINT fk_ufoto_usuario FOREIGN KEY (subido_por) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS unidad_mantenimientos (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    unidad_id      INT UNSIGNED NOT NULL,
    fecha          DATE NOT NULL,
    tipo           ENUM('preventivo','correctivo') NOT NULL DEFAULT 'preventivo',
    descripcion    VARCHAR(500) NOT NULL,
    taller         VARCHAR(150) NULL,
    kilometraje    INT UNSIGNED NULL,
    costo          DECIMAL(10,2) NOT NULL DEFAULT 0,
    factura        VARCHAR(255) NULL,
    factura_nombre VARCHAR(255) NULL,
    factura_mime   VARCHAR(100) NULL,
    registrado_por INT NOT NULL,
    creado_en      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY ix_umtto_fecha (unidad_id, fecha),
    CONSTRAINT fk_umtto_unidad FOREIGN KEY (unidad_id) REFERENCES unidades(id) ON DELETE CASCADE,
    CONSTRAINT fk_umtto_usuario FOREIGN KEY (registrado_por) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------- SERVICIOS
CREATE TABLE IF NOT EXISTS servicio_tipos (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    clave           VARCHAR(10)  NOT NULL,
    flujo           ENUM('poda','traslado','evento') NOT NULL,
    nombre          VARCHAR(150) NOT NULL,
    descripcion     TEXT NULL,
    requisitos      TEXT NULL,                       -- uno por renglón; se muestran en el portal
    requiere_pago   TINYINT(1) NOT NULL DEFAULT 0,
    dias_respuesta  TINYINT UNSIGNED NOT NULL DEFAULT 5,   -- días hábiles para dar respuesta
    activo          TINYINT(1) NOT NULL DEFAULT 1,
    orden           INT NOT NULL DEFAULT 0,
    UNIQUE KEY uq_servicio_tipo_clave (clave)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS servicio_folios (
    anio   INT PRIMARY KEY,
    ultimo INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS servicios (
    id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    folio              VARCHAR(25) NOT NULL,
    clave_acceso       VARCHAR(255) NOT NULL,        -- hash; la clave solo se muestra al registrar
    servicio_tipo_id   INT UNSIGNED NOT NULL,
    estatus            ENUM('recibido','con_observaciones','verificacion_programada','opinion_emitida',
                            'respuesta_enviada','por_agendar','pago_pendiente','pago_enviado','agendado',
                            'concluido','no_procede','cancelado') NOT NULL DEFAULT 'recibido',
    sol_nombre         VARCHAR(200) NOT NULL,
    sol_telefono       VARCHAR(20)  NOT NULL,
    sol_correo         VARCHAR(150) NULL,
    domicilio          VARCHAR(250) NULL,            -- ubicación del árbol / lugar del evento
    colonia            VARCHAR(120) NULL,
    referencias        VARCHAR(250) NULL,
    descripcion        TEXT NULL,                    -- lo que se observa / comentarios
    hay_cables         TINYINT(1) NULL,              -- poda: cables cerca
    sobre_techo        TINYINT(1) NULL,              -- poda: encima de algún techo
    evento_nombre      VARCHAR(200) NULL,
    afluencia          INT NULL,
    fecha_servicio     DATE NULL,                    -- ambulancia: fecha solicitada
    hora_inicio        TIME NULL,
    hora_fin           TIME NULL,
    paciente_nombre    VARCHAR(200) NULL,
    paciente_edad      SMALLINT NULL,
    paciente_condicion TEXT NULL,
    contacto_nombre    VARCHAR(200) NULL,
    contacto_telefono  VARCHAR(20) NULL,
    origen             VARCHAR(250) NULL,
    destino            VARCHAR(250) NULL,
    verificacion_fecha DATETIME NULL,
    agenda_fecha       DATETIME NULL,                -- fecha y hora de la atención (poda) o del servicio
    unidad_id          INT UNSIGNED NULL,            -- unidad asignada (ambulancia, camión, retro...)
    pago_monto         DECIMAL(10,2) NULL,
    pago_concepto      VARCHAR(250) NULL,
    pago_referencia    VARCHAR(60) NULL,
    pago_limite        DATE NULL,
    pago_validado_por  INT NULL,
    pago_validado_en   DATETIME NULL,
    concluido_por      INT NULL,
    concluido_en       DATETIME NULL,
    creado_en          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en     DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_servicio_folio (folio),
    KEY ix_servicio_estatus (estatus),
    KEY ix_servicio_agenda (agenda_fecha, unidad_id),
    CONSTRAINT fk_servicio_tipo FOREIGN KEY (servicio_tipo_id) REFERENCES servicio_tipos(id),
    CONSTRAINT fk_servicio_unidad FOREIGN KEY (unidad_id) REFERENCES unidades(id),
    CONSTRAINT fk_servicio_pago FOREIGN KEY (pago_validado_por) REFERENCES usuarios(id),
    CONSTRAINT fk_servicio_cierre FOREIGN KEY (concluido_por) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS servicio_archivos (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    servicio_id  INT UNSIGNED NOT NULL,
    tipo         ENUM('foto','historial','alta','documento','opinion','respuesta','comprobante_pago','evidencia') NOT NULL,
    archivo      VARCHAR(255) NOT NULL,
    nombre       VARCHAR(255) NOT NULL,
    mime         VARCHAR(100) NOT NULL,
    tamano       INT NOT NULL DEFAULT 0,
    subido_por   INT NULL,                           -- NULL = lo subió el solicitante
    subido_en    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY ix_sarch (servicio_id, tipo),
    CONSTRAINT fk_sarch_servicio FOREIGN KEY (servicio_id) REFERENCES servicios(id) ON DELETE CASCADE,
    CONSTRAINT fk_sarch_usuario FOREIGN KEY (subido_por) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS servicio_seguimiento (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    servicio_id         INT UNSIGNED NOT NULL,
    usuario_id          INT NULL,                    -- NULL = el solicitante
    estatus_anterior    VARCHAR(30) NULL,
    estatus_nuevo       VARCHAR(30) NULL,
    comentario          TEXT NOT NULL,
    visible_solicitante TINYINT(1) NOT NULL DEFAULT 1,
    creado_en           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY ix_sseg (servicio_id),
    CONSTRAINT fk_sseg_servicio FOREIGN KEY (servicio_id) REFERENCES servicios(id) ON DELETE CASCADE,
    CONSTRAINT fk_sseg_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------- CATÁLOGO DE SERVICIOS
-- requiere_pago lo ajusta el director en el panel (Servicios → Tipos de servicio)
INSERT IGNORE INTO servicio_tipos (clave, flujo, nombre, descripcion, requisitos, requiere_pago, dias_respuesta, orden) VALUES
('POD', 'poda', 'Poda o derribo de árbol',
 'Solicita la valoración de un árbol que representa riesgo. La DAE programa una verificación y, si es necesario, emite una opinión técnica para que tramites el permiso de Desarrollo Urbano (árbol maderable) o la intervención de CFE (cables de media tensión).',
 'Nombre del solicitante\nDirección donde está el árbol\nTeléfono de contacto\n4 fotografías del árbol desde diferentes ángulos\nDescripción de lo que se observa: si hay cables cerca, si está encima de algún techo, si presenta algún riesgo',
 0, 5, 1),
('TRA', 'traslado', 'Ambulancia: traslado de paciente',
 'Programa el traslado de un paciente en ambulancia. Revisa primero que la fecha esté disponible en el calendario.',
 'Fecha disponible en el calendario\nDatos del paciente\nHistorial clínico\nAlta del paciente (si viene de hospital)\nDatos de contacto\nLugar de origen y de destino',
 0, 2, 2),
('COB', 'evento', 'Ambulancia: cobertura de evento',
 'Solicita una ambulancia para cubrir un evento. Revisa primero que la fecha esté disponible en el calendario.',
 'Fecha disponible en el calendario\nNombre y lugar del evento\nHorario y tiempo de uso\nAfluencia esperada de personas',
 1, 2, 3);

-- ----------------------------------------------------------- UNIDADES DEL EXCEL DE LA DAE
-- "S/P" y "N/A" en placas se guardan vacías. Las de descripción AMBULANCIA quedan marcadas como ambulancia.
-- Estado vacío en el Excel = "sin capturar".
INSERT IGNORE INTO unidades (numero_economico, descripcion, marca, anio, placas, es_ambulancia, estado) VALUES
    ('9', 'CAMION CON REDILAS DE 3 TON.', 'FORD', 2024, 'CZ3486G', 0, 'activa'),
    ('PC-16', 'CAMION DE ATAQUE RAPIDO', 'FORD F-350', 2007, NULL, 0, 'inactiva'),
    ('PC-18', 'VOLTEO RABON', 'CHRYSLER STERLING', 2009, 'DC6599F', 0, NULL),
    ('PC-20', 'PICK UP AMBULANCIA PAVENCUL', 'FORD', 2010, NULL, 1, NULL),
    ('PC-40', 'PICK UP NISSAN FRONTIER', 'NISSAN', 2014, 'CY7205G', 0, NULL),
    ('PC-42', 'PICK UP NISSAN ESTAQUITA', 'NISSAN', 2014, 'CY7202G', 0, NULL),
    ('48', 'JEEP RUBICON', 'JEEP', 2015, 'DPP807H', 0, NULL),
    ('53', 'AUTOMOVIL', 'DODGE ATTITUDE', 2017, 'DPP808H', 0, NULL),
    ('56', 'CAMION DE ATAQUE RAPIDO', 'FORD', 2019, 'CY7133G', 0, NULL),
    ('PC-57', 'PICK UP', 'TOYOTA', 2020, 'CZ3509G', 0, NULL),
    ('58', 'CAMION PIPA DE 13 ML LTS', 'NAVISTAR CHASIS', 2021, 'DC6760F', 0, NULL),
    ('PC-59', 'AMBULANCIA', 'FORD', 2021, NULL, 1, NULL),
    ('PC-60', 'PICK UP TACOMA', 'TOYOTA', 2022, 'DC6755F', 0, NULL),
    ('61', 'PICK UP HILUX', 'TOYOTA', 2022, 'DC6758F', 0, NULL),
    ('PC-62', 'PICK UP HILUX', 'TOYOYA', 2022, 'DC6754F', 0, NULL),
    ('PC-63', 'PICK UP HILUX', 'TOYOTA', 2022, 'CY7119G', 0, NULL),
    ('PC-64', 'MAQUINARIA RETROEXCAVADORA', 'CASE 4WD', 2023, NULL, 0, NULL),
    ('PC-65', 'PICK UP JAC', 'GML', 2023, 'DC7130F', 0, NULL),
    ('66', 'PICK UP JAC', 'GML', 2023, 'DC7132F', 0, NULL),
    ('67', 'RACER', 'POLARIS CUATRIMOTO', 2025, '16HCK6', 0, NULL),
    ('PC-68', 'AMBULANCIA', 'FORD', 2024, 'CZ3486G', 1, NULL),
    ('69', 'CAMION 3 TON', 'FORD F-350', 2024, 'DC6785F', 0, NULL),
    ('PC-70', 'PICK UP RAM', 'RAM 1200', 2025, 'CW-5963J', 0, NULL),
    ('71', 'PICK UP RAM', 'RAM 1200', 2025, 'CW5962J', 0, NULL),
    ('PC-72', 'PICK UP RAM', 'RAM 1200', 2025, 'CW5960J', 0, NULL),
    ('PC-73', 'PICK UP RAM', 'RAM 1200', 2025, 'CW5961J', 0, NULL),
    ('PC-74', 'PICK UP RAM', 'RAM 1200', 2025, 'CW5964J', 0, NULL),
    ('75', 'MAQUINARIA', 'BOBCAT', 2024, NULL, 0, NULL),
    ('76', 'MAQUINARIA', 'BOBCAT', 2019, NULL, 0, NULL),
    ('PC-77', 'PIPA CAMION', 'FAW ELAM', 2025, 'CZ0460J', 0, NULL),
    ('78', 'MOTOCICLETA', 'DINAMO', 2025, '60HKP6', 0, NULL),
    ('79', 'MOTOCICLETA', 'DINAMO', 2025, '61HKP6', 0, NULL),
    ('80', 'CUATRIMOTO', 'AVANZADA', 2026, 'DF2B8G', 0, NULL),
    ('81', 'CUATRIMOTO', 'AVANZADA', 2026, 'DF2B9G', 0, NULL),
    ('82', 'CAMION PIPA DE 10 MIL LTS', 'FOTON', 2026, NULL, 0, NULL),
    ('83', 'AUTOMOVIL', 'BAIC', 2026, 'DLY751L', 0, NULL),
    ('84', 'CAMION PIPA DE 20 ML LTS', 'FOTON', 2026, NULL, 0, NULL),
    ('85', 'AMBULANCIA', 'FOTON', 2026, 'CV6207K', 1, NULL);
