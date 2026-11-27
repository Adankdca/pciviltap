-- =====================================================================
--  PCIVILTAP · Limpieza de trámites de PRUEBA
--  Borra TODOS los trámites, sus archivos, visitas e historial,
--  y reinicia el folio para que el siguiente sea ...-00001.
--
--  NO toca: usuarios, roles, direcciones ni el catálogo de trámites/requisitos.
--  ¡CUIDADO! No ejecutar en producción: no se puede deshacer.
--
--  Después de correrlo, borra también las carpetas de archivos:
--  storage/expedientes/1, storage/expedientes/2, ... (deja el archivo .gitkeep)
-- =====================================================================
SET NAMES utf8mb4;
USE pciviltap_db;

-- 1) Se borra en orden: primero las tablas "hijas" (que apuntan a tramites)
--    y al final tramites. Así se respetan las llaves foráneas sin desactivarlas.
DELETE FROM tramite_seguimiento;
DELETE FROM tramite_archivos;
DELETE FROM tramite_visitas;
DELETE FROM tramites;
DELETE FROM folios;          -- el consecutivo vuelve a empezar en 00001

-- 2) DELETE no reinicia los id; esto hace que el siguiente vuelva a ser 1
ALTER TABLE tramite_seguimiento AUTO_INCREMENT = 1;
ALTER TABLE tramite_archivos    AUTO_INCREMENT = 1;
ALTER TABLE tramite_visitas     AUTO_INCREMENT = 1;
ALTER TABLE tramites            AUTO_INCREMENT = 1;

-- Opcional: quita el comentario de las dos líneas siguientes si también
-- quieres borrar la bitácora (inicios de sesión y acciones del personal).
-- DELETE FROM bitacora;
-- ALTER TABLE bitacora AUTO_INCREMENT = 1;
