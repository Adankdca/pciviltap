<?php
/** Lista de eventos con filtros y exportación. Variables: $lista, $f, $tipos, $localidades, $direcciones, $dir, $ruta */
$params = array_filter(['dir' => $direcciones ? $dir : null, 'desde' => $f['desde'], 'hasta' => $f['hasta'],
                        'tipo' => $f['tipo'] ?: null, 'localidad' => $f['localidad'] ?: null, 'q' => $f['q'] ?: null]);
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <?php require __DIR__ . '/_filtros.php'; ?>
    <div class="m-portlet">
        <div class="m-portlet__body pc-portlet-pad">
            <div class="d-flex align-items-center mb-3">
                <h4 class="pc-subtitulo m-0"><?= count($lista) ?> evento(s)</h4>
                <a href="<?= url('eventos/exportar', $params) ?>" class="ml-auto btn btn-outline-pc m-btn m-btn--pill btn-sm"><i class="la la-file-excel-o"></i> Exportar a Excel</a>
                <a href="<?= url('eventos/nuevo', $direcciones ? ['dir' => $dir] : []) ?>" class="btn btn-pc m-btn m-btn--pill btn-sm ml-2"><i class="la la-plus"></i> Registrar evento</a>
            </div>
            <?php require __DIR__ . '/_tabla.php'; ?>
        </div>
    </div>
</div>
