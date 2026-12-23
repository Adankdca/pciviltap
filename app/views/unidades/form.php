<?php
/** Alta o edición de una unidad. Variables: $un (null = nueva), $d (valores), $errores */
$v = fn($k) => e((string) ($d[$k] ?? ''));
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <a href="<?= $un ? url('unidades/ver', ['id' => $un['id']]) : url('unidades') ?>" class="pc-volver"><i class="la la-arrow-left"></i> Volver</a>
    <?php if ($errores): ?><div class="alert alert-danger"><?php foreach ($errores as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>
    <form method="post" action="<?= url('unidades/guardar') ?>" enctype="multipart/form-data" class="m-portlet">
        <div class="m-portlet__body pc-portlet-pad">
            <?= csrf_campo() ?><?php if ($un): ?><input type="hidden" name="id" value="<?= (int) $un['id'] ?>"><?php endif; ?>
            <h4 class="pc-subtitulo mt-0">Datos de la unidad</h4>
            <div class="row">
                <div class="col-md-3 form-group"><label>No. económico *</label>
                    <input name="numero_economico" value="<?= $v('numero_economico') ?>" class="form-control m-input text-uppercase" maxlength="20" required placeholder="PC-86"></div>
                <div class="col-md-9 form-group"><label>Descripción *</label>
                    <input name="descripcion" value="<?= $v('descripcion') ?>" class="form-control m-input text-uppercase" maxlength="150" required placeholder="PICK UP, AMBULANCIA, CAMIÓN PIPA..."></div>
                <div class="col-md-4 form-group"><label>Marca</label>
                    <input name="marca" value="<?= $v('marca') ?>" class="form-control m-input text-uppercase" maxlength="100" placeholder="FORD F-350"></div>
                <div class="col-md-2 form-group"><label>Modelo (año)</label>
                    <input type="number" name="anio" value="<?= $v('anio') ?>" min="1950" max="<?= date('Y') + 1 ?>" class="form-control m-input"></div>
                <div class="col-md-3 form-group"><label>Placas</label>
                    <input name="placas" value="<?= $v('placas') ?>" class="form-control m-input text-uppercase" maxlength="20" placeholder="Vacío = sin placas"></div>
                <div class="col-md-3 form-group"><label>Estado</label>
                    <select name="estado" class="form-control m-input">
                        <option value="">Sin capturar</option>
                        <?php foreach (Unidad::ESTADOS as $k => $txt): ?><option value="<?= $k ?>" <?= ($d['estado'] ?? '') === $k ? 'selected' : '' ?>><?= $txt ?></option><?php endforeach; ?>
                    </select></div>
                <div class="col-md-5 form-group"><label>No. de serie</label>
                    <input name="numero_serie" value="<?= $v('numero_serie') ?>" class="form-control m-input text-uppercase" maxlength="40"></div>
                <div class="col-md-3 form-group"><label>Capacidad del tanque (litros)</label>
                    <input type="number" name="capacidad_tanque" value="<?= $v('capacidad_tanque') ?>" min="1" max="2000" class="form-control m-input"></div>
                <div class="col-md-4 form-group"><label>Combustible</label>
                    <select name="combustible" class="form-control m-input">
                        <option value="">Sin capturar</option>
                        <?php foreach (Combustible::TIPOS as $k => $txt): ?><option value="<?= $k ?>" <?= ($d['combustible'] ?? '') === $k ? 'selected' : '' ?>><?= $txt ?></option><?php endforeach; ?>
                    </select></div>
                <div class="col-12 form-group">
                    <label class="m-checkbox m-checkbox--solid mb-0"><input type="checkbox" name="es_ambulancia" value="1" <?= !empty($d['es_ambulancia']) ? 'checked' : '' ?>>
                        Es ambulancia: se puede asignar a traslados y coberturas de eventos<span></span></label></div>
            </div>
            <h4 class="pc-subtitulo">Documentos</h4>
            <div class="row">
                <div class="col-md-3 form-group"><label>Tarjeta de circulación: vigencia</label>
                    <input type="date" name="tc_vigencia" value="<?= $v('tc_vigencia') ?>" class="form-control m-input"></div>
                <div class="col-md-3 form-group"><label>No. de póliza</label>
                    <input name="poliza_numero" value="<?= $v('poliza_numero') ?>" class="form-control m-input" maxlength="60"></div>
                <div class="col-md-3 form-group"><label>Aseguradora</label>
                    <input name="poliza_aseguradora" value="<?= $v('poliza_aseguradora') ?>" class="form-control m-input" maxlength="100"></div>
                <div class="col-md-3 form-group"><label>Póliza: vigencia</label>
                    <input type="date" name="poliza_vigencia" value="<?= $v('poliza_vigencia') ?>" class="form-control m-input"></div>
                <div class="col-md-3 form-group"><label>Costo del seguro</label>
                    <input name="seguro_costo" value="<?= $v('seguro_costo') ?>" class="form-control m-input" inputmode="decimal" placeholder="0.00"></div>
                <div class="col-md-9 form-group"><label>Observaciones</label>
                    <textarea name="observaciones" rows="2" class="form-control m-input"><?= $v('observaciones') ?></textarea></div>
            </div>
            <?php if (!$un): ?>
                <div class="form-group mb-0"><label>Fotografías</label>
                    <input type="file" name="fotos[]" multiple accept=".jpg,.jpeg,.png" class="form-control m-input">
                    <small class="text-muted">Hasta 10 a la vez, JPG o PNG. La primera será la portada; después puedes agregar más.</small></div>
            <?php endif; ?>
        </div>
        <div class="m-portlet__foot pc-portlet-pad py-3 text-right">
            <button class="btn btn-pc m-btn m-btn--pill"><i class="la la-check"></i> <?= $un ? 'Guardar cambios' : 'Registrar unidad' ?></button>
        </div>
    </form>
</div>
