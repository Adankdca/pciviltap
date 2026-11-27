-- =====================================================================
--  PCIVILTAP · Migración 04: folio GENERAL para todos los trámites
--  Antes: cada tipo tenía su propio consecutivo (DIAR-CAR-2026-00001, DIAR-ENM-2026-00001)
--  Ahora: un solo consecutivo por año     (DIAR-CAR-2026-00001, DIAR-ENM-2026-00002)
--  Ejecutar UNA vez sobre una base que ya tenga 01 y 02 importados.
-- =====================================================================
SET NAMES utf8mb4;
USE pciviltap_db;

DROP TABLE IF EXISTS folios;
CREATE TABLE folios (
  anio   INT NOT NULL PRIMARY KEY,
  ultimo INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- Continúa a partir del número más alto que ya exista en cada año
-- (folio = DIRECCION-CLAVE-AÑO-NUMERO)
INSERT INTO folios (anio, ultimo)
SELECT CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(folio, '-', -2), '-', 1) AS UNSIGNED) AS anio,
       MAX(CAST(SUBSTRING_INDEX(folio, '-', -1) AS UNSIGNED))                     AS ultimo
FROM tramites
GROUP BY anio;
