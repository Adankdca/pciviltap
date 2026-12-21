<?php
/**
 * Consulta de trámite con folio + clave de acceso.
 * Variables: $folio, $error
 */
require __DIR__ . '/../portal/_encabezado.php';
?>

<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="m-portlet">
                <div class="m-portlet__body pc-portlet-pad">
                    <div class="text-center mb-4">
                        <span class="pc-servicio__icono pc-servicio__icono--grande"><i class="flaticon-search"></i></span>
                        <h3 class="pc-seccion__titulo mt-3 mb-1">Consulta tu trámite o servicio</h3>
                        <p class="text-muted mb-0">Escribe el folio y la clave de acceso de tu acuse de registro.</p>
                    </div>

                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?= e($error) ?></div>
                    <?php endif; ?>

                    <form method="post" action="<?= url('tramite/consulta') ?>" autocomplete="off">
                        <?= csrf_campo() ?>
                        <div class="form-group">
                            <label for="folio">Folio</label>
                            <input name="folio" id="folio" class="form-control m-input text-uppercase" required
                                   placeholder="DIAR-CAR-2026-00001" value="<?= e($folio) ?>">
                        </div>
                        <div class="form-group">
                            <label for="clave">Clave de acceso</label>
                            <input name="clave" id="clave" class="form-control m-input text-uppercase" required maxlength="8">
                        </div>
                        <button class="btn btn-pc m-btn m-btn--pill btn-block">
                            <i class="la la-search"></i> Consultar</button>
                    </form>

                    <p class="text-center mt-4 mb-0">
                        ¿Aún no tienes folio? <a href="<?= url('tramite/nuevo') ?>">Inicia tu trámite</a>
                        , <a href="<?= url('servicios') ?>">solicita un servicio de emergencias</a>
                        o <a href="<?= url('reduccion') ?>">una capacitación o un comité</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
