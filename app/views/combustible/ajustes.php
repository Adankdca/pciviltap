<?php
/** Firmantes, encabezado, área y nota del formato de combustible. Variables: $a, $puede */
$v = fn($k) => e((string) ($a[$k] ?? ''));
$ro = $puede ? '' : 'readonly';
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <a href="<?= url('combustible') ?>" class="pc-volver"><i class="la la-arrow-left"></i> Formatos de combustible</a>
    <?php if (!$puede): ?><div class="pc-aviso-gris mb-3">Solo el director de la DAE o el administrador cambian los firmantes. Puedes consultarlos.</div><?php endif; ?>
    <form method="post" action="<?= url('combustible/ajustes') ?>" class="m-portlet">
        <div class="m-portlet__body pc-portlet-pad">
            <?= csrf_campo() ?>
            <h4 class="pc-subtitulo mt-0">Firmantes</h4>
            <p class="text-muted small">Aparecen al pie de cada formato impreso, de izquierda a derecha. Los cambios aplican a todo lo que se imprima desde ahora, también a formatos anteriores.</p>
            <?php for ($i = 1; $i <= Combustible::FIRMAS; $i++): ?>
                <div class="row pc-comb-firma">
                    <div class="col-md-1 d-none d-md-flex align-items-center"><span class="pc-comb-num"><?= $i ?></span></div>
                    <div class="col-md-3 form-group"><label>Leyenda</label>
                        <input name="f<?= $i ?>_titulo" value="<?= $v("f{$i}_titulo") ?>" class="form-control m-input text-uppercase" maxlength="60" <?= $ro ?> placeholder="ELABORÓ"></div>
                    <div class="col-md-4 form-group"><label>Nombre</label>
                        <input name="f<?= $i ?>_nombre" value="<?= $v("f{$i}_nombre") ?>" class="form-control m-input text-uppercase" maxlength="120" <?= $ro ?>></div>
                    <div class="col-md-4 form-group"><label>Cargo</label>
                        <input name="f<?= $i ?>_cargo" value="<?= $v("f{$i}_cargo") ?>" class="form-control m-input text-uppercase" maxlength="150" <?= $ro ?>></div>
                </div>
            <?php endfor; ?>
            <h4 class="pc-subtitulo">Textos del formato</h4>
            <div class="row">
                <div class="col-md-6 form-group"><label>Encabezado <small class="text-muted">(un renglón por línea; el primero va en negritas)</small></label>
                    <textarea name="encabezado" rows="4" class="form-control m-input" maxlength="600" <?= $ro ?>><?= $v('encabezado') ?></textarea></div>
                <div class="col-md-6 form-group"><label>Área que se propone por omisión</label>
                    <input name="area" value="<?= $v('area') ?>" class="form-control m-input text-uppercase" maxlength="150" <?= $ro ?>>
                    <small class="text-muted">Se puede cambiar en cada formato.</small></div>
                <div class="col-12 form-group mb-0"><label>Nota al pie <small class="text-muted">(vacía = sin nota)</small></label>
                    <textarea name="nota" rows="3" class="form-control m-input" maxlength="1000" <?= $ro ?>><?= $v('nota') ?></textarea></div>
            </div>
        </div>
        <?php if ($puede): ?>
            <div class="m-portlet__foot pc-portlet-pad py-3 text-right">
                <button class="btn btn-pc m-btn m-btn--pill"><i class="la la-check"></i> Guardar</button>
            </div>
        <?php endif; ?>
    </form>
</div>
