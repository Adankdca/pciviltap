<?php require __DIR__ . '/_encabezado.php'; ?>

<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">

    <div class="m-portlet">
        <div class="m-portlet__body pc-portlet-pad">
            <span class="pc-seccion__pre">Quiénes somos</span>
            <h2 class="pc-seccion__titulo"><?= e(DEPENDENCIA) ?></h2>
            <p class="pc-seccion__texto mb-0"><?= e($conocenos['resumen']) ?></p>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-6">
            <div class="m-portlet m-portlet--full-height">
                <div class="m-portlet__body pc-portlet-pad">
                    <div class="pc-mv__item">
                        <div class="pc-mv__icono"><i class="flaticon-placeholder-2"></i></div>
                        <div><h4>Misión</h4><p class="mb-0"><?= e($conocenos['mision']) ?></p></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="m-portlet m-portlet--full-height">
                <div class="m-portlet__body pc-portlet-pad">
                    <div class="pc-mv__item">
                        <div class="pc-mv__icono pc-mv__icono--oro"><i class="flaticon-eye"></i></div>
                        <div><h4>Visión</h4><p class="mb-0"><?= e($conocenos['vision']) ?></p></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="m-portlet">
        <div class="m-portlet__head">
            <div class="m-portlet__head-caption">
                <div class="m-portlet__head-title"><h3 class="m-portlet__head-text">Nuestras direcciones</h3></div>
            </div>
        </div>
        <div class="m-portlet__body">
            <div class="row">
                <?php foreach ($areas as $a): ?>
                    <div class="col-sm-6 col-lg mb-4 text-center">
                        <div class="pc-area pc-area--grande"><img src="<?= asset('img/logos/' . $a['logo']) ?>" alt="<?= e($a['siglas']) ?>"></div>
                        <p class="pc-area__nombre"><?= e($a['nombre']) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

</div>
