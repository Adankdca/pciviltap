-- =====================================================================
-- PCIVILTAP · 20 · DIAR: las opiniones técnicas solo piden el oficio
--
-- En las 7 opiniones técnicas (empresas, casa habitación, plazas, bodegas, predios,
-- escuelas privadas y escuelas públicas) se quita el requisito "Plan específico" y se queda
-- solo "Oficio dirigido al Secretario de Protección Civil", con su mismo texto.
-- Los trámites ya registrados no se afectan (ningún archivo apunta a un requisito).
-- Se puede correr más de una vez.
-- =====================================================================
SET NAMES utf8mb4;

DELETE r FROM requisitos r
JOIN tramite_tipos t ON t.id = r.tramite_tipo_id
WHERE t.clave IN ('OEM', 'OCH', 'OPL', 'OBO', 'OPR', 'OEP', 'OEU')
  AND r.nombre LIKE 'Plan espec%';

UPDATE requisitos r
JOIN tramite_tipos t ON t.id = r.tramite_tipo_id
SET r.orden = 1
WHERE t.clave IN ('OEM', 'OCH', 'OPL', 'OBO', 'OPR', 'OEP', 'OEU')
  AND r.nombre LIKE 'Oficio dirigido al Secretario%';
