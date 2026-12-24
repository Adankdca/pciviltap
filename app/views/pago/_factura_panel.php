<?php
/**
 * Panel: botón para imprimir la orden de pago (con datos de factura si el solicitante los pidió) y esos datos.
 * Se incluye dentro del bloque de pago. Variables: $facModulo ('tramite'|'servicio'|'drr'), $facId
 */
$facP = (new Facturacion())->obtener($facModulo, (int) $facId);
$facRequiere = $facP && (int) $facP['requiere'] === 1;
?>
<div class="pc-factura-panel <?= $facRequiere ? '' : 'pc-factura-panel--sin' ?>">
    <?php if ($facRequiere): ?>
        <strong><i class="la la-file-text-o"></i> Requiere factura</strong>
        <span><?= e(Facturacion::PERSONAS[$facP['persona']] ?? '') ?> · RFC <b><?= e($facP['rfc']) ?></b> · <?= e($facP['razon_social']) ?></span>
        <span class="text-muted"><?= e($facP['domicilio']) ?></span>
        <a href="<?= url('factura/constancia', ['m' => $facModulo, 'id' => $facId]) ?>" target="_blank" rel="noopener" class="pc-color"><i class="la la-file-pdf-o"></i> Constancia de situación fiscal</a>
    <?php else: ?>
        <span class="text-muted"><i class="la la-file-text-o"></i> Sin factura</span>
    <?php endif; ?>
    <a href="<?= url('factura/orden-pago', ['m' => $facModulo, 'id' => $facId]) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-pc m-btn m-btn--pill ml-auto"><i class="la la-print"></i> Imprimir orden de pago</a>
</div>
