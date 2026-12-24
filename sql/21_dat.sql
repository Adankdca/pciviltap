-- =====================================================================
-- 21 · DAT (Dirección de Administración Tecnológica): inventario de equipos
-- Primera entrega: PCIVILTAP (estaciones hidrometeorológicas).
-- Las tablas son comunes a las secciones (PCIVILTAP, VHF, Multi-alerta):
--   dat_equipos         ficha única de cada equipo, con su estatus y dictamen actuales
--   dat_movimientos     historial: alta, cambios de estatus, reubicaciones, reactivación, baja
--   dat_sitios          catálogo de lugares con coordenadas (se reutiliza entre equipos)
--   dat_resguardos      quién tiene el equipo y dónde; fecha_retiro NULL = resguardo vigente
--   dat_mantenimientos  reportes de servicio (preventivo / correctivo)
--   dat_mant_fotos      evidencia fotográfica de cada servicio
-- Se puede ejecutar más de una vez.
-- =====================================================================

CREATE TABLE IF NOT EXISTS dat_equipos (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    seccion           ENUM('pciviltap', 'vhf', 'multialerta') NOT NULL,
    tipo              VARCHAR(40)  NOT NULL,                 -- pciviltap: estacion; vhf: radio_base, radio_movil, portatil
    no_inventario     VARCHAR(40)  NOT NULL,
    marca             VARCHAR(80)  NULL,
    modelo            VARCHAR(80)  NULL,
    numero_serie      VARCHAR(80)  NULL,
    mac_address       VARCHAR(17)  NULL,                     -- estaciones: AA:BB:CC:DD:EE:FF
    frecuencias       VARCHAR(250) NULL,                     -- radios VHF
    fecha_adquisicion DATE         NULL,
    estatus           VARCHAR(30)  NOT NULL,                 -- ver Dat::ESTATUS; solo cambia con un movimiento
    dictamen          ENUM('excelente', 'bueno', 'malo') NULL,
    observaciones     TEXT         NULL,
    creado_por        INT          NULL,
    creado_en         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en    DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_dat_inventario (no_inventario),
    UNIQUE KEY uq_dat_mac (mac_address),
    KEY ix_dat_seccion (seccion, estatus),
    CONSTRAINT fk_dat_equipo_usuario FOREIGN KEY (creado_por) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS dat_movimientos (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    equipo_id        INT          NOT NULL,
    tipo             VARCHAR(30)  NOT NULL,                  -- alta_inicial, cambio_estatus, reubicacion, reactivacion, baja_definitiva
    fecha            DATE         NOT NULL,
    estatus_anterior VARCHAR(30)  NULL,
    estatus_nuevo    VARCHAR(30)  NULL,
    motivo           VARCHAR(500) NULL,
    documento        VARCHAR(255) NULL,                      -- ruta en storage/dat
    documento_nombre VARCHAR(255) NULL,
    documento_mime   VARCHAR(100) NULL,
    usuario_id       INT          NULL,                      -- quién lo registró en el sistema
    creado_en        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY ix_dat_mov_equipo (equipo_id, fecha),
    CONSTRAINT fk_dat_mov_equipo FOREIGN KEY (equipo_id) REFERENCES dat_equipos(id) ON DELETE CASCADE,
    CONSTRAINT fk_dat_mov_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS dat_sitios (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    nombre     VARCHAR(150)  NOT NULL,
    zona       ENUM('baja', 'urbana', 'alta') NULL,
    direccion  VARCHAR(250)  NULL,
    latitud    DECIMAL(10,7) NULL,
    longitud   DECIMAL(10,7) NULL,
    altitud    DECIMAL(7,1)  NULL,                           -- metros sobre el nivel del mar
    creado_en  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_dat_sitio (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS dat_resguardos (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    equipo_id         INT          NOT NULL,
    tipo_asignacion   ENUM('sitio_fijo', 'unidad_movil', 'portador', 'bodega') NOT NULL,
    sitio_id          INT          NULL,
    unidad_id         INT UNSIGNED NULL,                     -- unidades de la DAE (radios móviles)
    resguardante      VARCHAR(150) NULL,
    cargo             VARCHAR(150) NULL,                     -- cargo e institución
    telefono          VARCHAR(20)  NULL,
    fecha_asignacion  DATE         NOT NULL,
    fecha_retiro      DATE         NULL,                     -- NULL = resguardo vigente
    observaciones     VARCHAR(500) NULL,
    foto              VARCHAR(255) NULL,                     -- foto de la instalación
    foto_mime         VARCHAR(100) NULL,
    documento         VARCHAR(255) NULL,                     -- documento de soporte (resguardo firmado)
    documento_nombre  VARCHAR(255) NULL,
    documento_mime    VARCHAR(100) NULL,
    usuario_id        INT          NULL,
    creado_en         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY ix_dat_res_equipo (equipo_id, fecha_retiro),
    CONSTRAINT fk_dat_res_equipo FOREIGN KEY (equipo_id) REFERENCES dat_equipos(id) ON DELETE CASCADE,
    CONSTRAINT fk_dat_res_sitio FOREIGN KEY (sitio_id) REFERENCES dat_sitios(id),
    CONSTRAINT fk_dat_res_unidad FOREIGN KEY (unidad_id) REFERENCES unidades(id) ON DELETE SET NULL,
    CONSTRAINT fk_dat_res_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS dat_mantenimientos (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    equipo_id        INT          NOT NULL,
    estado           ENUM('programado', 'realizado') NOT NULL DEFAULT 'realizado',
    tipo             ENUM('rutina', 'preventivo', 'correctivo') NOT NULL,
    fecha_programada DATE         NULL,
    fecha_realizada  DATE         NULL,
    descripcion      TEXT         NOT NULL,                  -- falla o trabajo realizado
    refacciones      VARCHAR(500) NULL,
    tecnico          VARCHAR(150) NULL,
    dictamen         ENUM('excelente', 'bueno', 'malo') NULL,
    proxima_fecha    DATE         NULL,
    observaciones    VARCHAR(500) NULL,
    usuario_id       INT          NULL,
    creado_en        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY ix_dat_mtto_equipo (equipo_id, fecha_realizada),
    KEY ix_dat_mtto_proxima (proxima_fecha),
    CONSTRAINT fk_dat_mtto_equipo FOREIGN KEY (equipo_id) REFERENCES dat_equipos(id) ON DELETE CASCADE,
    CONSTRAINT fk_dat_mtto_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS dat_mant_fotos (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    mantenimiento_id INT          NOT NULL,
    posicion         VARCHAR(20)  NULL,                      -- radios VHF: frontal, lateral, trasera, antena / interior
    archivo          VARCHAR(255) NOT NULL,
    mime             VARCHAR(100) NOT NULL,
    nombre           VARCHAR(255) NOT NULL,
    CONSTRAINT fk_dat_foto_mtto FOREIGN KEY (mantenimiento_id) REFERENCES dat_mantenimientos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
