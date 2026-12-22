-- =====================================================================
-- PCIVILTAP · 16 · DRR: constancias firmadas por persona y forma de entrega
--
--  * Cada participante puede tener su constancia YA FIRMADA (PDF o imagen) que sube el área.
--    El solicitante solo ve esas, nunca las que genera el sistema (esas son para imprimir y firmar).
--  * Al entregar, el área elige: enviarlas en digital (cons_digital = 1) y/o avisar que pasen a
--    recogerlas en físico (cons_recoger = dónde y cuándo).
--
-- Se puede correr más de una vez (MariaDB: ADD COLUMN IF NOT EXISTS).
-- =====================================================================

ALTER TABLE drr_participantes
    ADD COLUMN IF NOT EXISTS firmada_archivo VARCHAR(255) NULL AFTER orden,
    ADD COLUMN IF NOT EXISTS firmada_nombre  VARCHAR(255) NULL AFTER firmada_archivo,
    ADD COLUMN IF NOT EXISTS firmada_mime    VARCHAR(100) NULL AFTER firmada_nombre,
    ADD COLUMN IF NOT EXISTS firmada_en      DATETIME     NULL AFTER firmada_mime,
    ADD COLUMN IF NOT EXISTS firmada_por     INT          NULL AFTER firmada_en;

ALTER TABLE drr_solicitudes
    ADD COLUMN IF NOT EXISTS cons_digital TINYINT(1)    NOT NULL DEFAULT 0 AFTER cons_emitidas_en,
    ADD COLUMN IF NOT EXISTS cons_recoger VARCHAR(2000) NULL AFTER cons_digital;
