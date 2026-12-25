<?php
/**
 * Detalle de una solicitud DRR (capacitación o comité) con sus acciones, archivos y constancias.
 * Variables: $s, $archivos, $integrantes, $participantes, $cons (datos de la constancia con sugeridos), $aj, $historial, $acciones
 */
$f = $s['estatus'];
$esCap = $s['tipo'] === 'capacitacion';
$finales = ['concluido', 'no_procede', 'cancelado'];
$src = fn($a, $ver = 1) => url('drr/archivo', ['id' => $a['id'], 'ver' => $ver]);
$esImg = fn($a) => str_starts_with($a['mime'], 'image/');
$delSolicitante = array_values(array_filter($archivos, fn($a) => $a['subido_por'] === null));
$delArea = array_values(array_filter($archivos, fn($a) => $a['subido_por'] !== null));
$fotosArea = array_values(array_filter($delArea, $esImg));
$docsArea = array_values(array_filter($delArea, fn($a) => !str_starts_with($a['mime'], 'image/')));
$colorAccion = ['observar' => 'warning', 'observar_pago' => 'warning', 'no_procede' => 'danger', 'cancelar' => 'danger',
                'nota' => 'secondary', 'reagendar' => 'outline-pc', 'reprogramar_visita' => 'outline-pc', 'corregir_constancias' => 'outline-pc',
                'avisar_entrega' => 'outline-pc'];
