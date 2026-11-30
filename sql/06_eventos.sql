-- =====================================================================
--  PCIVILTAP · Script 06: módulo de EVENTOS por dirección (empieza con la DRR)
--  - Solo CREA tablas y agrega catálogos/usuarios; no modifica las tablas de trámites (DIAR).
--  - Instalación nueva: correr 01, 02 y después este 06.
--  - Base existente: correr solo este 06 (una vez).
-- =====================================================================
SET NAMES utf8mb4;
USE pciviltap_db;

-- Rol nuevo para el personal que captura en campo
INSERT IGNORE INTO roles (id, clave, nombre) VALUES (4, 'capturista', 'Capturista');

-- Usuarios de PRUEBA de la DRR (cambiar contraseñas en producción)
--   director.drr@pciviltap.test   / Director2026!
--   capturista.drr@pciviltap.test / Capturista2026!
INSERT IGNORE INTO usuarios (nombre, correo, password, rol_id, direccion_id) VALUES
('Director DRR (prueba)',   'director.drr@pciviltap.test',   '$2y$10$r3KdiXhb5z9yAFU9lYoiNe6nv4AYihsJa.jjKMvfE/AOqxkg9uhHi', 2, 2),
('Capturista DRR (prueba)', 'capturista.drr@pciviltap.test', '$2y$10$3NWFlE8oj43U29XCGoxIXuyATcFgrjVJYScMjd.Tukn69ZHIJmkMC', 4, 2);

-- ---------------------------------------------------------------------
--  Catálogo de colonias y comunidades (compartido por todos los módulos)
--  Se llena al capturar: si la colonia no existe, el sistema la agrega.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS localidades (
  id      INT AUTO_INCREMENT PRIMARY KEY,
  nombre  VARCHAR(150) NOT NULL,
  tipo    ENUM('colonia','comunidad') NOT NULL DEFAULT 'colonia',   -- urbana / rural
  activo  TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uq_localidad (nombre, tipo)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
--  Tipos de evento por dirección (DRR: comités, capacitaciones, simulacros...)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS evento_tipos (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  direccion_id  INT NOT NULL,
  clave         VARCHAR(10)  NOT NULL,
  nombre        VARCHAR(150) NOT NULL,
  orden         INT NOT NULL DEFAULT 0,
  activo        TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uq_tipo_evento (direccion_id, clave),
  CONSTRAINT fk_evtipo_direccion FOREIGN KEY (direccion_id) REFERENCES direcciones(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
--  Eventos: lo que realizó la dirección (dónde, cuándo, con cuántas personas)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS eventos (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  direccion_id     INT NOT NULL,
  evento_tipo_id   INT NOT NULL,
  titulo           VARCHAR(200) NOT NULL,
  fecha            DATE NOT NULL,
  hora             TIME NULL,
  localidad_id     INT NULL,                           -- colonia o comunidad
  lugar_tipo       ENUM('escuela','inmueble','espacio_publico','otro') NULL,
  lugar_nombre     VARCHAR(200) NULL,                  -- nombre de la escuela, empresa, parque...
  domicilio        VARCHAR(250) NULL,
  latitud          DECIMAL(10,7) NULL,
  longitud         DECIMAL(10,7) NULL,
  asistentes       INT NULL,
  mujeres          INT NULL,
  hombres          INT NULL,
  descripcion      MEDIUMTEXT NULL,                    -- texto enriquecido (HTML limpio)
  creado_por       INT NOT NULL,
  creado_en        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_por  INT NULL,
  actualizado_en   DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  eliminado        TINYINT(1) NOT NULL DEFAULT 0,      -- borrado lógico: no se pierde el historial
  INDEX idx_evento_filtros (direccion_id, eliminado, fecha),
  CONSTRAINT fk_evento_direccion FOREIGN KEY (direccion_id)   REFERENCES direcciones(id),
  CONSTRAINT fk_evento_tipo      FOREIGN KEY (evento_tipo_id) REFERENCES evento_tipos(id),
  CONSTRAINT fk_evento_localidad FOREIGN KEY (localidad_id)   REFERENCES localidades(id),
  CONSTRAINT fk_evento_creador   FOREIGN KEY (creado_por)     REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- Fotos y PDF del evento (en storage/eventos/<id>/, fuera de public)
CREATE TABLE IF NOT EXISTS evento_archivos (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  evento_id        INT NOT NULL,
  tipo             ENUM('imagen','documento') NOT NULL,
  archivo          VARCHAR(255) NOT NULL,
  nombre_original  VARCHAR(255) NOT NULL,
  mime             VARCHAR(100) NOT NULL,
  tamano           INT NOT NULL,
  subido_por       INT NOT NULL,
  subido_en        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_evarchivo (evento_id),
  CONSTRAINT fk_evarchivo_evento  FOREIGN KEY (evento_id)  REFERENCES eventos(id) ON DELETE CASCADE,
  CONSTRAINT fk_evarchivo_usuario FOREIGN KEY (subido_por) REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- Tipos de evento de la DRR (según los términos de referencia; se pueden ajustar)
INSERT IGNORE INTO evento_tipos (direccion_id, clave, nombre, orden) VALUES
(2, 'CCH', 'Conformación de Comité Humanista',               1),
(2, 'KCH', 'Capacitación a Comité Humanista',                2),
(2, 'RCH', 'Reestructuración de Comité Humanista',           3),
(2, 'ACH', 'Acción de Comité Humanista',                     4),
(2, 'UIP', 'Capacitación a Unidad Interna de Protección Civil', 5),
(2, 'SIM', 'Simulacro',                                      6),
(2, 'PPV', 'Programa preventivo',                            7),
(2, 'CIN', 'Cineconciencia',                                 8),
(2, 'SVT', 'Servicios con Voluntad para Transformar',        9);
