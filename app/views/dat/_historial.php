<?php
/** Línea de tiempo vertical del equipo (fragmento para la ventana "Ver historial"). Variables: $eq, $items */
$iconos = ['compra' => 'la-shopping-cart', 'alta_inicial' => 'la-plus-circle', 'cambio_estatus' => 'la-exchange', 'reubicacion' => 'la-map-marker',
           'reactivacion' => 'la-refresh', 'baja_definitiva' => 'la-ban', 'mantenimiento' => 'la-wrench'];
?>
<p class="mb-3"><?= e(trim(($eq['marca'] ?? '') . ' ' . ($eq['modelo'] ?? ''))) ?> · estatus actual <?= Dat::estatus($eq['estatus']) ?></p>
<?php if (!$items): ?><p class="text-muted mb-0">Sin movimientos registrados.</p><?php endif; ?>
<ol class="pc-linea">
    <?php foreach ($items as $it): ?>
        <li class="pc-linea__item pc-linea__item--<?= e($it['tipo']) ?>">
            <span class="pc-linea__punto"><i class="la <?= $iconos[$it['tipo']] ?? 'la-circle' ?>"></i></span>
            <div class="pc-linea__cuerpo">
                <span class="pc-linea__fecha"><?= date('d/m/Y', strtotime($it['fecha'])) ?></span>
                <strong><?= e($it['titulo']) ?></strong>
                <?php if ($it['detalle'] !== ''): ?><div class="pc-linea__detalle"><?= e($it['detalle']) ?></div><?php endif; ?>
                <?php if ($it['quien'] !== '' || !empty($it['mov_id'])): ?>
                    <small class="text-muted"><?= $it['quien'] !== '' ? e($it['quien']) : '' ?>
                        <?php if (!empty($it['mov_id'])): ?> · <a href="<?= url('dat/archivo', ['tipo' => 'movimiento', 'id' => $it['mov_id']]) ?>" target="_blank" rel="noopener" class="pc-color"><i class="la la-paperclip"></i> Documento</a><?php endif; ?></small>
                <?php endif; ?>
            </div>
        </li>
    <?php endforeach; ?>
</ol>
