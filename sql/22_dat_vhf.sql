-- =====================================================================
-- 22 · DAT · Infraestructura VHF
-- Los radios usan las mismas tablas del inventario (sql/21): dat_equipos con seccion = 'vhf',
-- tipo radio_base | radio_movil | portatil, frecuencias programadas y dictamen actual.
-- Aquí solo se agrega la evaluación por componente de cada inspección o mantenimiento.
-- Se puede ejecutar más de una vez.
-- =====================================================================

CREATE TABLE IF NOT EXISTS dat_mant_componentes (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    mantenimiento_id INT         NOT NULL,
    componente       VARCHAR(20) NOT NULL,                       -- carcasa, antena, bateria
    calificacion     ENUM('excelente', 'bueno', 'malo') NOT NULL,
    UNIQUE KEY uq_dat_comp (mantenimiento_id, componente),
    CONSTRAINT fk_dat_comp_mtto FOREIGN KEY (mantenimiento_id) REFERENCES dat_mantenimientos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
