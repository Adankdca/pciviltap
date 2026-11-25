<?php
/**
 * Fragmento reutilizable: un documento PDF de normatividad.
 * Espera la variable $doc = ['titulo' => ..., 'archivo' => ...]
 * Si el PDF todavía no está en public/docs/, se muestra como "pendiente".
 */
$existe = is_file(__DIR__ . '/../../../public/docs/' . $doc['archivo']);
?>
<div class="pc-doc">
    <span class="pc-doc__icono"><i class="la la-file-pdf-o"></i></span>
    <span class="pc-doc__titulo"><?= e($doc['titulo']) ?></span>
    <?php if ($existe): ?>
        <a href="<?= BASE_URL . 'docs/' . rawurlencode($doc['archivo']) ?>" target="_blank" class="btn btn-sm btn-outline-pc m-btn m-btn--pill">
            <i class="la la-download"></i> PDF
        </a>
    <?php else: ?>
        <span class="m-badge m-badge--metal m-badge--wide">PDF pendiente</span>
    <?php endif; ?>
</div>
