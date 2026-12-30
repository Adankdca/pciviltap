<?php
/**
 * Detalle del trámite para el personal + acciones disponibles según estatus y rol.
 * Variables: $tramite, $pasos, $archivos, $historial, $acciones, $requisitos, $errores, $visitas, $inspectores
 */
$t = $tramite;
$tiposArchivo = [
    'expediente' => 'Expediente', 'comprobante_pago' => 'Comprobante de pago',
    'evidencia' => 'Evidencia', 'orden_pago' => 'Orden de pago',
    // El documento final se nombra según el trámite: Dictamen, Opinión técnica o Autorización
    'documento_emitido' => mb_strtoupper(mb_substr(Tramite::nombreDocumento($t), 0, 1)) . mb_substr(Tramite::nombreDocumento($t), 1),
];
// Quién subió cada tipo de archivo
$origenArchivo = ['expediente' => 'Lo subió el solicitante', 'comprobante_pago' => 'Lo subió el solicitante', 'evidencia' => 'Lo subió el solicitante',
                  'orden_pago' => 'Lo generó la DIAR', 'documento_emitido' => 'Lo emitió la DIAR'];
$conPago = (int) $t['requiere_pago'] === 1;
$colorAccion = ['observar' => 'warning', 'observar_pago' => 'warning', 'observar_evidencias' => 'warning',
                'reprogramar_visita' => 'secondary', 'rechazar' => 'danger', 'nota' => 'secondary'];
