<?php
/** Lista de eventos con filtros y exportación. Variables: $lista, $f, $tipos, $localidades, $direcciones, $dir, $ruta */
$params = array_filter(['dir' => $qdir['dir'] ?? null, 'desde' => $f['desde'], 'hasta' => $f['hasta'],
                        'tipo' => $f['tipo'] ?: null, 'localidad' => $f['localidad'] ?: null, 'q' => $f['q'] ?: null]);
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <?php require __DIR__ . '/_filtros.php'; ?>
    <div class="pc-bit-card pc-bit-card--tabla">
        <div class="pc-bit-tabla__cab">
            <h4 class="pc-bit-card__tit m-0">Comunicados registrados <span class="pc-bit-total"><?= count($lista) ?> comunicado<?= count($lista) === 1 ? '' : 's' ?></span></h4>
            <small class="text-muted">del <?= date('d/m/Y', strtotime($f['desde'])) ?> al <?= date('d/m/Y', strtotime($f['hasta'])) ?></small>
            <span class="ml-auto"></span>
            <a href="<?= url('eventos/exportar', $params) ?>" class="btn btn-outline-pc m-btn m-btn--pill btn-sm"><i class="la la-file-excel-o"></i> Exportar a Excel</a>
            <?php if ($puedeCapturar): ?>
            <a href="<?= url('eventos/nuevo', $qdir) ?>" class="btn btn-pc m-btn m-btn--pill btn-sm"><i class="la la-plus"></i> Registrar comunicado</a>
            <?php endif; ?>
        </div>
        <?php require __DIR__ . '/_tabla.php'; ?>
        <div class="pc-bit-tabla__pie">Mostrando <?= count($lista) ?> comunicado<?= count($lista) === 1 ? '' : 's' ?></div>
    </div>
</div>
