<?php
/**
 * Alta y edición de un usuario.
 * Variables: $usr (null = nuevo), $d, $errores, $temporal (contraseña recién generada, se muestra una vez), $roles, $direcciones, $esYo,
 *            $atencion (direcciones con trámites o servicios: DIAR, DAE)
 */
$v = fn($k) => e((string) ($d[$k] ?? ''));
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <a href="<?= url('usuarios') ?>" class="pc-volver"><i class="la la-arrow-left"></i> Volver a usuarios</a>

    <?php if ($temporal): ?>
        <div class="pc-temporal">
            <div>
                <strong>Contraseña temporal de <?= e($usr['nombre']) ?></strong>
                <small>Compártela con la persona junto con su correo. Solo se muestra esta vez; al entrar, el sistema le pedirá cambiarla.</small>
            </div>
            <code id="pc_temporal"><?= e($temporal) ?></code>
            <button type="button" class="btn btn-sm btn-pc m-btn m-btn--pill" id="pc_copiar"><i class="la la-copy"></i> Copiar</button>
        </div>
    <?php endif; ?>

    <?php if ($errores): ?>
        <div class="alert alert-danger"><?php foreach ($errores as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div>
    <?php endif; ?>

    <div class="row">
        <div class="col-lg-8">
            <form method="post" action="<?= url('usuarios/guardar') ?>" class="m-portlet" id="pc_form_usuario">
                <div class="m-portlet__body pc-portlet-pad">
                    <?= csrf_campo() ?>
                    <?php if ($usr): ?><input type="hidden" name="id" value="<?= (int) $usr['id'] ?>"><?php endif; ?>
                    <h4 class="pc-subtitulo mt-0">Datos de la cuenta</h4>
                    <div class="row">
                        <div class="col-md-6 form-group"><label>Nombre completo *</label>
                            <input name="nombre" value="<?= $v('nombre') ?>" class="form-control m-input" maxlength="150" required></div>
                        <div class="col-md-6 form-group"><label>Correo (con él inicia sesión) *</label>
                            <input type="email" name="correo" value="<?= $v('correo') ?>" class="form-control m-input" maxlength="150" required></div>
                        <div class="col-md-6 form-group"><label>Rol *</label>
                            <select name="rol_id" id="pc_rol" class="form-control m-input" required <?= $esYo ? 'disabled' : '' ?>>
                                <option value="">— Selecciona —</option>
                                <?php foreach ($roles as $r): ?>
                                    <option value="<?= (int) $r['id'] ?>" data-clave="<?= e($r['clave']) ?>" <?= (int) ($d['rol_id'] ?? 0) === (int) $r['id'] ? 'selected' : '' ?>><?= e($r['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if ($esYo): ?><input type="hidden" name="rol_id" value="<?= (int) $d['rol_id'] ?>"><small class="text-muted">No puedes cambiar tu propio rol.</small><?php endif; ?>
                            <small class="form-text text-muted" id="pc_rol_ayuda"></small></div>
                        <div class="col-md-6 form-group pc-solo-dir"><label>Dirección *</label>
                            <select name="direccion_id" id="pc_dir" class="form-control m-input">
                                <option value="">— Selecciona —</option>
                                <?php foreach ($direcciones as $dir): ?>
                                    <option value="<?= (int) $dir['id'] ?>" data-siglas="<?= e($dir['siglas']) ?>" <?= (int) ($d['direccion_id'] ?? 0) === (int) $dir['id'] ? 'selected' : '' ?>><?= e($dir['siglas'] . ' · ' . $dir['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select></div>
                    </div>
                    <div class="pc-solo-dir">
                        <label class="m-checkbox m-checkbox--solid">
                            <input type="checkbox" name="ver_todas" value="1" <?= !empty($d['ver_todas']) ? 'checked' : '' ?>>
                            Puede consultar los eventos de <strong>todas las direcciones</strong> (solo lectura; captura únicamente en la suya)<span></span></label>
                    </div>
                    <div class="pc-solo-capturista" id="pc_cap_bitacora">
                        <label class="m-checkbox m-checkbox--solid">
                            <input type="checkbox" name="captura_bitacora" value="1" <?= !empty($d['captura_bitacora']) ? 'checked' : '' ?>>
                            Captura en la <strong>Bitácora de emergencias</strong> (registra eventos atendidos; no elimina ni edita catálogos)<span></span></label>
                    </div>
                    <div class="pc-solo-atiende" id="pc_atiende">
                        <label class="d-block mb-1">También atiende <small class="text-muted">(además de su dirección; solo revisor y director)</small></label>
                        <?php $marcadas = isset($d['atiende']) ? (array) $d['atiende'] : Usuario::listaAtiende($d['atiende_extra'] ?? null); ?>
                        <?php foreach ($atencion as $sig): ?>
                            <label class="m-checkbox m-checkbox--solid d-block" data-siglas="<?= e($sig) ?>">
                                <input type="checkbox" name="atiende[]" value="<?= e($sig) ?>" <?= in_array($sig, $marcadas, true) ? 'checked' : '' ?>>
                                <?= ['DIAR' => 'Los <strong>trámites de la DIAR</strong>', 'DAE' => 'Los <strong>servicios y unidades de la DAE</strong>',
                                       'DDSR' => 'Los <strong>documentos de la DDSR</strong> (lo que se publica en el portal)'][$sig] ?? e($sig) ?><span></span></label>
                        <?php endforeach; ?>
                    </div>
                    <div class="pc-solo-dir">
                        <label class="m-checkbox m-checkbox--solid">
                            <input type="checkbox" name="administra_cursos" value="1" <?= !empty($d['administra_cursos']) ? 'checked' : '' ?>>
                            <strong>Administra cursos</strong>: crea cursos y exámenes, ve los resultados de los cursantes y sube sus certificados<span></span></label>
                    </div>
                    <label class="m-checkbox m-checkbox--solid">
                        <input type="checkbox" name="activo" value="1" <?= !empty($d['activo']) ? 'checked' : '' ?> <?= $esYo ? 'disabled' : '' ?>>
                        Cuenta activa (si se desactiva, no puede entrar; su historial se conserva)<span></span></label>
                    <?php if ($esYo): ?><input type="hidden" name="activo" value="1"><?php endif; ?>
                    <?php if (!$usr): ?>
                        <p class="text-muted small mt-2 mb-0"><i class="la la-key"></i> Al guardar se genera una contraseña temporal que verás una sola vez.</p>
                    <?php endif; ?>
                </div>
                <div class="m-portlet__foot pc-portlet-pad py-3 text-right">
                    <a href="<?= url('usuarios') ?>" class="btn btn-secondary m-btn m-btn--pill">Cancelar</a>
                    <button class="btn btn-pc m-btn m-btn--pill"><i class="la la-check"></i> <?= $usr ? 'Guardar cambios' : 'Crear cuenta' ?></button>
                </div>
            </form>
        </div>

        <div class="col-lg-4">
            <?php if ($usr): ?>
                <div class="m-portlet">
                    <div class="m-portlet__body pc-portlet-pad">
                        <h4 class="pc-subtitulo mt-0">Contraseña</h4>
                        <p class="text-muted small">Si la persona olvidó su contraseña, genera una temporal. La anterior deja de funcionar y al entrar se le pedirá una nueva.</p>
                        <form method="post" action="<?= url('usuarios/restablecer') ?>" class="pc-quitar text-left">
                            <?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int) $usr['id'] ?>">
                            <button type="button" class="btn btn-outline-pc m-btn m-btn--pill pc-quitar__pedir"><i class="la la-key"></i> Restablecer contraseña</button>
                            <span class="pc-quitar__confirmar" hidden>¿Generar una nueva?
                                <button class="btn btn-sm btn-pc m-btn m-btn--pill">Sí, generar</button>
                                <button type="button" class="btn btn-sm btn-link pc-quitar__no">No</button></span>
                        </form>
                        <dl class="pc-datos mt-4 mb-0">
                            <dt>Último acceso</dt><dd><?= $usr['ultimo_acceso'] ? date('d/m/Y H:i', strtotime($usr['ultimo_acceso'])) : 'Nunca ha entrado' ?></dd>
                            <dt>Creada</dt><dd><?= date('d/m/Y', strtotime($usr['creado_en'])) ?></dd>
                        </dl>
                    </div>
                </div>
            <?php endif; ?>
            <div class="m-portlet">
                <div class="m-portlet__body pc-portlet-pad">
                    <h4 class="pc-subtitulo mt-0">Qué puede hacer cada rol</h4>
                    <dl class="pc-roles mb-0">
                        <?php foreach ($roles as $r): ?>
                            <dt><?= e($r['nombre']) ?></dt><dd><?= e(Usuario::ROLES[$r['clave']] ?? '') ?></dd>
                        <?php endforeach; ?>
                    </dl>
                </div>
            </div>
        </div>
    </div>
</div>
