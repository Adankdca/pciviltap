-- =====================================================================
--  PCIVILTAP · Migración 05: visitas de inspección y evidencias
--  - Nuevos estatus: visita_programada, evidencias_pendientes, evidencias_enviadas
--  - La visita aplica a las 7 opiniones técnicas (ya marcadas) y ahora también a
--    empresas de 1-3 empleados, empresas de 4 en adelante y tortillerías.
--  Ejecutar UNA vez sobre una base que ya tenga 01 y 02 importados.
-- =====================================================================
SET NAMES utf8mb4;
USE pciviltap_db;

ALTER TABLE tramites MODIFY estatus
  ENUM('registrado','enviado','en_revision','con_observaciones',
       'visita_programada','evidencias_pendientes','evidencias_enviadas',
       'validado','autorizado',
       'pago_enviado','pago_observado','pago_validado',
       'concluido','rechazado','cancelado') NOT NULL DEFAULT 'registrado';

UPDATE tramite_tipos SET requiere_visita = 1 WHERE clave IN ('E13', 'E4A', 'TOR');
