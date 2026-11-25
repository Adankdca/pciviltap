<?php
/**
 * Página genérica (SPCM, Prensa, Datos personales).
 * Por ahora muestra la descripción; el contenido real se agregará en cada fase.
 */
require __DIR__ . '/_encabezado.php';
?>

<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <div class="m-portlet">
        <div class="m-portlet__body pc-portlet-pad">
            <div class="pc-pagina">
                <span class="pc-servicio__icono pc-servicio__icono--grande"><i class="<?= e($pagina['icono']) ?>"></i></span>
                <div>
                    <h2 class="pc-seccion__titulo"><?= e($pagina['titulo']) ?></h2>
                    <p class="pc-seccion__texto"><?= e($pagina['descripcion']) ?></p>
                </div>
            </div>
            <div class="m-alert m-alert--icon m-alert--outline alert alert-metal mt-4 mb-0" role="alert">
                <div class="m-alert__icon"><i class="la la-info-circle"></i></div>
                <div class="m-alert__text">Contenido en preparación. Esta sección se habilitará en una siguiente fase del sistema.</div>
            </div>
        </div>
    </div>
</div>
