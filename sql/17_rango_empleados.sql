-- =====================================================================
-- PCIVILTAP · 17 · Dictamen de cumplimiento: nuevos rangos de empleados
--   E13: Empresas de 1 a 4 empleados        (antes 1 a 3)
--   E4A: Empresas de 5 empleados en adelante (antes 4 en adelante)
-- Las claves no cambian para no afectar los folios ni los trámites ya registrados.
-- El rango que se valida al capturar está en app/models/TramiteTipo.php (RANGO_EMPLEADOS).
-- Se puede correr más de una vez.
-- =====================================================================
UPDATE tramite_tipos SET nombre = 'Empresas de 1 a 4 empleados'         WHERE clave = 'E13';
UPDATE tramite_tipos SET nombre = 'Empresas de 5 empleados en adelante' WHERE clave = 'E4A';