$limite = Servicio::fechaLimite($s['creado_en'], (int) $aj['dias_respuesta']);
$hora = fn($t) => date('H:i', strtotime($t));
$verConstancias = $esCap && in_array($f, ['impartida', 'constancias_emitidas', 'concluido'], true);
$editarConstancias = $f === 'impartida';
$listo = (int) $s['num_participantes'] > 0;
$numFirmadas = count(array_filter($participantes, fn($p) => $p['firmada_archivo']));
$editarFirmadas = Reduccion::firmadasEditables($s);
$quitable = fn($a) => in_array($a['tipo'], ['evidencia', 'documento_area'], true) && !in_array($f, $finales, true);
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <a href="<?= url('drr/solicitudes') ?>" class="pc-volver"><i class="la la-arrow-left"></i> Volver a la bandeja</a>
    <!-- Barra del folio -->
    <div class="pc-bit-folio">
        <span class="pc-bit-folio__num">FOLIO: <?= e($s['folio']) ?></span>
        <span><small>Solicitud:</small> <?= e(Reduccion::titulo($s)) ?></span>
        <span><small>Recibida:</small> <?= date('d/m/Y', strtotime($s['creado_en'])) ?></span>
        <span><small>Estatus:</small> <span class="m-badge m-badge--<?= Reduccion::COLOR[$f] ?? 'metal' ?> m-badge--wide"><?= e(Reduccion::CORTO[$f] ?? $f) ?></span></span>
    </div>
    <div class="row">
        <div class="col-lg-7">
            <div class="m-portlet"><div class="m-portlet__body pc-portlet-pad">
                <div class="d-flex flex-wrap align-items-center mb-3">
                    <div><span class="pc-seccion__pre"><?= e(Reduccion::titulo($s)) ?></span>
                        <h3 class="pc-curso-titulo mb-0"><?= e($s['folio']) ?></h3></div>
                    <span class="m-badge m-badge--<?= Reduccion::COLOR[$f] ?? 'metal' ?> m-badge--wide ml-auto"><?= e(Reduccion::CORTO[$f] ?? $f) ?></span>
                </div>
                <p class="text-muted small">Recibida el <?= date('d/m/Y H:i', strtotime($s['creado_en'])) ?> · respuesta a más tardar el <strong><?= date('d/m/Y', strtotime($limite)) ?></strong></p>

                <?php if ($s['agenda_inicio']): ?>
                    <div class="pc-cita <?= $f === 'agendado' ? '' : 'pc-cita--ok' ?>"><i class="la la-calendar-check-o"></i><div>
                        <small><?= $f === 'agendado' ? 'Capacitación agendada' : 'Capacitación' ?></small>
                        <strong><?= e(fecha_larga($s['agenda_inicio'])) ?><?= $s['agenda_fin'] && $s['agenda_fin'] !== substr($s['agenda_inicio'], 0, 10) ? ' al ' . e(fecha_larga($s['agenda_fin'])) : '' ?> · <?= $hora($s['agenda_inicio']) ?> h</strong>
                        <span><?= e($s['agenda_lugar']) ?></span></div></div>
                <?php endif; ?>
                <?php if ($s['visita_fecha']): ?>
                    <div class="pc-cita <?= $f === 'visita_programada' ? '' : 'pc-cita--ok' ?>"><i class="la la-home"></i><div><small>Visita para conformar el comité</small>
                        <strong><?= e(fecha_larga($s['visita_fecha'])) ?> · <?= $hora($s['visita_fecha']) ?> h</strong>
                        <span><?= e($s['domicilio']) ?><?= $s['colonia'] ? ', col. ' . e($s['colonia']) : '' ?></span></div></div>
                <?php endif; ?>
                <?php if ($s['pago_monto'] !== null): ?>
                    <dl class="pc-datos pc-datos--fila">
                        <dt>Pago</dt><dd><strong>$<?= number_format((float) $s['pago_monto'], 2) ?></strong>
                            <small class="text-muted">(<?= (int) $s['personas'] ?> × $<?= number_format((float) $s['pago_precio'], 2) ?>)</small>
                            <?= $s['pago_concepto'] ? ' · ' . e($s['pago_concepto']) : '' ?><?= $s['pago_referencia'] ? ' · Ref. ' . e($s['pago_referencia']) : '' ?>
                            <?= $s['pago_validado_en'] ? ' · <span class="text-success">validado ' . date('d/m/Y', strtotime($s['pago_validado_en'])) . '</span>' : '' ?></dd>
                    </dl>
                    <?php $facModulo = 'drr'; $facId = $s['id']; require __DIR__ . '/../pago/_factura_panel.php'; ?>
                <?php endif; ?>
                <?php if ($s['entrega_aviso']): ?>
                    <div class="pc-aviso-gris small mb-3"><strong>Aviso de entrega física:</strong> <?= e($s['entrega_aviso']) ?></div>
                <?php endif; ?>

                <?php require __DIR__ . '/../reduccion/_datos.php'; ?>

                <h5 class="pc-subtitulo" id="archivos">Documentos del solicitante</h5>
                <?php if (!$delSolicitante): ?><p class="text-muted small">Sin documentos.</p><?php endif; ?>
                <?php foreach ($delSolicitante as $a): ?>
                    <a href="<?= $src($a) ?>" <?= $esImg($a) ? 'class="pc-guia glightbox" data-gallery="solicitante" data-type="image" data-title="' . e((Reduccion::TIPOS_ARCHIVO[$a['tipo']] ?? $a['tipo']) . ($a['integrante'] ? ' · ' . $a['integrante'] : '')) . '"'
                                                    : 'class="pc-guia" target="_blank" rel="noopener"' ?>>
                        <i class="la la-<?= $esImg($a) ? 'image' : 'file-text' ?>"></i><span><?= e(Reduccion::TIPOS_ARCHIVO[$a['tipo']] ?? $a['tipo']) ?><?= $a['integrante'] ? ' · ' . e($a['integrante']) : '' ?>
                            <small><?= e($a['nombre']) ?> · <?= date('d/m/Y H:i', strtotime($a['creado_en'])) ?></small></span></a>
                <?php endforeach; ?>

                <h5 class="pc-subtitulo"><?= $esCap ? 'Evidencias y documentos de la DRR' : 'Acta, validación y documentos de la DRR' ?></h5>
                <?php if (!$delArea): ?><p class="text-muted small">Aún no hay archivos del área.</p><?php endif; ?>
                <?php if ($fotosArea): ?>
                    <div class="pc-galeria">
                        <?php foreach ($fotosArea as $a): ?>
                            <div class="pc-drr-foto">
                                <a href="<?= $src($a) ?>" class="glightbox pc-galeria__item" data-gallery="drr" data-type="image"
                                   data-title="<?= e(Reduccion::TIPOS_ARCHIVO[$a['tipo']] ?? $a['tipo']) ?><?= $a['descripcion'] ? ' · ' . e($a['descripcion']) : '' ?>">
                                    <img src="<?= $src($a) ?>" alt="<?= e($a['nombre']) ?>" loading="lazy"></a>
                                <?php if ($quitable($a)): ?>
                                    <form method="post" action="<?= url('drr/quitar-archivo') ?>" class="pc-drr-foto__quitar" onsubmit="return confirm('¿Quitar esta foto?')">
                                        <?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int) $s['id'] ?>"><input type="hidden" name="archivo" value="<?= (int) $a['id'] ?>">
                                        <button class="btn btn-sm btn-danger m-btn--pill" title="Quitar"><i class="la la-trash"></i></button></form>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php foreach ($docsArea as $a): ?>
                    <div class="d-flex align-items-center">
                        <a href="<?= $src($a) ?>" target="_blank" rel="noopener" class="pc-guia flex-grow-1">
                            <i class="la la-file-text"></i><span><?= e(Reduccion::TIPOS_ARCHIVO[$a['tipo']] ?? $a['tipo']) ?>
                                <?= in_array($a['tipo'], Reduccion::ARCHIVOS_PUBLICOS_AREA, true) ? '<span class="m-badge m-badge--success m-badge--wide ml-1">lo ve el solicitante</span>' : '' ?>
                                <small><?= e($a['nombre']) ?><?= $a['descripcion'] ? ' · ' . e($a['descripcion']) : '' ?> · <?= date('d/m/Y H:i', strtotime($a['creado_en'])) ?> · <?= e($a['usuario']) ?></small></span></a>
                        <?php if ($quitable($a)): ?>
                            <form method="post" action="<?= url('drr/quitar-archivo') ?>" onsubmit="return confirm('¿Quitar este archivo?')">
                                <?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int) $s['id'] ?>"><input type="hidden" name="archivo" value="<?= (int) $a['id'] ?>">
                                <button class="btn btn-sm btn-link text-danger" title="Quitar"><i class="la la-trash"></i></button></form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
                <?php if (!in_array($f, $finales, true)): ?>
                    <details class="mt-3">
                        <summary class="pc-color small">Agregar evidencias o un documento para el solicitante</summary>
                        <form method="post" action="<?= url('drr/adjuntar') ?>" enctype="multipart/form-data" class="mt-2">
                            <?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                            <div class="d-flex flex-wrap">
                                <select name="tipo" class="form-control m-input mr-2 mb-2" style="max-width:240px">
                                    <option value="evidencia">Evidencia (solo personal)</option>
                                    <option value="documento_area">Documento para el solicitante</option></select>
                                <input type="file" name="archivos[]" multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx,.ppt,.pptx" class="form-control m-input mr-2 mb-2" style="max-width:320px" required>
                            </div>
                            <div class="d-flex flex-wrap">
                                <input name="descripcion" maxlength="300" class="form-control m-input mr-2 mb-2" style="max-width:420px" placeholder="Descripción (opcional)">
                                <button class="btn btn-outline-pc m-btn m-btn--pill mb-2"><i class="la la-upload"></i> Agregar</button>
                            </div>
                        </form>
                    </details>
                <?php endif; ?>
            </div></div>

            <?php if ($verConstancias): ?>
                <div class="m-portlet" id="constancias"><div class="m-portlet__body pc-portlet-pad">
                    <div class="d-flex flex-wrap align-items-center mb-2">
                        <h4 class="pc-subtitulo m-0">Constancias</h4>
                        <?php if ($s['cons_emitidas_en']): ?>
                            <span class="m-badge m-badge--success m-badge--wide ml-2">Entregadas el <?= date('d/m/Y', strtotime($s['cons_emitidas_en'])) ?>
                                · <?= trim(((int) $s['cons_digital'] ? 'en digital' : '') . ((int) $s['cons_digital'] && $s['cons_recoger'] ? ' y ' : '') . ($s['cons_recoger'] ? 'para recoger' : '')) ?></span>
                        <?php endif; ?>
                        <?php if ($participantes): ?>
                            <a href="<?= url('drr/constancias', ['id' => $s['id']]) ?>" class="btn btn-sm btn-pc m-btn m-btn--pill ml-auto" title="Para imprimir y pasar a firma"><i class="la la-download"></i> Generar PDF (<?= count($participantes) ?>)</a>
                            <a href="<?= url('drr/constancias', ['id' => $s['id'], 'p' => $participantes[0]['id'], 'vista' => 1]) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-pc m-btn m-btn--pill ml-2"><i class="la la-eye"></i> Vista previa</a>
                        <?php endif; ?>
                    </div>
                    <p class="text-muted small">
                        <?php if ($editarConstancias): ?>1. Captura a las personas capacitadas y los datos de la constancia. <?php endif; ?>
                        Genera el PDF, imprímelo y pásalo a firma. Después sube la constancia <b>firmada</b> de cada persona con <i class="la la-upload"></i>.
                        El solicitante <b>nunca</b> recibe las constancias generadas sin firma: solo las firmadas, si eliges entregarlas en digital.</p>

                    <div class="row">
                        <?php if ($editarConstancias): ?>
                        <div class="col-md-5">
                            <h6 class="pc-docs-sec mt-2">Personas capacitadas <span><?= count($participantes) ?></span></h6>
                            <?php if ($editarConstancias): ?>
                                <details <?= $participantes ? '' : 'open' ?>>
                                    <summary class="pc-color small mb-2"><?= $participantes ? 'Editar la lista' : 'Capturar la lista' ?></summary>
                                    <form method="post" action="<?= url('drr/participantes') ?>">
                                        <?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                                        <textarea name="nombres" rows="10" class="form-control m-input mb-2" placeholder="Un nombre completo por renglón (puedes pegarlos desde Excel)"><?= e(implode("\n", array_column($participantes, 'nombre'))) ?></textarea>
                                        <button class="btn btn-sm btn-outline-pc m-btn m-btn--pill"><i class="la la-save"></i> Guardar lista</button>
                                        <small class="text-muted d-block mt-1">Solicitó <?= (int) $s['personas'] ?> persona(s). Las constancias firmadas de quienes sigan en la lista se conservan.</small>
                                    </form>
                                </details>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                        <div class="col-12 order-md-last">
                            <?php if ($participantes): ?>
                                <h6 class="pc-docs-sec mt-3">Constancias firmadas <span><?= $numFirmadas ?> de <?= count($participantes) ?></span></h6>
                                <ol class="pc-drr-personas">
                                    <?php foreach ($participantes as $p): ?>
                                        <li class="<?= $p['firmada_archivo'] ? 'pc-drr-personas--ok' : '' ?>">
                                            <span class="pc-drr-personas__nombre"><?= e($p['nombre']) ?>
                                                <?php if ($p['firmada_archivo']): ?><small>Firmada · <?= date('d/m/Y H:i', strtotime($p['firmada_en'])) ?></small><?php endif; ?></span>
                                            <a href="<?= url('drr/constancias', ['id' => $s['id'], 'p' => $p['id']]) ?>" class="pc-drr-ico" title="Descargar la constancia generada (sin firma)"><i class="la la-download"></i></a>
                                            <?php if ($p['firmada_archivo']):
                                                $esFoto = str_starts_with((string) $p['firmada_mime'], 'image/');
                                                $urlF = url('drr/ver-firmada', ['id' => $s['id'], 'p' => $p['id'], 'ver' => 1]); ?>
                                                <a href="<?= $urlF ?>" class="pc-drr-ico pc-drr-ico--ok <?= $esFoto ? 'glightbox' : '' ?>" title="Ver la constancia firmada"
                                                   <?= $esFoto ? 'data-gallery="firmadas" data-type="image" data-title="' . e($p['nombre']) . '"' : 'target="_blank" rel="noopener"' ?>><i class="la la-file-pdf-o"></i></a>
                                            <?php endif; ?>
                                            <?php if ($editarFirmadas): ?>
                                                <form method="post" action="<?= url('drr/firmada') ?>" enctype="multipart/form-data" class="pc-drr-subir">
                                                    <?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int) $s['id'] ?>"><input type="hidden" name="p" value="<?= (int) $p['id'] ?>">
                                                    <label class="pc-drr-ico" title="<?= $p['firmada_archivo'] ? 'Sustituir la constancia firmada' : 'Subir la constancia firmada' ?>">
                                                        <i class="la la-<?= $p['firmada_archivo'] ? 'refresh' : 'upload' ?>"></i>
                                                        <input type="file" name="firmada" accept=".pdf,.jpg,.jpeg,.png" class="pc-drr-subir__input"></label>
                                                </form>
                                                <?php if ($p['firmada_archivo']): ?>
                                                    <form method="post" action="<?= url('drr/quitar-firmada') ?>" onsubmit="return confirm('¿Quitar la constancia firmada de <?= e(addslashes($p['nombre'])) ?>?')">
                                                        <?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int) $s['id'] ?>"><input type="hidden" name="p" value="<?= (int) $p['id'] ?>">
                                                        <button class="pc-drr-ico pc-drr-ico--quitar" title="Quitar la constancia firmada"><i class="la la-trash"></i></button></form>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ol>
                            <?php endif; ?>
                        </div>
                        <div class="<?= $editarConstancias ? 'col-md-7' : 'col-12' ?>">
                            <h6 class="pc-docs-sec mt-2">Datos de la constancia</h6>
                            <form method="post" action="<?= url('drr/datos-constancia') ?>">
                                <?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                                <fieldset <?= $editarConstancias ? '' : 'disabled' ?>>
                                    <div class="form-group"><label>Nombre de la capacitación *</label>
                                        <input name="cons_capacitacion" value="<?= e($cons['capacitacion']) ?>" maxlength="250" class="form-control m-input" required></div>
                                    <div class="form-group"><label>Texto *</label>
                                        <textarea name="cons_texto" rows="4" maxlength="1200" class="form-control m-input" required><?= e($cons['texto']) ?></textarea>
                                        <small class="text-muted">{capacitacion} = el nombre de arriba en negritas · **texto** = negritas · [[texto]] = guinda en negritas</small></div>
                                    <div class="row">
                                        <div class="col-7 form-group"><label>Instructor *</label>
                                            <input name="cons_instructor" value="<?= e($cons['instructor_nombre']) ?>" maxlength="200" class="form-control m-input" required placeholder="QFB. Nombre Apellido"></div>
                                        <div class="col-5 form-group"><label>Folio CONOCER</label>
                                            <input name="cons_instructor_folio" value="<?= e($cons['instructor_folio']) ?>" maxlength="60" class="form-control m-input" placeholder="D-0000000000"></div>
                                        <div class="col-5 form-group"><label>Fecha de emisión *</label>
                                            <input type="date" name="cons_fecha" value="<?= e($cons['fecha']) ?>" class="form-control m-input" required></div>
                                        <div class="col-7 form-group"><label>Secretario *</label>
                                            <input name="cons_secretario" value="<?= e($cons['secretario_nombre']) ?>" maxlength="200" class="form-control m-input" required></div>
                                        <div class="col-12 form-group"><label>Cargo</label>
                                            <input name="cons_secretario_cargo" value="<?= e($cons['secretario_cargo']) ?>" maxlength="150" class="form-control m-input"></div>
                                    </div>
                                    <?php if ($editarConstancias): ?>
                                        <button class="btn btn-sm btn-outline-pc m-btn m-btn--pill"><i class="la la-save"></i> Guardar datos</button>
                                        <?php if (!Reduccion::constanciaCompleta($s)): ?><small class="text-warning d-block mt-1">Aún no se guardan: revisa y guárdalos antes de generar el PDF.</small><?php endif; ?>
                                    <?php endif; ?>
                                </fieldset>
                            </form>
                        </div>
                    </div>
                </div></div>
            <?php endif; ?>
        </div>

        <div class="col-lg-5">
            <div class="m-portlet pc-acciones"><div class="m-portlet__body pc-portlet-pad">
                <h4 class="pc-subtitulo mt-0">Acciones</h4>
                <?php if (count($acciones) <= 1 && !in_array($f, $finales, true)): ?>
                    <p class="text-muted">En espera del solicitante.</p>
                <?php endif; ?>
                <div class="pc-acciones__botones">
                    <?php foreach ($acciones as $clave => $a): ?>
                        <button type="button" class="btn btn-<?= $colorAccion[$clave] ?? 'pc' ?> m-btn m-btn--pill btn-block pc-abrir-accion" data-accion="<?= e($clave) ?>"><?= e($a['etiqueta']) ?></button>
                    <?php endforeach; ?>
                </div>
                <?php foreach ($acciones as $clave => $a): ?>
                    <form method="post" action="<?= url('drr/accion') ?>" class="pc-form-accion" data-accion="<?= e($clave) ?>" style="display:none" enctype="multipart/form-data">
                        <?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int) $s['id'] ?>"><input type="hidden" name="accion" value="<?= e($clave) ?>">
                        <h5 class="pc-form-accion__titulo"><?= e($a['etiqueta']) ?></h5>

                        <?php if ($clave === 'autorizar'): ?>
                            <p class="text-muted small mb-2">Precio por persona del catálogo × <?= (int) $s['personas'] ?> persona(s). Puedes ajustarlo. Con total $0 pasa directo a agendar.</p>
                            <div class="row pc-drr-pago" data-personas="<?= (int) $s['personas'] ?>">
                                <div class="col-6 form-group"><label>Precio por persona *</label>
                                    <input name="pago_precio" value="<?= number_format((float) $s['tipo_precio'], 2, '.', '') ?>" class="form-control m-input pc-drr-precio" inputmode="decimal" required></div>
                                <div class="col-6 form-group"><label>Total *</label>
                                    <input name="pago_monto" value="<?= number_format(Reduccion::montoSugerido($s), 2, '.', '') ?>" class="form-control m-input pc-drr-monto" inputmode="decimal" required></div>
                                <div class="col-12 form-group"><label>Concepto</label>
                                    <input name="pago_concepto" value="<?= e($aj['pago_concepto'] . ($s['capacitacion_nombre'] ? ': ' . $s['capacitacion_nombre'] : '')) ?>" maxlength="250" class="form-control m-input"></div>
                                <div class="col-7 form-group"><label>Referencia / línea de captura</label><input name="pago_referencia" maxlength="60" class="form-control m-input"></div>
                                <div class="col-5 form-group"><label>Fecha límite</label><input type="date" name="pago_limite" min="<?= date('Y-m-d') ?>" class="form-control m-input"></div>
                                <div class="col-12 form-group"><label>Formato de pago <small class="text-muted">(opcional · el solicitante lo descarga)</small></label>
                                    <input type="file" name="formato[]" multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx" class="form-control m-input"></div>
                            </div>
                        <?php endif; ?>

                        <?php if ($clave === 'agendar' || $clave === 'reagendar'): ?>
                            <div class="row">
                                <div class="col-7 form-group"><label>Inicia *</label><input type="date" name="fecha" min="<?= date('Y-m-d') ?>" class="form-control m-input" required
                                    value="<?= $s['agenda_inicio'] ? substr($s['agenda_inicio'], 0, 10) : '' ?>"></div>
                                <div class="col-5 form-group"><label>Hora *</label><input type="time" name="hora" class="form-control m-input" required
                                    value="<?= $s['agenda_inicio'] ? substr($s['agenda_inicio'], 11, 5) : '09:00' ?>"></div>
                                <div class="col-7 form-group"><label>Termina *</label><input type="date" name="fecha_fin" min="<?= date('Y-m-d') ?>" class="form-control m-input" required
                                    value="<?= e((string) $s['agenda_fin']) ?>"></div>
                                <div class="col-12 form-group"><label>Lugar *</label><input name="lugar" maxlength="250" class="form-control m-input" required
                                    value="<?= e($s['agenda_lugar'] ?: $s['domicilio']) ?>"></div>
                            </div>
                            <p class="text-muted small">Recuerda: mínimo 8 horas en 2 días. El solicitante verá la fecha y le llegará por correo.</p>
                        <?php endif; ?>

                        <?php if ($clave === 'registrar_imparticion'): ?>
                            <div class="form-group"><label>Evidencias * <small class="text-muted">(fotos, listas de asistencia, documentos; hasta <?= 20 ?>)</small></label>
                                <input type="file" name="evidencias[]" multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx,.ppt,.pptx" class="form-control m-input" required></div>
                            <p class="text-muted small">Después captura a las personas capacitadas y los datos de la constancia.</p>
                        <?php endif; ?>

                        <?php if ($clave === 'emitir_constancias'): $todas = $listo && $numFirmadas === count($participantes); ?>
                            <ul class="pc-drr-check">
                                <li class="<?= $listo ? 'ok' : '' ?>"><?= count($participantes) ?> persona(s) capacitada(s) capturada(s)</li>
                                <li class="<?= $todas ? 'ok' : '' ?>"><?= $numFirmadas ?> de <?= count($participantes) ?> constancias firmadas subidas</li>
                            </ul>
                            <p class="text-muted small mb-2">Elige cómo se entregan (puede ser ambas):</p>
                            <label class="m-checkbox d-block <?= $todas ? '' : 'text-muted' ?>"><input type="checkbox" name="cons_digital" value="1" <?= $todas ? '' : 'disabled' ?>>
                                Enviar en digital las constancias firmadas<span></span></label>
                            <?php if (!$todas): ?><small class="text-warning d-block mb-2" style="margin-top:-6px">Para enviarlas en digital sube primero la firmada de cada persona.</small><?php endif; ?>
                            <label class="m-checkbox d-block"><input type="checkbox" name="cons_avisar" value="1" class="pc-drr-avisar">
                                Avisar que pasen a recoger las constancias físicas<span></span></label>
                            <div class="form-group pc-drr-recoger" style="display:none"><label>Dónde y cuándo *</label>
                                <textarea name="cons_recoger" rows="3" maxlength="2000" class="form-control m-input"
                                          placeholder="Ej. Oficinas de la Secretaría, 6ª Sur esquina 2ª Poniente, de lunes a viernes de 9 a 15 h. Traer identificación."></textarea></div>
                        <?php endif; ?>

                        <?php if ($clave === 'programar_visita' || $clave === 'reprogramar_visita'): ?>
                            <div class="row">
                                <div class="col-7 form-group"><label>Fecha *</label><input type="date" name="fecha" min="<?= date('Y-m-d') ?>" class="form-control m-input" required
                                    value="<?= $s['visita_fecha'] ? substr($s['visita_fecha'], 0, 10) : '' ?>"></div>
                                <div class="col-5 form-group"><label>Hora *</label><input type="time" name="hora" class="form-control m-input" required
                                    value="<?= $s['visita_fecha'] ? substr($s['visita_fecha'], 11, 5) : '10:00' ?>"></div>
                            </div>
                        <?php endif; ?>

                        <?php if ($clave === 'enviar_validacion'): ?>
                            <div class="form-group"><label>Acta del comité * <small class="text-muted">(PDF o foto)</small></label>
                                <input type="file" name="acta[]" multiple accept=".pdf,.jpg,.jpeg,.png" class="form-control m-input" required></div>
                            <p class="text-muted small">Queda registrado que el acta se envió a validación. Cuando regrese validada, súbela con "Subir documento validado".</p>
                        <?php endif; ?>

                        <?php if ($clave === 'registrar_validacion'): ?>
                            <div class="form-group"><label>Documento validado * <small class="text-muted">(PDF o foto)</small></label>
                                <input type="file" name="validacion[]" accept=".pdf,.jpg,.jpeg,.png" class="form-control m-input" required></div>
                            <p class="text-muted small">El solicitante podrá descargarlo desde su consulta.</p>
                        <?php endif; ?>

                        <div class="form-group">
                            <label><?= $clave === 'nota' ? 'Nota interna (el solicitante no la ve)'
                                     : ($clave === 'avisar_entrega' ? 'Dónde y cuándo puede recoger el documento físico'
                                     : (in_array($clave, ['reagendar', 'reprogramar_visita'], true) ? 'Motivo del cambio' : 'Comentario para el solicitante')) ?>
                                <?= $a['comentario'] === 'obligatorio' ? '*' : '(opcional)' ?></label>
                            <textarea name="comentario" class="form-control m-input" rows="3" <?= $a['comentario'] === 'obligatorio' ? 'required' : '' ?>
                                      <?= $clave === 'avisar_entrega' ? 'placeholder="Ej. Puede recogerlo en las oficinas de la Secretaría, 6ª Sur esquina 2ª Poniente, de lunes a viernes de 9 a 15 h."' : '' ?>></textarea>
                        </div>
                        <div class="d-flex justify-content-between">
                            <button type="button" class="btn btn-secondary m-btn m-btn--pill pc-cancelar-accion">Cancelar</button>
                            <button class="btn btn-<?= ($colorAccion[$clave] ?? 'pc') === 'outline-pc' ? 'pc' : ($colorAccion[$clave] ?? 'pc') ?> m-btn m-btn--pill"
                                    <?= $clave === 'emitir_constancias' && !$listo ? 'disabled' : '' ?>>Confirmar</button>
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
                            <strong><?= (int) $h['visible_solicitante'] === 0 ? 'Nota interna' : e(Reduccion::CORTO[$h['estatus_nuevo']] ?? $h['estatus_nuevo']) ?></strong>
                            <span style="white-space:pre-line"><?= e($h['comentario']) ?></span></li>
                    <?php endforeach; ?>
                </ul>
            </div></div>
        </div>
    </div>
</div>
