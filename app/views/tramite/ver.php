<?php
/**
 * Seguimiento del trámite (solicitante) + PASO 2: subir expediente.
 * Variables: $tramite, $pasos, $requisitos, $expediente, $historial, $observacion, $puedeSubir,
 *            $puedePagar, $comprobante, $visitas, $evidencias, $puedeEvidencias
 */
require __DIR__ . '/../portal/_encabezado.php';

// Mensaje principal según el estatus
$mensajes = [
    'registrado'        => ['info',    'Sube tu expediente con todos los requisitos para que tu trámite entre a revisión.'],
    'enviado'           => ['info',    'Tu expediente fue recibido y está en espera de revisión por la Dirección.'],
    'en_revision'       => ['info',    'Tu trámite está siendo revisado.'],
    'con_observaciones' => ['warning', 'Tu trámite tiene observaciones. Corrige tu expediente y vuelve a enviarlo.'],
    'visita_programada' => ['info',    'Tu expediente fue revisado. La DIAR programó una visita de inspección; consulta la fecha abajo.'],
    'evidencias_pendientes' => ['warning', 'La visita de inspección tuvo observaciones. Atiéndelas y envía las fotos que lo demuestren.'],
    'evidencias_enviadas'   => ['info', 'Recibimos tus evidencias; la DIAR las está revisando.'],
    'validado'          => ['info',    'Tu expediente fue revisado y está en espera de autorización.'],
    'autorizado'        => ['success', 'Tu trámite fue autorizado.'],
    'pago_enviado'      => ['info',    'Recibimos tu comprobante de pago; está en validación.'],
    'pago_observado'    => ['warning', 'Tu comprobante de pago tiene observaciones.'],
    'pago_validado'     => ['success', 'Tu pago fue validado.'],
    'concluido'         => ['success', 'Tu trámite fue concluido.'],
    'rechazado'         => ['danger',  'Tu trámite fue rechazado.'],
    'cancelado'         => ['metal',   'Este trámite fue cancelado.'],
];
if ((int) $tramite['requiere_pago'] === 1) {
    $mensajes['autorizado']    = ['success', 'Tu trámite fue autorizado. Realiza tu pago y sube tu comprobante.'];
    $mensajes['pago_validado'] = ['success', (int) $tramite['requiere_voucher_fisico'] === 1
        ? 'Tu pago fue validado. Presenta tu voucher original en la Secretaría para concluir.'
        : 'Tu pago fue validado. En breve se concluirá tu trámite.'];
} else {
    $mensajes['autorizado'] = ['success', 'Tu trámite fue autorizado. En breve se concluirá con las indicaciones correspondientes.'];
}
[$tipoAlerta, $mensaje] = $mensajes[$tramite['estatus']] ?? ['info', ''];
$extensiones = '.' . implode(',.', EXTENSIONES_PERMITIDAS);
?>

