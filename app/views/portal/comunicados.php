<?php
/**
 * COMUNICADO (portal público): comunicados de todas las direcciones, capturados en el panel.
 * Variables: $lista, $total, $pagina, $paginas, $porPagina, $direcciones (con total), $dirSiglas, $titulo
 * Cada tarjeta: dirección, tipo, título, fecha y hora, descripción completa e imagen (con zoom).
 * La descripción es HTML limpiado al guardar; se vuelve a pasar por limpiar_html() por seguridad.
 */
$q = fn(array $extra) => url('comunicados', array_filter(['d' => $dirSiglas ?: null] + $extra + ['p' => null]));
$desde = $total ? ($pagina - 1) * $porPagina + 1 : 0;
$hasta = min($total, $pagina * $porPagina);
$navegacion = function () use ($pagina, $paginas, $desde, $hasta, $total, $porPagina, $q) { ?>
    <div class="pc-com-nav">
        <span>Comunicados por página: <strong><?= $porPagina ?></strong></span>
        <span><?= $desde ?> – <?= $hasta ?> de <?= $total ?></span>
        <span class="pc-com-nav__botones">
            <?php foreach ([['la-angle-double-left', 1, 'Primera'], ['la-angle-left', $pagina - 1, 'Anterior'],
                            ['la-angle-right', $pagina + 1, 'Siguiente'], ['la-angle-double-right', $paginas, 'Última']] as [$i, $p, $t]):
                $off = $p < 1 || $p > $paginas || $p === $pagina; ?>
                <a href="<?= $off ? '#' : e($q(['p' => $p > 1 ? $p : null])) ?>" class="<?= $off ? 'disabled' : '' ?>" title="<?= $t ?>" aria-label="<?= $t ?>"><i class="la <?= $i ?>"></i></a>
            <?php endforeach; ?>
        </span>
    </div>
<?php };
require __DIR__ . '/_encabezado.php';
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">

    <!-- Filtro por dirección -->
    <div class="pc-com-filtros">
        <a href="<?= url('comunicados') ?>" class="<?= $dirSiglas === '' ? 'activo' : '' ?>">Todas las direcciones</a>
        <?php foreach ($direcciones as $d): ?>
            <a href="<?= url('comunicados', ['d' => $d['siglas']]) ?>" class="<?= $dirSiglas === $d['siglas'] ? 'activo' : '' ?>"
               title="<?= e($d['nombre']) ?>"><?= e($d['siglas']) ?> <span><?= (int) $d['total'] ?></span></a>
        <?php endforeach; ?>
    </div>

    <?php if (!$lista): ?>
        <div class="m-portlet"><div class="m-portlet__body text-center text-muted py-5">
            <i class="flaticon-speech-bubble-1 d-block mb-3" style="font-size:2.5rem"></i>
            Aún no hay comunicados publicados<?= $dirSiglas ? ' de esta dirección' : '' ?>.
        </div></div>
    <?php else: ?>
        <?php $navegacion(); ?>

        <div class="row">
            <?php foreach ($lista as $c): $img = $c['imagen_id'] ? url('comunicados/imagen', ['id' => $c['imagen_id']]) : null; ?>
                <div class="col-lg-6 d-flex">
                    <article class="pc-com">
                        <div class="pc-com__texto">
                            <div class="pc-com__etiquetas">
                                <span class="pc-com__dir" title="<?= e($c['direccion']) ?>"><?= e($c['siglas']) ?></span>
                                <span class="pc-com__tipo"><?= e($c['tipo']) ?></span>
                            </div>
                            <h3 class="pc-com__titulo"><?= e($c['titulo']) ?></h3>
                            <div class="pc-com__fecha">
                                <i class="la la-calendar"></i> <?= e(ucfirst(fecha_larga($c['fecha']))) ?>
                                <?php if ($c['hora']): ?><span><i class="la la-clock-o"></i> <?= substr($c['hora'], 0, 5) ?> h</span><?php endif; ?>
                            </div>
                            <?php if ($c['descripcion']): ?>
                                <div class="pc-com__desc"><?= limpiar_html($c['descripcion']) ?></div>
                            <?php endif; ?>
                            <small class="pc-com__fuente"><?= e($c['direccion']) ?></small>
                        </div>
                        <?php if ($img): ?>
                            <a href="<?= e($img) ?>" class="pc-com__img glightbox" data-type="image" data-gallery="comunicados" data-title="<?= e($c['titulo']) ?>">
                                <img src="<?= e($img) ?>" alt="<?= e($c['titulo']) ?>" loading="lazy">
                                <span class="pc-com__zoom"><i class="la la-search-plus"></i></span>
                            </a>
                        <?php else: ?>
                            <span class="pc-com__img pc-com__img--sin" aria-hidden="true">
                                <img src="<?= asset('img/logos/pc-tapachula.png') ?>" alt="">
                            </span>
                        <?php endif; ?>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($paginas > 1) $navegacion(); ?>
    <?php endif; ?>
</div>
