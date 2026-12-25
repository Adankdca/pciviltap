<?php
/** Alta o edición de una estación PCIVILTAP. Variables: $eq (null = alta), $d (valores), $errores */
$v = fn($k, $def = '') => e((string) ($d[$k] ?? $def));
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <a href="<?= $eq ? url('dat/estacion', ['id' => $eq['id']]) : url('dat', ['tab' => 'pciviltap']) ?>" class="pc-volver"><i class="la la-arrow-left"></i> <?= $eq ? 'Volver al expediente' : 'Volver a PCIVILTAP' ?></a>
    <div class="pc-bit-card pc-bit-card--marca" style="max-width:960px">
        <h4 class="pc-bit-card__tit"><?= $eq ? 'Editar estación ' . e($eq['no_inventario']) : 'Registrar nueva estación' ?></h4>
        <p class="pc-bit-ayuda"><?= $eq ? 'Datos de identificación del equipo. El estatus y el resguardo se cambian desde el expediente.' : 'Después del registro asignas su resguardo (responsable y ubicación) desde el expediente.' ?></p>
        <?php if ($errores): ?><div class="alert alert-danger"><?php foreach ($errores as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>
        <form method="post" action="<?= url('dat/guardar') ?>" novalidate>
            <?= csrf_campo() ?>
            <?php if ($eq): ?><input type="hidden" name="id" value="<?= (int) $eq['id'] ?>"><?php endif; ?>
            <div class="row">
                <div class="col-md-4 form-group"><label>No. de inventario *</label>
                    <input name="no_inventario" value="<?= $v('no_inventario') ?>" maxlength="40" class="form-control m-input text-uppercase" required></div>
                <div class="col-md-4 form-group"><label>Marca</label><input name="marca" value="<?= $v('marca') ?>" maxlength="80" class="form-control m-input"></div>
                <div class="col-md-4 form-group"><label>Modelo</label><input name="modelo" value="<?= $v('modelo') ?>" maxlength="80" class="form-control m-input"></div>
                <div class="col-md-4 form-group"><label>Número de serie</label><input name="numero_serie" value="<?= $v('numero_serie') ?>" maxlength="80" class="form-control m-input"></div>
                <div class="col-md-4 form-group"><label>MAC Address</label>
                    <input name="mac_address" value="<?= $v('mac_address') ?>" maxlength="17" class="form-control m-input text-uppercase" placeholder="00:1A:2B:3C:4D:5E"></div>
                <div class="col-md-4 form-group"><label>Fecha de adquisición</label>
                    <input type="date" name="fecha_adquisicion" value="<?= $v('fecha_adquisicion') ?>" max="<?= date('Y-m-d') ?>" class="form-control m-input"></div>
                <?php if (!$eq): ?>
                    <div class="col-md-4 form-group"><label>Estatus inicial *</label>
                        <select name="estatus" class="form-control m-input">
                            <?php foreach (Dat::ESTATUS as $k => [$txt]): if ($k === 'baja_definitiva') continue; ?>
                                <option value="<?= $k ?>" <?= ($d['estatus'] ?? '') === $k ? 'selected' : '' ?>><?= e($txt) ?></option>
                            <?php endforeach; ?>
                        </select></div>
                    <div class="col-md-4 form-group"><label>Fecha de alta *</label>
                        <input type="date" name="fecha_alta" value="<?= $v('fecha_alta', date('Y-m-d')) ?>" max="<?= date('Y-m-d') ?>" class="form-control m-input"></div>
                <?php else: ?>
                    <div class="col-md-8 form-group"><label>Estatus actual</label>
                        <div class="pt-2"><?= Dat::estatus($eq['estatus']) ?> <small class="text-muted ml-2">Se cambia desde el expediente con "Cambiar estatus", para que quede en el historial.</small></div></div>
                <?php endif; ?>
                <div class="col-12 form-group"><label>Observaciones</label>
                    <textarea name="observaciones" rows="3" maxlength="2000" class="form-control m-input"><?= $v('observaciones') ?></textarea></div>
            </div>
            <div class="d-flex justify-content-between">
                <a href="<?= $eq ? url('dat/estacion', ['id' => $eq['id']]) : url('dat', ['tab' => 'pciviltap']) ?>" class="btn btn-secondary m-btn m-btn--pill">Cancelar</a>
                <button class="btn btn-pc m-btn m-btn--pill"><i class="la la-check"></i> <?= $eq ? 'Guardar cambios' : 'Registrar estación' ?></button>
            </div>
        </form>
    </div>
</div>
