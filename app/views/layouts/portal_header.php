<?php
/**
 * Layout del PORTAL PÚBLICO — parte superior
 * Basado en Metronic 5 · demo5 (encabezado blanco + barra de menú)
 * Variables: $activo (ruta activa del menú), $titulo (opcional)
 */
$activo  = $activo ?? '';
$menu    = portal('menu');
$spcm    = portal('spcm');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title><?= e(isset($titulo) ? "$titulo · " . APP_NAME : APP_TITULO . ' · ' . DEPENDENCIA) ?></title>
    <meta name="description" content="<?= e(APP_TITULO . ' — ' . DEPENDENCIA) ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link rel="icon" href="<?= asset('img/favicon.png') ?>">

    <!-- Tipografía (la misma de Metronic) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css?family=Poppins:300,400,500,600,700|Roboto:300,400,500,600,700&display=swap" rel="stylesheet">

    <!-- Vendors -->
    <link href="<?= asset('vendors/perfect-scrollbar/perfect-scrollbar.css') ?>" rel="stylesheet">
    <link href="<?= asset('vendors/owl-carousel/owl.carousel.css') ?>" rel="stylesheet">
    <link href="<?= asset('vendors/owl-carousel/owl.theme.default.css') ?>" rel="stylesheet">
    <link href="<?= asset('vendors/animate/animate.css') ?>" rel="stylesheet">
    <link href="<?= asset('vendors/line-awesome/css/line-awesome.css') ?>" rel="stylesheet">
    <link href="<?= asset('vendors/flaticon/css/flaticon.css') ?>" rel="stylesheet">
    <link href="<?= asset('vendors/metronic/css/styles.css') ?>" rel="stylesheet">
    <link href="<?= asset('vendors/fontawesome5/css/all.min.css') ?>" rel="stylesheet">

    <!-- Metronic (demo5) + estilos propios del sistema -->
    <link href="<?= asset('metronic/style.bundle.css') ?>" rel="stylesheet">
    <link href="<?= asset('css/pciviltap.css') ?>" rel="stylesheet">
    <?php foreach ($estilos ?? [] as $css): /* estilos propios de cada vista, p. ej. ['vendors/glightbox/glightbox.min.css'] */ ?>
    <link href="<?= asset($css) ?>" rel="stylesheet">
    <?php endforeach; ?>
</head>

