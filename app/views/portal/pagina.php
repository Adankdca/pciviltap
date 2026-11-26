<?php
/**
 * Página genérica (SPCM, Prensa, Datos personales).
 * Usa $pagina = ['titulo', 'icono', 'descripcion', 'contenido'?, 'requisitos'?]
 * Si todavía no hay 'contenido', muestra el aviso de "en preparación".
 */
require __DIR__ . '/_encabezado.php';
$contenido  = $pagina['contenido']  ?? '';
$requisitos = $pagina['requisitos'] ?? [];
?>

<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <div class="m-portlet">
        <div class="m-portlet__body pc-portlet-pad">
            <div class="pc-pagina">
                <span class="pc-servicio__icono pc-servicio__icono--grande"><i class="<?= e($pagina['icono']) ?>"></i></span>
                <div>
                    <h2 class="pc-seccion__titulo"><?= e($pagina['titulo']) ?></h2>
                    <p class="pc-seccion__texto"><?= e($contenido !== '' ? $contenido : $pagina['descripcion']) ?></p>
                </div>
            </div>

            <?php if ($requisitos): ?>
                <h4 class="pc-subtitulo">Requisitos y consideraciones</h4>
                <ul class="pc-requisitos">
                    <?php foreach ($requisitos as $nombre => $detalle): ?>
                        <li>
                            <i class="la la-check-circle"></i>
                            <span>
                                <?php if (is_string($nombre)): ?><strong><?= e($nombre) ?>:</strong> <?php endif; ?>
                                <?= e($detalle) ?>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <?php if ($contenido === ''): ?>
                <div class="m-alert m-alert--icon m-alert--outline alert alert-metal mt-4 mb-0" role="alert">
                    <div class="m-alert__icon"><i class="la la-info-circle"></i></div>
                    <div class="m-alert__text">Contenido en preparación. Esta sección se habilitará en una siguiente fase del sistema.</div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
