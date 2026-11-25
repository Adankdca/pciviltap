<?php require __DIR__ . '/_encabezado.php'; ?>

<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <div class="m-portlet">
        <div class="m-portlet__body pc-portlet-pad">
            <p class="pc-seccion__texto">Documentos que integran el marco jurídico de la protección civil en el municipio de Tapachula.</p>
            <div class="pc-docs">
                <?php foreach ($normatividad as $doc): ?>
                    <?php require __DIR__ . '/_documento.php'; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
