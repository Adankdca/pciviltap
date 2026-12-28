-- =====================================================================
-- 23 · DAT · Correcciones a servicios ya realizados
-- El director de la DAT y el administrador pueden corregir campos no sensibles de un
-- servicio cerrado (técnico, descripción, refacciones, próxima fecha, observaciones) y
-- agregarle fotos. Cada cambio queda registrado aquí con el valor anterior y el nuevo.
-- La fecha, el tipo, el dictamen y los componentes no se pueden cambiar.
-- Requiere 21_dat.sql. Se puede ejecutar más de una vez.
-- =====================================================================

CREATE TABLE IF NOT EXISTS dat_mant_cambios (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    mantenimiento_id INT          NOT NULL,
    usuario_id       INT          NULL,
    campo            VARCHAR(30)  NOT NULL,                  -- tecnico, descripcion, refacciones, proxima_fecha, observaciones, fotos
    antes            TEXT         NULL,
    despues          TEXT         NULL,
    creado_en        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY ix_dat_cambios_mtto (mantenimiento_id, creado_en),
    CONSTRAINT fk_dat_cambio_mtto FOREIGN KEY (mantenimiento_id) REFERENCES dat_mantenimientos(id) ON DELETE CASCADE,
    CONSTRAINT fk_dat_cambio_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
