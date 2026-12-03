-- =====================================================================
--  PCIVILTAP · Migración 09: administración de usuarios
--
--  - ver_todas:    el usuario puede consultar los eventos de TODAS las direcciones
--                  (antes estaba fijo en el código para la Dirección General).
--  - debe_cambiar: al entrar se le pide cambiar su contraseña (cuando el
--                  administrador le crea la cuenta o le restablece la contraseña).
--  - actualizado_en: fecha del último cambio a la cuenta.
--
--  Se puede ejecutar más de una vez.
-- =====================================================================
SET NAMES utf8mb4;
USE pciviltap_db;

ALTER TABLE usuarios
  ADD COLUMN IF NOT EXISTS ver_todas      TINYINT(1) NOT NULL DEFAULT 0 AFTER direccion_id,
  ADD COLUMN IF NOT EXISTS debe_cambiar   TINYINT(1) NOT NULL DEFAULT 0 AFTER ver_todas,
  ADD COLUMN IF NOT EXISTS actualizado_en DATETIME NULL AFTER creado_en;

-- La Dirección General conserva lo que ya tenía: consultar todas las direcciones
UPDATE usuarios u JOIN direcciones d ON d.id = u.direccion_id
SET u.ver_todas = 1
WHERE d.siglas = 'DG';

SELECT u.correo, r.nombre AS rol, d.siglas AS direccion, u.ver_todas, u.debe_cambiar, u.activo
FROM usuarios u JOIN roles r ON r.id = u.rol_id LEFT JOIN direcciones d ON d.id = u.direccion_id
ORDER BY d.id, u.rol_id;
