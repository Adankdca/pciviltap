<?php
/**
 * Expediente de un equipo (estación PCIVILTAP o radio VHF), con el mismo orden que la ficha de Eventos:
 * barra del código, datos del equipo + control, tarjetas de las secciones y cada sección con su encabezado.
 * Variables: $eq, $vigente, $anteriores, $mttos, $sitios, $unidades, $otros_en_sitio, $errores, $c (lo capturado), $form,
 *            $puedeCorregirMtto (director de la DAT o administrador: corrige servicios realizados)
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
// Corrección de un servicio realizado que volvió con errores: lo capturado va a ese formulario, no al de servicio nuevo
$cm = $form === 'corregir_mtto' ? $c : [];
if ($form === 'corregir_mtto') $c = [];
$puedeCorregirMtto = $puedeCorregirMtto ?? false;
$ccv = fn($k) => e((string) ($cc[$k] ?? ''));
$cv = fn($k, $def = '') => e((string) ($c[$k] ?? $def));
$sel = fn($k, $val) => (string) ($c[$k] ?? '') === (string) $val ? 'selected' : '';
$fecha = fn($f) => $f ? date('d/m/Y', strtotime($f)) : '—';
$volver = 'estacion';
$vhf = $eq['seccion'] === 'vhf';
$secModal = $eq['seccion'];
$estatusSec = Dat::estatusDe($eq['seccion']);
$tipoTxt = Dat::nombreTipo($eq);
$realizados = array_values(array_filter($mttos, fn($m) => $m['estado'] === 'realizado'));
$programados = array_reverse(array_values(array_filter($mttos, fn($m) => $m['estado'] === 'programado')));   // el más cercano primero
$ultimo = $realizados[0] ?? null;
$hoy = date('Y-m-d');
$proximo = ($ultimo && $ultimo['proxima_fecha'] && !$baja) ? $ultimo['proxima_fecha'] : null;
$fotosPos = $vhf ? Dat::fotosPara($eq['tipo']) : [];
$ubicacion = $vigente ? ($vigente['sitio'] ?? (Dat::ASIGNACIONES[$vigente['tipo_asignacion']] . ($vigente['numero_economico'] ? ' ' . $vigente['numero_economico'] : ''))) : null;
/* clave => [título, ícono, para qué sirve, registros, texto del estado] */
$secciones = [
    'sec-resguardo'     => ['Resguardo actual', 'la-user', 'Responsable, sitio, coordenadas y foto de la instalación', $vigente ? 1 : 0, $vigente ? 'Vigente desde ' . $fecha($vigente['fecha_asignacion']) : ($baja ? 'Sin resguardo (baja)' : 'Sin asignar')],
    'sec-anteriores'    => ['Resguardantes anteriores', 'la-users', 'Quién lo tuvo y dónde ha estado (trazabilidad)', count($anteriores), count($anteriores) . ' registro(s)'],
    'sec-mantenimiento' => [$vhf ? 'Mantenimiento' : 'Bitácora de mantenimiento', 'la-wrench',
                            $vhf ? 'Inspecciones, mantenimientos realizados y programados' : 'Servicios preventivos y correctivos con evidencia',
                            count($mttos), count($realizados) . ' realizado(s)' . ($programados ? ' · ' . count($programados) . ' programado(s)' : '')],
];
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <a href="<?= url('dat', ['tab' => $eq['seccion']]) ?>" class="pc-volver"><i class="la la-arrow-left"></i> Volver a <?= $vhf ? 'Infraestructura VHF' : 'PCIVILTAP' ?></a>

    <!-- Barra del código -->
    <div class="pc-bit-folio">
        <span class="pc-bit-folio__num"><?= e(mb_strtoupper($tipoTxt)) ?>: <?= e($eq['no_inventario']) ?></span>
        <span><small>Equipo:</small> <?= e(trim(($eq['marca'] ?? '') . ' ' . ($eq['modelo'] ?? ''))) ?: 'Sin marca ni modelo' ?></span>
        <?php if ($vhf): ?>
            <span><small>Dictamen:</small> <?= Dat::dictamen($eq['dictamen']) ?></span>
        <?php else: ?>
            <span><small>MAC:</small> <?= $eq['mac_address'] ? '<span class="pc-dat-mac">' . e($eq['mac_address']) . '</span>' : '—' ?></span>
        <?php endif; ?>
        <span><small>Estatus:</small> <?= Dat::estatus($eq['estatus']) ?></span>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="pc-bit-card pc-bit-card--marca pc-bit-card--par">
                <h4 class="pc-bit-card__tit">Datos del equipo</h4>
                <dl class="pc-bit-resumen">
                    <dt>No. de inventario</dt><dd><strong><?= e($eq['no_inventario']) ?></strong></dd>
                    <?php if ($vhf): ?><dt>Tipo de equipo</dt><dd><?= e($tipoTxt) ?></dd><?php endif; ?>
                    <dt>Marca / modelo</dt><dd><?= e(trim(($eq['marca'] ?? '') . ' ' . ($eq['modelo'] ?? ''))) ?: '<span class="text-muted">No se registró</span>' ?></dd>
                    <dt>Número de serie</dt><dd><?= $eq['numero_serie'] ? e($eq['numero_serie']) : '<span class="text-muted">No se registró</span>' ?></dd>
                    <?php if ($vhf): ?>
                        <dt>Frecuencias programadas</dt><dd><?= $eq['frecuencias'] ? e($eq['frecuencias']) : '<span class="text-muted">No se registraron</span>' ?></dd>
                    <?php else: ?>
                        <dt>MAC Address</dt><dd><?= $eq['mac_address'] ? '<span class="pc-dat-mac">' . e($eq['mac_address']) . '</span>' : '<span class="text-muted">No se registró</span>' ?></dd>
                    <?php endif; ?>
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
                    <?php if ($vhf): ?><dt>Dictamen actual</dt><dd><?= Dat::dictamen($eq['dictamen']) ?></dd><?php endif; ?>
                    <dt>Ubicación</dt><dd><?= $ubicacion ? e($ubicacion) : '<span class="text-muted">' . ($vhf ? 'Pendiente de asignar' : 'Sin resguardo') . '</span>' ?></dd>
                    <dt><?= $vhf ? 'Última inspección' : 'Último servicio' ?></dt><dd><?= $ultimo ? $fecha($ultimo['fecha_realizada']) : '<span class="text-muted">Sin servicios</span>' ?></dd>
                    <?php if ($vhf && $programados): $pf = $programados[0]['fecha_programada']; ?>
                        <dt>Programado</dt><dd><span class="<?= $pf < $hoy ? 'text-danger' : '' ?>"><?= $fecha($pf) . ($pf < $hoy ? ' · vencido' : '') ?></span></dd>
                    <?php else: ?>
                        <dt>Próximo servicio</dt><dd><?= $proximo ? '<span class="' . ($proximo < $hoy ? 'text-danger' : '') . '">' . $fecha($proximo) . ($proximo < $hoy ? ' · vencido' : '') . '</span>' : '<span class="text-muted">—</span>' ?></dd>
                    <?php endif; ?>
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
    <!-- Tarjetas de las secciones: funcionan como pestañas (al dar clic se muestra solo esa sección) -->
    <?php $tabInicial = in_array($form, ['mantenimiento', 'corregir_mtto'], true) ? 'sec-mantenimiento' : 'sec-resguardo'; ?>
    <div class="pc-bit-partes pc-dat-partes" data-tab-inicial="<?= $tabInicial ?>" data-forzar="<?= $form ? '1' : '' ?>">
        <?php foreach ($secciones as $k => [$txt, $ico, $para, $n, $estado]): ?>
            <a href="#<?= $k ?>" class="pc-bit-pcard pc-dat-tab <?= $n ? 'is-ok' : '' ?> <?= $k === $tabInicial ? 'is-tab-activa' : '' ?>" data-tab="<?= $k ?>">
                <div class="pc-bit-pcard__cab">
                    <i class="la <?= $ico ?>"></i>
                    <div><b><?= $txt ?></b></div>
                    <?php if ($n && $k !== 'sec-resguardo'): ?><span class="pc-bit-pcard__num"><?= $n ?></span><?php endif; ?>
                </div>
                <p><?= $para ?></p>
                <div class="pc-bit-pcard__pie">
                    <span class="pc-bit-estado <?= $n ? 'pc-bit-estado--ok' : 'pc-bit-estado--captura' ?>"><?= $n ? '<i class="la la-check-circle"></i> ' : '' ?><?= e($estado) ?></span>
                    <span class="pc-color small pc-dat-tab__ver"><span class="pc-dat-tab__txt-ver">Ver</span><span class="pc-dat-tab__txt-abierto">Abierto</span> <i class="la la-angle-down"></i></span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Resguardo actual -->
    <section class="pc-bit-sec pc-dat-tabsec" id="sec-resguardo">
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
                        <button type="button" class="btn btn-sm btn-outline-pc m-btn m-btn--pill ml-auto pc-dat-cerrar"><i class="la la-close"></i> Cancelar</button></div>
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
                        <button type="button" class="btn btn-sm btn-outline-pc m-btn m-btn--pill ml-auto pc-dat-cerrar"><i class="la la-close"></i> Cancelar</button></div>
                <?php if ($form === 'resguardo' && $errores): ?><div class="alert alert-danger"><?php foreach ($errores as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>
                <form method="post" action="<?= url('dat/resguardo') ?>#form-resguardo" enctype="multipart/form-data" class="pc-dat-resguardo" novalidate>
                    <?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int) $eq['id'] ?>">
                    <?php if ($vigente): ?><p class="text-muted small">El resguardo actual se cerrará con la fecha de asignación del nuevo y pasará al historial.</p><?php endif; ?>
                    <div class="row">
                        <div class="col-md-4 form-group"><label>Tipo de asignación *</label>
                            <select name="tipo_asignacion" class="form-control m-input">
                                <?php foreach (Dat::ASIGNACIONES as $k => $txt): ?><option value="<?= $k ?>" <?= $sel('tipo_asignacion', $k) ?>><?= e($txt) ?></option><?php endforeach; ?>
                            </select></div>
                        <div class="col-md-4 form-group pc-dat-si-sitio"><label><span class="pc-dat-lbl-sitio">Sitio *</span></label>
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
                            <select name="estatus" class="form-control m-input"><option value="">Sin cambio (<?= e($estatusSec[$eq['estatus']][0]) ?>)</option>
                                <?php foreach ($estatusSec as $k => [$txt]): if ($k === 'baja_definitiva' || $k === $eq['estatus']) continue; ?>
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
    <section class="pc-bit-sec pc-dat-tabsec" id="sec-anteriores">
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

    <!-- Mantenimiento -->
    <section class="pc-bit-sec pc-dat-tabsec" id="sec-mantenimiento">
        <header class="pc-bit-sec__cab">
            <i class="la la-wrench"></i><h4><?= $vhf ? 'Mantenimiento' : 'Bitácora de mantenimiento' ?></h4>
            <span class="pc-dat-cab-cuenta"><?= count($realizados) ?></span>
            <span class="ml-auto"></span>
            <?php if (!$baja): ?><button type="button" class="btn btn-sm pc-dat-btn-cab pc-dat-abrir pc-dat-nuevo-mtto" data-abrir="#form-mantenimiento"><i class="la la-plus"></i> <?= $vhf ? 'Nueva inspección o mantenimiento' : 'Nuevo servicio' ?></button><?php endif; ?>
            <a href="<?= url('dat/ficha', ['id' => $eq['id']]) ?>" target="_blank" rel="noopener" class="btn btn-sm pc-dat-btn-cab"><i class="la la-file-pdf-o"></i> Ficha técnica</a>
        </header>
        <div class="pc-bit-sec__body">
            <?php if (!$baja): ?>
            <details class="pc-mtto-nuevo pc-dat-form" id="form-mantenimiento" <?= $form === 'mantenimiento' ? 'open' : '' ?>>
                <summary class="d-none">Nuevo reporte de servicio</summary>
                <div class="pc-dat-caja">
                    <div class="d-flex align-items-center mb-2"><p class="pc-dat-sub m-0 pc-dat-mtto-titulo"><?= $vhf ? 'Nueva inspección o mantenimiento' : 'Nuevo reporte de servicio' ?></p>
                        <button type="button" class="btn btn-sm btn-outline-pc m-btn m-btn--pill ml-auto pc-dat-cerrar"><i class="la la-close"></i> Cancelar</button></div>
                <?php if ($form === 'mantenimiento' && $errores): ?><div class="alert alert-danger"><?php foreach ($errores as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>
                <form method="post" action="<?= url('dat/mantenimiento') ?>#form-mantenimiento" enctype="multipart/form-data" novalidate class="<?= $vhf ? 'pc-dat-mtto-vhf' : '' ?>">
                    <?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int) $eq['id'] ?>">
                    <?php if ($vhf): $modo = (string) ($c['modo'] ?? 'inspeccion'); ?>
                        <input type="hidden" name="mtto_id" value="<?= $cv('mtto_id') ?>">
                        <div class="pc-dat-modos">
                            <?php foreach (Dat::MODOS_VHF as $k => $txt): ?>
                                <label class="pc-dat-modo"><input type="radio" name="modo" value="<?= $k ?>" <?= $modo === $k ? 'checked' : '' ?>> <span><?= e($txt) ?></span></label>
                            <?php endforeach; ?>
                        </div>
                        <p class="small text-muted pc-dat-realiza-aviso" <?= ($c['mtto_id'] ?? '') ? '' : 'hidden' ?>><i class="la la-info-circle"></i> Registrando como realizado el servicio programado.</p>
                    <?php endif; ?>
                    <div class="row">
                        <div class="col-md-3 form-group pc-dat-m pc-dat-m--mantenimiento pc-dat-m--programar"><label>Tipo de mantenimiento *</label>
                            <select name="tipo" class="form-control m-input">
                                <?php foreach (Dat::TIPOS_MTTO as $k => $txt): ?><option value="<?= $k ?>" <?= $sel('tipo', $k) ?>><?= e($txt) ?></option><?php endforeach; ?></select></div>
                        <div class="col-md-3 form-group pc-dat-m pc-dat-m--inspeccion pc-dat-m--mantenimiento"><label>Fecha realizada *</label>
                            <input type="date" name="fecha_realizada" value="<?= $cv('fecha_realizada', date('Y-m-d')) ?>" max="<?= date('Y-m-d') ?>" class="form-control m-input"></div>
                        <?php if ($vhf): ?>
                            <div class="col-md-3 form-group pc-dat-m pc-dat-m--programar"><label>Fecha programada *</label>
                                <input type="date" name="fecha_programada" value="<?= $cv('fecha_programada') ?>" min="<?= date('Y-m-d') ?>" class="form-control m-input"></div>
                        <?php endif; ?>
                        <div class="col-md-6 form-group"><label class="pc-dat-lbl-tecnico"><?= $vhf ? 'Técnico inspector' : 'Técnico responsable' ?> <span class="pc-dat-req-tec">*</span></label><input name="tecnico" value="<?= $cv('tecnico') ?>" maxlength="150" class="form-control m-input"></div>
                        <div class="col-12 form-group"><label class="pc-dat-lbl-desc"><?= $vhf ? 'Descripción del trabajo' : 'Descripción de la falla o trabajo *' ?></label>
                            <textarea name="descripcion" rows="3" maxlength="3000" class="form-control m-input"><?= $cv('descripcion') ?></textarea></div>
                    </div>
                    <?php if ($vhf): ?>
                        <div class="pc-dat-m pc-dat-m--inspeccion pc-dat-m--mantenimiento">
                            <p class="pc-dat-sub">Evaluación de componentes</p>
                            <div class="row">
                                <?php foreach (Dat::COMPONENTES as $k => $txt): ?>
                                    <div class="col-md-3 form-group"><label><?= e($txt) ?> *</label>
                                        <select name="comp_<?= $k ?>" class="form-control m-input"><option value="">Elige…</option>
                                            <?php foreach (Dat::DICTAMENES as $dk => [$dtxt]): ?><option value="<?= $dk ?>" <?= $sel('comp_' . $k, $dk) ?>><?= e($dtxt) ?></option><?php endforeach; ?></select></div>
                                <?php endforeach; ?>
                                <div class="col-md-3 form-group"><label><b>Dictamen resultante *</b></label>
                                    <select name="dictamen" class="form-control m-input pc-dat-dictamen-sel"><option value="">Elige…</option>
                                        <?php foreach (Dat::DICTAMENES as $dk => [$dtxt]): ?><option value="<?= $dk ?>" <?= $sel('dictamen', $dk) ?>><?= e($dtxt) ?></option><?php endforeach; ?></select></div>
                            </div>
                            <p class="pc-dat-sub">Evidencia fotográfica <small class="text-muted font-weight-normal">(4 fotografías obligatorias · <?= e($tipoTxt) ?>)</small></p>
                            <div class="row">
                                <?php foreach ($fotosPos as $pos => $txt): ?>
                                    <div class="col-md-3 form-group"><label><?= e($txt) ?> *</label><input type="file" name="foto_<?= $pos ?>" accept=".jpg,.jpeg,.png" class="form-control m-input"></div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    <div class="row">
                        <div class="col-md-6 form-group pc-dat-m pc-dat-m--inspeccion pc-dat-m--mantenimiento"><label><?= $vhf ? 'Repuestos utilizados' : 'Refacciones utilizadas' ?></label><input name="refacciones" value="<?= $cv('refacciones') ?>" maxlength="500" class="form-control m-input"></div>
                        <div class="col-md-3 form-group pc-dat-m pc-dat-m--inspeccion pc-dat-m--mantenimiento"><label>Próxima fecha sugerida</label>
                            <input type="date" name="proxima_fecha" value="<?= $cv('proxima_fecha') ?>" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" class="form-control m-input"></div>
                        <div class="col-md-3 form-group pc-dat-m pc-dat-m--inspeccion pc-dat-m--mantenimiento"><label>Estatus después del servicio</label>
                            <select name="estatus" class="form-control m-input"><option value="">Sin cambio (<?= e($estatusSec[$eq['estatus']][0]) ?>)</option>
                                <?php foreach ($estatusSec as $k => [$txt]): if ($k === 'baja_definitiva' || $k === $eq['estatus']) continue; ?>
                                    <option value="<?= $k ?>" <?= $sel('estatus', $k) ?>><?= e($txt) ?></option><?php endforeach; ?></select></div>
                        <div class="col-md-6 form-group"><label>Observaciones</label><input name="observaciones" value="<?= $cv('observaciones') ?>" maxlength="500" class="form-control m-input"></div>
                        <?php if (!$vhf): ?>
                            <div class="col-md-6 form-group"><label>Evidencia fotográfica * <small class="text-muted">(hasta <?= Dat::MAX_FOTOS ?> fotos)</small></label>
                                <input type="file" name="fotos[]" multiple accept=".jpg,.jpeg,.png" class="form-control m-input"></div>
                        <?php endif; ?>
                    </div>
                    <button class="btn btn-pc m-btn m-btn--pill"><i class="la la-check"></i> <span class="pc-dat-btn-guardar"><?= $vhf ? 'Guardar' : 'Guardar reporte' ?></span></button>
                </form>
            </div>
                </details>
            <?php endif; ?>

            <?php if ($programados): ?>
                <p class="pc-dat-sub mt-2">Programados</p>
                <div class="table-responsive mb-3">
                    <table class="table pc-bit-tabla mb-0">
                        <thead><tr><th>Fecha programada</th><th>Tipo</th><th>Trabajo</th><th>Técnico</th><th class="text-right">Acciones</th></tr></thead>
                        <tbody>
                        <?php foreach ($programados as $m): $venc = $m['fecha_programada'] < $hoy; ?>
                            <tr class="<?= $venc ? 'pc-dat-vencido' : '' ?>">
                                <td class="text-nowrap"><b><?= $fecha($m['fecha_programada']) ?></b><?= $venc ? '<small class="d-block text-danger">vencido</small>' : '' ?></td>
                                <td><?= e(Dat::TIPOS_SERVICIO[$m['tipo']] ?? $m['tipo']) ?></td>
                                <td><?= e($m['descripcion']) ?></td>
                                <td><?= e($m['tecnico'] ?? '—') ?></td>
                                <td class="text-right text-nowrap">
                                    <?php if (!$baja): ?>
                                        <button type="button" class="btn btn-sm btn-pc m-btn m-btn--pill pc-dat-realizar" data-id="<?= (int) $m['id'] ?>" data-tipo="<?= e($m['tipo']) ?>"
                                                data-tecnico="<?= e($m['tecnico'] ?? '') ?>" data-desc="<?= e($m['descripcion']) ?>"><i class="la la-check"></i> Registrar realizado</button>
                                        <form method="post" action="<?= url('dat/programado-quitar') ?>" class="d-inline" onsubmit="return confirm('¿Cancelar el servicio programado del <?= $fecha($m['fecha_programada']) ?>?')">
                                            <?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int) $eq['id'] ?>"><input type="hidden" name="mtto_id" value="<?= (int) $m['id'] ?>">
                                            <button class="btn btn-sm btn-link text-danger" title="Cancelar programado"><i class="la la-trash"></i></button></form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <?php if ($vhf && $realizados): ?><p class="pc-dat-sub mt-2">Historial realizado</p><?php endif; ?>
            <?php if (!$realizados): ?><p class="text-muted mt-3 mb-0"><?= $vhf ? 'Sin inspecciones ni mantenimientos realizados.' : 'Sin servicios registrados.' ?></p><?php endif; ?>
            <?php foreach ($realizados as $m):
                $mid = (int) $m['id'];
                $enError = $form === 'corregir_mtto' && (int) ($cm['mtto_id'] ?? 0) === $mid;
                $mv = $enError ? $cm : $m;                     // valores del formulario de corrección
                $mval = fn($k) => e((string) ($mv[$k] ?? '')); ?>
              <div class="pc-dat-mtto-item" id="mtto-<?= $mid ?>">
                <div class="pc-mtto">
                    <span class="pc-mtto__fecha"><b><?= $fecha($m['fecha_realizada']) ?></b>
                        <span class="pc-dat-est pc-dat-est--<?= $m['tipo'] === 'correctivo' ? 'warning' : ($m['tipo'] === 'rutina' ? 'metal' : 'info') ?>"><?= e($m['tipo'] === 'rutina' ? 'Inspección' : (Dat::TIPOS_SERVICIO[$m['tipo']] ?? ucfirst($m['tipo']))) ?></span>
                        <?php if ($m['dictamen']): ?><span class="d-block mt-1"><?= Dat::dictamen($m['dictamen']) ?></span><?php endif; ?></span>
                    <span class="pc-mtto__txt"><span style="white-space:pre-line"><?= e($m['descripcion']) ?></span>
                        <?php if ($m['componentes']): ?><small class="pc-dat-comps">
                            <?php foreach (Dat::COMPONENTES as $k => $txt): if (!isset($m['componentes'][$k])) continue; ?>
                                <span><?= e($txt) ?>: <b class="pc-dat-comp--<?= e($m['componentes'][$k]) ?>"><?= e(Dat::DICTAMENES[$m['componentes'][$k]][0]) ?></b></span>
                            <?php endforeach; ?></small><?php endif; ?>
                        <small><?= $m['refacciones'] ? ($vhf ? 'Repuestos: ' : 'Refacciones: ') . e($m['refacciones']) . ' · ' : '' ?><?= $vhf ? 'Técnico inspector' : 'Técnico' ?>: <?= e($m['tecnico'] ?: '—') ?>
                            <?= $m['proxima_fecha'] ? ' · próximo servicio sugerido: <b>' . $fecha($m['proxima_fecha']) . '</b>' : '' ?> · capturó <?= e($m['usuario'] ?? '—') ?></small>
                        <?php if ($m['observaciones']): ?><small><?= e($m['observaciones']) ?></small><?php endif; ?>
                        <?php if ($m['fotos']): ?><span class="pc-dat-miniaturas">
                            <?php foreach ($m['fotos'] as $f): $src = url('dat/archivo', ['tipo' => 'foto', 'id' => $f['id']]);
                                $posTxt = $f['posicion'] ? ucfirst($f['posicion']) : ''; ?>
                                <a href="<?= $src ?>" class="glightbox pc-dat-foto-pos" data-gallery="mtto<?= (int) $m['id'] ?>" data-type="image" data-title="<?= e($posTxt) ?>"><img src="<?= $src ?>" alt="<?= e($posTxt) ?>" loading="lazy"><?= $posTxt ? '<em>' . e($posTxt) . '</em>' : '' ?></a>
                            <?php endforeach; ?></span><?php endif; ?>
                        <?php if ($m['cambios']): $nc = count(array_unique(array_column($m['cambios'], 'creado_en'))); ?>
                            <details class="pc-dat-cambios"><summary><i class="la la-history"></i> Modificado <?= $nc ?> <?= $nc === 1 ? 'vez' : 'veces' ?> · ver cambios</summary>
                                <ul>
                                    <?php foreach ($m['cambios'] as $cb):
                                        $campo = $cb['campo'] === 'tecnico' && $vhf ? 'Técnico inspector' : ($cb['campo'] === 'refacciones' && $vhf ? 'Repuestos' : (Dat::CAMPOS_CORREGIBLES[$cb['campo']] ?? $cb['campo']));
                                        $fmt = function ($x) use ($cb) {
                                            if ($x === null || $x === '') return '<em>(vacío)</em>';
                                            if ($cb['campo'] === 'proxima_fecha') return e(date('d/m/Y', strtotime($x)));
                                            return '“' . e($x) . '”';
                                        }; ?>
                                        <li><span><?= date('d/m/Y H:i', strtotime($cb['creado_en'])) ?> · <?= e($cb['usuario'] ?? '—') ?></span>
                                            <?php if ($cb['campo'] === 'fotos'): ?><b><?= e($cb['despues']) ?></b>
                                            <?php else: ?><b><?= e($campo) ?>:</b> <?= $fmt($cb['antes']) ?> → <?= $fmt($cb['despues']) ?><?php endif; ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </details>
                        <?php endif; ?></span>
                    <?php if ($puedeCorregirMtto && !$baja): ?>
                        <span class="pc-dat-mtto-acc"><button type="button" class="btn btn-sm btn-outline-pc m-btn m-btn--pill pc-dat-abrir" data-abrir="#corr-<?= $mid ?>"><i class="la la-pencil"></i> Editar</button></span>
                    <?php endif; ?>
                </div>
                <?php if ($puedeCorregirMtto && !$baja): ?>
                    <details class="pc-dat-form pc-dat-corr" id="corr-<?= $mid ?>" <?= $enError ? 'open' : '' ?>>
                        <summary class="d-none">Editar servicio</summary>
                        <div class="d-flex align-items-center mb-2"><p class="pc-dat-sub m-0"><i class="la la-pencil"></i> Corregir servicio del <?= $fecha($m['fecha_realizada']) ?></p>
                            <button type="button" class="btn btn-sm btn-outline-pc m-btn m-btn--pill ml-auto pc-dat-cerrar"><i class="la la-close"></i> Cancelar</button></div>
                        <p class="small text-muted"><i class="la la-lock"></i> La fecha, el tipo<?= $vhf ? ', el dictamen y los componentes' : '' ?> no se pueden cambiar. Las fotos originales se conservan; solo se pueden agregar nuevas. Cada cambio queda registrado con tu nombre.</p>
                        <?php if ($enError && $errores): ?><div class="alert alert-danger"><?php foreach ($errores as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>
                        <form method="post" action="<?= url('dat/mantenimiento-corregir') ?>" enctype="multipart/form-data" novalidate>
                            <?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int) $eq['id'] ?>"><input type="hidden" name="mtto_id" value="<?= $mid ?>">
                            <div class="row">
                                <div class="col-md-6 form-group"><label><?= $vhf ? 'Técnico inspector' : 'Técnico responsable' ?> *</label><input name="tecnico" value="<?= $mval('tecnico') ?>" maxlength="150" class="form-control m-input"></div>
                                <div class="col-md-6 form-group"><label>Próxima fecha sugerida</label><input type="date" name="proxima_fecha" value="<?= $mval('proxima_fecha') ?>" min="<?= e(date('Y-m-d', strtotime($m['fecha_realizada'] . ' +1 day'))) ?>" class="form-control m-input"></div>
                                <div class="col-12 form-group"><label>Descripción de la falla o trabajo *</label><textarea name="descripcion" rows="3" maxlength="3000" class="form-control m-input"><?= $mval('descripcion') ?></textarea></div>
                                <div class="col-md-6 form-group"><label><?= $vhf ? 'Repuestos utilizados' : 'Refacciones utilizadas' ?></label><input name="refacciones" value="<?= $mval('refacciones') ?>" maxlength="500" class="form-control m-input"></div>
                                <div class="col-md-6 form-group"><label>Observaciones</label><input name="observaciones" value="<?= $mval('observaciones') ?>" maxlength="500" class="form-control m-input"></div>
                                <div class="col-12 form-group"><label>Agregar fotos de evidencia <small class="text-muted">(opcional)</small></label>
                                    <input type="file" name="fotos[]" multiple accept="image/jpeg,image/png" class="form-control m-input"></div>
                            </div>
                            <button class="btn btn-pc m-btn m-btn--pill"><i class="la la-check"></i> Guardar cambios</button>
                        </form>
                    </details>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
        </div>
    </section>

    <?php require __DIR__ . '/_modales.php'; ?>
</div>
