<?php
/**
 * Orden de pago para imprimir (página sola). Variables: $pago, $fac (null si no requiere factura).
 * $pago: folio, direccion, tramite, solicitante, monto, concepto, referencia, limite, donde, detalle, volver
 */
$logoMun = asset('img/logos/tapachula-2024-2027.png');
$logoPc = asset('img/logos/pc-tapachula.png');
?><!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Orden de pago <?= e($pago['folio']) ?></title>
    <style>
        @page { size: letter; margin: 14mm; }
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; color: #222; margin: 0; background: #f2f0ee; font-size: 13px; }
        .hoja { max-width: 780px; margin: 20px auto; background: #fff; padding: 28px 34px; box-shadow: 0 2px 12px rgba(0,0,0,.08); }
        .cab { display: flex; align-items: center; gap: 18px; border-bottom: 3px solid #82191c; padding-bottom: 12px; }
        .cab img { height: 54px; }
        .cab .sep { width: 1px; height: 48px; background: #ccc; }
        .cab .txt { margin-left: auto; text-align: right; font-size: 11px; color: #555; line-height: 1.4; }
        h1 { font-size: 20px; color: #82191c; margin: 18px 0 2px; letter-spacing: .5px; }
        .sub { color: #666; margin: 0 0 16px; }
        .folio { display: inline-block; border: 2px dashed #b8892f; color: #82191c; font-weight: bold; padding: 4px 12px; border-radius: 6px; font-size: 15px; }
        .monto { display: flex; align-items: center; gap: 20px; background: #f9eeee; border-radius: 8px; padding: 14px 18px; margin: 16px 0; }
        .monto b { font-size: 30px; color: #82191c; white-space: nowrap; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        th, td { text-align: left; padding: 7px 8px; border-bottom: 1px solid #e6e2de; vertical-align: top; }
        th { width: 34%; color: #666; font-weight: normal; }
        td { font-weight: bold; }
        h2 { font-size: 14px; color: #82191c; text-transform: uppercase; letter-spacing: .5px; margin: 22px 0 6px; border-left: 4px solid #82191c; padding-left: 8px; }
        .nota { font-size: 11.5px; color: #555; border-top: 1px solid #ddd; margin-top: 22px; padding-top: 10px; line-height: 1.5; }
        .acciones { text-align: center; margin: 18px 0 30px; }
        .acciones a, .acciones button { font: inherit; font-size: 14px; padding: 9px 22px; border-radius: 22px; border: 1px solid #82191c; margin: 0 4px; cursor: pointer; text-decoration: none; }
        .acciones button { background: #82191c; color: #fff; }
        .acciones a { color: #82191c; background: #fff; }
        * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        @media print { body { background: #fff; } .hoja { box-shadow: none; margin: 0; max-width: none; padding: 0; } .acciones { display: none; } }
    </style>
</head>
<body>
<div class="acciones">
    <button type="button" onclick="window.print()">🖨 Imprimir</button>
    <a href="<?= e($pago['volver']) ?>"><?= e($pago['texto_volver'] ?? 'Volver a mi solicitud') ?></a>
</div>
<div class="hoja">
    <div class="cab">
        <img src="<?= e($logoMun) ?>" alt="Tapachula">
        <span class="sep"></span>
        <img src="<?= e($logoPc) ?>" alt="Protección Civil Tapachula">
        <div class="txt"><?= e(DEPENDENCIA) ?><br><?= e($pago['direccion']) ?></div>
    </div>

    <h1>ORDEN DE PAGO</h1>
    <p class="sub">Presenta esta hoja en <?= e($pago['donde']) ?> para realizar tu pago. Impresa el <?= date('d/m/Y H:i') ?> h.</p>
    <span class="folio">Folio <?= e($pago['folio']) ?></span>

    <div class="monto">
        <b>$<?= number_format((float) $pago['monto'], 2) ?> <small style="font-size:13px">MXN</small></b>
        <span><?= e($pago['concepto']) ?><?= !empty($pago['detalle']) ? '<br><small>' . e($pago['detalle']) . '</small>' : '' ?></span>
    </div>

    <table>
        <tr><th>Trámite o servicio</th><td><?= e($pago['tramite']) ?></td></tr>
        <tr><th>Solicitante</th><td><?= e($pago['solicitante']) ?></td></tr>
        <?php if (!empty($pago['referencia'])): ?><tr><th>Referencia / línea de captura</th><td><?= e($pago['referencia']) ?></td></tr><?php endif; ?>
        <?php if (!empty($pago['limite'])): ?><tr><th>Fecha límite de pago</th><td><?= date('d/m/Y', strtotime($pago['limite'])) ?></td></tr><?php endif; ?>
        <tr><th>Dónde pagar</th><td><?= e($pago['donde']) ?></td></tr>
    </table>

    <?php if ($fac): ?>
        <h2>Datos para facturación</h2>
        <table>
            <tr><th>Tipo de persona</th><td><?= e(Facturacion::PERSONAS[$fac['persona']] ?? '') ?></td></tr>
            <tr><th>RFC</th><td><?= e($fac['rfc']) ?></td></tr>
            <tr><th>Nombre o razón social</th><td><?= e($fac['razon_social']) ?></td></tr>
            <tr><th>Domicilio fiscal</th><td><?= e($fac['domicilio']) ?></td></tr>
            <tr><th>Constancia de situación fiscal</th><td>Entregada en el sistema (<?= e($fac['csf_nombre']) ?>)</td></tr>
        </table>
    <?php endif; ?>

    <p class="nota">Después de pagar, entra a tu solicitud con tu folio y sube tu comprobante de pago.
        <?= $fac ? 'Solicita tu factura en Tesorería con los datos de esta hoja.' : '' ?></p>
</div>
<script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 300); });</script>
</body>
</html>
