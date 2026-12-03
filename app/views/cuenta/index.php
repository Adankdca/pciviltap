<?php
/** MI CUENTA: datos y cambio de contraseña. Variables: $cuenta, $errores */
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <?php if ((int) $cuenta['debe_cambiar']): ?>
                <div class="alert alert-warning">Entraste con una <strong>contraseña temporal</strong>. Escríbela en "Contraseña actual" y elige una propia para continuar.</div>
            <?php endif; ?>
            <?php if ($errores): ?>
                <div class="alert alert-danger"><?php foreach ($errores as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div>
            <?php endif; ?>
            <div class="m-portlet">
                <div class="m-portlet__body pc-portlet-pad">
                    <dl class="pc-datos">
                        <dt>Nombre</dt><dd><?= e($cuenta['nombre']) ?></dd>
                        <dt>Correo</dt><dd><?= e($cuenta['correo']) ?></dd>
                        <dt>Rol</dt><dd><?= e($cuenta['rol_nombre']) ?><?= $cuenta['direccion'] ? ' · ' . e($cuenta['direccion_nombre']) : '' ?></dd>
                    </dl>
                    <p class="text-muted small">Para cambiar tu nombre, correo, rol o dirección, pídelo al administrador del sistema.</p>
                    <h4 class="pc-subtitulo">Cambiar contraseña</h4>
                    <form method="post" action="<?= url('cuenta/guardar') ?>" autocomplete="off">
                        <?= csrf_campo() ?>
                        <div class="form-group"><label>Contraseña actual</label>
                            <input type="password" name="actual" class="form-control m-input" required autocomplete="current-password"></div>
                        <div class="form-group"><label>Contraseña nueva</label>
                            <input type="password" name="nueva" class="form-control m-input" required minlength="8" autocomplete="new-password">
                            <small class="form-text text-muted">Al menos 8 caracteres, con letras y números.</small></div>
                        <div class="form-group"><label>Confirma la contraseña nueva</label>
                            <input type="password" name="confirmar" class="form-control m-input" required minlength="8" autocomplete="new-password"></div>
                        <button class="btn btn-pc m-btn m-btn--pill"><i class="la la-check"></i> Cambiar contraseña</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
