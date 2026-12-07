<?php
/**
 * CONFIGURACIÓN DEL CORREO (plantilla).
 * 1. Copia este archivo como  app/config/correo.php  (ese archivo NO se sube a GitHub).
 * 2. Pon la cuenta de Gmail y su CONTRASEÑA DE APLICACIÓN (no la contraseña normal):
 *    Cuenta de Google → Seguridad → Verificación en dos pasos (activarla) → Contraseñas de aplicaciones
 *    → crear una para "PCIVILTAP" → copiar las 16 letras aquí, sin espacios.
 * 3. Cambia 'modo' a 'smtp'.
 *
 * Mientras 'modo' sea 'registro' (o no exista correo.php), los correos NO se envían:
 * se guardan en storage/correos/ para revisarlos, y en la tabla correos_enviados.
 */
return [
    'modo'       => 'registro',            // 'smtp' para enviar de verdad
    'host'       => 'smtp.gmail.com',
    'puerto'     => 587,
    'seguridad'  => 'tls',
    'usuario'    => 'cuenta@gmail.com',
    'password'   => 'xxxxxxxxxxxxxxxx',    // contraseña de aplicación de 16 letras
    'de_correo'  => 'cuenta@gmail.com',    // con Gmail debe ser la misma cuenta
    'de_nombre'  => 'Protección Civil Tapachula · Cursos',
];
