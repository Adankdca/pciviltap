<?php
/**
 * Ficha de una unidad: galería, documentos y mantenimientos.
 * Variables: $un, $fotos, $mttos, $puedeBorrar, $errores (del formulario de mantenimiento), $mf (lo capturado),
 *            $editarId (mantenimiento que se está corrigiendo, 0 = ninguno), $cargas (últimas cargas de combustible)
 */
require __DIR__ . '/_vigencia.php';
$editarId = (int) ($editarId ?? 0);
$mfNuevo = $editarId ? [] : $mf;                 // lo capturado con error va al formulario que lo envió

/** Campos del formulario de mantenimiento ($v = valores a mostrar) */
$camposMtto = function (array $v) {
    $val = fn($k, $def = '') => e((string) ($v[$k] ?? $def)); ?>
    <div class="row">
        <div class="col-md-4 form-group"><label>Fecha *</label><input type="date" name="fecha" value="<?= $val('fecha', date('Y-m-d')) ?>" max="<?= date('Y-m-d') ?>" class="form-control m-input" required></div>
        <div class="col-md-4 form-group"><label>Tipo *</label>
            <select name="tipo" class="form-control m-input"><option value="preventivo">Preventivo</option>
                <option value="correctivo" <?= ($v['tipo'] ?? '') === 'correctivo' ? 'selected' : '' ?>>Correctivo</option></select></div>
        <div class="col-md-4 form-group"><label>Costo *</label><input name="costo" value="<?= $val('costo') ?>" class="form-control m-input" inputmode="decimal" placeholder="0.00" required></div>
        <div class="col-12 form-group"><label>¿Qué se le hizo? *</label>
            <textarea name="descripcion" rows="2" maxlength="500" class="form-control m-input" required placeholder="Cambio de aceite y filtros, revisión de frenos..."><?= $val('descripcion') ?></textarea></div>
        <div class="col-md-5 form-group"><label>Taller / proveedor</label><input name="taller" value="<?= $val('taller') ?>" maxlength="150" class="form-control m-input"></div>
        <div class="col-md-3 form-group"><label>Kilometraje</label><input name="kilometraje" value="<?= $val('kilometraje') ?>" inputmode="numeric" class="form-control m-input"></div>
        <div class="col-md-4 form-group"><label><?= !empty($v['factura']) ? 'Reemplazar factura' : 'Factura' ?></label><input type="file" name="factura" accept=".pdf,.xml,.jpg,.jpeg,.png" class="form-control m-input">
            <?php if (!empty($v['factura'])): ?>
                <label class="m-checkbox m-checkbox--danger mt-2 mb-0 small"><input type="checkbox" name="quitar_factura" value="1" <?= !empty($v['quitar_factura']) ? 'checked' : '' ?>> Quitar la factura actual<span></span></label>
            <?php endif; ?></div>
    </div>
<?php };
$total = array_sum(array_column($mttos, 'costo'));
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <a href="<?= url('unidades') ?>" class="pc-volver"><i class="la la-arrow-left"></i> Volver a unidades</a>
    <!-- Barra de la unidad -->
    <div class="pc-bit-folio">
        <span class="pc-bit-folio__num">UNIDAD: <?= e($un['numero_economico']) ?></span>
        <span><small>Vehículo:</small> <?= e($un['descripcion']) ?><?= (int) $un['es_ambulancia'] ? ' · ambulancia' : '' ?></span>
        <span><small>Placas:</small> <?= $un['placas'] ? e($un['placas']) : 'Sin placas' ?></span>
        <span><small>Estado:</small> <?= $un['estado'] ? '<span class="m-badge m-badge--' . Unidad::COLORES[$un['estado']] . ' m-badge--wide">' . Unidad::ESTADOS[$un['estado']] . '</span>' : 'Sin capturar' ?></span>
    </div>
    <div class="row">
        <div class="col-lg-7">
            <div class="m-portlet" id="fotos"><div class="m-portlet__body pc-portlet-pad">
                <div class="d-flex flex-wrap align-items-start mb-3">
                    <div><span class="pc-seccion__pre">No. económico <?= e($un['numero_economico']) ?><?= (int) $un['es_ambulancia'] ? ' · ambulancia' : '' ?></span>
                        <h3 class="pc-curso-titulo mb-0"><?= e($un['descripcion']) ?></h3>
                        <span class="text-muted"><?= e($un['marca'] ?? '') ?><?= $un['anio'] ? ' · ' . (int) $un['anio'] : '' ?> · <?= $un['placas'] ? 'Placas ' . e($un['placas']) : 'Sin placas' ?></span></div>
                    <span class="ml-auto"><?= $un['estado'] ? '<span class="m-badge m-badge--' . Unidad::COLORES[$un['estado']] . ' m-badge--wide">' . Unidad::ESTADOS[$un['estado']] . '</span>' : '<span class="text-muted small">Estado sin capturar</span>' ?></span>
                </div>
                <?php if (!$fotos): ?><p class="text-muted">Aún no tiene fotografías.</p><?php endif; ?>
                <div class="pc-galeria pc-galeria--unidad">
                    <?php foreach ($fotos as $i => $f): $src = url('unidades/foto', ['id' => $f['id']]); ?>
                        <div class="pc-galeria__celda">
                            <a href="<?= $src ?>" class="glightbox pc-galeria__item" data-gallery="unidad" data-type="image" data-title="<?= e($un['numero_economico']) ?> · foto <?= $i + 1 ?>">
                                <img src="<?= $src ?>" alt="" loading="lazy"></a>
                            <form method="post" action="<?= url('unidades/foto-accion') ?>" class="pc-galeria__acciones pc-quitar">
                                <?= csrf_campo() ?><input type="hidden" name="foto_id" value="<?= (int) $f['id'] ?>">
                                <?php if ($i): ?><button class="btn btn-sm btn-link" title="Usar como portada"><i class="la la-star-o"></i></button><?php else: ?><span class="btn btn-sm btn-link text-warning" title="Portada"><i class="la la-star"></i></span><?php endif; ?>
                                <button type="button" class="btn btn-sm btn-link text-danger pc-quitar__pedir" title="Quitar foto"><i class="la la-trash"></i></button>
                                <span class="pc-quitar__confirmar" hidden><button name="quitar" value="1" class="btn btn-sm btn-danger m-btn m-btn--pill">Quitar</button>
                                    <button type="button" class="btn btn-sm btn-link pc-quitar__no">No</button></span>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
                <form method="post" action="<?= url('unidades/fotos') ?>" enctype="multipart/form-data" class="d-flex mt-3">
                    <?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int) $un['id'] ?>">
                    <input type="file" name="fotos[]" multiple accept=".jpg,.jpeg,.png" class="form-control m-input mr-2" required>
                    <button class="btn btn-outline-pc m-btn m-btn--pill text-nowrap"><i class="la la-camera"></i> Agregar fotos</button>
                </form>
            </div></div>

            <div class="m-portlet" id="mantenimientos"><div class="m-portlet__body pc-portlet-pad">
                <div class="d-flex flex-wrap align-items-center mb-2">
                    <h4 class="pc-subtitulo m-0">Mantenimientos</h4>
                    <span class="ml-auto text-muted small"><?= count($mttos) ?> registro(s) · total <strong>$<?= number_format($total, 2) ?></strong></span>
                </div>
                <?php if ($errores && !$editarId): ?><div class="alert alert-danger"><?php foreach ($errores as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>
                <details class="pc-mtto-nuevo" <?= $errores && !$editarId ? 'open' : '' ?>>
                    <summary class="btn btn-pc m-btn m-btn--pill"><i class="la la-plus"></i> Registrar mantenimiento</summary>
                    <form method="post" action="<?= url('unidades/mantenimiento') ?>#mantenimientos" enctype="multipart/form-data" class="mt-3">
                        <?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int) $un['id'] ?>">
                        <?php $camposMtto($mfNuevo); ?>
                        <button class="btn btn-pc m-btn m-btn--pill"><i class="la la-check"></i> Guardar mantenimiento</button>
                    </form>
                </details>
                <?php if (!$mttos): ?><p class="text-muted mt-3 mb-0">Sin mantenimientos registrados.</p><?php endif; ?>
                <?php foreach ($mttos as $m): ?>
                    <?php if ($puedeBorrar && $editarId === (int) $m['id']): ?>
                        <!-- Corrección de un mantenimiento ya capturado -->
                        <div class="pc-mtto pc-mtto--editar" id="mtto-<?= (int) $m['id'] ?>">
                            <form method="post" action="<?= url('unidades/mantenimiento') ?>#mantenimientos" enctype="multipart/form-data" class="w-100">
                                <?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int) $un['id'] ?>"><input type="hidden" name="mtto_id" value="<?= (int) $m['id'] ?>">
                                <h5 class="pc-mtto__titulo"><i class="la la-pencil"></i> Corregir mantenimiento del <?= date('d/m/Y', strtotime($m['fecha'])) ?></h5>
                                <?php if ($errores): ?><div class="alert alert-danger"><?php foreach ($errores as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>
                                <?php $camposMtto($errores ? $mf + ['factura' => $m['factura']] : $m); ?>
                                <?php if ($m['factura']): ?><p class="small text-muted mb-3">Factura actual: <a href="<?= url('unidades/factura', ['id' => $m['id'], 'ver' => 1]) ?>" target="_blank" rel="noopener" class="pc-color"><?= e($m['factura_nombre'] ?: 'ver archivo') ?></a>. Si no subes otra, se conserva.</p><?php endif; ?>
                                <div class="d-flex flex-wrap" style="gap:8px">
                                    <button class="btn btn-pc m-btn m-btn--pill"><i class="la la-check"></i> Guardar cambios</button>
                                    <a href="<?= url('unidades/ver', ['id' => $un['id'], '#' => 'mantenimientos']) ?>" class="btn btn-secondary m-btn m-btn--pill"><i class="la la-close"></i> Cancelar</a>
                                </div>
                            </form>
                        </div>
                        <?php continue; ?>
                    <?php endif; ?>
                    <div class="pc-mtto">
                        <span class="pc-mtto__fecha"><b><?= date('d/m/Y', strtotime($m['fecha'])) ?></b><span class="m-badge m-badge--<?= $m['tipo'] === 'preventivo' ? 'info' : 'warning' ?>"><?= ucfirst($m['tipo']) ?></span></span>
                        <span class="pc-mtto__txt"><?= e($m['descripcion']) ?>
                            <small><?= $m['taller'] ? e($m['taller']) . ' · ' : '' ?><?= $m['kilometraje'] ? number_format((int) $m['kilometraje']) . ' km · ' : '' ?>capturó <?= e($m['registro']) ?></small></span>
                        <span class="pc-mtto__costo">$<?= number_format((float) $m['costo'], 2) ?>
                            <?php if ($m['factura']): ?><a href="<?= url('unidades/factura', ['id' => $m['id'], 'ver' => 1]) ?>" target="_blank" rel="noopener" class="d-block small pc-color"><i class="la la-file-text"></i> Factura</a><?php endif; ?>
                            <?php if ($puedeBorrar): ?>
                                <a href="<?= url('unidades/ver', ['id' => $un['id'], 'editar_mtto' => $m['id'], '#' => 'mtto-' . $m['id']]) ?>" class="d-block small pc-color pc-mtto__editar"><i class="la la-pencil"></i> Editar</a>
                                <form method="post" action="<?= url('unidades/mantenimiento-quitar') ?>" class="pc-quitar">
                                    <?= csrf_campo() ?><input type="hidden" name="mtto_id" value="<?= (int) $m['id'] ?>">
                                    <button type="button" class="btn btn-sm btn-link text-danger p-0 pc-quitar__pedir">Borrar</button>
                                    <span class="pc-quitar__confirmar" hidden><button class="btn btn-sm btn-danger m-btn m-btn--pill">Sí</button><button type="button" class="btn btn-sm btn-link pc-quitar__no">No</button></span>
                                </form>
                            <?php endif; ?></span>
                    </div>
                <?php endforeach; ?>
            </div></div>
        </div>

        <div class="col-lg-5">
            <div class="m-portlet"><div class="m-portlet__body pc-portlet-pad">
                <div class="d-flex align-items-center mb-3"><h4 class="pc-subtitulo m-0">Documentos</h4>
                    <a href="<?= url('unidades/editar', ['id' => $un['id']]) ?>" class="btn btn-sm btn-outline-pc m-btn m-btn--pill ml-auto"><i class="la la-pencil"></i> Editar unidad</a></div>
                <dl class="pc-datos mb-0">
                    <dt>Tarjeta de circulación (vigencia)</dt><dd><?= $vig($un['tc_vigencia']) ?></dd>
                    <dt>Póliza de seguro</dt><dd><?= $un['poliza_numero'] ? e($un['poliza_numero']) : '<span class="text-muted">—</span>' ?><?= $un['poliza_aseguradora'] ? ' · ' . e($un['poliza_aseguradora']) : '' ?></dd>
                    <dt>Vigencia de la póliza</dt><dd><?= $vig($un['poliza_vigencia']) ?></dd>
                    <dt>Costo del seguro</dt><dd><?= $un['seguro_costo'] !== null ? '$' . number_format((float) $un['seguro_costo'], 2) : '<span class="text-muted">—</span>' ?></dd>
                    <?php if ($un['observaciones']): ?><dt>Observaciones</dt><dd style="white-space:pre-line"><?= e($un['observaciones']) ?></dd><?php endif; ?>
                    <dt>No. de serie</dt><dd><?= $un['numero_serie'] ? e($un['numero_serie']) : '<span class="text-muted">—</span>' ?></dd>
                    <dt>Tanque</dt><dd><?= $un['capacidad_tanque'] ? (int) $un['capacidad_tanque'] . ' litros' : '<span class="text-muted">—</span>' ?><?= $un['combustible'] ? ' · ' . e(Combustible::TIPOS[$un['combustible']]) : '' ?></dd>
                </dl>
            </div></div>

            <div class="m-portlet" id="combustible"><div class="m-portlet__body pc-portlet-pad">
                <div class="d-flex align-items-center mb-2"><h4 class="pc-subtitulo m-0">Combustible</h4>
                    <a href="<?= url('combustible/nuevo', ['unidad' => $un['id']]) ?>" class="btn btn-sm btn-outline-pc m-btn m-btn--pill ml-auto"><i class="la la-plus"></i> Nuevo formato</a></div>
                <?php if (!$cargas): ?>
                    <p class="text-muted mb-0">Sin cargas registradas.</p>
                <?php else: ?>
                    <table class="table table-sm pc-tabla mb-0">
                        <thead><tr><th>Fecha</th><th class="text-right">Litros</th><th class="text-right">Importe</th><th class="text-right">Km</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($cargas as $c): ?>
                            <tr title="<?= e((string) $c['recorrido']) ?>">
                                <td class="text-nowrap"><?= date('d/m/Y', strtotime($c['fecha'])) ?></td>
                                <td class="text-right"><?= $c['litros_autorizados'] !== null ? number_format((float) $c['litros_autorizados'], 2) : '<span class="text-muted">' . number_format((float) $c['litros_solicitados'], 2) . ' sol.</span>' ?></td>
                                <td class="text-right"><?= $c['importe'] !== null ? '$' . number_format((float) $c['importe'], 2) : '—' ?></td>
                                <td class="text-right"><?= $c['km_final'] !== null ? number_format((int) $c['km_final']) : '—' ?></td>
                                <td class="text-right"><a href="<?= url('combustible/pdf', ['id' => $c['formato_id']]) ?>" target="_blank" rel="noopener" class="pc-color" title="Ver el formato"><i class="la la-file-pdf-o"></i></a></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div></div>
        </div>
    </div>
</div>
