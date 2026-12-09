<?php
/** Tipos de servicio de la DAE: los ajusta el director. Variables: $tipos, $puede, $errores */
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <a href="<?= url('dae/servicios') ?>" class="pc-volver"><i class="la la-arrow-left"></i> Volver a la bandeja</a>
    <?php if ($errores): ?><div class="alert alert-danger"><?php foreach ($errores as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>
    <div class="row">
        <?php foreach ($tipos as $t): ?>
            <div class="col-xl-4 col-lg-6">
                <form method="post" class="m-portlet">
                    <div class="m-portlet__body pc-portlet-pad">
                        <?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                        <span class="pc-seccion__pre"><?= e($t['clave']) ?> · <?= ['poda' => 'Poda de árbol', 'traslado' => 'Ambulancia: traslado', 'evento' => 'Ambulancia: evento'][$t['flujo']] ?></span>
                        <div class="form-group mt-2"><label>Nombre</label>
                            <input name="nombre" value="<?= e($t['nombre']) ?>" class="form-control m-input" maxlength="150" required <?= $puede ? '' : 'disabled' ?>></div>
                        <div class="form-group"><label>Descripción para el ciudadano</label>
                            <textarea name="descripcion" rows="4" class="form-control m-input" <?= $puede ? '' : 'disabled' ?>><?= e($t['descripcion']) ?></textarea></div>
                        <div class="form-group"><label>Requisitos <small class="text-muted">(uno por renglón)</small></label>
                            <textarea name="requisitos" rows="6" class="form-control m-input" <?= $puede ? '' : 'disabled' ?>><?= e($t['requisitos']) ?></textarea></div>
                        <div class="row align-items-end">
                            <div class="col-6 form-group"><label>Días hábiles para responder</label>
                                <input type="number" name="dias_respuesta" min="1" max="30" value="<?= (int) $t['dias_respuesta'] ?>" class="form-control m-input" <?= $puede ? '' : 'disabled' ?>></div>
                            <div class="col-6 form-group">
                                <label class="m-checkbox m-checkbox--solid d-block"><input type="checkbox" name="requiere_pago" value="1" <?= (int) $t['requiere_pago'] ? 'checked' : '' ?> <?= $puede ? '' : 'disabled' ?>> Lleva pago<span></span></label>
                                <label class="m-checkbox m-checkbox--solid d-block mb-0"><input type="checkbox" name="activo" value="1" <?= (int) $t['activo'] ? 'checked' : '' ?> <?= $puede ? '' : 'disabled' ?>> Visible en el portal<span></span></label>
                            </div>
                        </div>
                    </div>
                    <?php if ($puede): ?>
                        <div class="m-portlet__foot pc-portlet-pad py-3 text-right"><button class="btn btn-pc m-btn m-btn--pill"><i class="la la-check"></i> Guardar</button></div>
                    <?php endif; ?>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
    <p class="text-muted small">El pago se aplica a las solicitudes que se agenden después del cambio; las que ya tienen orden de pago la conservan.</p>
</div>
