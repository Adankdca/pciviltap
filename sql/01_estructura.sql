-- =====================================================================
--  PCIVILTAP — Sistema Integral de Protección Civil (Tapachula)
--  01_estructura.sql : base de datos y tablas
--  Ejecutar en phpMyAdmin (pestaña SQL) o: mysql -u root < 01_estructura.sql
-- =====================================================================
SET NAMES utf8mb4;   -- los textos del script están en UTF-8 (acentos y ñ)

-- Si ya cargaste una versión anterior, bórrala primero (solo en desarrollo):
-- DROP DATABASE IF EXISTS pciviltap_db;

CREATE DATABASE IF NOT EXISTS pciviltap_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pciviltap_db;

-- ---------------------------------------------------------------------
--  1. SEGURIDAD: direcciones, roles y usuarios
-- ---------------------------------------------------------------------

-- Direcciones de la Secretaría (DIAR, DRR, DAE, DDSR, DAT, DG)
CREATE TABLE direcciones (
  id      INT AUTO_INCREMENT PRIMARY KEY,
  siglas  VARCHAR(10)  NOT NULL UNIQUE,
  nombre  VARCHAR(150) NOT NULL,
  activo  TINYINT(1)   NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- Roles del PERSONAL de la Secretaría (el solicitante no tiene cuenta: consulta con folio + clave)
CREATE TABLE roles (
  id      INT AUTO_INCREMENT PRIMARY KEY,
  clave   VARCHAR(30)  NOT NULL UNIQUE,        -- admin, director, revisor
  nombre  VARCHAR(80)  NOT NULL
) ENGINE=InnoDB;

-- Personal que inicia sesión en el panel interno
CREATE TABLE usuarios (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  nombre        VARCHAR(150) NOT NULL,
  correo        VARCHAR(150) NOT NULL UNIQUE,   -- se usa para iniciar sesión
  password      VARCHAR(255) NOT NULL,          -- password_hash()
  rol_id        INT NOT NULL,
  direccion_id  INT NULL,                       -- NULL para el administrador
  activo        TINYINT(1) NOT NULL DEFAULT 1,
  ultimo_acceso DATETIME NULL,
  creado_en     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_usuario_rol       FOREIGN KEY (rol_id)       REFERENCES roles(id),
  CONSTRAINT fk_usuario_direccion FOREIGN KEY (direccion_id) REFERENCES direcciones(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
--  2. CATÁLOGO DE TRÁMITES: categorías, tipos y requisitos
-- ---------------------------------------------------------------------

-- Agrupa los tipos: Eventos, Dictamen de cumplimiento, Opiniones técnicas...
CREATE TABLE tramite_categorias (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  direccion_id  INT NOT NULL,                   -- dirección responsable (DIAR)
  nombre        VARCHAR(120) NOT NULL,
  orden         INT NOT NULL DEFAULT 0,
  CONSTRAINT fk_categoria_direccion FOREIGN KEY (direccion_id) REFERENCES direcciones(id)
) ENGINE=InnoDB;

-- Cada trámite que puede solicitar un ciudadano
CREATE TABLE tramite_tipos (
  id                 INT AUTO_INCREMENT PRIMARY KEY,
  categoria_id       INT NOT NULL,
  clave              VARCHAR(10)  NOT NULL UNIQUE,  -- prefijo del folio: CAR, TOR, PIN...
  nombre             VARCHAR(150) NOT NULL,
  descripcion        TEXT NULL,
  documento_emitido  ENUM('dictamen','opinion_tecnica','autorizacion') NOT NULL DEFAULT 'dictamen',
  requiere_pago      TINYINT(1) NOT NULL DEFAULT 1,  -- 0 = se autoriza/dictamina sin pago (p. ej. programa interno)
  instancia_pago     VARCHAR(120) NULL DEFAULT 'Tesorería Municipal',
  requiere_visita    TINYINT(1) NOT NULL DEFAULT 0,  -- programar visita de inspección
  requiere_evidencias TINYINT(1) NOT NULL DEFAULT 0, -- el solicitante sube fotos de cumplimiento de observaciones
  dias_anticipacion  INT NULL,                       -- p. ej. eventos: 30 días antes
  activo             TINYINT(1) NOT NULL DEFAULT 1,
  CONSTRAINT fk_tipo_categoria FOREIGN KEY (categoria_id) REFERENCES tramite_categorias(id)
) ENGINE=InnoDB;

-- Lista de requisitos de cada tipo (se muestran como checklist; el solicitante los sube juntos en un archivo)
CREATE TABLE requisitos (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  tramite_tipo_id  INT NOT NULL,
  orden            INT NOT NULL,
  nombre           VARCHAR(250) NOT NULL,
  descripcion      TEXT NULL,                      -- qué debe contener el documento
  obligatorio      TINYINT(1) NOT NULL DEFAULT 1,
  activo           TINYINT(1) NOT NULL DEFAULT 1,
  CONSTRAINT fk_requisito_tipo FOREIGN KEY (tramite_tipo_id) REFERENCES tramite_tipos(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
--  3. TRÁMITES: la solicitud, sus archivos, visitas e historial
-- ---------------------------------------------------------------------

CREATE TABLE tramites (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  folio            VARCHAR(25) NOT NULL UNIQUE,    -- DIAR-CAR-2026-00001 (se genera en el paso 1)
  clave_acceso     VARCHAR(255) NOT NULL,          -- password_hash() de la clave que se le entrega al solicitante
  tramite_tipo_id  INT NOT NULL,
  estatus          ENUM('registrado','enviado','en_revision','con_observaciones','validado','autorizado',
                        'pago_enviado','pago_observado','pago_validado',
                        'concluido','rechazado','cancelado') NOT NULL DEFAULT 'registrado',

  -- Datos del solicitante (no tiene cuenta: todo vive en el trámite)
  sol_tipo_persona ENUM('fisica','moral') NOT NULL DEFAULT 'fisica',
  sol_nombre       VARCHAR(200) NOT NULL,          -- nombre completo o representante legal
  sol_razon_social VARCHAR(200) NULL,
  sol_rfc          VARCHAR(13)  NULL,
  sol_telefono     VARCHAR(20)  NOT NULL,
  sol_correo       VARCHAR(150) NOT NULL,

  -- Datos del evento / establecimiento (según el tipo, algunos quedan vacíos)
  nombre_evento_establecimiento VARCHAR(200) NOT NULL,
  domicilio        VARCHAR(250) NOT NULL,
  colonia          VARCHAR(120) NULL,
  fecha_evento     DATE NULL,                      -- eventos
  aforo            INT NULL,                       -- eventos: personas / unidades
  num_empleados    INT NULL,                       -- empresas
  comentarios_solicitante TEXT NULL,

  -- Atención interna
  revisor_id       INT NULL,                       -- revisor asignado
  autorizado_por   INT NULL,                       -- director que autorizó
  autorizado_en    DATETIME NULL,

  -- Orden de pago (solo si el tipo requiere pago)
  pago_monto       DECIMAL(10,2) NULL,
  pago_concepto    VARCHAR(250) NULL,
  pago_referencia  VARCHAR(60)  NULL,              -- referencia / línea de captura
  pago_limite      DATE NULL,
  pago_validado_por INT NULL,
  pago_validado_en DATETIME NULL,
  requiere_voucher_fisico TINYINT(1) NOT NULL DEFAULT 0,  -- el revisor pide llevar el voucher original
  voucher_recibido_en DATETIME NULL,

  -- Cierre
  documento_numero VARCHAR(40) NULL,               -- número de dictamen / opinión técnica
  indicaciones_cierre TEXT NULL,                   -- indicaciones pertinentes al solicitante
  concluido_por    INT NULL,
  concluido_en     DATETIME NULL,

  creado_en        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en   DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,

  INDEX idx_tramite_estatus (estatus),
  INDEX idx_tramite_correo (sol_correo),
  CONSTRAINT fk_tramite_tipo       FOREIGN KEY (tramite_tipo_id)   REFERENCES tramite_tipos(id),
  CONSTRAINT fk_tramite_revisor    FOREIGN KEY (revisor_id)        REFERENCES usuarios(id),
  CONSTRAINT fk_tramite_autorizo   FOREIGN KEY (autorizado_por)    REFERENCES usuarios(id),
  CONSTRAINT fk_tramite_valido     FOREIGN KEY (pago_validado_por) REFERENCES usuarios(id),
  CONSTRAINT fk_tramite_concluyo   FOREIGN KEY (concluido_por)     REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- Archivos del trámite. El solicitante sube UN SOLO archivo con todos los requisitos ('expediente')
CREATE TABLE tramite_archivos (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  tramite_id       INT NOT NULL,
  tipo             ENUM('expediente','evidencia','comprobante_pago','orden_pago','documento_emitido') NOT NULL,
  archivo          VARCHAR(255) NOT NULL,          -- nombre guardado en storage/ (nunca el original)
  nombre_original  VARCHAR(255) NOT NULL,
  mime             VARCHAR(100) NOT NULL,
  tamano           INT NOT NULL,                   -- bytes
  version          INT NOT NULL DEFAULT 1,         -- sube 1 cada vez que se corrige
  vigente          TINYINT(1) NOT NULL DEFAULT 1,  -- la versión anterior queda en 0
  -- La revisión es GENERAL: la observación vive en tramite_seguimiento, no por archivo
  subido_por       INT NULL,                       -- NULL = lo subió el solicitante
  subido_en        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_archivo_tramite (tramite_id, tipo, vigente),
  CONSTRAINT fk_archivo_tramite   FOREIGN KEY (tramite_id)   REFERENCES tramites(id) ON DELETE CASCADE,
  CONSTRAINT fk_archivo_usuario   FOREIGN KEY (subido_por)   REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- Visitas de inspección (empresas de 4+ empleados, opiniones técnicas)
CREATE TABLE tramite_visitas (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  tramite_id       INT NOT NULL,
  fecha_programada DATETIME NOT NULL,
  inspector_id     INT NULL,
  realizada        TINYINT(1) NOT NULL DEFAULT 0,
  resultado        ENUM('sin_observaciones','con_observaciones') NULL,
  observaciones    TEXT NULL,
  creado_por       INT NOT NULL,
  creado_en        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_visita_tramite   FOREIGN KEY (tramite_id)   REFERENCES tramites(id) ON DELETE CASCADE,
  CONSTRAINT fk_visita_inspector FOREIGN KEY (inspector_id) REFERENCES usuarios(id),
  CONSTRAINT fk_visita_creador   FOREIGN KEY (creado_por)   REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- Historial: cada cambio de estatus o comentario (igual que el ejemplo de soporte)
CREATE TABLE tramite_seguimiento (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  tramite_id       INT NOT NULL,
  usuario_id       INT NULL,                       -- NULL = acción del solicitante
  estatus_anterior VARCHAR(30) NULL,
  estatus_nuevo    VARCHAR(30) NULL,
  comentario       TEXT NOT NULL,                  -- aquí va la OBSERVACIÓN GENERAL al devolver el trámite
  visible_solicitante TINYINT(1) NOT NULL DEFAULT 1, -- 0 = nota interna
  creado_en        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_seg_tramite (tramite_id, creado_en),
  CONSTRAINT fk_seg_tramite FOREIGN KEY (tramite_id) REFERENCES tramites(id) ON DELETE CASCADE,
  CONSTRAINT fk_seg_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- Consecutivo de folios por tipo y año (evita folios repetidos)
CREATE TABLE folios (
  tramite_tipo_id INT NOT NULL,
  anio            INT NOT NULL,
  ultimo          INT NOT NULL DEFAULT 0,
  PRIMARY KEY (tramite_tipo_id, anio),
  CONSTRAINT fk_folio_tipo FOREIGN KEY (tramite_tipo_id) REFERENCES tramite_tipos(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
--  4. BITÁCORA general (quién hizo qué)
-- ---------------------------------------------------------------------
CREATE TABLE bitacora (
  id         BIGINT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NULL,
  accion     VARCHAR(60)  NOT NULL,                -- login, logout, tramite.enviar, archivo.subir...
  detalle    VARCHAR(500) NULL,
  ip         VARCHAR(45)  NULL,
  creado_en  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_bitacora_usuario (usuario_id, creado_en)
) ENGINE=InnoDB;
