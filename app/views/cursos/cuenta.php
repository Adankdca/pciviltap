<?php
/** Mi cuenta del cursante: datos y cambio de contraseña. Variables: $datos, $errores, $cursante */
require __DIR__ . '/../portal/_encabezado.php';
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <?php require __DIR__ . '/_barra.php'; ?>
    <div class="row">
        <div class="col-lg-5">
            <div class="m-portlet"><div class="m-portlet__body pc-portlet-pad">
                <h4 class="pc-subtitulo mt-0">Mis datos</h4>
                <dl class="pc-datos mb-0">
                    <dt>Nombre</dt><dd><?= e($datos['nombre']) ?></dd>
                    <dt>Correo (usuario)</dt><dd><?= e($datos['correo']) ?></dd>
                    <?php if ($datos['curp']): ?><dt>CURP</dt><dd><?= e($datos['curp']) ?></dd><?php endif; ?>
                    <?php if ($datos['telefono']): ?><dt>Teléfono</dt><dd><?= e($datos['telefono']) ?></dd><?php endif; ?>
                    <?php if ($datos['institucion']): ?><dt>Institución</dt><dd><?= e($datos['institucion']) ?></dd><?php endif; ?>
                    <?php if ($datos['municipio']): ?><dt>Municipio</dt><dd><?= e($datos['municipio']) ?></dd><?php endif; ?>
                </dl>
                <small class="text-muted d-block mt-3">Si tu nombre tiene un error, avisa a la Secretaría antes de que emitan tu constancia.</small>
            </div></div>
        </div>
        <div class="col-lg-7">
            <?php if ($errores): ?><div class="alert alert-danger"><?php foreach ($errores as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>
            <form method="post" class="m-portlet">
                <div class="m-portlet__body pc-portlet-pad">
                    <?= csrf_campo() ?>
                    <h4 class="pc-subtitulo mt-0">Cambiar contraseña</h4>
                    <div class="form-group"><label>Contraseña actual</label>
                        <input type="password" name="actual" class="form-control m-input" required autocomplete="current-password"></div>
                    <div class="row">
                        <div class="col-md-6 form-group"><label>Nueva contraseña</label>
                            <input type="password" name="nueva" class="form-control m-input" required minlength="8" autocomplete="new-password"></div>
                        <div class="col-md-6 form-group"><label>Confirmar</label>
                            <input type="password" name="confirmar" class="form-control m-input" required minlength="8" autocomplete="new-password"></div>
                    </div>
                    <small class="text-muted">Mínimo 8 caracteres, con letras y números.</small>
                </div>
                <div class="m-portlet__foot pc-portlet-pad py-3 text-right">
                    <button class="btn btn-pc m-btn m-btn--pill"><i class="la la-check"></i> Cambiar contraseña</button>
                </div>
            </form>
        </div>
    </div>
</div>
