<?php
/** Alta o edición de un equipo: estación PCIVILTAP o radio VHF. Variables: $eq (null = alta), $d (valores, con 'seccion'), $errores */
$v = fn($k, $def = '') => e((string) ($d[$k] ?? $def));
$sec = $eq['seccion'] ?? ($d['seccion'] ?? 'pciviltap');
$vhf = $sec === 'vhf';
$que = $eq ? mb_strtolower(Dat::nombreTipo($eq)) : ($vhf ? 'equipo VHF' : 'estación');
$volverA = $eq ? url('dat/estacion', ['id' => $eq['id']]) : url('dat', ['tab' => $sec]);
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <a href="<?= $volverA ?>" class="pc-volver"><i class="la la-arrow-left"></i> <?= $eq ? 'Volver al expediente' : 'Volver a ' . ($vhf ? 'Infraestructura VHF' : 'PCIVILTAP') ?></a>
    <div class="pc-bit-card pc-bit-card--marca" style="max-width:960px">
        <h4 class="pc-bit-card__tit"><?= $eq ? 'Editar ' . e($que) . ' ' . e($eq['no_inventario']) : ($vhf ? 'Registrar equipo VHF' : 'Registrar nueva estación') ?></h4>
        <p class="pc-bit-ayuda"><?= $eq ? 'Datos de identificación del equipo. El estatus y el resguardo se cambian desde el expediente.' : 'Después del registro asignas su resguardo (responsable y ubicación) desde el expediente.' ?></p>
        <?php if ($errores): ?><div class="alert alert-danger"><?php foreach ($errores as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>
        <form method="post" action="<?= url('dat/guardar') ?>" novalidate>
            <?= csrf_campo() ?>
            <?php if ($eq): ?><input type="hidden" name="id" value="<?= (int) $eq['id'] ?>"><?php else: ?><input type="hidden" name="seccion" value="<?= e($sec) ?>"><?php endif; ?>
            <div class="row">
                <?php if ($vhf): ?>
                    <div class="col-md-4 form-group"><label>Tipo de equipo *</label>
                        <select name="tipo" class="form-control m-input">
                            <option value="">Elige…</option>
                            <?php foreach (Dat::TIPOS_VHF as $k => $txt): ?><option value="<?= $k ?>" <?= ($d['tipo'] ?? '') === $k ? 'selected' : '' ?>><?= e($txt) ?></option><?php endforeach; ?>
                        </select></div>
                <?php endif; ?>
                <div class="col-md-4 form-group"><label>No. de inventario *</label>
                    <input name="no_inventario" value="<?= $v('no_inventario') ?>" maxlength="40" class="form-control m-input text-uppercase" required></div>
                <div class="col-md-4 form-group"><label>Marca</label><input name="marca" value="<?= $v('marca') ?>" maxlength="80" class="form-control m-input"></div>
                <div class="col-md-4 form-group"><label>Modelo</label><input name="modelo" value="<?= $v('modelo') ?>" maxlength="80" class="form-control m-input"></div>
                <div class="col-md-4 form-group"><label>Número de serie</label><input name="numero_serie" value="<?= $v('numero_serie') ?>" maxlength="80" class="form-control m-input"></div>
                <?php if ($vhf): ?>
                    <div class="col-md-8 form-group"><label>Frecuencias programadas</label>
                        <input name="frecuencias" value="<?= $v('frecuencias') ?>" maxlength="250" class="form-control m-input" placeholder="Ej. 150.250 MHz · 155.475 MHz"></div>
                <?php else: ?>
                    <div class="col-md-4 form-group"><label>MAC Address</label>
                        <input name="mac_address" value="<?= $v('mac_address') ?>" maxlength="17" class="form-control m-input text-uppercase" placeholder="00:1A:2B:3C:4D:5E"></div>
                <?php endif; ?>
                <div class="col-md-4 form-group"><label>Fecha de adquisición</label>
                    <input type="date" name="fecha_adquisicion" value="<?= $v('fecha_adquisicion') ?>" max="<?= date('Y-m-d') ?>" class="form-control m-input"></div>
                <?php if (!$eq): ?>
                    <div class="col-md-4 form-group"><label>Estatus inicial *</label>
                        <select name="estatus" class="form-control m-input">
                            <?php foreach (Dat::estatusDe($sec) as $k => [$txt]): if ($k === 'baja_definitiva') continue; ?>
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
                <a href="<?= $volverA ?>" class="btn btn-secondary m-btn m-btn--pill">Cancelar</a>
                <button class="btn btn-pc m-btn m-btn--pill"><i class="la la-check"></i> <?= $eq ? 'Guardar cambios' : ($vhf ? 'Registrar equipo' : 'Registrar estación') ?></button>
            </div>
        </form>
    </div>
</div>
