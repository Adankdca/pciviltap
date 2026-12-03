-- =====================================================================
--  PCIVILTAP · Migración 08: módulo de eventos para TODAS las direcciones
--
--  El código ya da el módulo a todas (app/config/modulos.php); este script
--  solo agrega usuarios de PRUEBA para DAE, DDSR, DAT y DG.
--  Cada director da de alta los tipos de evento de su dirección en
--  Eventos → Tipos de evento (la DRR ya tiene sus 9 tipos).
--
--  Usuarios de PRUEBA (cambiar contraseñas o desactivarlos en producción):
--    director.dae@pciviltap.test    / Director2026!     capturista.dae@pciviltap.test  / Capturista2026!
--    director.ddsr@pciviltap.test   / Director2026!     capturista.ddsr@pciviltap.test / Capturista2026!
--    director.dat@pciviltap.test    / Director2026!     capturista.dat@pciviltap.test  / Capturista2026!
--    director.dg@pciviltap.test     / Director2026!     (consulta los eventos de todas las direcciones)
--
--  Se puede ejecutar más de una vez (INSERT IGNORE por correo).
-- =====================================================================
SET NAMES utf8mb4;
USE pciviltap_db;

INSERT IGNORE INTO usuarios (nombre, correo, password, rol_id, direccion_id)
SELECT x.nombre, x.correo, x.password, x.rol_id, d.id
FROM (
    SELECT 'Director DAE (prueba)'    AS nombre, 'director.dae@pciviltap.test'    AS correo, '$2y$10$jMlfzElrgzBHOAZOMRJxh.5fof4TFIUbffeXpWJExqkwIcHmKTPxi' AS password, 2 AS rol_id, 'DAE'  AS siglas UNION ALL
    SELECT 'Capturista DAE (prueba)',            'capturista.dae@pciviltap.test',            '$2y$10$qd5pD9CnY2cgDSxFgVT6Q.8QEuByEwdAq5x5MMvltk8STMj5P1byC', 4, 'DAE'  UNION ALL
    SELECT 'Director DDSR (prueba)',             'director.ddsr@pciviltap.test',             '$2y$10$jMlfzElrgzBHOAZOMRJxh.5fof4TFIUbffeXpWJExqkwIcHmKTPxi', 2, 'DDSR' UNION ALL
    SELECT 'Capturista DDSR (prueba)',           'capturista.ddsr@pciviltap.test',           '$2y$10$qd5pD9CnY2cgDSxFgVT6Q.8QEuByEwdAq5x5MMvltk8STMj5P1byC', 4, 'DDSR' UNION ALL
    SELECT 'Director DAT (prueba)',              'director.dat@pciviltap.test',              '$2y$10$jMlfzElrgzBHOAZOMRJxh.5fof4TFIUbffeXpWJExqkwIcHmKTPxi', 2, 'DAT'  UNION ALL
    SELECT 'Capturista DAT (prueba)',            'capturista.dat@pciviltap.test',            '$2y$10$qd5pD9CnY2cgDSxFgVT6Q.8QEuByEwdAq5x5MMvltk8STMj5P1byC', 4, 'DAT'  UNION ALL
    SELECT 'Director General (prueba)',          'director.dg@pciviltap.test',               '$2y$10$jMlfzElrgzBHOAZOMRJxh.5fof4TFIUbffeXpWJExqkwIcHmKTPxi', 2, 'DG'
) x
JOIN direcciones d ON d.siglas = x.siglas;

SELECT u.correo, r.nombre AS rol, d.siglas AS direccion
FROM usuarios u JOIN roles r ON r.id = u.rol_id LEFT JOIN direcciones d ON d.id = u.direccion_id
ORDER BY d.id, u.rol_id;
