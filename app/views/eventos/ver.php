<?php
/**
 * Detalle de un evento: datos, descripción, galería de fotos (visor con zoom) y documentos.
 * Variables: $evento, $fotos, $docs, $puedeEditar, $puedeEliminar, $dir
 */
$ev = $evento;
$esAdmin = usuario_actual()['rol'] === 'admin';
$extra = $qdir;
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <?php require __DIR__ . '/_menu.php'; ?>
    <!-- Barra del comunicado -->
    <div class="pc-bit-folio">
        <span class="pc-bit-folio__num">COMUNICADO: EV-<?= str_pad($ev['id'], 5, '0', STR_PAD_LEFT) ?></span>
        <span><small>Tipo:</small> <?= e($ev['tipo']) ?></span>
        <span><small>Fecha:</small> <?= date('d/m/Y', strtotime($ev['fecha'])) ?><?= $ev['hora'] ? ' · ' . substr($ev['hora'], 0, 5) . ' h' : '' ?></span>
        <span><small>Lugar:</small> <?= e($ev['localidad'] ?? '—') ?></span>
    </div>
    <div class="row">
        <div class="col-lg-8">
            <div class="m-portlet">
                <div class="m-portlet__body pc-portlet-pad">
                    <div class="d-flex align-items-start mb-3">
                        <div>
                            <span class="m-badge m-badge--brand m-badge--wide"><?= e($ev['tipo']) ?></span>
                            <span class="text-muted ml-2">EV-<?= str_pad($ev['id'], 5, '0', STR_PAD_LEFT) ?></span>
                        </div>
                        <a href="<?= url('eventos/lista', $extra) ?>" class="ml-auto"><i class="la la-arrow-left"></i> Volver a la lista</a>
                    </div>
                    <?php if ($ev['descripcion']): ?>
                        <div class="pc-ev-descripcion"><?= $ev['descripcion'] /* HTML ya limpiado al guardar (limpiar_html) */ ?></div>
                    <?php else: ?>
                        <p class="text-muted">Sin descripción.</p>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($fotos): ?>
                <div class="m-portlet">
                    <div class="m-portlet__body pc-portlet-pad">
                        <h4 class="pc-subtitulo mt-0">Fotos (<?= count($fotos) ?>)</h4>
                        <div class="pc-galeria">
                            <?php foreach ($fotos as $a): $src = url('eventos/archivo', ['id' => $a['id']]); ?>
                                <a href="<?= e($src) ?>" class="glightbox pc-galeria__item" data-gallery="evento" data-type="image" data-title="<?= e($a['nombre_original']) ?>">
                                    <img src="<?= e($src) ?>" alt="<?= e($a['nombre_original']) ?>" loading="lazy">
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($docs): ?>
                <div class="m-portlet">
                    <div class="m-portlet__body pc-portlet-pad">
                        <h4 class="pc-subtitulo mt-0">Documentos (<?= count($docs) ?>)</h4>
                        <div class="pc-docs">
                            <?php foreach ($docs as $a): ?>
                                <div class="pc-doc">
                                    <span class="pc-doc__icono"><i class="la la-file-pdf-o"></i></span>
                                    <span class="pc-doc__titulo"><?= e($a['nombre_original']) ?><small class="d-block text-muted"><?= number_format($a['tamano'] / 1048576, 2) ?> MB</small></span>
                                    <a href="<?= url('eventos/archivo', ['id' => $a['id']]) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-link pc-color"><i class="la la-eye"></i> Ver</a>
                                    <a href="<?= url('eventos/archivo', ['id' => $a['id'], 'descargar' => 1]) ?>" class="btn btn-sm btn-outline-pc m-btn m-btn--pill"><i class="la la-download"></i> Descargar</a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="col-lg-4">
            <div class="m-portlet">
                <div class="m-portlet__body pc-portlet-pad">
                    <h4 class="pc-subtitulo mt-0">Datos</h4>
                    <dl class="pc-datos">
                        <dt>Fecha</dt><dd><?= e(ucfirst(fecha_larga($ev['fecha']))) ?><?= $ev['hora'] ? ' · ' . substr($ev['hora'], 0, 5) . ' h' : '' ?></dd>
                        <?php if ($ev['localidad']): ?><dt><?= $ev['localidad_tipo'] === 'comunidad' ? 'Comunidad' : 'Colonia' ?></dt><dd><?= e($ev['localidad']) ?></dd><?php endif; ?>
                        <?php if ($ev['lugar_nombre'] || $ev['lugar_tipo']): ?><dt><?= e(Evento::LUGARES[$ev['lugar_tipo']] ?? 'Lugar') ?></dt><dd><?= e($ev['lugar_nombre'] ?? '—') ?></dd><?php endif; ?>
                        <?php if ($ev['domicilio']): ?><dt>Domicilio</dt><dd><?= e($ev['domicilio']) ?></dd><?php endif; ?>
                        <?php if ($ev['latitud'] !== null): ?><dt>Ubicación</dt>
                            <dd><a href="https://www.google.com/maps?q=<?= e($ev['latitud'] . ',' . $ev['longitud']) ?>" target="_blank" rel="noopener" class="pc-color">
                                <i class="la la-map-marker"></i> Ver en el mapa</a></dd><?php endif; ?>
                        <?php if ($ev['asistentes'] !== null): ?><dt>Personas</dt>
                            <dd><?= number_format($ev['asistentes']) ?><?= $ev['mujeres'] !== null || $ev['hombres'] !== null ? ' (' . (int) $ev['mujeres'] . ' mujeres, ' . (int) $ev['hombres'] . ' hombres)' : '' ?></dd><?php endif; ?>
                        <dt>Capturó</dt><dd><?= e($ev['capturo']) ?> · <?= date('d/m/Y H:i', strtotime($ev['creado_en'])) ?></dd>
                        <?php if ($ev['actualizo']): ?><dt>Última modificación</dt><dd><?= e($ev['actualizo']) ?> · <?= date('d/m/Y H:i', strtotime($ev['actualizado_en'])) ?></dd><?php endif; ?>
                    </dl>
                    <?php if ($puedeEditar): ?>
                        <a href="<?= url('eventos/editar', ['id' => $ev['id']] + $extra) ?>" class="btn btn-pc m-btn m-btn--pill btn-block"><i class="la la-edit"></i> Editar comunicado</a>
                    <?php endif; ?>
                    <?php if ($puedeEliminar): ?>
                        <form method="post" action="<?= url('eventos/eliminar') ?>" class="pc-quitar text-center mt-3">
                            <?= csrf_campo() ?>
                            <input type="hidden" name="id" value="<?= (int) $ev['id'] ?>"><input type="hidden" name="dir" value="<?= (int) $dir ?>">
                            <button type="button" class="btn btn-sm btn-link text-danger pc-quitar__pedir"><i class="la la-trash"></i> Eliminar comunicado</button>
                            <span class="pc-quitar__confirmar" hidden>¿Eliminar este comunicado?
                                <button class="btn btn-sm btn-danger m-btn m-btn--pill">Sí, eliminar</button>
                                <button type="button" class="btn btn-sm btn-link pc-quitar__no">No</button></span>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
