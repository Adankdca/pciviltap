-- =====================================================================
--  PCIVILTAP · Migración 10: CURSOS Y EVALUACIONES
--
--  Personal con permiso "Administra cursos": crea cursos (máx. 2 módulos),
--  sube la guía de estudio de cada módulo, captura preguntas de opción
--  múltiple, revisa resultados, habilita otro intento y sube certificados.
--  Cursantes (público): se registran, reciben usuario y contraseña por correo,
--  estudian y presentan el examen de cada módulo una sola vez.
--
--  Se puede ejecutar más de una vez.
-- =====================================================================
SET NAMES utf8mb4;
USE pciviltap_db;

-- Permiso por usuario (lo marca el administrador en Usuarios)
ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS administra_cursos TINYINT(1) NOT NULL DEFAULT 0 AFTER ver_todas;

CREATE TABLE IF NOT EXISTS cursos (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre              VARCHAR(200) NOT NULL,
    descripcion         TEXT NULL,
    archivo             VARCHAR(255) NULL,           -- archivo general del curso (temario, presentación)
    archivo_nombre      VARCHAR(255) NULL,
    archivo_mime        VARCHAR(100) NULL,
    calificacion_minima TINYINT UNSIGNED NOT NULL DEFAULT 80,
    activo              TINYINT(1) NOT NULL DEFAULT 1,  -- inactivo: no aparece en el portal
    creado_por          INT NOT NULL,                -- usuarios.id es INT con signo
    creado_en           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en      DATETIME NULL,
    CONSTRAINT fk_curso_usuario FOREIGN KEY (creado_por) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS curso_modulos (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    curso_id        INT UNSIGNED NOT NULL,
    numero          TINYINT UNSIGNED NOT NULL,       -- 1 o 2
    titulo          VARCHAR(200) NOT NULL,
    descripcion     TEXT NULL,
    archivo         VARCHAR(255) NULL,               -- guía de estudio
    archivo_nombre  VARCHAR(255) NULL,
    archivo_mime    VARCHAR(100) NULL,
    UNIQUE KEY uq_modulo (curso_id, numero),
    CONSTRAINT fk_modulo_curso FOREIGN KEY (curso_id) REFERENCES cursos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS curso_preguntas (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    modulo_id   INT UNSIGNED NOT NULL,
    texto       VARCHAR(500) NOT NULL,
    orden       SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    activo      TINYINT(1) NOT NULL DEFAULT 1,       -- una pregunta ya contestada no se borra: se desactiva
    CONSTRAINT fk_pregunta_modulo FOREIGN KEY (modulo_id) REFERENCES curso_modulos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS curso_opciones (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pregunta_id INT UNSIGNED NOT NULL,
    texto       VARCHAR(300) NOT NULL,
    correcta    TINYINT(1) NOT NULL DEFAULT 0,
    orden       SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    CONSTRAINT fk_opcion_pregunta FOREIGN KEY (pregunta_id) REFERENCES curso_preguntas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Cursantes: público que toma los cursos (cuenta aparte del personal)
CREATE TABLE IF NOT EXISTS cursantes (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre          VARCHAR(150) NOT NULL,           -- nombre(s) y apellidos, como aparecerán en la constancia
    curp            VARCHAR(18) NULL,
    correo          VARCHAR(150) NOT NULL,           -- es su usuario
    telefono        VARCHAR(20) NULL,
    institucion     VARCHAR(200) NULL,               -- empresa, escuela o dependencia
    municipio       VARCHAR(100) NULL,
    password        VARCHAR(255) NOT NULL,
    activo          TINYINT(1) NOT NULL DEFAULT 1,
    creado_en       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ultimo_acceso   DATETIME NULL,
    UNIQUE KEY uq_cursante_correo (correo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS curso_inscripciones (
    id                      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    curso_id                INT UNSIGNED NOT NULL,
    cursante_id             INT UNSIGNED NOT NULL,
    estatus                 ENUM('en_curso','concluido') NOT NULL DEFAULT 'en_curso',
    calificacion            DECIMAL(5,2) NULL,       -- promedio de los módulos, al concluir
    aprobado                TINYINT(1) NULL,
    inscrito_en             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    concluido_en            DATETIME NULL,
    certificado             VARCHAR(255) NULL,
    certificado_nombre      VARCHAR(255) NULL,
    certificado_subido_por  INT NULL,
    certificado_subido_en   DATETIME NULL,
    resultado_enviado_en    DATETIME NULL,
    UNIQUE KEY uq_inscripcion (curso_id, cursante_id),
    CONSTRAINT fk_insc_curso FOREIGN KEY (curso_id) REFERENCES cursos(id),
    CONSTRAINT fk_insc_cursante FOREIGN KEY (cursante_id) REFERENCES cursantes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Un examen presentado por módulo (vigente = 0 cuando el revisor habilita otro intento)
CREATE TABLE IF NOT EXISTS curso_intentos (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    inscripcion_id  INT UNSIGNED NOT NULL,
    modulo_id       INT UNSIGNED NOT NULL,
    aciertos        SMALLINT UNSIGNED NOT NULL,
    total           SMALLINT UNSIGNED NOT NULL,
    calificacion    DECIMAL(5,2) NOT NULL,           -- 0 a 100
    vigente         TINYINT(1) NOT NULL DEFAULT 1,
    terminado_en    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_intento (inscripcion_id, modulo_id, vigente),
    CONSTRAINT fk_intento_insc FOREIGN KEY (inscripcion_id) REFERENCES curso_inscripciones(id) ON DELETE CASCADE,
    CONSTRAINT fk_intento_modulo FOREIGN KEY (modulo_id) REFERENCES curso_modulos(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS curso_respuestas (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    intento_id  INT UNSIGNED NOT NULL,
    pregunta_id INT UNSIGNED NOT NULL,
    opcion_id   INT UNSIGNED NULL,                   -- NULL = sin contestar
    correcta    TINYINT(1) NOT NULL DEFAULT 0,
    CONSTRAINT fk_resp_intento FOREIGN KEY (intento_id) REFERENCES curso_intentos(id) ON DELETE CASCADE,
    CONSTRAINT fk_resp_pregunta FOREIGN KEY (pregunta_id) REFERENCES curso_preguntas(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Registro de correos enviados (o guardados mientras no hay cuenta configurada)
CREATE TABLE IF NOT EXISTS correos_enviados (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    para        VARCHAR(150) NOT NULL,
    asunto      VARCHAR(255) NOT NULL,
    estado      ENUM('enviado','registrado','error') NOT NULL,
    detalle     VARCHAR(500) NULL,
    creado_en   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Los directores conservan acceso inicial a cursos (el admin lo ajusta en Usuarios)
UPDATE usuarios u JOIN roles r ON r.id = u.rol_id SET u.administra_cursos = 1 WHERE r.clave = 'director' AND u.administra_cursos = 0
  AND NOT EXISTS (SELECT 1 FROM cursos);
