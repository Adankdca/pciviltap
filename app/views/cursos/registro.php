<?php
/** Registro del cursante (portal). Variables: $d, $errores */
require __DIR__ . '/../portal/_encabezado.php';
$v = fn($k) => e((string) ($d[$k] ?? ''));
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <?php if ($errores): ?><div class="alert alert-danger"><?php foreach ($errores as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>
            <form method="post" class="m-portlet" autocomplete="on">
                <div class="m-portlet__body pc-portlet-pad">
                    <?= csrf_campo() ?>
                    <h4 class="pc-subtitulo mt-0">Tus datos</h4>
                    <p class="text-muted small">Tu nombre aparecerá así en tu constancia. Al registrarte te enviaremos tu <strong>usuario y contraseña</strong> al correo que escribas.</p>
                    <div class="row">
                        <div class="col-md-8 form-group"><label>Nombre completo *</label>
                            <input name="nombre" value="<?= $v('nombre') ?>" class="form-control m-input" maxlength="150" required placeholder="Nombre(s) y apellidos" autocomplete="name"></div>
                        <div class="col-md-4 form-group"><label>CURP</label>
                            <input name="curp" value="<?= $v('curp') ?>" class="form-control m-input text-uppercase" maxlength="18" placeholder="18 caracteres"></div>
                        <div class="col-md-6 form-group"><label>Correo electrónico * <small class="text-muted">(será tu usuario)</small></label>
                            <input type="email" name="correo" value="<?= $v('correo') ?>" class="form-control m-input" maxlength="150" required autocomplete="email"></div>
                        <div class="col-md-6 form-group"><label>Teléfono</label>
                            <input name="telefono" value="<?= $v('telefono') ?>" class="form-control m-input" maxlength="15" inputmode="tel" autocomplete="tel"></div>
                        <div class="col-md-6 form-group"><label>Empresa, escuela o dependencia</label>
                            <input name="institucion" value="<?= $v('institucion') ?>" class="form-control m-input" maxlength="200"></div>
                        <div class="col-md-6 form-group"><label>Municipio</label>
                            <input name="municipio" value="<?= $v('municipio') ?: 'Tapachula' ?>" class="form-control m-input" maxlength="100"></div>
                    </div>
                    <label class="m-checkbox m-checkbox--solid mb-0">
                        <input type="checkbox" name="acepto" value="1" required> Acepto el <a href="<?= url('datos-personales') ?>" target="_blank" rel="noopener" class="pc-color">aviso de privacidad</a> para el uso de mis datos en la emisión de mi constancia<span></span></label>
                </div>
                <div class="m-portlet__foot pc-portlet-pad py-3 d-flex align-items-center">
                    <a href="<?= url('cursos/acceso') ?>" class="pc-color">Ya tengo cuenta</a>
                    <button class="btn btn-pc m-btn m-btn--pill ml-auto"><i class="la la-check"></i> Registrarme</button>
                </div>
            </form>
        </div>
    </div>
</div>
