<?php
/**
 * Seguimiento del solicitante: estatus, lo que debe subir, documentos y historial.
 * Variables: $s, $archivos, $historial, $aviso, $carga ([tipo de archivo, estatus siguiente] o null)
 */
require __DIR__ . '/../portal/_encabezado.php';
$f = $s['estatus'];
$color = Servicio::COLORES[$f] ?? 'metal';
$fotos = array_values(array_filter($archivos, fn($a) => str_starts_with($a['mime'], 'image/')));
$docs = array_values(array_filter($archivos, fn($a) => !str_starts_with($a['mime'], 'image/')));
$src = fn($a, $ver = 1) => url('servicios/archivo', ['folio' => $s['folio'], 'id' => $a['id'], 'ver' => $ver]);
$opinion = array_values(array_filter($archivos, fn($a) => $a['tipo'] === 'opinion'));
$textosCarga = [
    'documento' => ['Completa tu información', 'Sube lo que se te pidió o escribe la aclaración. Puedes enviar solo el comentario.'],
    'respuesta' => ['Sube la respuesta de Desarrollo Urbano o CFE', 'El oficio o permiso que te entregaron (PDF o foto). Puedes subir varios.'],
    'comprobante_pago' => ['Sube tu comprobante de pago', 'Foto o PDF del recibo de pago.'],
];
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <div class="row">
        <div class="col-lg-8">
            <div class="m-portlet"><div class="m-portlet__body pc-portlet-pad">
                <div class="d-flex flex-wrap align-items-center mb-3">
                    <div><span class="pc-seccion__pre"><?= e($s['tipo_nombre']) ?></span><h3 class="pc-curso-titulo mb-0"><?= e($s['folio']) ?></h3></div>
                    <span class="m-badge m-badge--<?= $color ?> m-badge--wide ml-auto"><?= e(Servicio::ESTATUS[$f]) ?></span>
                </div>

                <?php if ($aviso): ?>
                    <div class="alert alert-<?= in_array($f, ['no_procede', 'cancelado'], true) ? 'danger' : 'warning' ?>" style="white-space:pre-line"><?= e($aviso) ?></div>
                <?php endif; ?>

                <?php if ($f === 'recibido'): ?>
                    <div class="alert alert-metal">Tu solicitud está en revisión. Te responderemos a más tardar el
                        <strong><?= e(fecha_larga(Servicio::fechaLimite($s['creado_en'], (int) $s['dias_respuesta']))) ?></strong>.</div>
                <?php elseif ($f === 'verificacion_programada' && $s['verificacion_fecha']): ?>
                    <div class="pc-cita"><i class="la la-calendar-check-o"></i><div><small>Verificación del árbol</small>
                        <strong><?= e(fecha_larga($s['verificacion_fecha'])) ?> · <?= date('H:i', strtotime($s['verificacion_fecha'])) ?> h</strong>
                        <span>Personal de la DAE acudirá a <?= e($s['domicilio']) ?>.</span></div></div>
                <?php elseif (in_array($f, ['agendado', 'pago_pendiente', 'pago_enviado', 'concluido'], true) && $s['agenda_fecha']): ?>
                    <div class="pc-cita <?= $f === 'concluido' ? 'pc-cita--ok' : '' ?>"><i class="la la-<?= $s['flujo'] === 'poda' ? 'tree' : 'ambulance' ?>"></i><div>
                        <small><?= $f === 'concluido' ? 'Servicio realizado' : ($f === 'agendado' ? 'Servicio agendado' : 'Fecha reservada (se confirma con tu pago)') ?></small>
                        <strong><?= e(fecha_larga($s['agenda_fecha'])) ?> · <?= date('H:i', strtotime($s['agenda_fecha'])) ?> h</strong>
                        <?php if ($s['unidad_economico']): ?><span>Unidad <?= e($s['unidad_economico']) ?> · <?= e($s['unidad_descripcion']) ?></span><?php endif; ?></div></div>
                <?php endif; ?>

                <?php if (in_array($f, ['pago_pendiente', 'pago_enviado'], true) && $s['pago_monto'] !== null): ?>
                    <h5 class="pc-subtitulo" id="orden-pago">Orden de pago</h5>
                    <dl class="pc-datos pc-datos--fila">
                        <dt>Monto</dt><dd><strong>$<?= number_format((float) $s['pago_monto'], 2) ?></strong></dd>
                        <dt>Concepto</dt><dd><?= e($s['pago_concepto']) ?></dd>
                        <?php if ($s['pago_referencia']): ?><dt>Referencia</dt><dd><?= e($s['pago_referencia']) ?></dd><?php endif; ?>
                        <?php if ($s['pago_limite']): ?><dt>Fecha límite</dt><dd><?= date('d/m/Y', strtotime($s['pago_limite'])) ?></dd><?php endif; ?>
                    </dl>
                    <?php $facAccion = 'servicios/factura'; $facImprimir = 'servicios/orden-pago'; $facFolio = $s['folio']; $facEditable = true;
                    require __DIR__ . '/../pago/_factura.php'; ?>
                <?php endif; ?>

                <?php if ($opinion): ?>
                    <div class="pc-opinion">
                        <i class="la la-file-pdf-o"></i>
                        <div><strong>Opinión técnica</strong>
                            <span>Con ella tramita el permiso de tala en <b>Desarrollo Urbano</b> si es árbol maderable, y acude a <b>CFE</b> si hay cables de media tensión.</span></div>
                        <a href="<?= $src(end($opinion), 0) ?>" class="btn btn-pc m-btn m-btn--pill"><i class="la la-download"></i> Descargar</a>
                    </div>
                <?php endif; ?>

                <?php if ($carga): [$tit, $ayuda] = $textosCarga[$carga[0]]; ?>
                    <form method="post" action="<?= url('servicios/subir') ?>" enctype="multipart/form-data" class="pc-carga">
                        <?= csrf_campo() ?><input type="hidden" name="folio" value="<?= e($s['folio']) ?>">
                        <h5 class="pc-subtitulo mt-0"><?= e($tit) ?></h5>
                        <p class="text-muted small"><?= e($ayuda) ?></p>
                        <input type="file" name="archivos[]" multiple accept=".pdf,.jpg,.jpeg,.png" class="form-control m-input mb-2" <?= $carga[0] === 'documento' ? '' : 'required' ?>>
                        <textarea name="comentario" rows="2" maxlength="2000" class="form-control m-input mb-2" placeholder="Comentario (opcional)" <?= $carga[0] === 'documento' ? 'required' : '' ?>></textarea>
                        <button class="btn btn-pc m-btn m-btn--pill"><i class="la la-send"></i> Enviar</button>
                    </form>
                <?php endif; ?>

                <h5 class="pc-subtitulo">Datos de la solicitud</h5>
                <?php require __DIR__ . '/_datos.php'; ?>

                <?php if ($fotos): ?>
                    <div class="pc-galeria">
                        <?php foreach ($fotos as $a): ?>
                            <a href="<?= $src($a) ?>" class="glightbox pc-galeria__item" data-gallery="servicio" data-type="image" data-title="<?= e(Servicio::TIPOS_ARCHIVO[$a['tipo']]) ?>">
                                <img src="<?= $src($a) ?>" alt="<?= e($a['nombre']) ?>" loading="lazy"></a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php if ($docs): ?>
                    <div class="pc-docs mt-3">
                        <?php foreach ($docs as $a): ?>
                            <a href="<?= $src($a) ?>" target="_blank" rel="noopener" class="pc-guia">
                                <i class="la la-file-text"></i><span><?= e(Servicio::TIPOS_ARCHIVO[$a['tipo']]) ?><small><?= e($a['nombre']) ?> · <?= date('d/m/Y', strtotime($a['subido_en'])) ?></small></span></a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div></div>
        </div>
        <div class="col-lg-4">
            <div class="m-portlet"><div class="m-portlet__body pc-portlet-pad">
                <h4 class="pc-subtitulo mt-0">Historial</h4>
                <ul class="pc-historial">
                    <?php foreach ($historial as $h): ?>
                        <li><span class="pc-historial__fecha"><?= date('d/m/Y H:i', strtotime($h['creado_en'])) ?></span>
                            <strong><?= e(Servicio::CORTO[$h['estatus_nuevo']] ?? $h['estatus_nuevo']) ?></strong>
                            <span style="white-space:pre-line"><?= e($h['comentario']) ?></span></li>
                    <?php endforeach; ?>
                </ul>
                <a href="<?= url('servicios/salir') ?>" class="btn btn-outline-pc m-btn m-btn--pill btn-block"><i class="la la-sign-out"></i> Cerrar consulta</a>
            </div></div>
        </div>
    </div>
</div>
