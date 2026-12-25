<?php
/**
 * Layout del PANEL INTERNO — parte superior (Metronic 5 · demo5, igual que el portal)
 * Variables: $activo (opción del menú), $titulo
 */
$u = usuario_actual();
$activo = $activo ?? '';

// Menú del panel según la dirección del usuario (app/config/modulos.php): ruta => [texto, icono]
$menuPanel = menu_panel($u);
// El administrador ve los menús de todas las direcciones: se agrupan por dirección para que quepan en una línea
$menuGrupos = ($u && $u['rol'] === 'admin') ? menu_admin_grupos() : $menuPanel;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title><?= e(($titulo ?? 'Panel') . ' · ' . APP_NAME) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link rel="icon" href="<?= asset('img/favicon.png') ?>">
    <link href="https://fonts.googleapis.com/css?family=Poppins:300,400,500,600,700|Roboto:300,400,500,600,700&display=swap" rel="stylesheet">
    <link href="<?= asset('vendors/perfect-scrollbar/perfect-scrollbar.css') ?>" rel="stylesheet">
    <link href="<?= asset('vendors/line-awesome/css/line-awesome.css') ?>" rel="stylesheet">
    <link href="<?= asset('vendors/flaticon/css/flaticon.css') ?>" rel="stylesheet">
    <link href="<?= asset('vendors/metronic/css/styles.css') ?>" rel="stylesheet">
    <link href="<?= asset('vendors/fontawesome5/css/all.min.css') ?>" rel="stylesheet">
    <link href="<?= asset('metronic/style.bundle.css') ?>" rel="stylesheet">
    <link href="<?= asset('css/pciviltap.css') ?>" rel="stylesheet">
    <?php foreach ($estilos ?? [] as $css): /* estilos propios de la vista, p. ej. el editor de texto */ ?>
    <link href="<?= asset($css) ?>" rel="stylesheet">
    <?php endforeach; ?>
</head>

