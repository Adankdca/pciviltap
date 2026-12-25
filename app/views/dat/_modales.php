<?php
/** Ventanas de la DAT: "Ver historial" (se llena con dat/historial) y "Cambiar estatus" (baja, reactivar, otro estatus). $secModal, $volver opcional */
$secModal = $secModal ?? 'pciviltap';
?>
<div class="modal fade" id="datHistorial" data-url="<?= url('dat/historial') ?>" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title">Historial · <span class="pc-dat-modal-titulo"></span></h5>
            <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button></div>
        <div class="modal-body pc-dat-historial-cuerpo"><p class="text-muted">Cargando…</p></div>
    </div></div>
</div>

<div class="modal fade" id="datEstatus" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document"><div class="modal-content">
        <form method="post" action="<?= url('dat/estatus') ?>" enctype="multipart/form-data">
            <?= csrf_campo() ?>
            <input type="hidden" name="id" value="">
            <input type="hidden" name="volver" value="<?= e($volver ?? '') ?>">
            <div class="modal-header"><h5 class="modal-title"><span class="pc-dat-estatus-accion">Cambiar estatus</span> · <span class="pc-dat-modal-titulo"></span></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button></div>
            <div class="modal-body">
                <div class="form-group"><label>Nuevo estatus *</label>
                    <select name="estatus" class="form-control m-input" required data-reactivar="<?= $secModal === 'vhf' ? 'en_bodega' : 'en_stock' ?>">
                        <?php foreach (Dat::estatusDe($secModal) as $k => [$txt]): ?><option value="<?= $k ?>"><?= e($txt) ?></option><?php endforeach; ?>
                    </select>
                    <small class="form-text text-muted pc-dat-aviso-baja" hidden>Al darlo de baja se cierra su resguardo vigente.</small></div>
                <div class="form-group"><label>Fecha *</label><input type="date" name="fecha" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" class="form-control m-input" required></div>
                <div class="form-group"><label>Motivo *</label><textarea name="motivo" rows="3" maxlength="500" class="form-control m-input" required></textarea></div>
                <div class="form-group mb-0"><label>Documento de respaldo <small class="text-muted">(PDF o imagen, opcional)</small></label>
                    <input type="file" name="documento" accept=".pdf,.jpg,.jpeg,.png" class="form-control m-input"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-link" data-dismiss="modal">Cancelar</button>
                <button class="btn btn-pc m-btn m-btn--pill"><i class="la la-check"></i> Guardar movimiento</button>
            </div>
        </form>
    </div></div>
</div>
