<?php
/**
 * Catálogo de la DRR: tipos de capacitación (precio por persona, máximo de personas, temas, texto de la constancia)
 * y ajustes (requisitos, máximo de integrantes del comité, días de respuesta, concepto de pago, Secretario que firma).
 * Variables: $tipos, $aj, $puede, $errores, $enviado
 */
$ro = $puede ? '' : 'disabled';
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <a href="<?= url('drr/solicitudes') ?>" class="pc-volver"><i class="la la-arrow-left"></i> Volver a la bandeja</a>
    <?php if ($errores): ?><div class="alert alert-danger"><?php foreach ($errores as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>
    <?php if (!$puede): ?><div class="pc-aviso-gris mb-3">Solo el director de la DRR modifica el catálogo. Puedes consultarlo.</div><?php endif; ?>

    <div class="row">
        <div class="col-xl-7" id="tipos">
            <div class="m-portlet"><div class="m-portlet__body pc-portlet-pad">
                <h4 class="pc-subtitulo mt-0">Tipos de capacitación</h4>
                <p class="text-muted small">El precio por persona se multiplica por las personas que pide el solicitante (al autorizar se puede ajustar).
                    Si dejas el máximo vacío, no hay límite de personas.</p>
                <?php foreach (array_merge($tipos, $puede ? [['id' => 0, 'nombre' => '', 'temas' => '', 'precio_persona' => '0', 'max_personas' => null,
                                                              'texto_constancia' => $tipos[0]['texto_constancia'] ?? '', 'orden' => count($tipos) + 1, 'activo' => 1]] : []) as $t):
                    $nuevo = !(int) $t['id']; ?>
                    <details class="pc-drr-cat <?= (int) $t['activo'] ? '' : 'pc-drr-cat--inactivo' ?>" <?= !$nuevo && (int) ($enviado['id'] ?? -1) === (int) $t['id'] && $errores ? 'open' : '' ?>>
                        <summary>
                            <?php if ($nuevo): ?><span class="pc-color"><i class="la la-plus"></i> Agregar tipo de capacitación</span>
                            <?php else: ?>
                                <strong><?= e($t['nombre']) ?></strong>
                                <span class="text-muted small ml-auto">$<?= number_format((float) $t['precio_persona'], 2) ?> por persona<?= $t['max_personas'] ? ' · máx. ' . (int) $t['max_personas'] : '' ?><?= (int) $t['activo'] ? '' : ' · inactivo' ?></span>
                            <?php endif; ?>
                        </summary>
                        <form method="post" class="pt-2">
                            <?= csrf_campo() ?><input type="hidden" name="que" value="tipo"><input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                            <fieldset <?= $ro ?>>
                                <div class="row">
                                    <div class="col-md-8 form-group"><label>Nombre *</label><input name="nombre" value="<?= e($t['nombre']) ?>" maxlength="150" class="form-control m-input" required></div>
                                    <div class="col-md-4 form-group"><label>Orden</label><input type="number" name="orden" value="<?= (int) $t['orden'] ?>" class="form-control m-input"></div>
                                    <div class="col-md-6 form-group"><label>Precio por persona</label><input name="precio_persona" value="<?= number_format((float) $t['precio_persona'], 2, '.', '') ?>" inputmode="decimal" class="form-control m-input"></div>
                                    <div class="col-md-6 form-group"><label>Máximo de personas</label><input type="number" min="1" name="max_personas" value="<?= e((string) $t['max_personas']) ?>" class="form-control m-input" placeholder="Sin límite"></div>
                                    <div class="col-md-12 form-group"><label>Temas <small class="text-muted">(uno por renglón)</small></label>
                                        <textarea name="temas" rows="4" class="form-control m-input"><?= e((string) $t['temas']) ?></textarea></div>
                                    <div class="col-md-12 form-group"><label>Texto de la constancia</label>
                                        <textarea name="texto_constancia" rows="3" class="form-control m-input"><?= e((string) $t['texto_constancia']) ?></textarea>
                                        <small class="text-muted">{capacitacion} = nombre de la capacitación en negritas · **texto** = negritas · [[texto]] = guinda en negritas</small></div>
                                </div>
                                <div class="d-flex align-items-center">
                                    <label class="m-checkbox m-checkbox--solid mb-0"><input type="checkbox" name="activo" value="1" <?= (int) $t['activo'] ? 'checked' : '' ?>> Activo (se ofrece en el portal)<span></span></label>
                                    <?php if ($puede): ?><button class="btn btn-pc m-btn m-btn--pill btn-sm ml-auto"><i class="la la-save"></i> Guardar</button><?php endif; ?>
                                </div>
                            </fieldset>
                        </form>
                    </details>
                <?php endforeach; ?>
            </div></div>
        </div>

        <div class="col-xl-5" id="ajustes">
            <div class="m-portlet"><div class="m-portlet__body pc-portlet-pad">
                <h4 class="pc-subtitulo mt-0">Ajustes de la dirección</h4>
                <form method="post">
                    <?= csrf_campo() ?><input type="hidden" name="que" value="ajustes">
                    <fieldset <?= $ro ?>>
                        <div class="form-group"><label>Requisitos de la capacitación <small class="text-muted">(uno por renglón)</small></label>
                            <textarea name="requisitos_capacitacion" rows="3" class="form-control m-input"><?= e($aj['requisitos_capacitacion']) ?></textarea></div>
                        <div class="form-group"><label>Cómo funciona la capacitación <small class="text-muted">(se muestra al solicitante)</small></label>
                            <textarea name="reglas_capacitacion" rows="5" class="form-control m-input"><?= e($aj['reglas_capacitacion']) ?></textarea></div>
                        <div class="form-group"><label>Requisitos del comité <small class="text-muted">(uno por renglón)</small></label>
                            <textarea name="requisitos_comite" rows="4" class="form-control m-input"><?= e($aj['requisitos_comite']) ?></textarea></div>
                        <div class="row">
                            <div class="col-6 form-group"><label>Máximo de integrantes del comité *</label>
                                <input type="number" min="1" max="50" name="comite_max_integrantes" value="<?= e($aj['comite_max_integrantes']) ?>" class="form-control m-input" required></div>
                            <div class="col-6 form-group"><label>Días hábiles para responder *</label>
                                <input type="number" min="1" max="30" name="dias_respuesta" value="<?= e($aj['dias_respuesta']) ?>" class="form-control m-input" required></div>
                        </div>
                        <div class="form-group"><label>Concepto de pago</label>
                            <input name="pago_concepto" value="<?= e($aj['pago_concepto']) ?>" maxlength="250" class="form-control m-input"></div>
                        <h6 class="pc-docs-sec">Firma de las constancias</h6>
                        <div class="form-group"><label>Secretario *</label>
                            <input name="secretario_nombre" value="<?= e($aj['secretario_nombre']) ?>" maxlength="200" class="form-control m-input" required></div>
                        <div class="form-group"><label>Cargo</label>
                            <input name="secretario_cargo" value="<?= e($aj['secretario_cargo']) ?>" maxlength="150" class="form-control m-input"></div>
                        <p class="text-muted small">Si cambia el Secretario, las constancias nuevas tomarán el nuevo nombre; las ya emitidas conservan el suyo.</p>
                        <?php if ($puede): ?><button class="btn btn-pc m-btn m-btn--pill"><i class="la la-save"></i> Guardar ajustes</button><?php endif; ?>
                    </fieldset>
                </form>
            </div></div>
        </div>
    </div>
</div>
