<?php
/**
 * Fragmento: indicador de pasos del trámite (wizard).
 * Espera $pasos = Tramite::pasos($tramite)  →  [['numero','titulo','texto','estado'], ...]
 * estado: hecho | actual | alerta | pendiente
 */
$iconos = ['hecho' => 'la la-check', 'alerta' => 'la la-exclamation'];
?>
<div class="pc-wizard">
    <?php foreach ($pasos as $p): ?>
        <div class="pc-wizard__paso pc-wizard__paso--<?= e($p['estado']) ?>">
            <span class="pc-wizard__circulo">
                <?php if (isset($iconos[$p['estado']])): ?>
                    <i class="<?= $iconos[$p['estado']] ?>"></i>
                <?php else: ?>
                    <?= (int) $p['numero'] ?>
                <?php endif; ?>
            </span>
            <span class="pc-wizard__titulo"><?= e($p['titulo']) ?></span>
            <span class="pc-wizard__texto"><?= e($p['texto']) ?></span>
        </div>
    <?php endforeach; ?>
</div>
