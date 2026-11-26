<?php
/**
 * Fragmento: franja de título de las páginas internas, con ruta de navegación.
 * Usa $titulo y, opcionalmente, $miga = ['Texto padre', 'url padre']
 */
?>
<section class="pc-titulo-pagina">
    <div class="m-container m-container--responsive m-container--xxl m-page__container">
        <h1><?= e($titulo) ?></h1>
        <ul class="m-subheader__breadcrumbs m-nav m-nav--inline">
            <li class="m-nav__item m-nav__item--home">
                <a href="<?= url('inicio') ?>" class="m-nav__link m-nav__link--icon"><i class="m-nav__link-icon la la-home"></i></a>
            </li>
            <?php if (!empty($miga)): ?>
                <li class="m-nav__separator">/</li>
                <li class="m-nav__item"><a href="<?= $miga[1] ?>" class="m-nav__link"><span class="m-nav__link-text"><?= e($miga[0]) ?></span></a></li>
            <?php endif; ?>
            <li class="m-nav__separator">/</li>
            <li class="m-nav__item"><span class="m-nav__link-text"><?= e($titulo) ?></span></li>
        </ul>
        <?php if ($flash = obtener_flash()): /* mensaje de una sola vez, p. ej. "Expediente enviado" */ ?>
            <div class="alert alert-<?= e($flash['tipo']) ?> pc-flash"><?= e($flash['mensaje']) ?></div>
        <?php endif; ?>
    </div>
</section>
