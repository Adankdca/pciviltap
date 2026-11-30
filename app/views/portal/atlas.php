<?php
/**
 * MAPAS DEL ATLAS DE PELIGROS Y RIESGOS
 * Variables: $categorias (app/config/atlas.php), $titulo, $miga
 *
 * Cada mapa tiene 3 archivos en public/atlas/<categoría>/:
 *   miniaturas/<archivo>.jpg  → la tarjeta (≈25 KB, se carga al hacer scroll: loading="lazy")
 *   <archivo>.jpg             → el visor con zoom (3000 px, ≈700 KB)
 *   <archivo>.pdf             → la descarga (tamaño de impresión, ≈1.3 MB)
 */
$base  = BASE_URL . 'atlas/';
$total = array_sum(array_map(fn($c) => count($c['mapas']), $categorias));
$mb    = fn(int $kb) => number_format($kb / 1024, 1) . ' MB';
require __DIR__ . '/_encabezado.php';
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">

    <!-- Presentación -->
    <div class="m-portlet pc-atlas-intro">
        <div class="m-portlet__body pc-portlet-pad">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <span class="pc-seccion__pre">Atlas de Peligros y Riesgos 2025</span>
                    <h2 class="pc-atlas-intro__titulo">Consulta los mapas del municipio de Tapachula</h2>
                    <p class="mb-3">El Atlas identifica los fenómenos que pueden afectar al municipio, la población y la infraestructura expuesta
                        y el riesgo resultante. Haz clic en cualquier mapa para verlo en pantalla completa y ampliarlo, o descárgalo en PDF.</p>
                    <div class="pc-atlas-cifras">
                        <span><strong><?= $total ?></strong> mapas</span>
                        <?php foreach ($categorias as $c): ?>
                            <span><strong><?= count($c['mapas']) ?></strong> <?= e(mb_strtolower($c['nombre'])) ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="col-lg-4 text-lg-right mt-4 mt-lg-0">
                    <a href="<?= BASE_URL ?>docs/atlas-riesgos-tapachula.pdf" target="_blank" rel="noopener" class="btn btn-pc m-btn m-btn--pill">
                        <i class="la la-book"></i> Documento completo del Atlas (PDF)</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Buscador -->
    <div class="pc-atlas-buscar">
        <i class="la la-search"></i>
        <input type="search" id="pc_atlas_buscar" class="form-control m-input" placeholder="Buscar un mapa: inundación, sísmico, población…" autocomplete="off">
    </div>
    <p class="pc-atlas-sin text-center text-muted py-4" id="pc_atlas_sin" hidden>No se encontraron mapas con ese nombre.</p>

    <!-- Categorías en acordeón -->
    <div class="pc-atlas" id="pc_atlas">
        <?php $i = 0; foreach ($categorias as $slug => $c): $abierta = $i++ === 0; ?>
            <div class="pc-atlas-cat" data-categoria="<?= e($slug) ?>">
                <button type="button" class="pc-atlas-cat__head <?= $abierta ? '' : 'collapsed' ?>" data-toggle="collapse"
                        data-target="#atlas_<?= e($slug) ?>" aria-expanded="<?= $abierta ? 'true' : 'false' ?>">
                    <span class="pc-atlas-cat__icono"><i class="<?= e($c['icono']) ?>"></i></span>
                    <span class="pc-atlas-cat__txt">
                        <strong><?= e($c['nombre']) ?></strong>
                        <small><?= e($c['descripcion']) ?></small>
                    </span>
                    <span class="pc-atlas-cat__num"><span class="pc-atlas-cat__cuenta"><?= count($c['mapas']) ?></span> mapas</span>
                    <i class="la la-angle-down pc-atlas-cat__flecha"></i>
                </button>

                <div id="atlas_<?= e($slug) ?>" class="collapse <?= $abierta ? 'show' : '' ?>">
                    <div class="pc-atlas-cat__body">
                        <?php $grupo = null; foreach ($c['mapas'] as $m):
                            $ruta = $base . $slug . '/' . $m['archivo'];
                            $idDesc = 'desc_' . $slug . '_' . $m['archivo'];
                            if ($m['grupo'] !== $grupo): /* subtítulo: Geológicos, Hidrometeorológicos... */
                                if ($grupo !== null) echo '</div>';
                                $grupo = $m['grupo']; ?>
                                <?php if ($grupo !== ''): ?><h6 class="pc-atlas-grupo"><?= e($grupo) ?></h6><?php endif; ?>
                                <div class="row pc-atlas-grid">
                            <?php endif; ?>

                            <div class="col-sm-6 col-lg-4 col-xl-3 pc-atlas-item" data-buscar="<?= e(mb_strtolower($m['titulo'] . ' ' . $m['grupo'])) ?>">
                                <div class="pc-mapa">
                                    <a href="<?= e($ruta) ?>.jpg" class="glightbox pc-mapa__img" data-gallery="<?= e($slug) ?>"
                                       data-title="<?= e($m['titulo']) ?>" data-description=".<?= e($idDesc) ?>">
                                        <img src="<?= e($base . $slug . '/miniaturas/' . $m['archivo']) ?>.jpg" alt="<?= e($m['titulo']) ?>" loading="lazy" width="520" height="336">
                                        <span class="pc-mapa__zoom"><i class="la la-search-plus"></i></span>
                                    </a>
                                    <div class="pc-mapa__body">
                                        <h6 class="pc-mapa__titulo"><?= e($m['titulo']) ?></h6>
                                        <small class="pc-mapa__meta"><?= e($m['medida']) ?> · PDF <?= $mb($m['pdf_kb']) ?></small>
                                    </div>
                                    <div class="pc-mapa__acciones">
                                        <a href="<?= e($ruta) ?>.jpg" class="pc-mapa__btn pc-mapa__ver"><i class="la la-eye"></i> Ver</a>
                                        <a href="<?= e($ruta) ?>.pdf" class="pc-mapa__btn" download><i class="la la-download"></i> PDF</a>
                                    </div>
                                    <!-- Pie del visor: GLightbox copia este contenido debajo del mapa -->
                                    <div class="glightbox-desc <?= e($idDesc) ?>" hidden>
                                        <div class="pc-visor-pie">
                                            <span><?= e($c['nombre']) ?><?= $m['grupo'] ? ' · ' . e($m['grupo']) : '' ?> · <?= e($m['medida']) ?></span>
                                            <span>
                                                <a href="<?= e($ruta) ?>.pdf" target="_blank" rel="noopener" class="pc-visor-btn"><i class="la la-file-pdf-o"></i> Abrir PDF</a>
                                                <a href="<?= e($ruta) ?>.pdf" download class="pc-visor-btn pc-visor-btn--pc"><i class="la la-download"></i> Descargar PDF (<?= $mb($m['pdf_kb']) ?>)</a>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <p class="text-muted small mt-4 mb-5">Fuente: Atlas de Peligros y Riesgos del Municipio de Tapachula de Córdova y Ordóñez, Chiapas.
        Los mapas se muestran en resolución reducida para consulta en línea; el PDF conserva el tamaño de impresión.</p>
</div>
