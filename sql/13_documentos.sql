-- =====================================================================
--  PCIVILTAP · Migración 13: EXPLORADOR DE DOCUMENTOS (Documentos DDSR)
--
--  Carpetas y subcarpetas sin límite de niveles, con sus archivos, por dirección.
--  Se publican en el portal (Documentos DDSR) y se administran en el panel.
--  Los archivos se guardan en storage/documentos/<carpeta>/ (fuera de public).
--  La carga inicial de las carpetas que ya tiene la DDSR se hace con:
--      php herramientas/importar_documentos.php "C:\ruta\01_Actas_Sesiones_Ordinarias" DDSR
--
--  Se puede ejecutar más de una vez.
-- =====================================================================
SET NAMES utf8mb4;
USE pciviltap_db;

CREATE TABLE IF NOT EXISTS doc_carpetas (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    direccion_id  INT NOT NULL,                      -- direcciones.id es INT con signo
    padre_id      INT UNSIGNED NULL,                 -- NULL = carpeta principal
    nombre        VARCHAR(200) NOT NULL,             -- como se muestra: "V Sesión Fiestas Patrias"
    descripcion   VARCHAR(500) NULL,
    orden         INT NOT NULL DEFAULT 0,            -- el 05_ de "05_V_Sesion..." al importar
    creado_por    INT NULL,
    creado_en     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY ix_doccarp_padre (direccion_id, padre_id, orden),
    CONSTRAINT fk_doccarp_dir FOREIGN KEY (direccion_id) REFERENCES direcciones(id),
    CONSTRAINT fk_doccarp_padre FOREIGN KEY (padre_id) REFERENCES doc_carpetas(id),
    CONSTRAINT fk_doccarp_usuario FOREIGN KEY (creado_por) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS doc_archivos (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    carpeta_id    INT UNSIGNED NOT NULL,
    nombre        VARCHAR(250) NOT NULL,             -- como se muestra (sin extensión)
    archivo       VARCHAR(255) NOT NULL,             -- ruta en storage/
    nombre_original VARCHAR(255) NOT NULL,           -- con el que se descarga
    extension     VARCHAR(10) NOT NULL,
    mime          VARCHAR(120) NOT NULL,
    tamano        BIGINT UNSIGNED NOT NULL DEFAULT 0,
    orden         INT NOT NULL DEFAULT 0,
    descargas     INT UNSIGNED NOT NULL DEFAULT 0,
    subido_por    INT NULL,
    subido_en     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fecha_documento DATE NULL,                       -- fecha del archivo original (al importar)
    KEY ix_docarch_carpeta (carpeta_id, orden),
    FULLTEXT KEY ft_docarch_nombre (nombre),
    CONSTRAINT fk_docarch_carpeta FOREIGN KEY (carpeta_id) REFERENCES doc_carpetas(id),
    CONSTRAINT fk_docarch_usuario FOREIGN KEY (subido_por) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
