-- =====================================================================
--  PCIVILTAP · Migración 07: ajustes al catálogo de trámites de la DIAR
--  (respuestas del área, diciembre 2026)
--
--  1. Requisitos TEMPORALES para los 13 trámites que no tenían:
--     - ENM, EMA, OEM, OCH, OPL, OBO, OPR, OEP, OEU, CAP, AMB → los de Eventos socio-organizativos (ESO)
--     - E13, E4A                                              → los de Tortillerías (TOR)
--  2. Opinión técnica de escuelas públicas (OEU): sin pago.
--  3. Empresas y tortillerías (E13, E4A, TOR): si la visita tiene observaciones,
--     el solicitante sube fotos de evidencia (igual que las opiniones técnicas).
--
--  Se puede ejecutar más de una vez: solo copia requisitos a los trámites que
--  todavía no tienen ninguno, y no toca los trámites que ya están en proceso.
-- =====================================================================
SET NAMES utf8mb4;
USE pciviltap_db;

-- 1. Copia de requisitos (solo si el trámite destino está vacío)
INSERT INTO requisitos (tramite_tipo_id, orden, nombre, descripcion, obligatorio, activo)
SELECT destino.id, r.orden, r.nombre, r.descripcion, r.obligatorio, r.activo
FROM tramite_tipos destino
JOIN tramite_tipos origen ON origen.clave = CASE
        WHEN destino.clave IN ('E13', 'E4A') THEN 'TOR'
        ELSE 'ESO' END
JOIN requisitos r ON r.tramite_tipo_id = origen.id
WHERE destino.clave IN ('ENM', 'EMA', 'OEM', 'OCH', 'OPL', 'OBO', 'OPR', 'OEP', 'OEU', 'CAP', 'AMB', 'E13', 'E4A')
  AND NOT EXISTS (SELECT 1 FROM requisitos x WHERE x.tramite_tipo_id = destino.id)
ORDER BY destino.id, r.orden;

-- 2. Escuelas públicas no pagan
UPDATE tramite_tipos SET requiere_pago = 0 WHERE clave = 'OEU';

-- 3. Evidencias fotográficas después de la visita
UPDATE tramite_tipos SET requiere_evidencias = 1 WHERE clave IN ('E13', 'E4A', 'TOR');

-- Comprobación: cuántos requisitos tiene ahora cada trámite
SELECT t.clave, t.nombre, t.requiere_pago AS pago, t.requiere_visita AS visita,
       t.requiere_evidencias AS evidencias, COUNT(r.id) AS requisitos
FROM tramite_tipos t
LEFT JOIN requisitos r ON r.tramite_tipo_id = t.id
GROUP BY t.id
ORDER BY t.categoria_id, t.id;
