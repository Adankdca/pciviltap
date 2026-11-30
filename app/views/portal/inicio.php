<?php
/**
 * PÁGINA DE INICIO del portal público
 * Variables: $conocenos, $spcm, $normatividad, $areas
 */
$destacados = ['tramites', 'refugios', 'estaciones'];   // accesos del banner (los mapas tienen su propio banner)
$atlasN = array_sum(array_map(fn($c) => count($c['mapas']), require __DIR__ . '/../../config/atlas.php'));
?>

<!-- ============ BANNER PRINCIPAL (carrusel) ============ -->
<section class="pc-hero">
    <div class="owl-carousel owl-theme" id="pc_hero_carousel">

        <div class="pc-hero__slide pc-hero__slide--1">
            <div class="m-container m-container--responsive m-container--xxl m-page__container">
                <div class="pc-hero__contenido">
                    <span class="pc-hero__etiqueta"><?= e(APP_NAME) ?></span>
                    <h1 class="pc-hero__titulo"><?= e(APP_TITULO) ?></h1>
                    <p class="pc-hero__texto">Prevención, mitigación, auxilio, restablecimiento y recuperación ante riesgos, emergencias y desastres en Tapachula.</p>
                    <a href="<?= url('spcm', ['s' => 'tramites']) ?>" class="btn btn-light m-btn m-btn--pill m-btn--air pc-hero__btn">Trámites y servicios</a>
                    <a href="<?= url('conocenos') ?>" class="btn btn-outline-light m-btn m-btn--pill">Conócenos</a>
                </div>
            </div>
        </div>

        <div class="pc-hero__slide pc-hero__slide--2">
            <div class="m-container m-container--responsive m-container--xxl m-page__container">
                <div class="pc-hero__contenido">
                    <span class="pc-hero__etiqueta">Alerta temprana</span>
                    <h2 class="pc-hero__titulo">Red de Estaciones Hidrometeorológicas</h2>
                    <p class="pc-hero__texto">Información de las estaciones PCIVILTAP para la prevención y las alertas tempranas en el municipio.</p>
                    <a href="<?= url('spcm', ['s' => 'estaciones']) ?>" class="btn btn-light m-btn m-btn--pill m-btn--air pc-hero__btn">Consultar estaciones</a>
                </div>
            </div>
        </div>

        <div class="pc-hero__slide pc-hero__slide--3">
            <div class="m-container m-container--responsive m-container--xxl m-page__container">
                <div class="pc-hero__contenido">
                    <span class="pc-hero__etiqueta">Participación ciudadana</span>
                    <h2 class="pc-hero__titulo">Comités Humanistas de Protección Civil</h2>
                    <p class="pc-hero__texto">Promovemos la cultura de la protección civil con la participación de la ciudadanía.</p>
                    <a href="<?= url('spcm', ['s' => 'comites']) ?>" class="btn btn-light m-btn m-btn--pill m-btn--air pc-hero__btn">Conoce los comités</a>
                </div>
            </div>
        </div>

    </div>
</section>

