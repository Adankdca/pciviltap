<?php require __DIR__ . '/_encabezado.php'; ?>

<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <div class="row">
        <?php foreach ($spcm as $slug => $s): ?>
            <div class="col-sm-6 col-lg-3 mb-4">
                <a href="<?= url('spcm', ['s' => $slug]) ?>" class="m-portlet m-portlet--full-height pc-servicio">
                    <div class="m-portlet__body">
                        <span class="pc-servicio__icono"><i class="<?= e($s['icono']) ?>"></i></span>
                        <h5 class="pc-servicio__titulo"><?= e($s['titulo']) ?></h5>
                        <p class="pc-servicio__texto"><?= e($s['descripcion']) ?></p>
                        <span class="pc-servicio__ver">Ver más <i class="la la-angle-right"></i></span>
                    </div>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
</div>
