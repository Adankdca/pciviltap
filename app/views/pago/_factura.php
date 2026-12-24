<?php
/**
 * Bloque "Imprimir orden de pago" + "Requiere factura" (portal). Se incluye dentro de la orden de pago.
 * Variables: $facAccion (ruta POST, ej. 'tramite/factura'), $facFolio, $facValores (Facturacion::valoresFormulario),
 *            $facEditable (aún no se valida el pago), $facImprimir (ruta GET de la hoja, ej. 'tramite/orden-pago')
 */
$fv = $facValores;
?>
<div class="pc-factura" id="orden-pago-imprimir">
    <?php if ($facEditable): ?>
        <?php if (!empty($fv['errores'])): ?>
            <div class="alert alert-danger pc-factura__errores"><strong>Revisa los datos de facturación:</strong>
                <ul class="mb-0 pl-3"><?php foreach ($fv['errores'] as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <form method="post" action="<?= url($facAccion) ?>" enctype="multipart/form-data" class="pc-factura__form" target="_self">
            <?= csrf_campo() ?><input type="hidden" name="folio" value="<?= e($facFolio) ?>">
            <label class="m-checkbox m-checkbox--solid pc-factura__check">
                <input type="checkbox" name="requiere_factura" value="1" class="pc-factura-requiere" <?= $fv['requiere'] ? 'checked' : '' ?>>
                <strong>Requiere factura</strong> <small class="text-muted">— marca si necesitas factura del pago</small><span></span>
            </label>
            <div class="pc-factura__campos" <?= $fv['requiere'] ? '' : 'hidden' ?>>
                <p class="text-muted small mb-3">Escribe los datos tal como aparecen en tu constancia de situación fiscal. Saldrán en la orden de pago que imprimas para llevar a Tesorería.</p>
                <div class="row">
                    <div class="col-md-6 form-group"><label>Tipo de persona *</label>
                        <div class="m-radio-inline pt-1">
                            <?php foreach (Facturacion::PERSONAS as $k => $txt): ?>
                                <label class="m-radio m-radio--solid"><input type="radio" name="fac_persona" value="<?= $k ?>" <?= $fv['persona'] === $k ? 'checked' : '' ?>> <?= $txt ?><span></span></label>
                            <?php endforeach; ?>
                        </div></div>
                    <div class="col-md-6 form-group"><label>RFC *</label>
                        <input name="fac_rfc" value="<?= e($fv['rfc']) ?>" maxlength="13" class="form-control m-input text-uppercase" placeholder="12 caracteres (moral) o 13 (física)">
                        <small class="text-danger pc-factura__rfc-aviso" hidden></small></div>
                    <div class="col-12 form-group"><label>Nombre o razón social *</label>
                        <input name="fac_razon_social" value="<?= e($fv['razon_social']) ?>" maxlength="250" class="form-control m-input text-uppercase"></div>
                    <div class="col-12 form-group"><label>Domicilio fiscal *</label>
                        <input name="fac_domicilio" value="<?= e($fv['domicilio']) ?>" maxlength="500" class="form-control m-input" placeholder="Calle, número, colonia, código postal, municipio"></div>
                    <div class="col-12 form-group mb-2"><label>Constancia de situación fiscal (PDF) *</label>
                        <?php if ($fv['csf_nombre']): ?>
                            <div class="pc-drr-adjunto"><i class="la la-check-circle"></i> Ya adjuntaste <b><?= e($fv['csf_nombre']) ?></b>. Si quieres cambiarla, elige otro archivo.</div>
                        <?php endif; ?>
                        <input type="file" name="fac_csf" accept=".pdf,application/pdf" class="form-control m-input" data-tiene="<?= $fv['csf_nombre'] ? 1 : 0 ?>">
                        <small class="text-muted">Máximo 5 MB.</small></div>
                </div>
            </div>
            <div class="text-right">
                <button class="btn btn-pc m-btn m-btn--pill"><i class="la la-print"></i> Imprimir orden de pago</button>
            </div>
        </form>
    <?php else: ?>
        <div class="text-right">
            <a href="<?= url($facImprimir, ['folio' => $facFolio]) ?>" class="btn btn-outline-pc m-btn m-btn--pill"><i class="la la-print"></i> Imprimir orden de pago</a>
        </div>
    <?php endif; ?>
</div>
<?php if ($facEditable): ?>
<script>
(function () {
    var caja = document.getElementById('orden-pago-imprimir');
    var chk = caja.querySelector('.pc-factura-requiere');
    var campos = caja.querySelector('.pc-factura__campos');
    var rfc = caja.querySelector('[name=fac_rfc]');
    function aplicar() {
        campos.hidden = !chk.checked;
        caja.querySelectorAll('[name=fac_rfc],[name=fac_razon_social],[name=fac_domicilio]').forEach(function (i) { i.required = chk.checked; });
        caja.querySelector('[name=fac_persona]').required = chk.checked;
        var csf = caja.querySelector('[name=fac_csf]');
        csf.required = chk.checked && csf.dataset.tiene !== '1';
    }
    // El RFC debe corresponder al tipo de persona: moral 12 caracteres, física 13 (se avisa antes de enviar)
    function revisarRfc() {
        var p = caja.querySelector('[name=fac_persona]:checked');
        var v = rfc.value, msg = '';
        if (chk.checked && p && v !== '') {
            var moral = p.value === 'moral';
            var ok = moral ? /^[A-ZÑ&]{3}\d{6}[A-Z0-9]{3}$/.test(v) : /^[A-ZÑ&]{4}\d{6}[A-Z0-9]{3}$/.test(v);
            if (!ok) {
                msg = 'Este RFC no corresponde a una persona ' + (moral ? 'moral (lleva 12 caracteres)' : 'física (lleva 13 caracteres)') + '.';
                if (v.length === (moral ? 13 : 12)) msg += ' ¿Elegiste bien el tipo de persona?';
            }
        }
        rfc.setCustomValidity(msg);
        var aviso = caja.querySelector('.pc-factura__rfc-aviso');
        aviso.textContent = msg;
        aviso.hidden = msg === '';
    }
    chk.addEventListener('change', function () { aplicar(); revisarRfc(); });
    rfc.addEventListener('input', function () { rfc.value = rfc.value.toUpperCase().replace(/\s+/g, ''); revisarRfc(); });
    caja.querySelectorAll('[name=fac_persona]').forEach(function (r) { r.addEventListener('change', revisarRfc); });
    aplicar();
    revisarRfc();
    <?php if (!empty($fv['errores'])): ?>caja.scrollIntoView({ block: 'start' });<?php endif; ?>
})();
</script>
<?php endif; ?>