<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">

    <!-- Wizard: en qué paso va -->
    <div class="m-portlet">
        <div class="m-portlet__body pc-portlet-pad">
            <?php require __DIR__ . '/_pasos.php'; ?>
            <div class="alert alert-<?= e($tipoAlerta) ?> mt-4 mb-0">
                <strong><?= e(Tramite::ESTATUS[$tramite['estatus']] ?? $tramite['estatus']) ?>.</strong>
                <?= e($mensaje) ?>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Columna principal -->
        <div class="col-lg-8">

            <?php if ($observacion): ?>
                <?php $tituloObs = ['con_observaciones' => 'Observaciones de la revisión',
                                    'pago_observado' => 'Observaciones a tu comprobante de pago',
                                    'evidencias_pendientes' => 'Observaciones de la visita de inspección',
                                    'rechazado' => 'Motivo del rechazo'][$tramite['estatus']] ?? 'Observaciones'; ?>
                <div class="m-portlet pc-observacion">
                    <div class="m-portlet__body pc-portlet-pad">
                        <h4 class="pc-subtitulo mt-0"><i class="la la-exclamation-triangle"></i> <?= e($tituloObs) ?></h4>
                        <p class="mb-0" style="white-space: pre-line"><?= e($observacion) ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($tramite['estatus'] === 'concluido'): ?>
                <!-- Cierre del trámite -->
                <div class="m-portlet pc-cierre">
                    <div class="m-portlet__body pc-portlet-pad">
                        <h4 class="pc-subtitulo mt-0"><i class="la la-check-circle"></i> Trámite concluido</h4>
                        <?php if ($tramite['documento_numero']): ?>
                            <p class="mb-2">Número de <?= e(Tramite::nombreDocumento($tramite)) ?>:
                                <strong><?= e($tramite['documento_numero']) ?></strong></p>
                        <?php endif; ?>
                        <p class="mb-0" style="white-space: pre-line"><?= e($tramite['indicaciones_cierre']) ?></p>
                        <?php if ($documento): $q = ['folio' => $tramite['folio']]; ?>
                            <div class="pc-doc mt-3">
                                <span class="pc-doc__icono"><i class="la la-file-pdf-o"></i></span>
                                <span class="pc-doc__titulo"><?= e(ucfirst(Tramite::nombreDocumento($tramite))) ?> digital
                                    <small class="d-block text-muted"><?= date('d/m/Y', strtotime($documento['subido_en'])) ?> ·
                                        <?= number_format($documento['tamano'] / 1048576, 2) ?> MB</small></span>
                                <a href="<?= url('tramite/documento', $q + ['ver' => 1]) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-link pc-color px-2">
                                    <i class="la la-eye"></i> Ver</a>
                                <a href="<?= url('tramite/documento', $q) ?>" class="btn btn-sm btn-pc m-btn m-btn--pill"><i class="la la-download"></i> Descargar</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ((int) $tramite['requiere_pago'] === 1 && $tramite['pago_monto'] !== null): ?>
                <!-- Orden de pago -->
                <div class="m-portlet" id="orden-pago">
                    <div class="m-portlet__body pc-portlet-pad">
                        <h4 class="pc-subtitulo mt-0"><i class="la la-money"></i> Orden de pago</h4>
                        <div class="pc-orden-pago">
                            <div class="pc-orden-pago__monto">$<?= number_format((float) $tramite['pago_monto'], 2) ?> <small>MXN</small></div>
                            <dl class="pc-datos mb-0">
                                <dt>Concepto</dt><dd><?= e($tramite['pago_concepto']) ?></dd>
                                <?php if ($tramite['pago_referencia']): ?><dt>Referencia / línea de captura</dt><dd><strong><?= e($tramite['pago_referencia']) ?></strong></dd><?php endif; ?>
                                <?php if ($tramite['pago_limite']): ?><dt>Fecha límite de pago</dt><dd><?= date('d/m/Y', strtotime($tramite['pago_limite'])) ?></dd><?php endif; ?>
                                <dt>Dónde pagar</dt><dd><?= e($tramite['instancia_pago'] ?: 'Tesorería Municipal') ?></dd>
                            </dl>
                        </div>
                        <?php if ($tramite['estatus'] !== 'pago_validado' && $tramite['estatus'] !== 'concluido'):
                            $facAccion = 'tramite/factura'; $facImprimir = 'tramite/orden-pago'; $facFolio = $tramite['folio'];
                            require __DIR__ . '/../pago/_factura.php';
                        endif; ?>

                        <?php if ($tramite['estatus'] === 'pago_validado' && (int) $tramite['requiere_voucher_fisico'] === 1): ?>
                            <div class="alert alert-warning mt-4 mb-0"><i class="la la-warning"></i>
                                <strong>Presenta tu voucher original</strong> en las oficinas de la Secretaría para concluir tu trámite.</div>
                        <?php endif; ?>

                        <?php if ($comprobante): ?>
                            <div class="pc-doc mt-4">
                                <span class="pc-doc__icono"><i class="la la-file-text"></i></span>
                                <span class="pc-doc__titulo">Comprobante enviado: <?= e($comprobante['nombre_original']) ?>
                                    <small class="d-block text-muted">Versión <?= (int) $comprobante['version'] ?> · <?= date('d/m/Y H:i', strtotime($comprobante['subido_en'])) ?></small></span>
                            </div>
                        <?php endif; ?>

                        <?php if ($puedePagar): ?>
                            <form method="post" action="<?= url('tramite/pago') ?>" enctype="multipart/form-data" class="pc-form-archivo mt-4">
                                <?= csrf_campo() ?>
                                <input type="hidden" name="folio" value="<?= e($tramite['folio']) ?>">
                                <p class="mb-2"><strong><?= $comprobante ? 'Envía tu comprobante corregido' : 'Cuando realices tu pago, sube aquí tu comprobante' ?></strong>
                                    (foto, PDF o escaneo del recibo).</p>
                                <label class="pc-dropzone" for="comprobante">
                                    <i class="la la-cloud-upload"></i>
                                    <span class="pc-archivo-nombre">Haz clic para elegir tu comprobante</span>
                                    <small>Máximo <?= MAX_UPLOAD_MB ?> MB</small>
                                    <input type="file" name="comprobante" id="comprobante" accept="<?= e($extensiones) ?>" required>
                                </label>
                                <div class="text-right mt-3">
                                    <button class="btn btn-pc m-btn m-btn--pill"><i class="la la-send"></i> Enviar comprobante</button>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($visitas): $v = $visitas[0]; /* la más reciente */ ?>
                <!-- Visita de inspección -->
                <div class="m-portlet pc-visita">
                    <div class="m-portlet__body pc-portlet-pad">
                        <h4 class="pc-subtitulo mt-0"><i class="la la-calendar-check-o"></i> Visita de inspección</h4>
                        <div class="pc-visita__fecha">
                            <span class="pc-visita__dia"><?= date('d', strtotime($v['fecha_programada'])) ?></span>
                            <span>
                                <strong><?= e(ucfirst(fecha_larga($v['fecha_programada']))) ?></strong>
                                <small class="d-block"><?= date('H:i', strtotime($v['fecha_programada'])) ?> h ·
                                    <?= e($tramite['domicilio']) ?><?= $tramite['colonia'] ? ', ' . e($tramite['colonia']) : '' ?></small>
                            </span>
                            <?php if ((int) $v['realizada'] === 1): ?>
                                <span class="m-badge m-badge--<?= $v['resultado'] === 'sin_observaciones' ? 'success' : 'warning' ?> m-badge--wide ml-auto">
                                    <?= $v['resultado'] === 'sin_observaciones' ? 'Realizada sin observaciones' : 'Realizada con observaciones' ?></span>
                            <?php else: ?>
                                <span class="m-badge m-badge--brand m-badge--wide ml-auto">Programada</span>
                            <?php endif; ?>
                        </div>
                        <?php if ((int) $v['realizada'] === 0): ?>
                            <p class="text-muted small mb-0 mt-3">El personal de la DIAR se comunicará con usted al número de contacto registrado
                                en su solicitud para indicarle el día exacto de la inspección.</p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($puedeEvidencias): ?>
                <!-- Evidencias fotográficas del cumplimiento -->
                <div class="m-portlet">
                    <div class="m-portlet__body pc-portlet-pad">
                        <h4 class="pc-subtitulo mt-0"><?= $evidencias ? 'Envía tus evidencias corregidas' : 'Envía tus evidencias de cumplimiento' ?></h4>
                        <p class="text-muted">Toma fotos que muestren que atendiste <strong>cada observación</strong> de la visita.
                            Puedes elegir hasta 10 archivos a la vez (JPG, PNG o PDF), máximo <?= MAX_UPLOAD_MB ?> MB entre todos.</p>
                        <form method="post" action="<?= url('tramite/evidencias') ?>" enctype="multipart/form-data" class="pc-form-archivo" data-multiple="1">
                            <?= csrf_campo() ?>
                            <input type="hidden" name="folio" value="<?= e($tramite['folio']) ?>">
                            <label class="pc-dropzone" for="evidencias">
                                <i class="la la-camera"></i>
                                <span class="pc-archivo-nombre">Haz clic para elegir tus fotos</span>
                                <small>Hasta 10 archivos · <?= MAX_UPLOAD_MB ?> MB en total</small>
                                <input type="file" name="evidencias[]" id="evidencias" accept=".jpg,.jpeg,.png,.pdf" multiple required>
                            </label>
                            <div class="text-right mt-3">
                                <button class="btn btn-pc m-btn m-btn--pill"><i class="la la-send"></i> Enviar evidencias</button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($evidencias && !$puedeEvidencias): ?>
                <div class="m-portlet">
                    <div class="m-portlet__body pc-portlet-pad">
                        <h4 class="pc-subtitulo mt-0">Evidencias enviadas</h4>
                        <div class="pc-docs">
                            <?php foreach ($evidencias as $ev): ?>
                                <div class="pc-doc">
                                    <span class="pc-doc__icono"><i class="la la-<?= str_starts_with($ev['mime'], 'image/') ? 'image' : 'file-pdf-o' ?>"></i></span>
                                    <span class="pc-doc__titulo"><?= e($ev['nombre_original']) ?>
                                        <small class="d-block text-muted"><?= number_format($ev['tamano'] / 1048576, 2) ?> MB · <?= date('d/m/Y H:i', strtotime($ev['subido_en'])) ?></small></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($puedeSubir): ?>
                <!-- PASO 2: subir expediente -->
                <div class="m-portlet">
                    <div class="m-portlet__body pc-portlet-pad">
                        <h4 class="pc-subtitulo mt-0">
                            <?= $expediente ? 'Enviar expediente corregido' : 'Paso 2: sube tu expediente' ?>
                        </h4>
                        <p class="text-muted">Integra <strong>todos los requisitos en un solo archivo</strong>
                            (<?= e(strtoupper(implode(', ', EXTENSIONES_PERMITIDAS))) ?>), de máximo <?= MAX_UPLOAD_MB ?> MB.
                            Si son varios documentos, puedes comprimirlos en un ZIP o RAR.</p>

                        <?php if ($requisitos): ?>
                            <div class="pc-requisitos-box mb-4">
                                <p class="mb-2"><strong>Tu archivo debe contener:</strong></p>
                                <ol class="pc-requisitos-lista">
                                    <?php foreach ($requisitos as $r): ?>
                                        <li><strong><?= e($r['nombre']) ?></strong>
                                            <?php if ($r['descripcion']): ?><small class="d-block text-muted"><?= e($r['descripcion']) ?></small><?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ol>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-warning mb-4"><i class="la la-info-circle"></i>
                                La relación de requisitos de este trámite aún no está publicada en la plataforma.
                                <strong>Consulta en las oficinas de la DIAR qué documentos debes integrar</strong> antes de enviar tu expediente.</div>
                        <?php endif; ?>

                        <form method="post" action="<?= url('tramite/subir') ?>" enctype="multipart/form-data" class="pc-form-archivo">
                            <?= csrf_campo() ?>
                            <input type="hidden" name="folio" value="<?= e($tramite['folio']) ?>">
                            <label class="pc-dropzone" for="expediente">
                                <i class="la la-cloud-upload"></i>
                                <span class="pc-archivo-nombre">Haz clic para elegir tu archivo</span>
                                <small>Máximo <?= MAX_UPLOAD_MB ?> MB</small>
                                <input type="file" name="expediente" id="expediente" accept="<?= e($extensiones) ?>" required>
                            </label>
                            <div class="text-right mt-3">
                                <button class="btn btn-pc m-btn m-btn--pill">
                                    <i class="la la-send"></i> Enviar expediente</button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($expediente): ?>
                <div class="m-portlet">
                    <div class="m-portlet__body pc-portlet-pad">
                        <h4 class="pc-subtitulo mt-0">Expediente enviado</h4>
                        <div class="pc-doc">
                            <span class="pc-doc__icono"><i class="la la-file-archive-o"></i></span>
                            <span class="pc-doc__titulo"><?= e($expediente['nombre_original']) ?>
                                <small class="d-block text-muted">Versión <?= (int) $expediente['version'] ?>
                                    · <?= number_format($expediente['tamano'] / 1048576, 2) ?> MB
                                    · <?= date('d/m/Y H:i', strtotime($expediente['subido_en'])) ?></small>
                            </span>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Historial -->
            <div class="m-portlet">
                <div class="m-portlet__body pc-portlet-pad">
                    <h4 class="pc-subtitulo mt-0">Historial</h4>
                    <ul class="pc-historial">
                        <?php foreach ($historial as $h): ?>
                            <li>
                                <span class="pc-historial__fecha"><?= date('d/m/Y H:i', strtotime($h['creado_en'])) ?></span>
                                <strong><?= e(Tramite::ESTATUS[$h['estatus_nuevo']] ?? $h['estatus_nuevo']) ?></strong>
                                <span style="white-space: pre-line"><?= e($h['comentario']) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Columna lateral: datos -->
        <div class="col-lg-4">
            <div class="m-portlet">
                <div class="m-portlet__body pc-portlet-pad">
                    <h4 class="pc-subtitulo mt-0">Datos del trámite</h4>
                    <dl class="pc-datos">
                        <dt>Folio</dt><dd><?= e($tramite['folio']) ?></dd>
                        <dt>Trámite</dt><dd><?= e($tramite['tipo_nombre']) ?></dd>
                        <dt>Solicitante</dt><dd><?= e($tramite['sol_nombre']) ?></dd>
                        <?php $txt = TramiteTipo::etiquetas(TramiteTipo::modoRegistro($tramite)); ?>
                        <dt><?= e($txt['nombre']) ?></dt><dd><?= e($tramite['nombre_evento_establecimiento']) ?></dd>
                        <dt>Domicilio</dt><dd><?= e($tramite['domicilio']) ?></dd>
                        <?php if ($tramite['fecha_evento']): ?>
                            <dt><?= e($txt['fecha']) ?></dt><dd><?= date('d/m/Y', strtotime($tramite['fecha_evento'])) ?></dd>
                        <?php endif; ?>
                        <?php if ($tramite['aforo']): ?><dt><?= e($txt['aforo']) ?></dt><dd><?= (int) $tramite['aforo'] ?></dd><?php endif; ?>
                        <?php if ($tramite['num_empleados']): ?><dt>Empleados</dt><dd><?= (int) $tramite['num_empleados'] ?></dd><?php endif; ?>
                        <dt>Registrado</dt><dd><?= date('d/m/Y H:i', strtotime($tramite['creado_en'])) ?></dd>
                        <dt>Pago</dt><dd><?= (int) $tramite['requiere_pago'] === 1 ? 'Requiere pago' : 'Sin pago' ?></dd>
                    </dl>
                    <a href="<?= url('tramite/salir') ?>" class="btn btn-secondary m-btn m-btn--pill btn-block mt-4">
                        <i class="la la-sign-out"></i> Cerrar consulta</a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // En cada formulario de archivo: muestra el nombre elegido, valida el tamaño y evita doble envío
    document.addEventListener('DOMContentLoaded', function () {
        var max = <?= MAX_UPLOAD_MB ?> * 1048576;
        document.querySelectorAll('.pc-form-archivo').forEach(function (form) {
            var input = form.querySelector('input[type=file]');
            var etiqueta = form.querySelector('.pc-archivo-nombre');
            var original = etiqueta.textContent;
            input.addEventListener('change', function () {
                var archivos = Array.prototype.slice.call(this.files);
                var total = archivos.reduce(function (s, f) { return s + f.size; }, 0);
                if (!archivos.length) { etiqueta.textContent = original; return; }
                etiqueta.textContent = archivos.length === 1
                    ? archivos[0].name + ' (' + (total / 1048576).toFixed(2) + ' MB)'
                    : archivos.length + ' archivos seleccionados (' + (total / 1048576).toFixed(2) + ' MB)';
                if (total > max) {
                    this.value = '';
                    etiqueta.textContent = 'Supera los <?= MAX_UPLOAD_MB ?> MB permitidos. Elige archivos más ligeros.';
                } else if (archivos.length > 10) {
                    this.value = '';
                    etiqueta.textContent = 'Puedes elegir como máximo 10 archivos.';
                }
            });
            form.addEventListener('submit', function () {
                var b = form.querySelector('button');
                b.disabled = true;
                b.innerHTML = '<i class="la la-spinner"></i> Enviando…';
            });
        });
    });
</script>
