<?php
/**
 * Solicitud a la DRR: capacitación (empresa o persona física) o comité en la colonia (con sus integrantes).
 * Variables: $tipo ('capacitacion'|'comite'), $tipos (capacitaciones activas), $aj (ajustes), $d, $integrantes, $errores
 */
require __DIR__ . '/../portal/_encabezado.php';
$v = fn($k) => e((string) ($d[$k] ?? ''));
$esCap = $tipo === 'capacitacion';
$maxInt = (int) $aj['comite_max_integrantes'];
$filas = $integrantes ?: [['nombre' => '', 'telefono' => '']];
$reqs = Reduccion::lineas($esCap ? $aj['requisitos_capacitacion'] : $aj['requisitos_comite']);
$reglas = $esCap ? Reduccion::lineas($aj['reglas_capacitacion']) : [];
$n = 1;
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <form method="post" enctype="multipart/form-data" class="row" id="pc_form_drr">
        <?= csrf_campo() ?><input type="hidden" name="tipo" value="<?= e($tipo) ?>">
        <div class="col-lg-8">
            <?php if ($errores): ?>
                <div class="alert alert-danger"><?php foreach ($errores as $er): ?><div><?= e($er) ?></div><?php endforeach; ?>
                    <div class="mt-1 small">Los archivos que ya adjuntaste se conservan (marcados en verde).</div></div>
            <?php endif; ?>

            <?php if ($esCap): ?>
                <div class="m-portlet"><div class="m-portlet__body pc-portlet-pad">
                    <h4 class="pc-subtitulo mt-0"><?= $n++ ?>. Capacitación</h4>
                    <div class="pc-drr-elegir">
                        <?php foreach ($tipos as $t): $temas = Reduccion::lineas($t['temas']); ?>
                            <label class="pc-drr-opcion">
                                <input type="radio" name="capacitacion_tipo_id" value="<?= (int) $t['id'] ?>" required
                                       data-precio="<?= e($t['precio_persona']) ?>" data-max="<?= (int) $t['max_personas'] ?>"
                                       <?= (int) ($d['capacitacion_tipo_id'] ?? 0) === (int) $t['id'] ? 'checked' : '' ?>>
                                <span class="pc-drr-opcion__caja">
                                    <strong><?= e($t['nombre']) ?></strong>
                                    <?php if ($temas): ?><small><?= e(implode(' · ', $temas)) ?></small><?php endif; ?>
                                    <span class="pc-drr-opcion__pie">
                                        <?= (float) $t['precio_persona'] > 0 ? '$' . number_format((float) $t['precio_persona'], 2) . ' por persona' : 'Costo por confirmar' ?>
                                        <?= $t['max_personas'] ? ' · hasta ' . (int) $t['max_personas'] . ' personas' : '' ?>
                                    </span>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <div class="row mt-3">
                        <div class="col-md-5 form-group mb-md-0"><label>¿Cuántas personas recibirán la capacitación? *</label>
                            <input type="number" name="personas" id="pc_drr_personas" value="<?= $v('personas') ?>" min="1" class="form-control m-input" required></div>
                        <div class="col-md-7 d-flex align-items-end">
                            <div class="pc-drr-costo" id="pc_drr_costo" hidden>Costo estimado: <strong></strong>
                                <small>La DRR confirma el monto al revisar tu solicitud.</small></div>
                        </div>
                    </div>
                </div></div>
            <?php endif; ?>

            <div class="m-portlet"><div class="m-portlet__body pc-portlet-pad">
                <h4 class="pc-subtitulo mt-0"><?= $n++ ?>. <?= $esCap ? 'Datos del solicitante' : 'Datos de contacto' ?></h4>
                <div class="row">
                    <?php if ($esCap): ?>
                        <div class="col-md-12 form-group"><label class="d-block">Tipo de persona *</label>
                            <div class="m-radio-inline">
                                <label class="m-radio m-radio--solid"><input type="radio" name="sol_persona" value="moral" <?= ($d['sol_persona'] ?? 'moral') !== 'fisica' ? 'checked' : '' ?>> Persona moral (empresa o institución)<span></span></label>
                                <label class="m-radio m-radio--solid"><input type="radio" name="sol_persona" value="fisica" <?= ($d['sol_persona'] ?? '') === 'fisica' ? 'checked' : '' ?>> Persona física<span></span></label>
                            </div></div>
                        <div class="col-md-8 form-group"><label id="pc_drr_nombre_lbl">Razón social *</label>
                            <input name="sol_nombre" value="<?= $v('sol_nombre') ?>" class="form-control m-input" maxlength="200" required></div>
                        <div class="col-md-4 form-group"><label>RFC *</label>
                            <input name="sol_rfc" value="<?= $v('sol_rfc') ?>" class="form-control m-input text-uppercase" maxlength="13" required></div>
                    <?php endif; ?>
                    <div class="col-md-12 form-group"><label><?= $esCap ? 'Nombre de la persona de contacto *' : 'Nombre completo *' ?></label>
                        <input name="contacto_nombre" value="<?= $v('contacto_nombre') ?>" class="form-control m-input" maxlength="200" required autocomplete="name"></div>
                    <div class="col-md-<?= $esCap ? 6 : 4 ?> form-group"><label>Teléfono * <small class="text-muted">(10 dígitos)</small></label>
                        <input name="contacto_telefono" value="<?= $v('contacto_telefono') ?>" class="form-control m-input" maxlength="15" inputmode="tel" required autocomplete="tel"></div>
                    <div class="col-md-<?= $esCap ? 6 : 5 ?> form-group"><label>Correo electrónico * <small class="text-muted">(para avisarte del avance)</small></label>
                        <input type="email" name="contacto_correo" value="<?= $v('contacto_correo') ?>" class="form-control m-input" maxlength="150" required autocomplete="email"></div>
                    <?php if (!$esCap): ?>
                        <div class="col-md-3 form-group"><label>RFC <small class="text-muted">(si tienes)</small></label>
                            <input name="sol_rfc" value="<?= $v('sol_rfc') ?>" class="form-control m-input text-uppercase" maxlength="13"></div>
                    <?php endif; ?>
                    <div class="col-md-12 form-group"><label><?= $esCap ? 'Dirección *' : 'Dirección donde se conformará el comité *' ?></label>
                        <input name="domicilio" value="<?= $v('domicilio') ?>" class="form-control m-input" maxlength="250" required placeholder="Calle, número"></div>
                    <div class="col-md-<?= $esCap ? 6 : 4 ?> form-group"><label>Colonia<?= $esCap ? '' : ' *' ?></label>
                        <input name="colonia" value="<?= $v('colonia') ?>" class="form-control m-input" maxlength="120" <?= $esCap ? '' : 'required' ?>></div>
                    <div class="col-md-<?= $esCap ? 6 : 4 ?> form-group"><label>Localidad<?= $esCap ? ' *' : '' ?></label>
                        <input name="localidad" value="<?= $v('localidad') ?>" class="form-control m-input" maxlength="120" <?= $esCap ? 'required' : '' ?> placeholder="Ej. Tapachula de Córdova y Ordóñez"></div>
                    <?php if (!$esCap): ?>
                        <div class="col-md-4 form-group"><label>Municipio *</label>
                            <input name="municipio" value="<?= $v('municipio') ?>" class="form-control m-input" maxlength="100" required></div>
                    <?php endif; ?>
                </div>
            </div></div>

            <?php if ($esCap): ?>
                <div class="m-portlet"><div class="m-portlet__body pc-portlet-pad">
                    <h4 class="pc-subtitulo mt-0"><?= $n++ ?>. Oficio de solicitud</h4>
                    <div class="row">
                        <div class="col-md-12 form-group"><label>Oficio dirigido al titular de la Secretaría *</label>
                            <?php $adj = $adjuntos['oficio'] ?? null; ?>
                            <?php if ($adj): ?>
                                <input type="hidden" name="oficio_tmp" value="<?= e($adj[0]) ?>">
                                <div class="pc-drr-adjunto"><i class="la la-check-circle"></i> Ya adjuntaste <b><?= e($adj[1]) ?></b>. Si quieres cambiarlo, elige otro archivo.</div>
                            <?php endif; ?>
                            <input type="file" name="oficio" accept=".pdf,.jpg,.jpeg,.png" class="form-control m-input" <?= $adj ? '' : 'required' ?>>
                            <small class="text-muted">PDF o imagen, máximo <?= MAX_UPLOAD_MB ?> MB.</small></div>
                        <div class="col-md-12 form-group mb-0"><label>Comentarios</label>
                            <textarea name="descripcion" rows="2" class="form-control m-input" maxlength="3000"
                                      placeholder="Fechas que les convienen, lugar propuesto, necesidades especiales"><?= $v('descripcion') ?></textarea></div>
                    </div>
                </div></div>
            <?php else: ?>
                <div class="m-portlet"><div class="m-portlet__body pc-portlet-pad">
                    <h4 class="pc-subtitulo mt-0"><?= $n++ ?>. Tu solicitud</h4>
                    <textarea name="descripcion" rows="3" class="form-control m-input" maxlength="3000" required
                              placeholder="Cuéntanos por qué quieren conformar el comité: riesgos de la colonia, cuántos vecinos participan, etc."><?= $v('descripcion') ?></textarea>
                </div></div>

                <div class="m-portlet"><div class="m-portlet__body pc-portlet-pad">
                    <h4 class="pc-subtitulo mt-0"><?= $n++ ?>. Integrantes del comité <small class="text-muted">(máximo <?= $maxInt ?>)</small></h4>
                    <p class="text-muted small">Nombre, teléfono e INE de cada integrante. La INE debe ser del lugar donde se conformará el comité.</p>
                    <div id="pc_drr_integrantes" data-max="<?= $maxInt ?>">
                        <?php foreach ($filas as $i => $it): ?>
                            <div class="pc-drr-int">
                                <span class="pc-drr-int__num"><?= $i + 1 ?></span>
                                <input name="int_nombre[]" value="<?= e($it['nombre']) ?>" class="form-control m-input" maxlength="200" placeholder="Nombre completo" required>
                                <input name="int_telefono[]" value="<?= e($it['telefono']) ?>" class="form-control m-input" maxlength="15" inputmode="tel" placeholder="Teléfono">
                                <?php $adj = $adjuntos['ine'][$i] ?? null; ?>
                                <div class="pc-drr-int__ine">
                                    <input type="hidden" name="int_ine_tmp[]" value="<?= e($adj[0] ?? '') ?>" class="pc-drr-int__tmp">
                                    <input type="file" name="int_ine[]" accept=".pdf,.jpg,.jpeg,.png" class="form-control m-input" <?= $adj ? '' : 'required' ?> title="INE (PDF o foto)">
                                    <?php if ($adj): ?><small class="pc-drr-adjunto pc-drr-adjunto--mini"><i class="la la-check-circle"></i> <?= e($adj[1]) ?> ya adjunta</small><?php endif; ?>
                                </div>
                                <button type="button" class="btn btn-sm btn-link text-danger pc-drr-int__quitar" title="Quitar"><i class="la la-close"></i></button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-pc m-btn m-btn--pill mt-2" id="pc_drr_agregar"><i class="la la-plus"></i> Agregar integrante</button>
                    <small class="text-muted d-block mt-2">INE: PDF o foto por ambos lados, máximo <?= MAX_UPLOAD_MB ?> MB cada una.</small>
                </div></div>
            <?php endif; ?>

            <div class="m-portlet"><div class="m-portlet__body pc-portlet-pad d-flex flex-wrap align-items-center">
                <label class="m-checkbox m-checkbox--solid mb-0 mr-3">
                    <input type="checkbox" name="acepto" value="1" required> Acepto el <a href="<?= url('datos-personales') ?>" target="_blank" rel="noopener" class="pc-color">aviso de privacidad</a><span></span></label>
                <button class="btn btn-pc m-btn m-btn--pill ml-auto" id="pc_drr_enviar"><i class="la la-send"></i> Enviar solicitud</button>
            </div></div>
        </div>

        <div class="col-lg-4">
            <div class="m-portlet pc-examen-lado"><div class="m-portlet__body pc-portlet-pad">
                <span class="pc-seccion__pre">Dirección de Reducción de Riesgos</span>
                <h4 class="pc-estudio__titulo"><?= $esCap ? 'Solicitud de capacitación' : 'Conformar un comité en mi colonia' ?></h4>
                <?php if ($reqs): ?><h5 class="pc-subtitulo">Requisitos</h5><ol class="pc-serv__lista"><?php foreach ($reqs as $r): ?><li><?= e($r) ?></li><?php endforeach; ?></ol><?php endif; ?>
                <?php if ($reglas): ?><h5 class="pc-subtitulo">Cómo funciona</h5><ol class="pc-serv__lista small"><?php foreach ($reglas as $r): ?><li><?= e($r) ?></li><?php endforeach; ?></ol><?php endif; ?>
                <p class="small mb-0"><i class="la la-clock-o"></i> Te respondemos en <strong><?= (int) $aj['dias_respuesta'] ?> días hábiles</strong>.</p>
            </div></div>
        </div>
    </form>
</div>