$conVisita = (int) $t['requiere_visita'] === 1;
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <a href="<?= e($volver[0] ?? url('panel')) ?>" class="pc-volver"><i class="la la-arrow-left"></i> <?= e($volver[1] ?? 'Volver a la bandeja') ?></a>

    <!-- Barra del folio -->
    <div class="pc-bit-folio">
        <span class="pc-bit-folio__num">FOLIO: <?= e($t['folio']) ?></span>
        <span><small>Trámite:</small> <?= e($t['tipo_nombre']) ?></span>
        <span><small>Solicitante:</small> <?= e($t['sol_nombre']) ?></span>
        <span><small>Estatus:</small> <span class="m-badge m-badge--<?= e(Tramite::COLORES[$t['estatus']] ?? 'metal') ?> m-badge--wide"><?= e(Tramite::ESTATUS_CORTO[$t['estatus']] ?? $t['estatus']) ?></span></span>
    </div>

    <div class="m-portlet">
        <div class="m-portlet__body pc-portlet-pad">
            <?php require __DIR__ . '/../tramite/_pasos.php'; ?>
            <div class="pc-estatus-linea">
                <span class="m-badge m-badge--<?= e(Tramite::COLORES[$t['estatus']] ?? 'metal') ?> m-badge--wide">
                    <?= e(Tramite::ESTATUS_CORTO[$t['estatus']] ?? $t['estatus']) ?></span>
                <span class="text-muted"><?= e($t['tipo_nombre']) ?> · <?= $conPago ? 'Requiere pago' : 'Sin pago' ?><?= $conVisita ? ' · Con visita de inspección' : '' ?></span>
            </div>
        </div>
    </div>

    <?php if ($errores): ?>
        <div class="alert alert-danger"><ul class="mb-0">
            <?php foreach ($errores as $e_): ?><li><?= e($e_) ?></li><?php endforeach; ?>
        </ul></div>
    <?php endif; ?>

    <div class="row">
        <!-- ================= Columna izquierda: información ================= -->
        <div class="col-lg-7">

            <div class="m-portlet">
                <div class="m-portlet__body pc-portlet-pad">
                    <h4 class="pc-subtitulo mt-0">Archivos</h4>
                    <?php if (!$archivos): ?>
                        <p class="text-muted mb-0">El solicitante todavía no ha subido su expediente.</p>
                    <?php endif; ?>
                    <div class="pc-docs">
                        <?php foreach ($archivos as $a): ?>
                            <?php $final = $a['tipo'] === 'documento_emitido' && (int) $a['vigente'] === 1; ?>
                            <div class="pc-doc <?= (int) $a['vigente'] === 1 ? '' : 'pc-doc--anterior' ?> <?= $final ? 'pc-doc--final' : '' ?>">
                                <span class="pc-doc__icono"><i class="la <?= $a['tipo'] === 'documento_emitido' ? 'la-certificate' : 'la-file-archive-o' ?>"></i></span>
                                <span class="pc-doc__titulo">
                                    <?= e($tiposArchivo[$a['tipo']] ?? $a['tipo']) ?> · v<?= (int) $a['version'] ?>
                                    <?= $final ? '<span class="pc-doc__final">Documento final</span>' : '' ?>
                                    <?= (int) $a['vigente'] === 1 ? '' : '<span class="m-badge m-badge--metal ml-1">anterior</span>' ?>
                                    <small class="d-block pc-doc__origen"><?= e($origenArchivo[$a['tipo']] ?? '') ?><?= in_array($a['tipo'], ['orden_pago', 'documento_emitido'], true) && $a['subido_por_nombre'] ? ' · ' . e($a['subido_por_nombre']) : '' ?></small>
                                    <small class="d-block text-muted"><?= e($a['nombre_original']) ?> ·
                                        <?= number_format($a['tamano'] / 1048576, 2) ?> MB · <?= date('d/m/Y H:i', strtotime($a['subido_en'])) ?></small>
                                </span>
                                <?php if (preg_match('#^(image/(jpeg|png)|application/pdf)$#', (string) $a['mime'])): ?>
                                    <a href="<?= url('panel/descargar', ['id' => $a['id'], 'ver' => 1]) ?>" target="_blank" rel="noopener"
                                       class="btn btn-sm btn-link pc-color px-2"><i class="la la-eye"></i> Ver</a>
                                <?php endif; ?>
                                <a href="<?= url('panel/descargar', ['id' => $a['id']]) ?>" class="btn btn-sm btn-outline-pc m-btn m-btn--pill">
                                    <i class="la la-download"></i> Descargar</a>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($requisitos): ?>
                        <details class="mt-4">
                            <summary class="pc-resumen">Requisitos que debe contener el expediente (<?= count($requisitos) ?>)</summary>
                            <ol class="pc-requisitos-lista mt-3">
                                <?php foreach ($requisitos as $r): ?>
                                    <li><strong><?= e($r['nombre']) ?></strong>
                                        <?php if ($r['descripcion']): ?><small class="d-block text-muted"><?= e($r['descripcion']) ?></small><?php endif; ?></li>
                                <?php endforeach; ?>
                            </ol>
                        </details>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($conVisita): ?>
                <div class="m-portlet">
                    <div class="m-portlet__body pc-portlet-pad">
                        <h4 class="pc-subtitulo mt-0">Visita de inspección</h4>
                        <?php if (!$visitas): ?>
                            <p class="text-muted mb-0">Aún no se programa. Cuando el expediente esté correcto, usa
                                <strong>“Expediente correcto: programar visita”</strong>.</p>
                        <?php endif; ?>
                        <?php foreach ($visitas as $i => $v): $reprogramada = (int) $v['realizada'] === 0 && $v['observaciones'] !== null; ?>
                            <div class="pc-visita-fila <?= $i > 0 ? 'pc-visita-fila--anterior' : '' ?>">
                                <div class="pc-visita-fila__fecha">
                                    <strong><?= date('d/m/Y', strtotime($v['fecha_programada'])) ?></strong>
                                    <small><?= date('H:i', strtotime($v['fecha_programada'])) ?> h</small>
                                </div>
                                <div class="flex-grow-1">
                                    <?php if ((int) $v['realizada'] === 1): ?>
                                        <span class="m-badge m-badge--<?= $v['resultado'] === 'sin_observaciones' ? 'success' : 'warning' ?> m-badge--wide">
                                            <?= $v['resultado'] === 'sin_observaciones' ? 'Sin observaciones' : 'Con observaciones' ?></span>
                                    <?php elseif ($reprogramada): ?>
                                        <span class="m-badge m-badge--metal m-badge--wide">Reprogramada</span>
                                    <?php else: ?>
                                        <span class="m-badge m-badge--brand m-badge--wide">Programada</span>
                                    <?php endif; ?>
                                    <small class="d-block text-muted mt-1">Inspector: <?= e($v['inspector'] ?? 'sin asignar') ?></small>
                                    <?php if ($v['observaciones']): ?>
                                        <p class="mb-0 mt-1 small" style="white-space: pre-line"><?= e($v['observaciones']) ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <?php if ($visitas): ?>
                            <p class="small text-muted mb-0 mt-2"><i class="la la-map-marker"></i>
                                <?= e($t['domicilio']) ?><?= $t['colonia'] ? ', ' . e($t['colonia']) : '' ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="m-portlet">
                <div class="m-portlet__body pc-portlet-pad">
                    <h4 class="pc-subtitulo mt-0">Datos del trámite</h4>
                    <div class="row pc-datos">
                        <dl class="col-md-6">
                            <dt>Folio</dt><dd><?= e($t['folio']) ?></dd>
                            <dt>Solicitante</dt><dd><?= e($t['sol_nombre']) ?>
                                <small class="d-block text-muted">Persona <?= $t['sol_tipo_persona'] === 'moral' ? 'moral' : 'física' ?><?= $t['sol_razon_social'] ? ' · ' . e($t['sol_razon_social']) : '' ?></small></dd>
                            <dt>RFC</dt><dd><?= e($t['sol_rfc'] ?: '—') ?></dd>
                            <dt>Contacto</dt><dd><?= e($t['sol_telefono']) ?><small class="d-block"><a href="mailto:<?= e($t['sol_correo']) ?>"><?= e($t['sol_correo']) ?></a></small></dd>
                        </dl>
                        <dl class="col-md-6">
                            <?php $txt = TramiteTipo::etiquetas(TramiteTipo::modoRegistro($t)); ?>
                            <dt><?= e($txt['nombre']) ?></dt><dd><?= e($t['nombre_evento_establecimiento']) ?></dd>
                            <dt>Domicilio</dt><dd><?= e($t['domicilio']) ?><?= $t['colonia'] ? ', ' . e($t['colonia']) : '' ?></dd>
                            <?php if ($t['fecha_evento']): ?><dt><?= e($txt['fecha']) ?></dt><dd><?= date('d/m/Y', strtotime($t['fecha_evento'])) ?></dd><?php endif; ?>
                            <?php if ($t['aforo']): ?><dt><?= e($txt['aforo']) ?></dt><dd><?= (int) $t['aforo'] ?></dd><?php endif; ?>
                            <?php if ($t['num_empleados']): ?><dt>Empleados</dt><dd><?= (int) $t['num_empleados'] ?></dd><?php endif; ?>
                            <dt>Registrado</dt><dd><?= date('d/m/Y H:i', strtotime($t['creado_en'])) ?></dd>
                        </dl>
                    </div>
                    <?php if ($t['comentarios_solicitante']): ?>
                        <p class="pc-nota mb-0"><strong>Comentarios del solicitante:</strong> <?= e($t['comentarios_solicitante']) ?></p>
                    <?php endif; ?>
                    <?php if ($t['pago_monto'] !== null): ?>
                        <h5 class="pc-subtitulo">Orden de pago</h5>
                        <dl class="pc-datos mb-0">
                            <dt>Monto</dt><dd>$<?= number_format((float) $t['pago_monto'], 2) ?></dd>
                            <dt>Concepto</dt><dd><?= e($t['pago_concepto']) ?></dd>
                            <?php if ($t['pago_referencia']): ?><dt>Referencia</dt><dd><?= e($t['pago_referencia']) ?></dd><?php endif; ?>
                            <?php if ($t['pago_limite']): ?><dt>Fecha límite</dt><dd><?= date('d/m/Y', strtotime($t['pago_limite'])) ?></dd><?php endif; ?>
                            <?php if ((int) $t['requiere_voucher_fisico'] === 1): ?><dt>Voucher físico</dt>
                                <dd><?= $t['voucher_recibido_en'] ? 'Recibido el ' . date('d/m/Y', strtotime($t['voucher_recibido_en'])) : 'Pendiente de entregar' ?></dd><?php endif; ?>
                        </dl>
                        <?php $facModulo = 'tramite'; $facId = $t['id']; require __DIR__ . '/../pago/_factura_panel.php'; ?>
                    <?php endif; ?>
                    <?php if ($t['estatus'] === 'concluido'): ?>
                        <h5 class="pc-subtitulo">Cierre</h5>
                        <dl class="pc-datos mb-0">
                            <?php if ($t['documento_numero']): ?><dt>Documento</dt><dd><?= e($t['documento_numero']) ?></dd><?php endif; ?>
                            <dt>Indicaciones</dt><dd style="white-space: pre-line"><?= e($t['indicaciones_cierre']) ?></dd>
                        </dl>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ================= Columna derecha: acciones + historial ================= -->
        <div class="col-lg-5">

            <div class="m-portlet pc-acciones">
                <div class="m-portlet__body pc-portlet-pad">
                    <h4 class="pc-subtitulo mt-0">Acciones</h4>
                    <?php
                        $principales = array_diff_key($acciones, ['nota' => 1]);
                    ?>
                    <?php if (!$principales && $t['estatus'] !== 'concluido'): ?>
                        <p class="text-muted">
                            <?php if (in_array($t['estatus'], ['registrado', 'con_observaciones', 'autorizado', 'pago_observado', 'evidencias_pendientes'], true)
                                     && !isset($acciones['concluir'])): ?>
                                En espera del solicitante.
                            <?php elseif ($t['estatus'] === 'validado'): ?>
                                En espera de la autorización.
                            <?php else: ?>
                                No hay acciones pendientes para tu rol.
                            <?php endif; ?>
                        </p>
                    <?php endif; ?>

                    <?php if ($t['estatus'] === 'concluido'):
                        $docVigente = null;
                        foreach ($archivos as $ar) { if ($ar['tipo'] === 'documento_emitido' && (int) $ar['vigente'] === 1) { $docVigente = $ar; } }
                        $nombreDoc = Tramite::nombreDocumento($t); ?>
                        <form method="post" action="<?= url('panel/documento') ?>" enctype="multipart/form-data" class="pc-form-documento mb-3">
                            <?= csrf_campo() ?>
                            <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                            <label class="d-block mb-2">
                                <?php if ($docVigente): ?>
                                    <i class="la la-check-circle text-success"></i> <?= e(ucfirst($nombreDoc)) ?> digital adjunto (v<?= (int) $docVigente['version'] ?>). Puedes reemplazarlo:
                                <?php else: ?>
                                    <i class="la la-exclamation-circle text-warning"></i> Aún no se adjunta el <?= e($nombreDoc) ?> digital:
                                <?php endif; ?>
                            </label>
                            <div class="d-flex">
                                <input type="file" name="documento_digital" accept=".pdf,.jpg,.jpeg,.png" class="form-control m-input mr-2" required>
                                <button class="btn btn-pc m-btn m-btn--pill text-nowrap"><i class="la la-upload"></i> Subir</button>
                            </div>
                        </form>
                    <?php endif; ?>

                    <div class="pc-acciones__botones">
                        <?php foreach ($acciones as $clave => $a): ?>
                            <button type="button" class="btn btn-<?= $colorAccion[$clave] ?? 'pc' ?> m-btn m-btn--pill btn-block pc-abrir-accion"
                                    data-accion="<?= e($clave) ?>"><?= e($a['etiqueta']) ?></button>
                        <?php endforeach; ?>
                    </div>

                    <?php foreach ($acciones as $clave => $a): ?>
                        <form method="post" action="<?= url('panel/accion') ?>" class="pc-form-accion" data-accion="<?= e($clave) ?>" style="display:none"
                              <?= $clave === 'concluir' ? 'enctype="multipart/form-data"' : '' ?>>
                            <?= csrf_campo() ?>
                            <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                            <input type="hidden" name="accion" value="<?= e($clave) ?>">
                            <h5 class="pc-form-accion__titulo"><?= e($a['etiqueta']) ?></h5>

                            <?php if ($clave === 'autorizar' && $conPago): ?>
                                <p class="text-muted small">Datos de la orden de pago que verá el solicitante.</p>
                                <div class="form-group"><label>Monto a pagar *</label>
                                    <input name="pago_monto" class="form-control m-input" inputmode="decimal" placeholder="0.00" required></div>
                                <div class="form-group"><label>Concepto *</label>
                                    <input name="pago_concepto" class="form-control m-input" maxlength="250" required
                                           value="Dictamen de cumplimiento · <?= e($t['tipo_nombre']) ?>"></div>
                                <div class="row">
                                    <div class="col-6 form-group"><label>Referencia / línea de captura</label>
                                        <input name="pago_referencia" class="form-control m-input" maxlength="60"></div>
                                    <div class="col-6 form-group"><label>Fecha límite</label>
                                        <input type="date" name="pago_limite" class="form-control m-input"></div>
                                </div>
                            <?php endif; ?>

                            <?php if ($clave === 'programar_visita' || $clave === 'reprogramar_visita'): ?>
                                <div class="row">
                                    <div class="col-7 form-group"><label>Fecha de la visita *</label>
                                        <input type="date" name="visita_fecha" class="form-control m-input" min="<?= date('Y-m-d') ?>" required></div>
                                    <div class="col-5 form-group"><label>Hora *</label>
                                        <input type="time" name="visita_hora" class="form-control m-input" value="10:00" required></div>
                                </div>
                                <div class="form-group"><label>Inspector</label>
                                    <select name="inspector_id" class="form-control m-input">
                                        <option value="">— Sin asignar —</option>
                                        <?php foreach ($inspectores as $ins): ?>
                                            <option value="<?= (int) $ins['id'] ?>" <?= (int) $ins['id'] === (int) usuario_actual()['id'] ? 'selected' : '' ?>><?= e($ins['nombre']) ?></option>
                                        <?php endforeach; ?>
                                    </select></div>
                                <p class="text-muted small">El solicitante verá la fecha y la hora en su consulta.
                                    <?= $clave === 'reprogramar_visita' ? 'Escribe abajo el motivo del cambio.' : 'Abajo puedes agregar indicaciones para la visita.' ?></p>
                            <?php endif; ?>

                            <?php if ($clave === 'registrar_visita'): ?>
                                <div class="form-group pc-resultado-visita">
                                    <label class="m-radio m-radio--solid m-radio--success d-block">
                                        <input type="radio" name="visita_resultado" value="sin_observaciones" required>
                                        Sin observaciones: pasa a autorización <span></span></label>
                                    <label class="m-radio m-radio--solid m-radio--warning d-block">
                                        <input type="radio" name="visita_resultado" value="con_observaciones">
                                        Con observaciones: el solicitante enviará evidencias fotográficas <span></span></label>
                                </div>
                            <?php endif; ?>

                            <?php if ($clave === 'validar_pago'): ?>
                                <label class="m-checkbox m-checkbox--solid m-checkbox--brand mb-3">
                                    <input type="checkbox" name="requiere_voucher_fisico" value="1"> Pedir que entregue el voucher original en físico
                                    <span></span>
                                </label>
                            <?php endif; ?>

                            <?php if ($clave === 'concluir'): ?>
                                <div class="form-group"><label>Número de <?= e(Tramite::nombreDocumento($t)) ?></label>
                                    <input name="documento_numero" class="form-control m-input" maxlength="40"></div>
                                <div class="form-group"><label><?= e(ucfirst(Tramite::nombreDocumento($t))) ?> digital (opcional)</label>
                                    <input type="file" name="documento_digital" accept=".pdf,.jpg,.jpeg,.png" class="form-control m-input">
                                    <small class="text-muted">PDF o imagen. El solicitante podrá descargarlo. Si aún no está firmado, puedes subirlo después.</small></div>
                                <div class="form-group"><label>Indicaciones para el solicitante *</label>
                                    <textarea name="indicaciones_cierre" class="form-control m-input" rows="3" required
                                              placeholder="Pase a recoger su dictamen a las oficinas de la Secretaría en horario de 9:00 a 15:00."></textarea></div>
                                <?php if ((int) $t['requiere_voucher_fisico'] === 1): ?>
                                    <label class="m-checkbox m-checkbox--solid m-checkbox--brand mb-3">
                                        <input type="checkbox" name="voucher_recibido" value="1" required> Confirmo que se recibió el voucher original
                                        <span></span>
                                    </label>
                                <?php endif; ?>
                            <?php endif; ?>

                            <div class="form-group">
                                <label><?= $clave === 'nota' ? 'Nota interna (el solicitante no la ve)'
                                         : ($clave === 'registrar_visita' ? 'Observaciones de la visita (obligatorias si hay observaciones)'
                                         : ($clave === 'reprogramar_visita' ? 'Motivo de la reprogramación' : 'Comentario para el solicitante')) ?>
                                    <?= $a['comentario'] === 'obligatorio' ? '*' : '(opcional)' ?></label>
                                <textarea name="comentario" class="form-control m-input" rows="3" <?= $a['comentario'] === 'obligatorio' ? 'required' : '' ?>></textarea>
                            </div>
                            <div class="d-flex justify-content-between">
                                <button type="button" class="btn btn-secondary m-btn m-btn--pill pc-cancelar-accion">Cancelar</button>
                                <button class="btn btn-<?= $colorAccion[$clave] ?? 'pc' ?> m-btn m-btn--pill">Confirmar</button>
                            </div>
                        </form>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="m-portlet">
                <div class="m-portlet__body pc-portlet-pad">
                    <h4 class="pc-subtitulo mt-0">Historial</h4>
                    <ul class="pc-historial">
                        <?php foreach ($historial as $h): ?>
                            <li class="<?= (int) $h['visible_solicitante'] === 0 ? 'pc-historial--interna' : '' ?>">
                                <span class="pc-historial__fecha"><?= date('d/m/Y H:i', strtotime($h['creado_en'])) ?> · <?= e($h['usuario'] ?? 'Solicitante') ?></span>
                                <strong><?= (int) $h['visible_solicitante'] === 0 ? 'Nota interna'
                                        : e(Tramite::ESTATUS_CORTO[$h['estatus_nuevo']] ?? $h['estatus_nuevo']) ?></strong>
                                <span style="white-space: pre-line"><?= e($h['comentario']) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
