-- =====================================================================
--  PCIVILTAP · Migración 12: ACCESO A TRÁMITES Y SERVICIOS POR DIRECCIÓN
--
--  Cada dirección atiende solo lo suyo (DIAR: trámites · DAE: servicios y unidades).
--  El administrador puede dar a un usuario acceso adicional a lo de otra
--  dirección (columna atiende_extra, p. ej. 'DAE' o 'DIAR,DAE').
--  El rol de revisor ya se puede usar en la DIAR y en la DAE.
--
--  Además: se desactiva por ahora el trámite "Ambulancia" (AMB) de la DIAR,
--  porque la DAE ya tiene sus servicios de ambulancia. Para reactivarlo:
--      UPDATE tramite_tipos SET activo = 1 WHERE clave = 'AMB';
--
--  Se puede ejecutar más de una vez.
-- =====================================================================
SET NAMES utf8mb4;
USE pciviltap_db;

ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS atiende_extra VARCHAR(60) NULL AFTER administra_cursos;

UPDATE tramite_tipos SET activo = 0 WHERE clave = 'AMB';