<body class="m-page--wide m-header--fixed m-header--fixed-mobile m-footer--push m-aside--offcanvas-default pc-portal pc-panel">
<div class="m-grid m-grid--hor m-grid--root m-page">

    <header id="m_header" class="m-grid__item m-header" m-minimize="minimize" m-minimize-offset="200" m-minimize-mobile-offset="200">
        <!-- Logos + usuario -->
        <div class="m-header__top">
            <div class="m-container m-container--responsive m-container--xxl m-container--full-height m-page__container">
                <div class="m-stack m-stack--ver m-stack--desktop">
                    <div class="m-stack__item m-brand">
                        <div class="m-stack m-stack--ver m-stack--general m-stack--inline">
                            <div class="m-stack__item m-stack__item--middle m-brand__logo">
                                <a href="<?= url(inicio_panel($u)) ?>" class="m-brand__logo-wrapper pc-logos">
                                    <img src="<?= asset('img/logos/pc-tapachula.png') ?>" alt="Protección Civil Tapachula">
                                    <span class="pc-logo-sep"></span>
                                    <span class="pc-panel-marca">Panel interno<small><?= e(APP_NAME) ?><?= $u['direccion'] ? ' · ' . e($u['direccion']) : '' ?></small></span>
                                </a>
                            </div>
                            <div class="m-stack__item m-stack__item--middle m-brand__tools">
                                <a id="m_aside_header_menu_mobile_toggle" href="javascript:;" class="m-brand__icon m-brand__toggler m--visible-tablet-and-mobile-inline-block"><span></span></a>
                            </div>
                        </div>
                    </div>
                    <div class="m-stack__item m-stack__item--fluid m-stack__item--middle m--align-right pc-header-acciones">
                        <a href="<?= url('cuenta') ?>" class="pc-usuario pc-usuario__cuenta" title="Mi cuenta: cambiar contraseña">
                            <span class="pc-usuario__avatar"><?= e(mb_strtoupper(mb_substr($u['nombre'], 0, 1))) ?></span>
                            <span class="pc-usuario__datos">
                                <strong><?= e($u['nombre']) ?></strong>
                                <small><?= e($u['rol_nombre']) ?><?= $u['direccion'] ? ' · ' . e($u['direccion']) : '' ?> · <span class="pc-color">Mi cuenta</span></small>
                            </span>
                        </a>
                        <a href="<?= url('salir') ?>" class="btn btn-outline-pc m-btn m-btn--pill btn-sm"><i class="la la-sign-out"></i> Salir</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Menú del panel -->
        <div class="m-header__bottom">
            <div class="m-container m-container--responsive m-container--xxl m-container--full-height m-page__container">
                <div class="m-stack m-stack--ver m-stack--desktop">
                    <div class="m-stack__item m-stack__item--middle m-stack__item--fluid">
                        <button class="m-aside-header-menu-mobile-close m-aside-header-menu-mobile-close--skin-light" id="m_aside_header_menu_mobile_close_btn"><i class="la la-close"></i></button>
                        <div id="m_header_menu" class="m-header-menu m-aside-header-menu-mobile m-aside-header-menu-mobile--offcanvas m-header-menu--skin-dark m-header-menu--submenu-skin-light m-aside-header-menu-mobile--skin-light m-aside-header-menu-mobile--submenu-skin-light">
                            <ul class="m-menu__nav m-menu__nav--submenu-arrow">
                                <?php foreach ($menuGrupos as $menuRuta => $menuOp): /* nombres propios: no pisar $ruta/$texto de la vista */ ?>
                                    <?php if (isset($menuOp['items'])): $menuActivo = isset($menuOp['items'][$activo]); ?>
                                        <li class="m-menu__item m-menu__item--submenu m-menu__item--rel <?= $menuActivo ? 'm-menu__item--active' : '' ?>" m-menu-submenu-toggle="click" aria-haspopup="true">
                                            <a href="javascript:;" class="m-menu__link m-menu__toggle">
                                                <span class="m-menu__item-here"></span>
                                                <span class="m-menu__link-text"><?= e($menuOp['texto']) ?></span>
                                                <i class="m-menu__hor-arrow la la-angle-down"></i>
                                                <i class="m-menu__ver-arrow la la-angle-right"></i>
                                            </a>
                                            <div class="m-menu__submenu m-menu__submenu--classic m-menu__submenu--left">
                                                <span class="m-menu__arrow m-menu__arrow--adjust"></span>
                                                <ul class="m-menu__subnav">
                                                    <?php foreach ($menuOp['items'] as $subRuta => [$subTexto, $subIcono]): ?>
                                                        <li class="m-menu__item <?= $activo === $subRuta ? 'm-menu__item--active' : '' ?>" aria-haspopup="true">
                                                            <a href="<?= url($subRuta) ?>" class="m-menu__link">
                                                                <i class="m-menu__link-icon <?= e($subIcono) ?>"></i>
                                                                <span class="m-menu__link-text"><?= e($subTexto) ?></span>
                                                            </a>
                                                        </li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            </div>
                                        </li>
                                    <?php else: [$menuTexto, $menuIcono] = $menuOp; ?>
                                        <li class="m-menu__item <?= $activo === $menuRuta ? 'm-menu__item--active' : '' ?>" aria-haspopup="true">
                                            <a href="<?= url($menuRuta) ?>" class="m-menu__link">
                                                <span class="m-menu__item-here"></span>
                                                <span class="m-menu__link-text"><?= e($menuTexto) ?></span>
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                                <?php if (in_array(usuario_actual()['rol'], ['director', 'admin'], true)): ?>
                                <li class="m-menu__item" aria-haspopup="true">
                                    <a href="<?= url('inicio') ?>" class="m-menu__link" target="_blank">
                                        <span class="m-menu__item-here"></span>
                                        <span class="m-menu__link-text">Ver portal <i class="la la-external-link"></i></span>
                                    </a>
                                </li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <div class="m-grid__item m-grid__item--fluid m-grid m-grid--ver-desktop m-grid--desktop m-body pc-body">
        <div class="m-grid__item m-grid__item--fluid m-wrapper">
            <section class="pc-titulo-pagina pc-titulo-pagina--panel">
                <div class="m-container m-container--responsive m-container--xxl m-page__container">
                    <h1><?= e($titulo ?? 'Panel') ?></h1>
                    <?php if ($flash = obtener_flash()): ?>
                        <div class="alert alert-<?= e($flash['tipo']) ?> pc-flash"><?= e($flash['mensaje']) ?></div>
                    <?php endif; ?>
                </div>
            </section>
