<?php
/**
 * Catálogos de la bitácora (director de la DAE y administrador).
 * Variables: $tab, $tipos, $clasificaciones [tipo_id => [...]], $cats [catalogo => [...]], $usos
 * No se borra nada: lo que ya no se usa se desactiva (deja de aparecer al capturar, pero los eventos viejos lo conservan).
 */
$tabs = ['fenomenos' => 'Fenómenos y clasificaciones'] + Emergencia::CATALOGOS;
$fila = function (string $que, array $x, int $usos, string $ancla, ?array $tipos = null) use ($tab) {
    ?><form method="post" class="pc-cat-fila <?= (int) $x['activo'] ? '' : 'pc-cat-fila--inactiva' ?>" id="<?= e($ancla) ?>">
        <?= csrf_campo() ?><input type="hidden" name="que" value="<?= e($que) ?>"><input type="hidden" name="id" value="<?= (int) $x['id'] ?>"><input type="hidden" name="ancla" value="<?= e($ancla) ?>">
        <input name="nombre" value="<?= e($x['nombre']) ?>" class="form-control form-control-sm m-input" maxlength="150" required>
        <?php if ($tipos): ?><select name="tipo_id" class="form-control form-control-sm m-input pc-cat-fila__tipo" title="Mover a otro tipo de fenómeno">
            <?php foreach ($tipos as $t): ?><option value="<?= (int) $t['id'] ?>" <?= (int) $t['id'] === (int) $x['tipo_id'] ? 'selected' : '' ?>><?= e($t['nombre']) ?></option><?php endforeach; ?></select><?php endif; ?>
        <label class="m-checkbox m-checkbox--solid mb-0 text-nowrap"><input type="checkbox" name="activo" value="1" <?= (int) $x['activo'] ? 'checked' : '' ?>> Activo<span></span></label>
        <small class="text-muted text-nowrap" title="Eventos o registros que lo usan"><?= $usos ? $usos . ' uso(s)' : 'sin uso' ?></small>
        <button class="btn btn-sm btn-outline-pc m-btn m-btn--pill">Guardar</button>
    </form><?php
};
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <a href="<?= url('bitacora') ?>" class="pc-volver"><i class="la la-arrow-left"></i> Volver a la bitácora</a>
    <div class="m-portlet"><div class="m-portlet__body pc-portlet-pad">
        <div class="pc-tabs mb-3">
            <?php foreach ($tabs as $k => $txt): ?><a href="<?= url('bitacora/catalogos', ['tab' => $k]) ?>" class="pc-tabs__item <?= $tab === $k ? 'pc-tabs__item--activa' : '' ?>"><?= e($txt) ?></a><?php endforeach; ?>
        </div>
        <p class="text-muted small">Nada se borra: lo que ya no se use, desactívalo. Deja de aparecer al capturar, pero los eventos anteriores lo conservan.</p>

        <?php if ($tab === 'fenomenos'): ?>
            <form method="post" class="pc-cat-nuevo"><?= csrf_campo() ?><input type="hidden" name="que" value="tipo">
                <input name="nombre" class="form-control m-input" maxlength="100" required placeholder="Nuevo tipo de fenómeno">
                <button class="btn btn-pc m-btn m-btn--pill"><i class="la la-plus"></i> Agregar tipo</button></form>
            <?php foreach ($tipos as $t): $lista = $clasificaciones[(int) $t['id']] ?? []; ?>
                <details class="pc-cat-grupo" <?= count($tipos) <= 1 ? 'open' : '' ?> id="tipo<?= (int) $t['id'] ?>">
                    <summary><strong><?= e($t['nombre']) ?></strong> <span class="pc-bit-cuenta"><?= count(array_filter($lista, fn($c) => (int) $c['activo'])) ?> activas de <?= count($lista) ?></span>
                        <?= (int) $t['activo'] ? '' : '<span class="m-badge m-badge--metal m-badge--wide ml-2">Inactivo</span>' ?></summary>
                    <div class="pc-cat-grupo__body">
                        <h6 class="pc-docs-sec mt-0">El tipo</h6>
                        <?php $fila('tipo', $t, $usos['tipo'][(int) $t['id']] ?? 0, 'tipo' . (int) $t['id']); ?>
                        <h6 class="pc-docs-sec">Clasificaciones</h6>
                        <?php foreach ($lista as $c) $fila('clasificacion', $c, $usos['clasificacion'][(int) $c['id']] ?? 0, 'tipo' . (int) $t['id'], $tipos); ?>
                        <form method="post" class="pc-cat-nuevo mt-2"><?= csrf_campo() ?><input type="hidden" name="que" value="clasificacion">
                            <input type="hidden" name="tipo_id" value="<?= (int) $t['id'] ?>"><input type="hidden" name="ancla" value="tipo<?= (int) $t['id'] ?>">
                            <input name="nombre" class="form-control form-control-sm m-input" maxlength="150" required placeholder="Nueva clasificación en <?= e($t['nombre']) ?>">
                            <button class="btn btn-sm btn-pc m-btn m-btn--pill"><i class="la la-plus"></i> Agregar</button></form>
                    </div>
                </details>
            <?php endforeach; ?>
        <?php elseif (isset($cats[$tab])): ?>
            <form method="post" class="pc-cat-nuevo"><?= csrf_campo() ?><input type="hidden" name="que" value="<?= e($tab) ?>">
                <input name="nombre" class="form-control m-input" maxlength="150" required placeholder="Agregar a <?= e(mb_strtolower(Emergencia::CATALOGOS[$tab])) ?>">
                <button class="btn btn-pc m-btn m-btn--pill"><i class="la la-plus"></i> Agregar</button></form>
            <?php foreach ($cats[$tab] as $c) $fila($tab, $c, $usos['cat'][(int) $c['id']] ?? 0, 'c' . (int) $c['id']); ?>
        <?php endif; ?>
    </div></div>
</div>
