-- =====================================================================
--  PCIVILTAP — 03_wizard.sql
--  Para una base YA CREADA con la versión anterior de 01_estructura.sql:
--    * nuevo estatus inicial 'registrado' (paso 1: datos + folio)
--    * un solo archivo con todos los requisitos ('expediente')
--  Si creas la base desde cero con el 01 actual, NO necesitas este script.
-- =====================================================================
SET NAMES utf8mb4;   -- los textos del script están en UTF-8 (acentos y ñ)
USE pciviltap_db;

ALTER TABLE tramites
  MODIFY estatus ENUM('registrado','enviado','en_revision','con_observaciones','validado','autorizado',
                      'pago_enviado','pago_observado','pago_validado',
                      'concluido','rechazado','cancelado') NOT NULL DEFAULT 'registrado';

ALTER TABLE tramite_archivos
  DROP FOREIGN KEY fk_archivo_requisito,
  DROP COLUMN requisito_id,
  MODIFY tipo ENUM('expediente','evidencia','comprobante_pago','orden_pago','documento_emitido') NOT NULL;
