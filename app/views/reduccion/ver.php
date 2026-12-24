<?php
/**
 * Seguimiento del solicitante DRR: estatus, pago, fecha, lo que debe subir, constancias o documento validado, historial.
 * Variables: $s, $archivos (los que puede ver), $integrantes, $participantes, $historial, $aviso, $carga, $aj
 */
require __DIR__ . '/../portal/_encabezado.php';
$f = $s['estatus'];
$color = Reduccion::COLOR[$f] ?? 'metal';
$src = fn($a, $ver = 1) => url('reduccion/archivo', ['folio' => $s['folio'], 'id' => $a['id'], 'ver' => $ver]);
$validados = array_values(array_filter($archivos, fn($a) => $a['tipo'] === 'validacion'));
$formatos = array_values(array_filter($archivos, fn($a) => $a['tipo'] === 'formato_pago'));
$enPago = in_array($f, ['pago_pendiente', 'pago_enviado'], true) && $s['pago_monto'] !== null;
$otros = array_values(array_filter($archivos, fn($a) => $a['tipo'] !== 'validacion' && !($enPago && $a['tipo'] === 'formato_pago')));
$entregadas = in_array($f, ['constancias_emitidas', 'concluido'], true) && $s['cons_emitidas_en'];
$firmadas = $entregadas && (int) $s['cons_digital'] ? array_values(array_filter($participantes, fn($p) => $p['firmada_archivo'])) : [];
$textosCarga = [
    'documento' => ['Completa tu información', 'Sube lo que se te pidió o escribe la aclaración. Puedes enviar solo el comentario.'],
    'comprobante_pago' => ['Sube tu comprobante de pago', 'Foto o PDF del recibo de pago de Tesorería.'],
];
$hora = fn($t) => date('H:i', strtotime($t));
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <div class="row">
        <div class="col-lg-8">
            <div class="m-portlet"><div class="m-portlet__body pc-portlet-pad">
                <div class="d-flex flex-wrap align-items-center mb-3">
                    <div><span class="pc-seccion__pre"><?= e(Reduccion::titulo($s)) ?></span><h3 class="pc-curso-titulo mb-0"><?= e($s['folio']) ?></h3></div>
                    <span class="m-badge m-badge--<?= $color ?> m-badge--wide ml-auto"><?= e(Reduccion::ESTATUS[$f] ?? $f) ?></span>
                </div>

                <?php if ($aviso): ?>
                    <div class="alert alert-<?= in_array($f, ['no_procede', 'cancelado'], true) ? 'danger' : 'warning' ?>" style="white-space:pre-line"><?= e($aviso) ?></div>
                <?php endif; ?>

                <?php if ($f === 'recibido'): ?>
                    <div class="pc-aviso-proceso"><i class="la la-hourglass-half"></i><span><?= e(Reduccion::avisoEnProceso($s)) ?></span></div>
                <?php endif; ?>

                <?php if ($enPago): ?>
                    <h5 class="pc-subtitulo" id="orden-pago">Orden de pago</h5>
                    <dl class="pc-datos pc-datos--fila">
                        <dt>Total</dt><dd><strong>$<?= number_format((float) $s['pago_monto'], 2) ?></strong>
                            <small class="text-muted"><?= (int) $s['personas'] ?> persona(s) × $<?= number_format((float) $s['pago_precio'], 2) ?></small></dd>
                        <dt>Concepto</dt><dd><?= e($s['pago_concepto']) ?></dd>
                        <?php if ($s['pago_referencia']): ?><dt>Referencia</dt><dd><?= e($s['pago_referencia']) ?></dd><?php endif; ?>
                        <?php if ($s['pago_limite']): ?><dt>Fecha límite</dt><dd><?= date('d/m/Y', strtotime($s['pago_limite'])) ?></dd><?php endif; ?>
                        <dt>Dónde pagar</dt><dd>Tesorería Municipal</dd>
                    </dl>
                    <?php foreach ($formatos as $a): ?>
                        <div class="pc-opinion">
                            <i class="la la-file-text"></i>
                            <div><strong>Formato de pago</strong><span><?= e($a['descripcion'] ?: 'Descárgalo e imprímelo para realizar tu pago en Tesorería.') ?></span></div>
                            <a href="<?= $src($a, 0) ?>" class="btn btn-pc m-btn m-btn--pill"><i class="la la-download"></i> Descargar</a>
                        </div>
                    <?php endforeach; ?>
                    <?php $facAccion = 'reduccion/factura'; $facImprimir = 'reduccion/orden-pago'; $facFolio = $s['folio']; $facEditable = true;
                    $facValores = Facturacion::valoresFormulario((new Facturacion())->obtener('drr', (int) $s['id']), [
                        'persona' => $s['sol_persona'] === 'moral' ? 'moral' : ($s['sol_persona'] === 'fisica' ? 'fisica' : ''), 'rfc' => (string) $s['sol_rfc'],
                        'razon_social' => (string) $s['sol_nombre'],
                        'domicilio' => trim($s['domicilio'] . ($s['colonia'] ? ', col. ' . $s['colonia'] : '') . ($s['localidad'] ? ', ' . $s['localidad'] : ''))]);
                    require __DIR__ . '/../pago/_factura.php'; ?>
                <?php endif; ?>

                <?php if ($s['agenda_inicio'] && in_array($f, ['agendado', 'impartida', 'constancias_emitidas', 'concluido'], true)): ?>
                    <div class="pc-cita <?= $f === 'agendado' ? '' : 'pc-cita--ok' ?>"><i class="la la-calendar-check-o"></i><div>
                        <small><?= $f === 'agendado' ? 'Capacitación agendada' : 'Capacitación impartida' ?></small>
                        <strong><?= e(fecha_larga($s['agenda_inicio'])) ?><?= $s['agenda_fin'] && $s['agenda_fin'] !== substr($s['agenda_inicio'], 0, 10) ? ' al ' . e(fecha_larga($s['agenda_fin'])) : '' ?> · <?= $hora($s['agenda_inicio']) ?> h</strong>
                        <span><?= e($s['agenda_lugar']) ?></span></div></div>
                <?php endif; ?>

                <?php if ($s['visita_fecha'] && $f === 'visita_programada'): ?>
                    <div class="pc-cita"><i class="la la-calendar-check-o"></i><div><small>Visita para conformar el comité</small>
                        <strong><?= e(fecha_larga($s['visita_fecha'])) ?> · <?= $hora($s['visita_fecha']) ?> h</strong>
                        <span>Personal de la DRR acudirá a <?= e($s['domicilio']) ?><?= $s['colonia'] ? ', col. ' . e($s['colonia']) : '' ?>.</span></div></div>
                <?php endif; ?>

                <?php if ($entregadas && $s['cons_recoger']): ?>
                    <div class="pc-opinion">
                        <i class="la la-certificate"></i>
                        <div><strong>Recoge tus constancias físicas</strong><span style="white-space:pre-line"><?= e($s['cons_recoger']) ?></span></div>
                    </div>
                <?php endif; ?>
                <?php if ($firmadas): ?>
                    <h5 class="pc-subtitulo">Constancias de participación <small class="text-muted">(<?= count($firmadas) ?>)</small></h5>
                    <p class="text-muted small mb-2">Constancias firmadas. Descarga la de cada persona.</p>
                    <ol class="pc-drr-firmadas">
                        <?php foreach ($firmadas as $p): ?>
                            <li><span><?= e($p['nombre']) ?></span>
                                <a href="<?= url('reduccion/constancias', ['folio' => $s['folio'], 'p' => $p['id']]) ?>" class="btn btn-sm btn-outline-pc m-btn m-btn--pill"><i class="la la-download"></i> Descargar</a></li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>

                <?php foreach ($validados as $a): ?>
                    <div class="pc-opinion">
                        <i class="la la-file-pdf-o"></i>
                        <div><strong>Documento del comité validado</strong>
                            <span><?= $s['entrega_aviso'] ? e($s['entrega_aviso']) : 'Descárgalo. Si se te pide recogerlo en físico, aquí verás dónde y cuándo.' ?></span></div>
                        <a href="<?= $src($a, 0) ?>" class="btn btn-pc m-btn m-btn--pill"><i class="la la-download"></i> Descargar</a>
                    </div>
                <?php endforeach; ?>

                <?php if ($carga): [$tit, $ayuda] = $textosCarga[$carga[0]]; ?>
                    <form method="post" action="<?= url('reduccion/subir') ?>" enctype="multipart/form-data" class="pc-carga">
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

                <?php if ($otros): ?>
                    <div class="pc-docs mt-3">
                        <?php foreach ($otros as $a): ?>
                            <a href="<?= $src($a) ?>" target="_blank" rel="noopener" class="pc-guia">
                                <i class="la la-file-text"></i><span><?= e(Reduccion::TIPOS_ARCHIVO[$a['tipo']] ?? $a['tipo']) ?><?= $a['integrante'] ? ' · ' . e($a['integrante']) : '' ?>
                                    <small><?= e($a['nombre']) ?> · <?= date('d/m/Y', strtotime($a['creado_en'])) ?></small></span></a>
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
                            <strong><?= e(Reduccion::CORTO[$h['estatus_nuevo']] ?? $h['estatus_nuevo']) ?></strong>
                            <span style="white-space:pre-line"><?= e($h['comentario']) ?></span></li>
                    <?php endforeach; ?>
                </ul>
                <a href="<?= url('reduccion/salir') ?>" class="btn btn-outline-pc m-btn m-btn--pill btn-block"><i class="la la-sign-out"></i> Cerrar consulta</a>
            </div></div>
        </div>
    </div>
</div>
