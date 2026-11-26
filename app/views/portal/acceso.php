<?php
/**
 * Pantalla de ACCESO AL SISTEMA (personal de la Secretaría).
 * La usa AuthController::login. Variables: $error, $correo, $flash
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
        <p class="text-muted">Acceso exclusivo para el personal de la Secretaría.</p>

        <?php if (!empty($flash)): ?>
            <div class="alert alert-<?= e($flash['tipo']) ?>"><?= e($flash['mensaje']) ?></div>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <form class="m-form" method="post" action="<?= url('acceso') ?>">
            <?= csrf_campo() ?>
            <div class="form-group m-form__group">
                <label for="correo">Correo institucional</label>
                <input class="form-control m-input m-input--pill" type="email" name="correo" id="correo"
                       autocomplete="username" required autofocus value="<?= e($correo ?? '') ?>">
            </div>
            <div class="form-group m-form__group">
                <label for="password">Contraseña</label>
                <input class="form-control m-input m-input--pill" type="password" name="password" id="password"
                       autocomplete="current-password" required>
            </div>
            <button type="submit" class="btn btn-pc m-btn m-btn--pill btn-block">Entrar</button>
        </form>

        <a href="<?= url('inicio') ?>" class="pc-login__volver"><i class="la la-arrow-left"></i> Volver al portal</a>
    </div>
</div>

</body>
</html>
