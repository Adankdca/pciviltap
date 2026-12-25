<?php
/**
 * Detalle de un servicio DAE con sus acciones.
 * Variables: $s, $archivos, $historial, $acciones, $opciones (unidades asignables), $ocupadas [unidad_id => folio], $fechaUnidades
 */
$f = $s['estatus'];
$fotos = array_values(array_filter($archivos, fn($a) => str_starts_with($a['mime'], 'image/')));
$docs = array_values(array_filter($archivos, fn($a) => !str_starts_with($a['mime'], 'image/')));
$src = fn($a) => url('dae/archivo', ['id' => $a['id'], 'ver' => 1]);
$colorAccion = ['observar' => 'warning', 'observar_respuesta' => 'warning', 'observar_pago' => 'warning', 'no_procede' => 'danger',
                'cancelar' => 'danger', 'nota' => 'secondary', 'reagendar' => 'outline-pc'];
$limite = Servicio::fechaLimite($s['creado_en'], (int) $s['dias_respuesta']);
$esAmb = $s['flujo'] !== 'poda';
$fechaDef = $s['agenda_fecha'] ? substr($s['agenda_fecha'], 0, 10) : ($s['fecha_servicio'] ?: '');
$horaDef = $s['agenda_fecha'] ? substr($s['agenda_fecha'], 11, 5) : ($s['hora_inicio'] ? substr($s['hora_inicio'], 0, 5) : '09:00');
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <a href="<?= url('dae/servicios') ?>" class="pc-volver"><i class="la la-arrow-left"></i> Volver a la bandeja</a>
    <!-- Barra del folio -->
    <div class="pc-bit-folio">
        <span class="pc-bit-folio__num">FOLIO: <?= e($s['folio']) ?></span>
        <span><small>Servicio:</small> <?= e($s['tipo_nombre']) ?></span>
        <span><small>Recibido:</small> <?= date('d/m/Y', strtotime($s['creado_en'])) ?></span>
        <span><small>Estatus:</small> <span class="m-badge m-badge--<?= Servicio::COLORES[$f] ?> m-badge--wide"><?= e(Servicio::CORTO[$f]) ?></span></span>
    </div>
    <div class="row">
        <div class="col-lg-7">
            <div class="m-portlet"><div class="m-portlet__body pc-portlet-pad">
                <div class="d-flex flex-wrap align-items-center mb-3">
                    <div><span class="pc-seccion__pre"><?= e($s['tipo_nombre']) ?></span>
                        <h3 class="pc-curso-titulo mb-0"><?= e($s['folio']) ?></h3></div>
                    <span class="m-badge m-badge--<?= Servicio::COLORES[$f] ?> m-badge--wide ml-auto"><?= e(Servicio::CORTO[$f]) ?></span>
                </div>
                <p class="text-muted small">Recibido el <?= date('d/m/Y H:i', strtotime($s['creado_en'])) ?> · respuesta a más tardar el <strong><?= date('d/m/Y', strtotime($limite)) ?></strong>
                    <?= (int) $s['requiere_pago'] ? ' · <i class="la la-money"></i> lleva pago' : '' ?></p>

                <?php if ($s['verificacion_fecha']): ?>
                    <div class="pc-cita"><i class="la la-search"></i><div><small>Verificación</small>
                        <strong><?= e(fecha_larga($s['verificacion_fecha'])) ?> · <?= date('H:i', strtotime($s['verificacion_fecha'])) ?> h</strong></div></div>
                <?php endif; ?>
                <?php if ($s['agenda_fecha']): ?>
                    <div class="pc-cita <?= $f === 'concluido' ? 'pc-cita--ok' : '' ?>"><i class="la la-<?= $esAmb ? 'ambulance' : 'calendar-check-o' ?>"></i><div>
                        <small><?= $f === 'concluido' ? 'Realizado' : 'Agendado' ?></small>
                        <strong><?= e(fecha_larga($s['agenda_fecha'])) ?> · <?= date('H:i', strtotime($s['agenda_fecha'])) ?> h</strong>
                        <span><?= $s['unidad_economico'] ? 'Unidad ' . e($s['unidad_economico']) . ' · ' . e($s['unidad_descripcion']) : 'Sin unidad asignada' ?></span></div></div>
                <?php endif; ?>
                <?php if ($s['pago_monto'] !== null): ?>
                    <dl class="pc-datos pc-datos--fila">
                        <dt>Pago</dt><dd><strong>$<?= number_format((float) $s['pago_monto'], 2) ?></strong> · <?= e($s['pago_concepto']) ?>
                            <?= $s['pago_referencia'] ? ' · Ref. ' . e($s['pago_referencia']) : '' ?>
                            <?= $s['pago_validado_en'] ? ' · <span class="text-success">validado ' . date('d/m/Y', strtotime($s['pago_validado_en'])) . '</span>' : '' ?></dd>
                    </dl>
                    <?php $facModulo = 'servicio'; $facId = $s['id']; require __DIR__ . '/../pago/_factura_panel.php'; ?>
                <?php endif; ?>

                <?php require __DIR__ . '/../servicios/_datos.php'; ?>

                <?php if ($fotos): ?>
                    <h5 class="pc-subtitulo">Fotografías</h5>
                    <div class="pc-galeria">
                        <?php foreach ($fotos as $a): ?>
                            <a href="<?= $src($a) ?>" class="glightbox pc-galeria__item" data-gallery="servicio" data-type="image"
                               data-title="<?= e(Servicio::TIPOS_ARCHIVO[$a['tipo']]) ?> · <?= date('d/m/Y', strtotime($a['subido_en'])) ?>">
                                <img src="<?= $src($a) ?>" alt="<?= e($a['nombre']) ?>" loading="lazy"></a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <h5 class="pc-subtitulo">Documentos</h5>
                <?php if (!$docs): ?><p class="text-muted small">Sin documentos.</p><?php endif; ?>
                <?php foreach ($docs as $a): ?>
                    <a href="<?= $src($a) ?>" target="_blank" rel="noopener" class="pc-guia">
                        <i class="la la-file-text"></i><span><?= e(Servicio::TIPOS_ARCHIVO[$a['tipo']]) ?>
                            <small><?= e($a['nombre']) ?> · <?= date('d/m/Y H:i', strtotime($a['subido_en'])) ?> · <?= e($a['usuario'] ?? 'Solicitante') ?></small></span></a>
                <?php endforeach; ?>
                <?php if (!in_array($f, Servicio::FINALES, true)): ?>
                    <details class="mt-3">
                        <summary class="pc-color small">Adjuntar documento para el solicitante</summary>
                        <form method="post" action="<?= url('dae/adjuntar') ?>" enctype="multipart/form-data" class="d-flex flex-wrap mt-2">
                            <?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                            <select name="tipo" class="form-control m-input mr-2 mb-2" style="max-width:200px">
                                <option value="opinion">Opinión técnica</option><option value="documento">Otro documento</option></select>
                            <input type="file" name="archivo" accept=".pdf,.jpg,.jpeg,.png" class="form-control m-input mr-2 mb-2" style="max-width:300px" required>
                            <button class="btn btn-outline-pc m-btn m-btn--pill mb-2"><i class="la la-upload"></i> Adjuntar</button>
                        </form>
                    </details>
                <?php endif; ?>
            </div></div>
        </div>

        <div class="col-lg-5">
            <div class="m-portlet pc-acciones"><div class="m-portlet__body pc-portlet-pad">
                <h4 class="pc-subtitulo mt-0">Acciones</h4>
                <?php if (count($acciones) <= 1 && !in_array($f, Servicio::FINALES, true)): ?>
                    <p class="text-muted">En espera del solicitante.</p>
                <?php endif; ?>
                <div class="pc-acciones__botones">
                    <?php foreach ($acciones as $clave => $a): ?>
                        <button type="button" class="btn btn-<?= $colorAccion[$clave] ?? 'pc' ?> m-btn m-btn--pill btn-block pc-abrir-accion" data-accion="<?= e($clave) ?>"><?= e($a['etiqueta']) ?></button>
                    <?php endforeach; ?>
                </div>
                <?php foreach ($acciones as $clave => $a): ?>
                    <form method="post" action="<?= url('dae/accion') ?>" class="pc-form-accion" data-accion="<?= e($clave) ?>" style="display:none" enctype="multipart/form-data">
                        <?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int) $s['id'] ?>"><input type="hidden" name="accion" value="<?= e($clave) ?>">
                        <h5 class="pc-form-accion__titulo"><?= e($a['etiqueta']) ?></h5>

                        <?php if ($clave === 'programar_verificacion'): ?>
                            <div class="row">
                                <div class="col-7 form-group"><label>Fecha *</label><input type="date" name="fecha" min="<?= date('Y-m-d') ?>" class="form-control m-input" required
                                    value="<?= $s['verificacion_fecha'] ? substr($s['verificacion_fecha'], 0, 10) : '' ?>"></div>
                                <div class="col-5 form-group"><label>Hora *</label><input type="time" name="hora" class="form-control m-input" required
                                    value="<?= $s['verificacion_fecha'] ? substr($s['verificacion_fecha'], 11, 5) : '10:00' ?>"></div>
                            </div>
                            <p class="text-muted small">El solicitante verá la fecha en su consulta<?= $s['sol_correo'] ? ' y le llegará por correo' : '' ?>.</p>
                        <?php endif; ?>

                        <?php if ($clave === 'registrar_verificacion'): ?>
                            <div class="form-group pc-resultado-verif">
                                <label class="m-radio m-radio--solid m-radio--success d-block"><input type="radio" name="resultado" value="procede" required> Procede: pasa a agendar la atención<span></span></label>
                                <label class="m-radio m-radio--solid m-radio--brand d-block"><input type="radio" name="resultado" value="requiere_opinion"> Requiere opinión técnica (Desarrollo Urbano / CFE)<span></span></label>
                                <label class="m-radio m-radio--solid m-radio--danger d-block"><input type="radio" name="resultado" value="no_procede"> No procede<span></span></label>
                            </div>
                            <div class="form-group pc-solo-opinion" hidden><label>Opinión técnica firmada (PDF) *</label>
                                <input type="file" name="opinion" accept=".pdf,.jpg,.jpeg,.png" class="form-control m-input">
                                <small class="text-muted">El solicitante la descarga y con ella tramita en Desarrollo Urbano o CFE.</small></div>
                        <?php endif; ?>

                        <?php if ($clave === 'agendar' || $clave === 'reagendar'): ?>
                            <div class="row">
                                <div class="col-7 form-group"><label>Fecha *</label><input type="date" name="fecha" min="<?= date('Y-m-d') ?>" value="<?= e($fechaDef) ?>" class="form-control m-input pc-fecha-unidad" required
                                    data-revisada="<?= e($fechaUnidades) ?>"></div>
                                <div class="col-5 form-group"><label>Hora *</label><input type="time" name="hora" value="<?= e($horaDef) ?>" class="form-control m-input" required></div>
                            </div>
                            <div class="form-group"><label><?= $esAmb ? 'Ambulancia *' : 'Unidad (opcional)' ?></label>
                                <select name="unidad_id" class="form-control m-input" <?= $esAmb ? 'required' : '' ?>>
                                    <option value=""><?= $esAmb ? '— Elige la ambulancia —' : '— Sin unidad —' ?></option>
                                    <?php foreach ($opciones as $o): $ocu = $ocupadas[$o['id']] ?? null; ?>
                                        <option value="<?= (int) $o['id'] ?>" <?= (int) $s['unidad_id'] === (int) $o['id'] ? 'selected' : '' ?>>
                                            <?= e($o['numero_economico']) ?> · <?= e($o['descripcion']) ?><?= $ocu ? ' — ocupada el ' . date('d/m', strtotime($fechaUnidades)) . ' (' . e($ocu) . ')' : '' ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="text-muted pc-aviso-unidad">La ocupación marcada es del <?= date('d/m/Y', strtotime($fechaUnidades)) ?>. Si cambias la fecha, al guardar se verifica que la unidad esté libre.</small></div>
                            <?php if ($clave === 'agendar' && (int) $s['requiere_pago']): ?>
                                <p class="text-muted small mb-2">Este servicio lleva pago: el solicitante verá la orden y la fecha quedará reservada hasta validar su comprobante.</p>
                                <div class="row">
                                    <div class="col-6 form-group"><label>Monto *</label><input name="pago_monto" class="form-control m-input" inputmode="decimal" placeholder="0.00" required></div>
                                    <div class="col-6 form-group"><label>Fecha límite</label><input type="date" name="pago_limite" class="form-control m-input"></div>
                                    <div class="col-12 form-group"><label>Concepto *</label><input name="pago_concepto" class="form-control m-input" maxlength="250" required value="<?= e($s['tipo_nombre']) ?>"></div>
                                    <div class="col-12 form-group"><label>Referencia / línea de captura</label><input name="pago_referencia" class="form-control m-input" maxlength="60"></div>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php if ($clave === 'concluir'): ?>
                            <div class="form-group"><label>Fotos del servicio realizado (opcional)</label>
                                <input type="file" name="evidencias[]" multiple accept=".jpg,.jpeg,.png" class="form-control m-input"></div>
                        <?php endif; ?>

                        <div class="form-group">
                            <label><?= $clave === 'nota' ? 'Nota interna (el solicitante no la ve)'
                                     : ($clave === 'concluir' ? 'Informe del servicio para el solicitante'
                                     : ($clave === 'reagendar' || ($clave === 'programar_verificacion' && $f === 'verificacion_programada') ? 'Motivo del cambio' : 'Comentario para el solicitante')) ?>
                                <?= $a['comentario'] === 'obligatorio' || ($clave === 'programar_verificacion' && $f === 'verificacion_programada') ? '*' : '(opcional)' ?></label>
                            <textarea name="comentario" class="form-control m-input" rows="3" <?= $a['comentario'] === 'obligatorio' || ($clave === 'programar_verificacion' && $f === 'verificacion_programada') ? 'required' : '' ?>></textarea>
                        </div>
                        <div class="d-flex justify-content-between">
                            <button type="button" class="btn btn-secondary m-btn m-btn--pill pc-cancelar-accion">Cancelar</button>
                            <button class="btn btn-<?= ($colorAccion[$clave] ?? 'pc') === 'outline-pc' ? 'pc' : ($colorAccion[$clave] ?? 'pc') ?> m-btn m-btn--pill">Confirmar</button>
                        </div>
                    </form>
                <?php endforeach; ?>
            </div></div>

            <div class="m-portlet"><div class="m-portlet__body pc-portlet-pad">
                <h4 class="pc-subtitulo mt-0">Historial</h4>
                <ul class="pc-historial">
                    <?php foreach ($historial as $h): ?>
                        <li class="<?= (int) $h['visible_solicitante'] === 0 ? 'pc-historial--interna' : '' ?>">
                            <span class="pc-historial__fecha"><?= date('d/m/Y H:i', strtotime($h['creado_en'])) ?> · <?= e($h['usuario'] ?? 'Solicitante') ?></span>
                            <strong><?= (int) $h['visible_solicitante'] === 0 ? 'Nota interna' : e(Servicio::CORTO[$h['estatus_nuevo']] ?? $h['estatus_nuevo']) ?></strong>
                            <span style="white-space:pre-line"><?= e($h['comentario']) ?></span></li>
                    <?php endforeach; ?>
                </ul>
            </div></div>
        </div>
    </div>
</div>
