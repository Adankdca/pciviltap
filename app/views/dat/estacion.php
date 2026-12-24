<?php
/**
 * Expediente de una estación PCIVILTAP: ficha + pestañas Resguardo y Bitácora de mantenimiento.
 * Variables: $eq, $pest, $vigente, $anteriores, $mttos, $sitios, $unidades, $errores, $c (lo capturado), $form
 */
$baja = $eq['estatus'] === 'baja_definitiva';
$cv = fn($k, $def = '') => e((string) ($c[$k] ?? $def));
$sel = fn($k, $val) => (string) ($c[$k] ?? '') === (string) $val ? 'selected' : '';
$fecha = fn($f) => $f ? date('d/m/Y', strtotime($f)) : '—';
$volver = 'estacion';
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <a href="<?= url('dat', ['tab' => 'pciviltap']) ?>" class="pc-volver"><i class="la la-arrow-left"></i> Volver a PCIVILTAP</a>

    <div class="m-portlet"><div class="m-portlet__body pc-portlet-pad">
        <div class="d-flex flex-wrap align-items-start">
            <div class="mr-4 mb-2"><span class="pc-seccion__pre">Estación PCIVILTAP</span>
                <h3 class="pc-curso-titulo mb-1"><?= e($eq['no_inventario']) ?> <?= Dat::estatus($eq['estatus']) ?></h3>
                <span class="text-muted"><?= e(trim(($eq['marca'] ?? '') . ' ' . ($eq['modelo'] ?? ''))) ?: 'Sin marca ni modelo' ?></span></div>
            <div class="ml-auto d-flex flex-wrap">
                <button type="button" class="btn btn-sm btn-outline-pc m-btn m-btn--pill mr-2 mb-2 pc-dat-historial" data-id="<?= (int) $eq['id'] ?>" data-titulo="<?= e($eq['no_inventario']) ?>"><i class="la la-history"></i> Ver historial</button>
                <button type="button" class="btn btn-sm btn-outline-pc m-btn m-btn--pill mr-2 mb-2 pc-dat-estatus" data-id="<?= (int) $eq['id'] ?>" data-titulo="<?= e($eq['no_inventario']) ?>"
                        data-accion="<?= $baja ? 'reactivar' : 'cambiar' ?>" data-actual="<?= e($eq['estatus']) ?>"><i class="la la-exchange"></i> <?= $baja ? 'Reactivar' : 'Cambiar estatus' ?></button>
                <a href="<?= url('dat/editar', ['id' => $eq['id']]) ?>" class="btn btn-sm btn-outline-pc m-btn m-btn--pill mr-2 mb-2"><i class="la la-pencil"></i> Editar ficha</a>
                <a href="<?= url('dat/ficha', ['id' => $eq['id']]) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-pc m-btn m-btn--pill mb-2"><i class="la la-file-pdf-o"></i> Ficha técnica PDF</a>
            </div>
        </div>
        <dl class="pc-dat-ficha mb-0">
            <div><dt>Número de serie</dt><dd><?= e($eq['numero_serie'] ?: '—') ?></dd></div>
            <div><dt>MAC Address</dt><dd><?= $eq['mac_address'] ? '<code>' . e($eq['mac_address']) . '</code>' : '—' ?></dd></div>
            <div><dt>Adquisición</dt><dd><?= $fecha($eq['fecha_adquisicion']) ?></dd></div>
            <div><dt>Ubicación actual</dt><dd><?= $vigente ? e($vigente['sitio'] ?? Dat::ASIGNACIONES[$vigente['tipo_asignacion']]) : '<span class="text-muted">Sin resguardo</span>' ?></dd></div>
            <?php if ($eq['observaciones']): ?><div class="pc-dat-ficha__ancho"><dt>Observaciones</dt><dd style="white-space:pre-line"><?= e($eq['observaciones']) ?></dd></div><?php endif; ?>
        </dl>
    </div></div>

    <ul class="nav nav-tabs m-tabs-line m-tabs-line--brand pc-dat-tabs" role="tablist">
        <li class="nav-item m-tabs__item"><a class="nav-link m-tabs__link <?= $pest === 'resguardo' ? 'active' : '' ?>" data-toggle="tab" href="#pest-resguardo" role="tab"><i class="la la-user"></i> Resguardo</a></li>
        <li class="nav-item m-tabs__item"><a class="nav-link m-tabs__link <?= $pest === 'mantenimiento' ? 'active' : '' ?>" data-toggle="tab" href="#pest-mantenimiento" role="tab"><i class="la la-wrench"></i> Bitácora de mantenimiento <span class="m-badge m-badge--metal ml-1"><?= count($mttos) ?></span></a></li>
    </ul>

    <div class="tab-content">
        <!-- ============ Resguardo ============ -->
        <div class="tab-pane <?= $pest === 'resguardo' ? 'active' : '' ?>" id="pest-resguardo" role="tabpanel">
            <div class="m-portlet"><div class="m-portlet__body pc-portlet-pad">
                <div class="d-flex flex-wrap align-items-center mb-3">
                    <h4 class="pc-subtitulo m-0">Responsable actual</h4>
                    <?php if ($vigente): ?><span class="text-muted small ml-3">desde el <?= $fecha($vigente['fecha_asignacion']) ?></span><?php endif; ?>
                </div>
                <?php if (!$vigente): ?>
                    <p class="text-muted"><?= $baja ? 'La estación está dada de baja: no tiene resguardo vigente.' : 'La estación aún no tiene resguardo. Asígnalo con "Cambiar resguardo / Reubicar".' ?></p>
                <?php else: ?>
                    <div class="row">
                        <div class="col-lg-<?= $vigente['foto'] ? '8' : '12' ?>">
                            <dl class="pc-dat-ficha">
                                <div><dt>Asignación</dt><dd><?= e(Dat::ASIGNACIONES[$vigente['tipo_asignacion']]) ?></dd></div>
                                <div><dt>Resguardante</dt><dd><?= e($vigente['resguardante'] ?: '—') ?></dd></div>
                                <div><dt>Cargo / institución</dt><dd><?= e($vigente['cargo'] ?: '—') ?></dd></div>
                                <div><dt>Teléfono</dt><dd><?= $vigente['telefono'] ? '<a href="tel:' . e($vigente['telefono']) . '">' . e($vigente['telefono']) . '</a>' : '—' ?></dd></div>
                                <?php if ($vigente['sitio']): ?>
                                    <div><dt>Sitio</dt><dd><?= e($vigente['sitio']) ?><?= $vigente['zona'] ? ' · ' . e(Dat::ZONAS[$vigente['zona']]) : '' ?></dd></div>
                                    <?php if ($vigente['direccion']): ?><div><dt>Dirección</dt><dd><?= e($vigente['direccion']) ?></dd></div><?php endif; ?>
                                    <div><dt>Coordenadas</dt><dd><?php if ($vigente['latitud'] !== null): ?>
                                        <?= rtrim(rtrim($vigente['latitud'], '0'), '.') ?>, <?= rtrim(rtrim($vigente['longitud'], '0'), '.') ?>
                                        <a href="https://www.openstreetmap.org/?mlat=<?= e($vigente['latitud']) ?>&mlon=<?= e($vigente['longitud']) ?>#map=18/<?= e($vigente['latitud']) ?>/<?= e($vigente['longitud']) ?>" target="_blank" rel="noopener" class="pc-color ml-1"><i class="la la-map"></i> Ver en mapa</a>
                                        <?php else: ?>—<?php endif; ?></dd></div>
                                    <div><dt>Altitud</dt><dd><?= $vigente['altitud'] !== null ? number_format((float) $vigente['altitud'], 1) . ' msnm' : '—' ?></dd></div>
                                <?php elseif ($vigente['numero_economico']): ?>
                                    <div><dt>Unidad</dt><dd><?= e($vigente['numero_economico'] . ' · ' . $vigente['unidad']) ?></dd></div>
                                <?php endif; ?>
                                <?php if ($vigente['observaciones']): ?><div class="pc-dat-ficha__ancho"><dt>Observaciones</dt><dd><?= e($vigente['observaciones']) ?></dd></div><?php endif; ?>
                                <?php if ($vigente['documento']): ?><div><dt>Documento de soporte</dt><dd><a href="<?= url('dat/archivo', ['tipo' => 'resguardo', 'id' => $vigente['id']]) ?>" target="_blank" rel="noopener" class="pc-color"><i class="la la-paperclip"></i> <?= e($vigente['documento_nombre']) ?></a></dd></div><?php endif; ?>
                            </dl>
                        </div>
                        <?php if ($vigente['foto']): $src = url('dat/archivo', ['tipo' => 'instalacion', 'id' => $vigente['id']]); ?>
                            <div class="col-lg-4 mb-3"><a href="<?= $src ?>" class="glightbox pc-dat-foto" data-type="image" data-title="Instalación · <?= e($eq['no_inventario']) ?>">
                                <img src="<?= $src ?>" alt="Foto de la instalación"></a><small class="text-muted">Foto de la instalación</small></div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if (!$baja): ?>
                <details class="pc-mtto-nuevo mt-2" id="form-resguardo" <?= $form === 'resguardo' ? 'open' : '' ?>>
                    <summary class="btn btn-pc m-btn m-btn--pill"><i class="la la-exchange"></i> Cambiar resguardo / Reubicar</summary>
                    <?php if ($form === 'resguardo' && $errores): ?><div class="alert alert-danger mt-3"><?php foreach ($errores as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>
                    <form method="post" action="<?= url('dat/resguardo') ?>#form-resguardo" enctype="multipart/form-data" class="mt-3 pc-dat-resguardo" novalidate>
                        <?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int) $eq['id'] ?>">
                        <?php if ($vigente): ?><p class="text-muted small">El resguardo actual se cerrará con la fecha de asignación del nuevo y pasará al historial.</p><?php endif; ?>
                        <div class="row">
                            <div class="col-md-4 form-group"><label>Tipo de asignación *</label>
                                <select name="tipo_asignacion" class="form-control m-input">
                                    <?php foreach (Dat::ASIGNACIONES as $k => $txt): ?><option value="<?= $k ?>" <?= $sel('tipo_asignacion', $k) ?>><?= e($txt) ?></option><?php endforeach; ?>
                                </select></div>
                            <div class="col-md-4 form-group pc-dat-si-sitio"><label>Sitio *</label>
                                <select name="sitio_id" class="form-control m-input">
                                    <option value="">Elige…</option>
                                    <?php foreach ($sitios as $s): ?><option value="<?= (int) $s['id'] ?>" <?= $sel('sitio_id', $s['id']) ?>><?= e($s['nombre']) ?></option><?php endforeach; ?>
                                    <option value="nuevo" <?= $sel('sitio_id', 'nuevo') ?>>+ Registrar sitio nuevo</option>
                                </select></div>
                            <div class="col-md-4 form-group pc-dat-si-unidad"><label>Unidad *</label>
                                <select name="unidad_id" class="form-control m-input">
                                    <option value="">Elige…</option>
                                    <?php foreach ($unidades as $un): ?><option value="<?= (int) $un['id'] ?>" <?= $sel('unidad_id', $un['id']) ?>><?= e($un['numero_economico'] . ' · ' . $un['descripcion']) ?></option><?php endforeach; ?>
                                </select></div>
                            <div class="col-md-4 form-group"><label>Fecha de asignación *</label>
                                <input type="date" name="fecha_asignacion" value="<?= $cv('fecha_asignacion', date('Y-m-d')) ?>" max="<?= date('Y-m-d') ?>" class="form-control m-input"></div>
                        </div>
                        <div class="row pc-dat-sitio-nuevo">
                            <div class="col-12"><p class="pc-dat-sub">Sitio nuevo</p></div>
                            <div class="col-md-5 form-group"><label>Nombre del sitio *</label><input name="sitio_nombre" value="<?= $cv('sitio_nombre') ?>" maxlength="150" class="form-control m-input"></div>
                            <div class="col-md-3 form-group"><label>Zona</label>
                                <select name="zona" class="form-control m-input"><option value="">—</option>
                                    <?php foreach (Dat::ZONAS as $k => $txt): ?><option value="<?= $k ?>" <?= $sel('zona', $k) ?>><?= e($txt) ?></option><?php endforeach; ?></select></div>
                            <div class="col-md-4 form-group"><label>Dirección / referencia</label><input name="sitio_direccion" value="<?= $cv('sitio_direccion') ?>" maxlength="250" class="form-control m-input"></div>
                            <div class="col-md-4 form-group"><label>Latitud</label><input name="latitud" value="<?= $cv('latitud') ?>" inputmode="decimal" class="form-control m-input" placeholder="14.9056"></div>
                            <div class="col-md-4 form-group"><label>Longitud</label><input name="longitud" value="<?= $cv('longitud') ?>" inputmode="decimal" class="form-control m-input" placeholder="-92.2633"></div>
                            <div class="col-md-4 form-group"><label>Altitud (msnm)</label><input name="altitud" value="<?= $cv('altitud') ?>" inputmode="decimal" class="form-control m-input"></div>
                        </div>
                        <div class="row">
                            <div class="col-md-4 form-group"><label>Nombre del resguardante <span class="pc-dat-req">*</span></label><input name="resguardante" value="<?= $cv('resguardante') ?>" maxlength="150" class="form-control m-input"></div>
                            <div class="col-md-4 form-group"><label>Cargo / institución</label><input name="cargo" value="<?= $cv('cargo') ?>" maxlength="150" class="form-control m-input"></div>
                            <div class="col-md-4 form-group"><label>Teléfono de contacto</label><input name="telefono" value="<?= $cv('telefono') ?>" maxlength="20" inputmode="tel" class="form-control m-input"></div>
                            <div class="col-md-4 form-group"><label>Estatus de la estación</label>
                                <select name="estatus" class="form-control m-input"><option value="">Sin cambio (<?= e(Dat::ESTATUS[$eq['estatus']][0]) ?>)</option>
                                    <?php foreach (Dat::ESTATUS as $k => [$txt]): if ($k === 'baja_definitiva' || $k === $eq['estatus']) continue; ?>
                                        <option value="<?= $k ?>" <?= $sel('estatus', $k) ?>><?= e($txt) ?></option><?php endforeach; ?></select></div>
                            <div class="col-md-8 form-group"><label>Motivo del cambio</label><input name="motivo" value="<?= $cv('motivo') ?>" maxlength="500" class="form-control m-input" placeholder="Instalación, reubicación, cambio de responsable..."></div>
                            <div class="col-12 form-group"><label>Observaciones</label><input name="observaciones" value="<?= $cv('observaciones') ?>" maxlength="500" class="form-control m-input"></div>
                            <div class="col-md-6 form-group"><label>Foto de la instalación</label><input type="file" name="foto" accept=".jpg,.jpeg,.png" class="form-control m-input"></div>
                            <div class="col-md-6 form-group"><label>Documento de soporte <small class="text-muted">(resguardo firmado, PDF o imagen)</small></label><input type="file" name="documento" accept=".pdf,.jpg,.jpeg,.png" class="form-control m-input"></div>
                        </div>
                        <button class="btn btn-pc m-btn m-btn--pill"><i class="la la-check"></i> Guardar resguardo</button>
                    </form>
                </details>
                <?php endif; ?>
            </div></div>

            <div class="m-portlet"><div class="m-portlet__body pc-portlet-pad">
                <h4 class="pc-subtitulo">Historial de resguardantes anteriores</h4>
                <?php if (!$anteriores): ?><p class="text-muted mb-0">Sin resguardos anteriores.</p><?php else: ?>
                <div class="table-responsive"><table class="table table-sm pc-tabla mb-0">
                    <thead><tr><th>Del</th><th>Al</th><th>Asignación</th><th>Ubicación</th><th>Resguardante</th><th>Cargo</th><th>Teléfono</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($anteriores as $r): ?>
                        <tr>
                            <td class="text-nowrap"><?= $fecha($r['fecha_asignacion']) ?></td>
                            <td class="text-nowrap"><?= $fecha($r['fecha_retiro']) ?></td>
                            <td><?= e(Dat::ASIGNACIONES[$r['tipo_asignacion']]) ?></td>
                            <td><?= e($r['sitio'] ?? ($r['numero_economico'] ? 'Unidad ' . $r['numero_economico'] : '—')) ?></td>
                            <td><?= e($r['resguardante'] ?: '—') ?></td>
                            <td><?= e($r['cargo'] ?: '—') ?></td>
                            <td class="text-nowrap"><?= e($r['telefono'] ?: '—') ?></td>
                            <td class="text-right text-nowrap">
                                <?php if ($r['foto']): ?><a href="<?= url('dat/archivo', ['tipo' => 'instalacion', 'id' => $r['id']]) ?>" class="glightbox pc-color" data-type="image" title="Foto de la instalación"><i class="la la-camera"></i></a><?php endif; ?>
                                <?php if ($r['documento']): ?><a href="<?= url('dat/archivo', ['tipo' => 'resguardo', 'id' => $r['id']]) ?>" target="_blank" rel="noopener" class="pc-color ml-2" title="Documento de soporte"><i class="la la-paperclip"></i></a><?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
                <?php endif; ?>
            </div></div>
        </div>

        <!-- ============ Bitácora de mantenimiento ============ -->
        <div class="tab-pane <?= $pest === 'mantenimiento' ? 'active' : '' ?>" id="pest-mantenimiento" role="tabpanel">
            <div class="m-portlet"><div class="m-portlet__body pc-portlet-pad">
                <div class="d-flex flex-wrap align-items-center mb-2">
                    <h4 class="pc-subtitulo m-0">Bitácora de mantenimiento</h4>
                    <a href="<?= url('dat/ficha', ['id' => $eq['id']]) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-pc m-btn m-btn--pill ml-auto"><i class="la la-file-pdf-o"></i> Descargar ficha técnica</a>
                </div>
                <?php if (!$baja): ?>
                <details class="pc-mtto-nuevo" id="form-mantenimiento" <?= $form === 'mantenimiento' ? 'open' : '' ?>>
                    <summary class="btn btn-pc m-btn m-btn--pill"><i class="la la-plus"></i> Nuevo reporte de servicio</summary>
                    <?php if ($form === 'mantenimiento' && $errores): ?><div class="alert alert-danger mt-3"><?php foreach ($errores as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>
                    <form method="post" action="<?= url('dat/mantenimiento') ?>#form-mantenimiento" enctype="multipart/form-data" class="mt-3" novalidate>
                        <?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int) $eq['id'] ?>">
                        <div class="row">
                            <div class="col-md-3 form-group"><label>Tipo *</label>
                                <select name="tipo" class="form-control m-input">
                                    <?php foreach (Dat::TIPOS_MTTO as $k => $txt): ?><option value="<?= $k ?>" <?= $sel('tipo', $k) ?>><?= e($txt) ?></option><?php endforeach; ?></select></div>
                            <div class="col-md-3 form-group"><label>Fecha del servicio *</label>
                                <input type="date" name="fecha_realizada" value="<?= $cv('fecha_realizada', date('Y-m-d')) ?>" max="<?= date('Y-m-d') ?>" class="form-control m-input"></div>
                            <div class="col-md-6 form-group"><label>Técnico responsable *</label><input name="tecnico" value="<?= $cv('tecnico') ?>" maxlength="150" class="form-control m-input"></div>
                            <div class="col-12 form-group"><label>Descripción de la falla o trabajo *</label>
                                <textarea name="descripcion" rows="3" maxlength="3000" class="form-control m-input"><?= $cv('descripcion') ?></textarea></div>
                            <div class="col-md-6 form-group"><label>Refacciones utilizadas</label><input name="refacciones" value="<?= $cv('refacciones') ?>" maxlength="500" class="form-control m-input"></div>
                            <div class="col-md-3 form-group"><label>Próxima fecha sugerida</label>
                                <input type="date" name="proxima_fecha" value="<?= $cv('proxima_fecha') ?>" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" class="form-control m-input"></div>
                            <div class="col-md-3 form-group"><label>Estatus después del servicio</label>
                                <select name="estatus" class="form-control m-input"><option value="">Sin cambio (<?= e(Dat::ESTATUS[$eq['estatus']][0]) ?>)</option>
                                    <?php foreach (Dat::ESTATUS as $k => [$txt]): if ($k === 'baja_definitiva' || $k === $eq['estatus']) continue; ?>
                                        <option value="<?= $k ?>" <?= $sel('estatus', $k) ?>><?= e($txt) ?></option><?php endforeach; ?></select></div>
                            <div class="col-md-6 form-group"><label>Observaciones</label><input name="observaciones" value="<?= $cv('observaciones') ?>" maxlength="500" class="form-control m-input"></div>
                            <div class="col-md-6 form-group"><label>Evidencia fotográfica * <small class="text-muted">(hasta <?= Dat::MAX_FOTOS ?> fotos)</small></label>
                                <input type="file" name="fotos[]" multiple accept=".jpg,.jpeg,.png" class="form-control m-input"></div>
                        </div>
                        <button class="btn btn-pc m-btn m-btn--pill"><i class="la la-check"></i> Guardar reporte</button>
                    </form>
                </details>
                <?php endif; ?>

                <?php if (!$mttos): ?><p class="text-muted mt-3 mb-0">Sin servicios registrados.</p><?php endif; ?>
                <?php foreach ($mttos as $m): ?>
                    <div class="pc-mtto">
                        <span class="pc-mtto__fecha"><b><?= $fecha($m['fecha_realizada']) ?></b>
                            <span class="m-badge m-badge--<?= $m['tipo'] === 'correctivo' ? 'warning' : 'info' ?>"><?= e(Dat::TIPOS_MTTO[$m['tipo']] ?? ucfirst($m['tipo'])) ?></span></span>
                        <span class="pc-mtto__txt"><span style="white-space:pre-line"><?= e($m['descripcion']) ?></span>
                            <small><?= $m['refacciones'] ? 'Refacciones: ' . e($m['refacciones']) . ' · ' : '' ?>Técnico: <?= e($m['tecnico'] ?: '—') ?>
                                <?= $m['proxima_fecha'] ? ' · próximo servicio sugerido: <b>' . $fecha($m['proxima_fecha']) . '</b>' : '' ?> · capturó <?= e($m['usuario'] ?? '—') ?></small>
                            <?php if ($m['observaciones']): ?><small><?= e($m['observaciones']) ?></small><?php endif; ?>
                            <?php if ($m['fotos']): ?><span class="pc-dat-miniaturas">
                                <?php foreach ($m['fotos'] as $f): $src = url('dat/archivo', ['tipo' => 'foto', 'id' => $f['id']]); ?>
                                    <a href="<?= $src ?>" class="glightbox" data-gallery="mtto<?= (int) $m['id'] ?>" data-type="image"><img src="<?= $src ?>" alt="" loading="lazy"></a>
                                <?php endforeach; ?></span><?php endif; ?></span>
                    </div>
                <?php endforeach; ?>
            </div></div>
        </div>
    </div>

    <?php require __DIR__ . '/_modales.php'; ?>
</div>
