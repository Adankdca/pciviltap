<?php
/**
 * Expediente de una estación PCIVILTAP, con el mismo orden que la ficha de Eventos:
 * barra del código, datos del equipo + control, tarjetas de las secciones y cada sección con su encabezado.
 * Variables: $eq, $vigente, $anteriores, $mttos, $sitios, $unidades, $otros_en_sitio, $errores, $c (lo capturado), $form
 */
$baja = $eq['estatus'] === 'baja_definitiva';
// $cc: valores del formulario "Editar datos" (lo capturado si volvió con errores; si no, el resguardo vigente y su sitio)
$cc = $form === 'corregir' ? $c : ($vigente ? [
    'resguardante' => $vigente['resguardante'], 'cargo' => $vigente['cargo'], 'telefono' => $vigente['telefono'],
    'observaciones' => $vigente['observaciones'], 'sitio_nombre' => $vigente['sitio'], 'zona' => $vigente['zona'],
    'sitio_direccion' => $vigente['direccion'],
    'latitud' => $vigente['latitud'] !== null ? (float) $vigente['latitud'] : '', 'longitud' => $vigente['longitud'] !== null ? (float) $vigente['longitud'] : '',
    'altitud' => $vigente['altitud'] !== null ? (float) $vigente['altitud'] : '',
] : []);
if ($form === 'corregir') $c = [];
$ccv = fn($k) => e((string) ($cc[$k] ?? ''));
$cv = fn($k, $def = '') => e((string) ($c[$k] ?? $def));
$sel = fn($k, $val) => (string) ($c[$k] ?? '') === (string) $val ? 'selected' : '';
$fecha = fn($f) => $f ? date('d/m/Y', strtotime($f)) : '—';
$volver = 'estacion';
$ultimo = $mttos[0] ?? null;
$hoy = date('Y-m-d');
$proximo = ($ultimo && $ultimo['proxima_fecha'] && !$baja) ? $ultimo['proxima_fecha'] : null;
$ubicacion = $vigente ? ($vigente['sitio'] ?? (Dat::ASIGNACIONES[$vigente['tipo_asignacion']] . ($vigente['numero_economico'] ? ' ' . $vigente['numero_economico'] : ''))) : null;
/* clave => [título, ícono, para qué sirve, registros, texto del estado] */
$secciones = [
    'sec-resguardo'     => ['Resguardo actual', 'la-user', 'Responsable, sitio, coordenadas y foto de la instalación', $vigente ? 1 : 0, $vigente ? 'Vigente desde ' . $fecha($vigente['fecha_asignacion']) : ($baja ? 'Sin resguardo (baja)' : 'Sin asignar')],
    'sec-anteriores'    => ['Resguardantes anteriores', 'la-users', 'Quién tuvo la estación y dónde estuvo', count($anteriores), count($anteriores) . ' registro(s)'],
    'sec-mantenimiento' => ['Bitácora de mantenimiento', 'la-wrench', 'Servicios preventivos y correctivos con evidencia', count($mttos), count($mttos) . ' servicio(s)'],
];
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <a href="<?= url('dat', ['tab' => 'pciviltap']) ?>" class="pc-volver"><i class="la la-arrow-left"></i> Volver a PCIVILTAP</a>

    <!-- Barra del código -->
    <div class="pc-bit-folio">
        <span class="pc-bit-folio__num">ESTACIÓN: <?= e($eq['no_inventario']) ?></span>
        <span><small>Equipo:</small> <?= e(trim(($eq['marca'] ?? '') . ' ' . ($eq['modelo'] ?? ''))) ?: 'Sin marca ni modelo' ?></span>
        <span><small>MAC:</small> <?= $eq['mac_address'] ? '<span class="pc-dat-mac">' . e($eq['mac_address']) . '</span>' : '—' ?></span>
        <span><small>Estatus:</small> <?= Dat::estatus($eq['estatus']) ?></span>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="pc-bit-card pc-bit-card--marca pc-bit-card--par">
                <h4 class="pc-bit-card__tit">Datos del equipo</h4>
                <dl class="pc-bit-resumen">
                    <dt>No. de inventario</dt><dd><strong><?= e($eq['no_inventario']) ?></strong></dd>
                    <dt>Marca / modelo</dt><dd><?= e(trim(($eq['marca'] ?? '') . ' ' . ($eq['modelo'] ?? ''))) ?: '<span class="text-muted">No se registró</span>' ?></dd>
                    <dt>Número de serie</dt><dd><?= $eq['numero_serie'] ? e($eq['numero_serie']) : '<span class="text-muted">No se registró</span>' ?></dd>
                    <dt>MAC Address</dt><dd><?= $eq['mac_address'] ? '<span class="pc-dat-mac">' . e($eq['mac_address']) . '</span>' : '<span class="text-muted">No se registró</span>' ?></dd>
                    <dt>Adquisición</dt><dd><?= $eq['fecha_adquisicion'] ? e(fecha_larga($eq['fecha_adquisicion'])) : '<span class="text-muted">No se registró</span>' ?></dd>
                    <dt>Observaciones</dt><dd style="white-space:pre-line"><?= $eq['observaciones'] ? e($eq['observaciones']) : '<span class="text-muted">Sin observaciones</span>' ?></dd>
                </dl>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="pc-bit-card pc-bit-card--par">
                <h4 class="pc-bit-card__tit">Estado y control</h4>
                <dl class="pc-bit-control">
                    <dt>Estatus</dt><dd><?= Dat::estatus($eq['estatus']) ?></dd>
                    <dt>Ubicación</dt><dd><?= $ubicacion ? e($ubicacion) : '<span class="text-muted">Sin resguardo</span>' ?></dd>
                    <dt>Último servicio</dt><dd><?= $ultimo ? $fecha($ultimo['fecha_realizada']) : '<span class="text-muted">Sin servicios</span>' ?></dd>
                    <dt>Próximo servicio</dt><dd><?= $proximo ? '<span class="' . ($proximo < $hoy ? 'text-danger' : '') . '">' . $fecha($proximo) . ($proximo < $hoy ? ' · vencido' : '') . '</span>' : '<span class="text-muted">—</span>' ?></dd>
                    <dt>Registro</dt><dd><?= date('d/m/Y', strtotime($eq['creado_en'])) ?></dd>
                </dl>
                <div class="pc-bit-control__acc">
                    <button type="button" class="btn btn-sm btn-outline-pc m-btn m-btn--pill pc-dat-historial" data-id="<?= (int) $eq['id'] ?>" data-titulo="<?= e($eq['no_inventario']) ?>"><i class="la la-history"></i> Ver historial</button>
                    <button type="button" class="btn btn-sm btn-outline-pc m-btn m-btn--pill pc-dat-estatus" data-id="<?= (int) $eq['id'] ?>" data-titulo="<?= e($eq['no_inventario']) ?>"
                            data-accion="<?= $baja ? 'reactivar' : 'cambiar' ?>" data-actual="<?= e($eq['estatus']) ?>"><i class="la la-exchange"></i> <?= $baja ? 'Reactivar' : 'Cambiar estatus' ?></button>
                    <a href="<?= url('dat/editar', ['id' => $eq['id']]) ?>" class="btn btn-sm btn-outline-pc m-btn m-btn--pill"><i class="la la-pencil"></i> Editar ficha</a>
                    <a href="<?= url('dat/ficha', ['id' => $eq['id']]) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-pc m-btn m-btn--pill"><i class="la la-file-pdf-o"></i> Ficha técnica PDF</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Tarjetas de las secciones -->
    <div class="pc-bit-partes pc-dat-partes">
        <?php foreach ($secciones as $k => [$txt, $ico, $para, $n, $estado]): ?>
            <a href="#<?= $k ?>" class="pc-bit-pcard <?= $n ? 'is-ok' : '' ?>">
                <div class="pc-bit-pcard__cab">
                    <i class="la <?= $ico ?>"></i>
                    <div><b><?= $txt ?></b></div>
                    <?php if ($n && $k !== 'sec-resguardo'): ?><span class="pc-bit-pcard__num"><?= $n ?></span><?php endif; ?>
                </div>
                <p><?= $para ?></p>
                <div class="pc-bit-pcard__pie">
                    <span class="pc-bit-estado <?= $n ? 'pc-bit-estado--ok' : 'pc-bit-estado--captura' ?>"><?= $n ? '<i class="la la-check-circle"></i> ' : '' ?><?= e($estado) ?></span>
                    <span class="pc-color small">Ver <i class="la la-angle-down"></i></span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Resguardo actual -->
    <section class="pc-bit-sec" id="sec-resguardo">
        <header class="pc-bit-sec__cab">
            <i class="la la-user"></i><h4>Resguardo actual</h4>
            <?php if ($vigente): ?><span class="pc-bit-estado pc-bit-estado--ok"><i class="la la-check-circle"></i> Vigente desde <?= $fecha($vigente['fecha_asignacion']) ?></span>
            <?php else: ?><span class="pc-bit-estado pc-bit-estado--captura"><?= $baja ? 'Sin resguardo (baja)' : 'Sin asignar' ?></span><?php endif; ?>
            <span class="ml-auto"></span>
            <?php if ($vigente): ?><button type="button" class="btn btn-sm pc-dat-btn-cab pc-dat-abrir" data-abrir="#form-corregir"><i class="la la-pencil"></i> Editar datos</button><?php endif; ?>
            <?php if (!$baja): ?><button type="button" class="btn btn-sm pc-dat-btn-cab pc-dat-abrir" data-abrir="#form-resguardo"><i class="la la-exchange"></i> <?= $vigente ? 'Cambiar / Reubicar' : 'Asignar resguardo' ?></button><?php endif; ?>
        </header>
        <div class="pc-bit-sec__body">
            <?php if (!$vigente): ?>
                <p class="text-muted"><?= $baja ? 'La estación está dada de baja: no tiene resguardo vigente.' : 'La estación aún no tiene resguardo. Asígnalo con "Asignar resguardo".' ?></p>
            <?php else: ?>
                <div class="row">
                    <?php $conMapa = $vigente['sitio'] && $vigente['latitud'] !== null; ?>
                    <div class="col-lg-<?= ($vigente['foto'] || $conMapa) ? '8' : '12' ?>">
                        <dl class="pc-dat-ficha">
                            <div><dt>Asignación</dt><dd><?= e(Dat::ASIGNACIONES[$vigente['tipo_asignacion']]) ?></dd></div>
                            <div><dt>Resguardante</dt><dd><?= e($vigente['resguardante'] ?: '—') ?></dd></div>
                            <div><dt>Cargo / institución</dt><dd><?= e($vigente['cargo'] ?: '—') ?></dd></div>
                            <div><dt>Teléfono</dt><dd><?= $vigente['telefono'] ? '<a href="tel:' . e($vigente['telefono']) . '">' . e($vigente['telefono']) . '</a>' : '—' ?></dd></div>
                            <?php if ($vigente['sitio']): ?>
                                <div><dt>Sitio</dt><dd><?= e($vigente['sitio']) ?><?= $vigente['zona'] ? ' · ' . e(Dat::ZONAS[$vigente['zona']]) : '' ?></dd></div>
                                <?php if ($vigente['direccion']): ?><div><dt>Dirección</dt><dd><?= e($vigente['direccion']) ?></dd></div><?php endif; ?>
                                <div><dt>Coordenadas</dt><dd><?php if ($vigente['latitud'] !== null): ?>
                                    <?= (float) $vigente['latitud'] ?>, <?= (float) $vigente['longitud'] ?>
                                    <a href="https://www.google.com/maps?q=<?= (float) $vigente['latitud'] ?>,<?= (float) $vigente['longitud'] ?>" target="_blank" rel="noopener" class="pc-color d-block"><i class="la la-map"></i> Abrir en Google Maps</a>
                                    <?php else: ?><span class="text-muted">Sin coordenadas · captúralas con "Editar datos"</span><?php endif; ?></dd></div>
                                <div><dt>Altitud</dt><dd><?= $vigente['altitud'] !== null ? number_format((float) $vigente['altitud'], 1) . ' msnm' : '—' ?></dd></div>
                            <?php elseif ($vigente['numero_economico']): ?>
                                <div><dt>Unidad</dt><dd><?= e($vigente['numero_economico'] . ' · ' . $vigente['unidad']) ?></dd></div>
                            <?php endif; ?>
                            <?php if ($vigente['observaciones']): ?><div class="pc-dat-ficha__ancho"><dt>Observaciones</dt><dd><?= e($vigente['observaciones']) ?></dd></div><?php endif; ?>
                            <?php if ($vigente['documento']): ?><div><dt>Documento de soporte</dt><dd><a href="<?= url('dat/archivo', ['tipo' => 'resguardo', 'id' => $vigente['id']]) ?>" target="_blank" rel="noopener" class="pc-color"><i class="la la-paperclip"></i> <?= e($vigente['documento_nombre']) ?></a></dd></div><?php endif; ?>
                        </dl>
                    </div>
                    <?php if ($vigente['foto'] || $conMapa): ?>
                        <div class="col-lg-4 mb-3">
                            <?php if ($conMapa): ?>
                                <div class="pc-dat-mapa pc-dat-mapa--ver" data-lat="<?= (float) $vigente['latitud'] ?>" data-lng="<?= (float) $vigente['longitud'] ?>" data-titulo="<?= e($vigente['sitio']) ?>"></div>
                                <small class="text-muted d-block mb-3">Ubicación del equipo</small>
                            <?php endif; ?>
                            <?php if ($vigente['foto']): $src = url('dat/archivo', ['tipo' => 'instalacion', 'id' => $vigente['id']]); ?>
                                <a href="<?= $src ?>" class="glightbox pc-dat-foto" data-type="image" data-title="Instalación · <?= e($eq['no_inventario']) ?>">
                                    <img src="<?= $src ?>" alt="Foto de la instalación"></a><small class="text-muted">Foto de la instalación</small>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($vigente): ?>
            <details class="pc-mtto-nuevo pc-dat-form mt-2" id="form-corregir" <?= $form === 'corregir' ? 'open' : '' ?>>
                <summary class="d-none">Editar datos</summary>
                <div class="pc-dat-caja">
                    <div class="d-flex align-items-center mb-2"><p class="pc-dat-sub m-0">Editar datos del resguardo actual</p>
                        <button type="button" class="btn btn-sm btn-link text-muted ml-auto pc-dat-cerrar">Cancelar</button></div>
                    <p class="text-muted small">Para corregir o completar datos del mismo responsable (teléfono, cargo, coordenadas…). Si cambia la persona o el lugar, usa "Cambiar resguardo / Reubicar" para que quede en el historial.</p>
                    <?php if ($form === 'corregir' && $errores): ?><div class="alert alert-danger"><?php foreach ($errores as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>
                    <form method="post" action="<?= url('dat/corregir') ?>#form-corregir" enctype="multipart/form-data" novalidate>
                        <?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int) $eq['id'] ?>">
                        <div class="row">
                            <div class="col-md-4 form-group"><label>Nombre del resguardante<?= $vigente['tipo_asignacion'] !== 'bodega' ? ' *' : '' ?></label><input name="resguardante" value="<?= $ccv('resguardante') ?>" maxlength="150" class="form-control m-input"></div>
                            <div class="col-md-4 form-group"><label>Cargo / institución</label><input name="cargo" value="<?= $ccv('cargo') ?>" maxlength="150" class="form-control m-input"></div>
                            <div class="col-md-4 form-group"><label>Teléfono de contacto</label><input name="telefono" value="<?= $ccv('telefono') ?>" maxlength="20" inputmode="tel" class="form-control m-input"></div>
                            <div class="col-12 form-group"><label>Observaciones</label><input name="observaciones" value="<?= $ccv('observaciones') ?>" maxlength="500" class="form-control m-input"></div>
                        </div>
                        <?php if ($vigente['sitio_id']): ?>
                            <p class="pc-dat-sub">Sitio</p>
                            <?php if ($otros_en_sitio): ?><div class="alert alert-info py-2 small">Este sitio también lo tienen <?= $otros_en_sitio ?> equipo(s) más: los cambios del sitio se verán en todos.</div><?php endif; ?>
                            <div class="row">
                                <div class="col-md-5 form-group"><label>Nombre del sitio *</label><input name="sitio_nombre" value="<?= $ccv('sitio_nombre') ?>" maxlength="150" class="form-control m-input"></div>
                                <div class="col-md-3 form-group"><label>Zona</label>
                                    <select name="zona" class="form-control m-input"><option value="">—</option>
                                        <?php foreach (Dat::ZONAS as $k => $txt): ?><option value="<?= $k ?>" <?= (string) ($cc['zona'] ?? '') === $k ? 'selected' : '' ?>><?= e($txt) ?></option><?php endforeach; ?></select></div>
                                <div class="col-md-4 form-group"><label>Dirección / referencia</label><input name="sitio_direccion" value="<?= $ccv('sitio_direccion') ?>" maxlength="250" class="form-control m-input"></div>
                            </div>
                            <?php $pk = ['lat' => $ccv('latitud'), 'lng' => $ccv('longitud'), 'alt' => $ccv('altitud')]; require __DIR__ . '/_mapa_picker.php'; ?>
                        <?php endif; ?>
                        <div class="row">
                            <div class="col-md-6 form-group"><label><?= $vigente['foto'] ? 'Reemplazar foto de la instalación' : 'Foto de la instalación' ?></label><input type="file" name="foto" accept=".jpg,.jpeg,.png" class="form-control m-input"></div>
                            <div class="col-md-6 form-group"><label><?= $vigente['documento'] ? 'Reemplazar documento de soporte' : 'Documento de soporte' ?> <small class="text-muted">(PDF o imagen)</small></label><input type="file" name="documento" accept=".pdf,.jpg,.jpeg,.png" class="form-control m-input"></div>
                        </div>
                        <button class="btn btn-pc m-btn m-btn--pill"><i class="la la-check"></i> Guardar datos</button>
                    </form>
                </div>
            </details>
            <?php endif; ?>

            <?php if (!$baja): ?>
            <details class="pc-mtto-nuevo pc-dat-form mt-2" id="form-resguardo" <?= $form === 'resguardo' ? 'open' : '' ?>>
                <summary class="d-none">Cambiar resguardo</summary>
                <div class="pc-dat-caja">
                    <div class="d-flex align-items-center mb-2"><p class="pc-dat-sub m-0"><?= $vigente ? 'Cambiar resguardo / Reubicar' : 'Asignar resguardo' ?></p>
                        <button type="button" class="btn btn-sm btn-link text-muted ml-auto pc-dat-cerrar">Cancelar</button></div>
                <?php if ($form === 'resguardo' && $errores): ?><div class="alert alert-danger"><?php foreach ($errores as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>
                <form method="post" action="<?= url('dat/resguardo') ?>#form-resguardo" enctype="multipart/form-data" class="pc-dat-resguardo" novalidate>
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
                        <div class="col-12"><?php $pk = ['lat' => $cv('latitud'), 'lng' => $cv('longitud'), 'alt' => $cv('altitud')]; require __DIR__ . '/_mapa_picker.php'; ?></div>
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
            </div>
                </details>
            <?php endif; ?>
        </div>
    </section>

    <!-- Resguardantes anteriores -->
    <section class="pc-bit-sec" id="sec-anteriores">
        <header class="pc-bit-sec__cab">
            <i class="la la-users"></i><h4>Resguardantes anteriores</h4>
            <span class="pc-dat-cab-cuenta"><?= count($anteriores) ?></span>
        </header>
        <div class="pc-bit-sec__body">
            <?php if (!$anteriores): ?><p class="text-muted mb-0">Sin resguardos anteriores.</p><?php else: ?>
            <div class="table-responsive"><table class="table pc-bit-tabla mb-0">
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
        </div>
    </section>

    <!-- Bitácora de mantenimiento -->
    <section class="pc-bit-sec" id="sec-mantenimiento">
        <header class="pc-bit-sec__cab">
            <i class="la la-wrench"></i><h4>Bitácora de mantenimiento</h4>
            <span class="pc-dat-cab-cuenta"><?= count($mttos) ?></span>
            <span class="ml-auto"></span>
            <?php if (!$baja): ?><button type="button" class="btn btn-sm pc-dat-btn-cab pc-dat-abrir" data-abrir="#form-mantenimiento"><i class="la la-plus"></i> Nuevo servicio</button><?php endif; ?>
            <a href="<?= url('dat/ficha', ['id' => $eq['id']]) ?>" target="_blank" rel="noopener" class="btn btn-sm pc-dat-btn-cab"><i class="la la-file-pdf-o"></i> Ficha técnica</a>
        </header>
        <div class="pc-bit-sec__body">
            <?php if (!$baja): ?>
            <details class="pc-mtto-nuevo pc-dat-form" id="form-mantenimiento" <?= $form === 'mantenimiento' ? 'open' : '' ?>>
                <summary class="d-none">Nuevo reporte de servicio</summary>
                <div class="pc-dat-caja">
                    <div class="d-flex align-items-center mb-2"><p class="pc-dat-sub m-0">Nuevo reporte de servicio</p>
                        <button type="button" class="btn btn-sm btn-link text-muted ml-auto pc-dat-cerrar">Cancelar</button></div>
                <?php if ($form === 'mantenimiento' && $errores): ?><div class="alert alert-danger"><?php foreach ($errores as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>
                <form method="post" action="<?= url('dat/mantenimiento') ?>#form-mantenimiento" enctype="multipart/form-data" novalidate>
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
            </div>
                </details>
            <?php endif; ?>

            <?php if (!$mttos): ?><p class="text-muted mt-3 mb-0">Sin servicios registrados.</p><?php endif; ?>
            <?php foreach ($mttos as $m): ?>
                <div class="pc-mtto">
                    <span class="pc-mtto__fecha"><b><?= $fecha($m['fecha_realizada']) ?></b>
                        <span class="pc-dat-est pc-dat-est--<?= $m['tipo'] === 'correctivo' ? 'warning' : 'info' ?>"><?= e(Dat::TIPOS_MTTO[$m['tipo']] ?? ucfirst($m['tipo'])) ?></span></span>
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
        </div>
    </section>

    <?php require __DIR__ . '/_modales.php'; ?>
</div>