<body class="m-page--wide m-header--fixed m-header--fixed-mobile m-footer--push m-aside--offcanvas-default pc-portal">
<div class="m-grid m-grid--hor m-grid--root m-page">

    <!-- ================= ENCABEZADO ================= -->
    <header id="m_header" class="m-grid__item m-header" m-minimize="minimize" m-minimize-offset="200" m-minimize-mobile-offset="200">

        <!-- Parte superior: logos -->
        <div class="m-header__top">
            <div class="m-container m-container--responsive m-container--xxl m-container--full-height m-page__container">
                <div class="m-stack m-stack--ver m-stack--desktop">

                    <div class="m-stack__item m-brand">
                        <div class="m-stack m-stack--ver m-stack--general m-stack--inline">
                            <div class="m-stack__item m-stack__item--middle m-brand__logo">
                                <a href="<?= url('inicio') ?>" class="m-brand__logo-wrapper pc-logos">
                                    <img src="<?= asset('img/logos/tapachula-2024-2027.png') ?>" alt="Tapachula Gobierno Municipal 2024-2027" class="pc-logo-municipio">
                                    <span class="pc-logo-sep"></span>
                                    <img src="<?= asset('img/logos/pc-tapachula.png') ?>" alt="Secretaría de Protección Civil Tapachula" class="pc-logo-pc">
                                </a>
                            </div>
                            <div class="m-stack__item m-stack__item--middle m-brand__tools">
                                <!-- Botón de menú en celular -->
                                <a id="m_aside_header_menu_mobile_toggle" href="javascript:;" class="m-brand__icon m-brand__toggler m--visible-tablet-and-mobile-inline-block">
                                    <span></span>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Lado derecho: emergencia + acceso -->
                    <div class="m-stack__item m-stack__item--fluid m-stack__item--middle m--align-right pc-header-acciones">
                        <a href="tel:911" class="pc-emergencia">
                            <i class="la la-phone"></i>
                            <span><small>Emergencias</small><strong>911</strong></span>
                        </a>
                        <?php /* Botón "Acceso al sistema" oculto por ahora (la ruta ?r=acceso sigue funcionando)
                        <a href="<?= url('acceso') ?>" class="btn btn-pc m-btn m-btn--pill m-btn--icon">
                            <span><i class="la la-user"></i><span>Acceso al sistema</span></span>
                        </a>
                        */ ?>
                    </div>

                </div>
            </div>
        </div>

        <!-- Parte inferior: menú horizontal -->
        <div class="m-header__bottom">
            <div class="m-container m-container--responsive m-container--xxl m-container--full-height m-page__container">
                <div class="m-stack m-stack--ver m-stack--desktop">
                    <div class="m-stack__item m-stack__item--middle m-stack__item--fluid">
                        <button class="m-aside-header-menu-mobile-close m-aside-header-menu-mobile-close--skin-light" id="m_aside_header_menu_mobile_close_btn"><i class="la la-close"></i></button>
                        <div id="m_header_menu" class="m-header-menu m-aside-header-menu-mobile m-aside-header-menu-mobile--offcanvas m-header-menu--skin-dark m-header-menu--submenu-skin-light m-aside-header-menu-mobile--skin-light m-aside-header-menu-mobile--submenu-skin-light">
                            <ul class="m-menu__nav m-menu__nav--submenu-arrow">

                                <?php foreach ($menu as $op):
                                    $ruta  = $op['ruta'] ?? $op['clave'] ?? $op['items'];
                                    $clase = ($activo === $ruta) ? 'm-menu__item--active' : ''; ?>

                                    <?php if (empty($op['items'])): ?>
                                        <!-- Opción simple -->
                                        <li class="m-menu__item <?= $clase ?>" aria-haspopup="true">
                                            <a href="<?= url($op['ruta']) ?>" class="m-menu__link">
                                                <span class="m-menu__item-here"></span>
                                                <span class="m-menu__link-text"><?= e($op['texto']) ?></span>
                                            </a>
                                        </li>
                                    <?php else: ?>
                                        <!-- Opción con submenú -->
                                        <li class="m-menu__item m-menu__item--submenu m-menu__item--rel <?= $clase ?>" m-menu-submenu-toggle="click" aria-haspopup="true">
                                            <a href="javascript:;" class="m-menu__link m-menu__toggle">
                                                <span class="m-menu__item-here"></span>
                                                <span class="m-menu__link-text"><?= e($op['texto']) ?></span>
                                                <i class="m-menu__hor-arrow la la-angle-down"></i>
                                                <i class="m-menu__ver-arrow la la-angle-right"></i>
                                            </a>
                                            <div class="m-menu__submenu m-menu__submenu--classic m-menu__submenu--left">
                                                <span class="m-menu__arrow m-menu__arrow--adjust"></span>
                                                <ul class="m-menu__subnav">
                                                    <?php if (is_array($op['items'])): ?>
                                                        <?php /* opciones fijas definidas en el propio menú */ ?>
                                                        <?php foreach ($op['items'] as $sub): ?>
                                                            <li class="m-menu__item" aria-haspopup="true">
                                                                <a href="<?= url($sub['ruta']) ?>" class="m-menu__link">
                                                                    <i class="m-menu__link-icon <?= e($sub['icono']) ?>"></i>
                                                                    <span class="m-menu__link-text"><?= e($sub['texto']) ?></span>
                                                                </a>
                                                            </li>
                                                        <?php endforeach; ?>
                                                    <?php else: ?>
                                                        <?php /* opciones tomadas de portal.php (p. ej. 'spcm') */ ?>
                                                        <?php foreach (portal($op['items']) as $slug => $sub): ?>
                                                            <li class="m-menu__item" aria-haspopup="true">
                                                                <a href="<?= url($op['items'], ['s' => $slug]) ?>" class="m-menu__link">
                                                                    <i class="m-menu__link-icon <?= e($sub['icono']) ?>"></i>
                                                                    <span class="m-menu__link-text"><?= e($sub['titulo']) ?></span>
                                                                </a>
                                                            </li>
                                                        <?php endforeach; ?>
                                                    <?php endif; ?>
                                                </ul>
                                            </div>
                                        </li>
                                    <?php endif; ?>
                                <?php endforeach; ?>

                                <!-- Solo en celular/tableta (en escritorio está el botón del encabezado) -->
                                <?php /* Oculto por ahora, igual que el botón del encabezado
                                <li class="m-menu__item m--visible-tablet-and-mobile" aria-haspopup="true">
                                    <a href="<?= url('acceso') ?>" class="m-menu__link">
                                        <span class="m-menu__link-text"><i class="la la-user"></i> Acceso al sistema</span>
                                    </a>
                                </li>
                                */ ?>

                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>
    <!-- ================= FIN ENCABEZADO ================= -->

    <!-- ================= CUERPO ================= -->
    <div class="m-grid__item m-grid__item--fluid m-grid m-grid--ver-desktop m-grid--desktop m-body pc-body">
        <div class="m-grid__item m-grid__item--fluid m-wrapper">
