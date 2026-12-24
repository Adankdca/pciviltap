<?php
/**
 * DOCUMENTOS DDSR (portal): explorador de carpetas y archivos.
 * Variables: $arbol, $actual (carpeta abierta o null), $migas (de la principal a la abierta), $hijas (ids de subcarpetas a mostrar),
 *            $raices, $archivos, $q, $resultados (null si no se buscó), $recientes
 */
require __DIR__ . '/../portal/_encabezado.php';
require __DIR__ . '/_comun.php';
$docUrl = fn(int $id) => url('documentos', ['c' => $id, '#' => 'explorador']);   // el ancla evita que la página suba al encabezado
$arUrl = fn(array $a, bool $ver = false) => url('documentos/archivo', ['id' => $a['id']] + ($ver ? ['ver' => 1] : []));
$padre = $actual && $actual['padre_id'] !== null ? (int) $actual['padre_id'] : null;
$fecha = fn($f) => $f ? date('d/m/Y', strtotime($f)) : '';
$colores = ['c0', 'c1', 'c2', 'c3'];
$posRaiz = array_flip($raices);
$filaArchivo = function (array $a, bool $conRuta) use ($docIcono, $arUrl, $fecha, $docRutaTexto, $arbol, $docUrl) {
    [$ico, $fam, $tipo] = $docIcono($a['extension']);
    $verEnLinea = in_array($fam, ['pdf', 'img'], true);
    ?>
    <div class="pc-arch">
        <span class="pc-arch__icono pc-arch__icono--<?= $fam ?>"><i class="<?= $ico ?>"></i></span>
        <span class="pc-arch__info">
            <?php if ($verEnLinea): ?>
                <a href="<?= $arUrl($a, true) ?>" <?= $fam === 'img' ? 'class="glightbox pc-arch__nombre" data-type="image" data-gallery="docs"' : 'target="_blank" rel="noopener" class="pc-arch__nombre"' ?>><?= e($a['nombre']) ?></a>
            <?php else: ?>
                <a href="<?= $arUrl($a) ?>" class="pc-arch__nombre"><?= e($a['nombre']) ?></a>
            <?php endif; ?>
            <small><span class="pc-arch__tipo pc-arch__tipo--<?= $fam ?>"><?= e($tipo) ?></span>
                <?= Documento::tamano((int) $a['tamano']) ?><?= $a['fecha_documento'] ? ' · ' . $fecha($a['fecha_documento']) : '' ?>
                <?php if ($conRuta): ?> · <a href="<?= $docUrl((int) $a['carpeta_id']) ?>" class="pc-arch__ruta"><i class="far fa-folder"></i> <?= e($docRutaTexto($arbol, (int) $a['carpeta_id'])) ?></a><?php endif; ?>
            </small>
        </span>
        <span class="pc-arch__acciones">
            <?php if ($verEnLinea): ?>
                <a href="<?= $arUrl($a, true) ?>" <?= $fam === 'img' ? 'class="glightbox btn btn-sm btn-outline-pc m-btn m-btn--pill" data-type="image" data-gallery="docs2"' : 'target="_blank" rel="noopener" class="btn btn-sm btn-outline-pc m-btn m-btn--pill"' ?>><i class="la la-eye"></i> <span>Ver</span></a>
            <?php endif; ?>
            <a href="<?= $arUrl($a) ?>" class="btn btn-sm btn-pc m-btn m-btn--pill" download><i class="la la-download"></i> <span>Descargar</span></a>
        </span>
    </div>
    <?php
};
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <div class="m-portlet pc-docs-hero">
        <div class="m-portlet__body pc-portlet-pad">
            <div class="pc-docs-hero__txt">
                <span class="pc-seccion__pre">Dirección de Desarrollo Sostenible y Resiliencia</span>
                <h2 class="pc-tramites-intro__titulo">DOCUMENTOS DDSR</h2>
                <p class="mb-0">Consulta y descarga las actas de las sesiones del Consejo Municipal de Protección Civil, los programas especiales y la información de refugios temporales.</p>
            </div>
            <form method="get" class="pc-docs-buscar" role="search">
                <input type="hidden" name="r" value="documentos">
                <i class="la la-search"></i>
                <input type="search" name="q" value="<?= e($q) ?>" placeholder="Buscar documento por nombre…" aria-label="Buscar documento">
                <button class="btn btn-pc m-btn m-btn--pill">Buscar</button>
            </form>
        </div>
    </div>

    <!-- Dónde estoy -->
    <nav class="pc-migas" id="explorador" aria-label="Ubicación">
        <?php if ($actual || $resultados !== null): ?>
            <a href="<?= $padre ? $docUrl($padre) : url('documentos', ['#' => 'explorador']) ?>" class="pc-migas__subir" title="Subir un nivel"><i class="la la-arrow-left"></i></a>
        <?php endif; ?>
        <ol>
            <li><a href="<?= url('documentos', ['#' => 'explorador']) ?>"><i class="la la-home"></i> Documentos DDSR</a></li>
            <?php foreach ($migas as $i => $c): ?>
                <li><?php if ($i === count($migas) - 1 && $resultados === null): ?><strong aria-current="page"><i class="fas fa-folder-open"></i> <?= e($c['nombre']) ?></strong>
                    <?php else: ?><a href="<?= $docUrl((int) $c['id']) ?>"><?= e($c['nombre']) ?></a><?php endif; ?></li>
            <?php endforeach; ?>
            <?php if ($resultados !== null): ?><li><strong aria-current="page"><i class="la la-search"></i> Búsqueda: “<?= e($q) ?>”</strong></li><?php endif; ?>
        </ol>
    </nav>

    <div class="pc-docs-layout">
        <aside class="pc-docs__arbol">
            <details class="pc-arbol" open>
                <summary class="pc-arbol__titulo"><i class="la la-sitemap"></i> Todas las carpetas</summary>
                <?php require __DIR__ . '/_arbol.php'; ?>
            </details>
        </aside>

        <section class="pc-docs__main">
            <?php if ($resultados !== null): ?>
                <div class="m-portlet"><div class="m-portlet__body pc-portlet-pad">
                    <h4 class="pc-subtitulo mt-0"><?= count($resultados) ?> documento(s) con “<?= e($q) ?>”</h4>
                    <?php if (!$resultados): ?>
                        <div class="pc-docs-vacio"><i class="la la-search"></i><p>No encontramos documentos con ese nombre. Prueba con otra palabra, por ejemplo <em>acta</em>, <em>programa</em> o el nombre de la temporada.</p></div>
                    <?php endif; ?>
                    <div class="pc-archs"><?php foreach ($resultados as $a) $filaArchivo($a, true); ?></div>
                </div></div>

            <?php elseif (!$actual): ?>
                <!-- Carpetas principales -->
                <div class="row">
                    <?php foreach ($hijas as $id): $c = $arbol[$id]; ?>
                        <div class="col-md-6 d-flex">
                            <a href="<?= $docUrl($id) ?>" class="pc-docraiz">
                                <span class="pc-docraiz__portada pc-tram__portada--<?= $colores[$posRaiz[$id] % 4] ?>"><i class="fas fa-folder-open"></i></span>
                                <span class="pc-docraiz__body">
                                    <strong><?= e($c['nombre']) ?></strong>
                                    <?php if ($c['descripcion']): ?><small class="pc-docraiz__desc"><?= e($c['descripcion']) ?></small><?php endif; ?>
                                    <small><?= e($docMeta($c)) ?></small>
                                    <?php if ($c['ultima']): ?><small class="pc-docraiz__fecha">Actualizado el <?= $fecha($c['ultima']) ?></small><?php endif; ?>
                                </span>
                                <i class="la la-angle-right pc-docraiz__ir"></i>
                            </a>
                        </div>
                    <?php endforeach; ?>
                    <?php if (!$hijas): ?><div class="col-12"><div class="m-portlet"><div class="m-portlet__body pc-docs-vacio"><i class="la la-folder-open"></i><p>Aún no hay documentos publicados.</p></div></div></div><?php endif; ?>
                </div>
                <?php if ($recientes): ?>
                    <div class="m-portlet"><div class="m-portlet__body pc-portlet-pad">
                        <h4 class="pc-subtitulo mt-0"><i class="la la-clock-o"></i> Agregados recientemente</h4>
                        <div class="pc-archs"><?php foreach ($recientes as $a) $filaArchivo($a, true); ?></div>
                    </div></div>
                <?php endif; ?>

            <?php else: ?>
                <!-- Contenido de la carpeta -->
                <div class="m-portlet"><div class="m-portlet__body pc-portlet-pad">
                    <div class="pc-docs-cab">
                        <span class="pc-docs-cab__icono"><i class="fas fa-folder-open"></i></span>
                        <div><h3><?= e($actual['nombre']) ?></h3>
                            <small><?= e($docMeta($actual)) ?><?= $actual['ultima'] ? ' · actualizado el ' . $fecha($actual['ultima']) : '' ?></small>
                            <?php if ($actual['descripcion']): ?><p class="mb-0 mt-1"><?= e($actual['descripcion']) ?></p><?php endif; ?></div>
                    </div>

                    <?php if ($hijas): ?>
                        <h5 class="pc-docs-sec">Carpetas <span><?= count($hijas) ?></span></h5>
                        <div class="pc-carps">
                            <?php foreach ($hijas as $id): $c = $arbol[$id]; ?>
                                <a href="<?= $docUrl($id) ?>" class="pc-carp <?= $c['arch_total'] ? '' : 'pc-carp--vacia' ?>">
                                    <i class="fas fa-folder"></i>
                                    <span><strong><?= e($c['nombre']) ?></strong><small><?= e($docMeta($c)) ?></small></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($archivos): ?>
                        <h5 class="pc-docs-sec">Archivos <span><?= count($archivos) ?></span></h5>
                        <div class="pc-archs"><?php foreach ($archivos as $a) $filaArchivo($a, false); ?></div>
                    <?php endif; ?>

                    <?php if (!$hijas && !$archivos): ?>
                        <div class="pc-docs-vacio"><i class="la la-folder-open"></i><p>Esta carpeta todavía no tiene documentos.<br>Se publicarán aquí en cuanto estén disponibles.</p></div>
                    <?php endif; ?>
                </div></div>
            <?php endif; ?>
        </section>
    </div>
</div>
