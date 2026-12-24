<?php
/**
 * PANEL · Documentos DDSR: el mismo explorador del portal con herramientas para administrarlo.
 * Variables: $arbol, $actual (o null = carpetas principales), $migas, $hijas, $archivos, $limite (MB por archivo/envío)
 */
require __DIR__ . '/_comun.php';
$docUrl = fn(int $id) => url('ddsr/documentos', ['c' => $id, '#' => 'explorador']);   // el ancla evita que la página suba al encabezado
$arUrl = fn(array $a, bool $ver = false) => url('documentos/archivo', ['id' => $a['id']] + ($ver ? ['ver' => 1] : []));
$padre = $actual && $actual['padre_id'] !== null ? (int) $actual['padre_id'] : null;
$cid = $actual ? (int) $actual['id'] : 0;
$fecha = fn($f) => $f ? date('d/m/Y', strtotime($f)) : '';
$quitar = function (string $accion, int $id, string $texto) {
    ?><form method="post" action="<?= url($accion) ?>" class="pc-quitar d-inline">
        <?= csrf_campo() ?><input type="hidden" name="id" value="<?= $id ?>">
        <button type="button" class="btn btn-sm btn-link text-danger pc-quitar__pedir"><i class="la la-trash"></i> <?= e($texto) ?></button>
        <span class="pc-quitar__confirmar" hidden>¿Seguro? <button class="btn btn-sm btn-danger m-btn m-btn--pill">Sí, quitar</button>
            <button type="button" class="btn btn-sm btn-link pc-quitar__no">No</button></span>
    </form><?php
};
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <nav class="pc-migas" id="explorador" aria-label="Ubicación">
        <?php if ($actual): ?><a href="<?= $padre ? $docUrl($padre) : url('ddsr/documentos', ['#' => 'explorador']) ?>" class="pc-migas__subir" title="Subir un nivel"><i class="la la-arrow-left"></i></a><?php endif; ?>
        <ol>
            <li><a href="<?= url('ddsr/documentos', ['#' => 'explorador']) ?>"><i class="la la-home"></i> Documentos DDSR</a></li>
            <?php foreach ($migas as $i => $c): ?>
                <li><?php if ($i === count($migas) - 1): ?><strong><i class="fas fa-folder-open"></i> <?= e($c['nombre']) ?></strong>
                    <?php else: ?><a href="<?= $docUrl((int) $c['id']) ?>"><?= e($c['nombre']) ?></a><?php endif; ?></li>
            <?php endforeach; ?>
        </ol>
        <a href="<?= url('documentos', $cid ? ['c' => $cid] : []) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-link pc-color ml-auto text-nowrap"><i class="la la-external-link"></i> Ver en el portal</a>
    </nav>

    <div class="pc-docs-layout">
        <aside class="pc-docs__arbol">
            <details class="pc-arbol" open>
                <summary class="pc-arbol__titulo"><i class="la la-sitemap"></i> Todas las carpetas</summary>
                <?php require __DIR__ . '/_arbol.php'; ?>
            </details>
        </aside>

        <section class="pc-docs__main">
            <div class="m-portlet"><div class="m-portlet__body pc-portlet-pad">
                <div class="pc-docs-cab">
                    <span class="pc-docs-cab__icono"><i class="fas fa-<?= $actual ? 'folder-open' : 'archive' ?>"></i></span>
                    <div class="flex-grow-1"><h3><?= $actual ? e($actual['nombre']) : 'Carpetas principales' ?></h3>
                        <small><?= $actual ? e($docMeta($actual)) : count($hijas) . ' carpeta(s) principal(es) · lo que se ve en el portal' ?></small>
                        <?php if ($actual && $actual['descripcion']): ?><p class="mb-0 mt-1 text-muted"><?= e($actual['descripcion']) ?></p><?php endif; ?></div>
                </div>

                <!-- Herramientas -->
                <div class="pc-doc-herr">
                    <details class="pc-doc-herr__item">
                        <summary class="btn btn-outline-pc m-btn m-btn--pill"><i class="la la-folder"></i> <?= $actual ? 'Nueva subcarpeta' : 'Nueva carpeta principal' ?></summary>
                        <form method="post" action="<?= url('ddsr/carpeta-guardar') ?>" class="pc-doc-herr__form">
                            <?= csrf_campo() ?><?php if ($actual): ?><input type="hidden" name="padre" value="<?= $cid ?>"><?php endif; ?>
                            <input name="nombre" class="form-control m-input" maxlength="200" required placeholder="Nombre de la carpeta, ej. VIII Sesión Estiaje">
                            <input name="descripcion" class="form-control m-input" maxlength="500" placeholder="Descripción (opcional)">
                            <button class="btn btn-pc m-btn m-btn--pill"><i class="la la-check"></i> Crear</button>
                        </form>
                    </details>
                    <?php if ($actual): ?>
                        <details class="pc-doc-herr__item" open>
                            <summary class="btn btn-pc m-btn m-btn--pill"><i class="la la-upload"></i> Subir archivos</summary>
                            <form method="post" action="<?= url('ddsr/subir', ['c' => $cid]) ?>" enctype="multipart/form-data" class="pc-doc-herr__form" id="pc_subir_docs"
                                  data-max-archivo="<?= (float) $limite['archivo'] ?>" data-max-envio="<?= (float) $limite['envio'] ?>" data-max-cantidad="<?= (int) $limite['cantidad'] ?>">
                                <?= csrf_campo() ?><input type="hidden" name="c" value="<?= $cid ?>">
                                <label class="pc-doc-drop" for="pc_archivos_docs">
                                    <i class="la la-cloud-upload"></i>
                                    <strong>Elige o arrastra aquí los archivos</strong>
                                    <small>PDF, Word, Excel, PowerPoint o imagen · hasta <?= rtrim(rtrim(number_format($limite['archivo'], 1), '0'), '.') ?> MB cada uno · <?= (int) $limite['cantidad'] ?> por envío</small>
                                    <input type="file" name="archivos[]" id="pc_archivos_docs" multiple required accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png">
                                </label>
                                <div id="pc_docs_lista" class="pc-doc-lista"></div>
                                <div id="pc_docs_aviso" class="text-danger small"></div>
                                <div class="pc-avance" id="pc_docs_avance" hidden><span></span></div>
                                <button class="btn btn-pc m-btn m-btn--pill" id="pc_docs_enviar"><i class="la la-upload"></i> Subir a esta carpeta</button>
                            </form>
                        </details>
                        <details class="pc-doc-herr__item">
                            <summary class="btn btn-outline-pc m-btn m-btn--pill"><i class="la la-pencil"></i> Renombrar carpeta</summary>
                            <form method="post" action="<?= url('ddsr/carpeta-guardar') ?>" class="pc-doc-herr__form">
                                <?= csrf_campo() ?><input type="hidden" name="id" value="<?= $cid ?>">
                                <input name="nombre" value="<?= e($actual['nombre']) ?>" class="form-control m-input" maxlength="200" required>
                                <input name="descripcion" value="<?= e($actual['descripcion'] ?? '') ?>" class="form-control m-input" maxlength="500" placeholder="Descripción (opcional)">
                                <button class="btn btn-pc m-btn m-btn--pill"><i class="la la-check"></i> Guardar</button>
                            </form>
                        </details>
                        <?php if (!$hijas && !$archivos): ?><?php $quitar('ddsr/carpeta-quitar', $cid, 'Quitar esta carpeta'); ?>
                        <?php else: ?><small class="text-muted align-self-center">Para quitar la carpeta, primero vacíala.</small><?php endif; ?>
                    <?php endif; ?>
                </div>

                <?php if ($hijas): ?>
                    <h5 class="pc-docs-sec"><?= $actual ? 'Carpetas' : 'Carpetas principales' ?> <span><?= count($hijas) ?></span></h5>
                    <div class="pc-carps">
                        <?php foreach ($hijas as $id): $c = $arbol[$id]; ?>
                            <a href="<?= $docUrl($id) ?>" class="pc-carp <?= $c['arch_total'] ? '' : 'pc-carp--vacia' ?>">
                                <i class="fas fa-folder"></i><span><strong><?= e($c['nombre']) ?></strong><small><?= e($docMeta($c)) ?></small></span></a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if ($archivos): ?>
                    <h5 class="pc-docs-sec">Archivos <span><?= count($archivos) ?></span></h5>
                    <div class="pc-archs">
                        <?php foreach ($archivos as $a): [$ico, $fam, $tipo] = $docIcono($a['extension']); ?>
                            <div class="pc-arch pc-arch--panel">
                                <span class="pc-arch__icono pc-arch__icono--<?= $fam ?>"><i class="<?= $ico ?>"></i></span>
                                <span class="pc-arch__info">
                                    <a href="<?= $arUrl($a, in_array($fam, ['pdf', 'img'], true)) ?>" target="_blank" rel="noopener" class="pc-arch__nombre"><?= e($a['nombre']) ?></a>
                                    <small><span class="pc-arch__tipo pc-arch__tipo--<?= $fam ?>"><?= e($tipo) ?></span> <?= Documento::tamano((int) $a['tamano']) ?>
                                        · se descarga como <em><?= e($a['nombre_original']) ?></em> · subido el <?= $fecha($a['subido_en']) ?> · <?= (int) $a['descargas'] ?> consulta(s)</small>
                                    <details class="pc-arch__renombrar">
                                        <summary class="small pc-color">Renombrar</summary>
                                        <form method="post" action="<?= url('ddsr/archivo-renombrar') ?>" class="d-flex mt-2">
                                            <?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                                            <input name="nombre" value="<?= e($a['nombre']) ?>" class="form-control form-control-sm m-input mr-2" maxlength="250" required>
                                            <button class="btn btn-sm btn-pc m-btn m-btn--pill">Guardar</button>
                                        </form>
                                    </details>
                                </span>
                                <span class="pc-arch__acciones"><?php $quitar('ddsr/archivo-quitar', (int) $a['id'], 'Quitar'); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if ($actual && !$hijas && !$archivos): ?>
                    <div class="pc-docs-vacio"><i class="la la-folder-open"></i><p>Carpeta vacía. Sube archivos o crea subcarpetas.<br>En el portal se muestra como “todavía no tiene documentos”.</p></div>
                <?php elseif (!$actual && !$hijas): ?>
                    <div class="pc-docs-vacio"><i class="la la-folder-open"></i><p>Aún no hay carpetas. Crea la primera con “Nueva carpeta principal”.</p></div>
                <?php endif; ?>
            </div></div>
        </section>
    </div>
</div>
