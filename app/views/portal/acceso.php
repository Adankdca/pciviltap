<?php
/**
 * Pantalla de ACCESO AL SISTEMA (solo diseño por ahora).
 * El inicio de sesión real (usuarios, roles, PDO) se conectará en la fase dinámica.
 */
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Acceso · <?= e(APP_NAME) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link rel="icon" href="<?= asset('img/favicon.png') ?>">
    <link href="https://fonts.googleapis.com/css?family=Poppins:300,400,500,600,700|Roboto:300,400,500,600,700&display=swap" rel="stylesheet">
    <link href="<?= asset('vendors/line-awesome/css/line-awesome.css') ?>" rel="stylesheet">
    <link href="<?= asset('vendors/flaticon/css/flaticon.css') ?>" rel="stylesheet">
    <link href="<?= asset('metronic/style.bundle.css') ?>" rel="stylesheet">
    <link href="<?= asset('css/pciviltap.css') ?>" rel="stylesheet">
</head>
<body class="pc-acceso-body">

<div class="pc-login">
    <div class="pc-login__lado">
        <img src="<?= asset('img/logos/tapachula-2024-2027.png') ?>" alt="Tapachula" class="pc-login__municipio">
        <h1><?= e(APP_TITULO) ?></h1>
        <p><?= e(DEPENDENCIA) ?></p>
        <ul class="pc-login__areas">
            <?php foreach (portal('areas') as $a): ?>
                <li><i class="la la-check-circle"></i> <?= e($a['nombre']) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>

    <div class="pc-login__form">
        <img src="<?= asset('img/logos/pc-tapachula.png') ?>" alt="Protección Civil Tapachula" class="pc-login__logo">
        <h3>Acceso al sistema</h3>
        <p class="text-muted">Ingresa con el usuario asignado por la Secretaría.</p>

        <form class="m-form" method="post" action="#" onsubmit="return false;">
            <div class="form-group m-form__group">
                <label>Usuario</label>
                <input class="form-control m-input m-input--pill" type="text" name="usuario" autocomplete="username">
            </div>
            <div class="form-group m-form__group">
                <label>Contraseña</label>
                <input class="form-control m-input m-input--pill" type="password" name="password" autocomplete="current-password">
            </div>
            <button type="submit" class="btn btn-pc m-btn m-btn--pill btn-block" disabled>Entrar</button>
            <small class="d-block text-center text-muted mt-3">El inicio de sesión se habilitará en la siguiente fase.</small>
        </form>

        <a href="<?= url('inicio') ?>" class="pc-login__volver"><i class="la la-arrow-left"></i> Volver al portal</a>
    </div>
</div>

</body>
</html>