<div class="m-container m-container--responsive m-container--xxl m-page__container">

    <!-- ============ ACCESOS RÁPIDOS (sobre el banner) ============ -->
    <section class="pc-accesos">
        <div class="row">
            <?php foreach ($destacados as $slug): $s = $spcm[$slug]; ?>
                <div class="col-md-4">
                    <a href="<?= url('spcm', ['s' => $slug]) ?>" class="pc-acceso">
                        <span class="pc-acceso__icono"><i class="<?= e($s['icono']) ?>"></i></span>
                        <span class="pc-acceso__texto">
                            <strong><?= e($s['titulo']) ?></strong>
                            <small><?= e($s['descripcion']) ?></small>
                        </span>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- ============ BANNER: MAPAS DEL ATLAS ============ -->
    <section class="pc-banner-atlas">
        <a href="<?= url('atlas') ?>" class="pc-banner-atlas__enlace">
            <div class="pc-banner-atlas__texto">
                <span class="pc-banner-atlas__pre"><i class="flaticon-map-location"></i> Atlas de Peligros y Riesgos 2025</span>
                <h2 class="pc-banner-atlas__titulo">Mapas del Atlas de Peligros y Riesgos de Tapachula</h2>
                <p class="pc-banner-atlas__desc">Consulta en línea y descarga en PDF <?= $atlasN ?> mapas del municipio: cartografía base,
                    peligros y amenazas, vulnerabilidad y riesgo.</p>
                <span class="pc-banner-atlas__chips">
                    <span>Cartografía base</span><span>Peligros y amenazas</span><span>Vulnerabilidad</span><span>Riesgo</span>
                </span>
                <span class="btn btn-light m-btn m-btn--pill pc-banner-atlas__btn">Consultar los mapas <i class="la la-arrow-right"></i></span>
            </div>
            <div class="pc-banner-atlas__mapas" aria-hidden="true">
                <img src="<?= BASE_URL ?>atlas/peligros/miniaturas/16-susceptibilidad-por-deslizamientos.jpg" alt="" class="pc-banner-atlas__m1" loading="lazy">
                <img src="<?= BASE_URL ?>atlas/peligros/miniaturas/10-amenaza-por-caida-de-cenizas.jpg" alt="" class="pc-banner-atlas__m2" loading="lazy">
                <img src="<?= BASE_URL ?>atlas/peligros/miniaturas/36-susceptibilidad-a-incendios.jpg" alt="" class="pc-banner-atlas__m3" loading="lazy">
            </div>
        </a>
    </section>

    <!-- ============ CONÓCENOS ============ -->
    <section class="pc-seccion">
        <div class="row align-items-center">
            <div class="col-lg-6 mb-4">
                <span class="pc-seccion__pre">Conócenos</span>
                <h2 class="pc-seccion__titulo"><?= e(DEPENDENCIA) ?></h2>
                <p class="pc-seccion__texto"><?= e($conocenos['resumen']) ?></p>
                <a href="<?= url('conocenos') ?>" class="btn btn-pc m-btn m-btn--pill">Más información</a>
            </div>
            <div class="col-lg-6">
                <div class="pc-mv">
                    <div class="pc-mv__item">
                        <div class="pc-mv__icono"><i class="flaticon-placeholder-2"></i></div>
                        <div>
                            <h4>Misión</h4>
                            <p><?= e($conocenos['mision']) ?></p>
                        </div>
                    </div>
                    <div class="pc-mv__item">
                        <div class="pc-mv__icono pc-mv__icono--oro"><i class="flaticon-eye"></i></div>
                        <div>
                            <h4>Visión</h4>
                            <p><?= e($conocenos['vision']) ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ============ SERVICIOS SPCM ============ -->
    <section class="pc-seccion">
        <div class="text-center mb-5">
            <span class="pc-seccion__pre">SPCM</span>
            <h2 class="pc-seccion__titulo">Servicios a la ciudadanía</h2>
        </div>
        <div class="row">
            <?php foreach ($spcm as $slug => $s):
                if (in_array($slug, ['tramites', 'mapas'], true)) continue;   // ya están arriba: accesos rápidos y banner del Atlas ?>
                <div class="col-sm-6 col-lg-4 mb-4">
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
    </section>

</div>

<!-- ============ FRANJA DE EMERGENCIA ============ -->
<section class="pc-franja">
    <div class="m-container m-container--responsive m-container--xxl m-page__container">
        <div class="pc-franja__contenido">
            <div>
                <h3>¿Estás ante una emergencia?</h3>
                <p>Llama de inmediato al número de emergencias. Atención las 24 horas.</p>
            </div>
            <a href="tel:911" class="pc-franja__numero"><i class="la la-phone"></i> 911</a>
        </div>
    </div>
</section>

<div class="m-container m-container--responsive m-container--xxl m-page__container">

    <!-- ============ NUESTRAS ÁREAS ============ -->
    <section class="pc-seccion">
        <div class="text-center mb-5">
            <span class="pc-seccion__pre">Estructura</span>
            <h2 class="pc-seccion__titulo">Nuestras direcciones</h2>
        </div>
        <div class="pc-areas">
            <?php foreach ($areas as $a): ?>
                <div class="pc-area" title="<?= e($a['nombre']) ?>">
                    <img src="<?= asset('img/logos/' . $a['logo']) ?>" alt="<?= e($a['nombre']) ?>">
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- ============ NORMATIVIDAD ============ -->
    <section class="pc-seccion pc-seccion--ultima">
        <div class="row">
            <div class="col-lg-4 mb-4">
                <span class="pc-seccion__pre">Marco legal</span>
                <h2 class="pc-seccion__titulo">Normatividad</h2>
                <p class="pc-seccion__texto">Consulta y descarga las leyes, reglamentos y el Atlas de Riesgos que rigen la protección civil en el municipio.</p>
                <a href="<?= url('normatividad') ?>" class="btn btn-pc m-btn m-btn--pill">Ver toda la normatividad</a>
            </div>
            <div class="col-lg-8">
                <div class="pc-docs">
                    <?php foreach ($normatividad as $doc): ?>
                        <?php require __DIR__ . '/_documento.php'; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>

</div>
