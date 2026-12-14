<?php
/**
 * Parte I · registro del evento (alta y edición).
 * Variables: $ev (null = nuevo), $d, $errores, $tipos, $clasificaciones [tipo_id => [...]], $direcciones, $localidades
 */
$v = fn($k) => e((string) ($d[$k] ?? ''));
$clasJson = [];
foreach ($clasificaciones as $tid => $l) $clasJson[$tid] = array_map(fn($c) => [(int) $c['id'], $c['nombre']], $l);
$locNombre = $d['localidad'] ?? '';
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <a href="<?= $ev ? url('bitacora/ver', ['id' => $ev['id']]) : url('bitacora') ?>" class="pc-volver"><i class="la la-arrow-left"></i> Volver</a>
    <?php if ($errores): ?><div class="alert alert-danger"><?php foreach ($errores as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>
    <form method="post" action="<?= url('bitacora/guardar') ?>" id="pc_form_bitacora" class="row">
        <?= csrf_campo() ?><?php if ($ev): ?><input type="hidden" name="id" value="<?= (int) $ev['id'] ?>"><?php endif; ?>
        <div class="col-lg-7">
            <div class="m-portlet"><div class="m-portlet__body pc-portlet-pad">
                <span class="pc-seccion__pre">Parte I · Registro<?= $ev ? ' · ' . e($ev['folio']) : '' ?></span>
                <h4 class="pc-subtitulo mt-1">¿Qué pasó?</h4>
                <div class="form-group"><label>Nombre del evento *</label>
                    <input name="nombre" value="<?= $v('nombre') ?>" class="form-control m-input" maxlength="250" required placeholder="Ej. Incendio de pastizal en la carretera a Puerto Madero"></div>
                <div class="row">
                    <div class="col-md-4 form-group"><label>Fecha del evento *</label>
                        <input type="date" name="fecha" value="<?= $v('fecha') ?>" max="<?= date('Y-m-d') ?>" class="form-control m-input" required></div>
                    <div class="col-md-3 form-group"><label>Hora</label>
                        <input type="time" name="hora" value="<?= $v('hora') ?>" class="form-control m-input"></div>
                    <div class="col-md-5 form-group"><label>Reportado por</label>
                        <input name="reportado_por" value="<?= $v('reportado_por') ?>" class="form-control m-input" maxlength="200" placeholder="911, C5, ciudadano, comité…"></div>
                    <div class="col-md-5 form-group"><label>Tipo de fenómeno *</label>
                        <select name="tipo_id" id="pc_bit_tipo" class="form-control m-input" required>
                            <option value="">— Elige —</option>
                            <?php foreach ($tipos as $t): ?><option value="<?= (int) $t['id'] ?>" <?= (int) ($d['tipo_id'] ?? 0) === (int) $t['id'] ? 'selected' : '' ?>><?= e($t['nombre']) ?></option><?php endforeach; ?>
                        </select></div>
                    <div class="col-md-7 form-group"><label>Clasificación *</label>
                        <select name="clasificacion_id" id="pc_bit_clas" class="form-control m-input" required data-actual="<?= (int) ($d['clasificacion_id'] ?? 0) ?>"
                                data-opciones="<?= e(json_encode($clasJson, JSON_UNESCAPED_UNICODE)) ?>">
                            <option value="">— Primero elige el tipo —</option>
                        </select></div>
                </div>
                <div class="form-group mb-0"><label>Descripción</label>
                    <div id="pc_editor" class="pc-editor"><?= limpiar_html((string) ($d['descripcion'] ?? '')) ?></div>
                    <textarea name="descripcion" id="pc_descripcion" hidden></textarea></div>
            </div></div>

            <div class="m-portlet"><div class="m-portlet__body pc-portlet-pad">
                <h4 class="pc-subtitulo mt-0">Clasificación administrativa</h4>
                <div class="row">
                    <div class="col-md-7 form-group"><label class="d-block">Nivel de impacto *</label>
                        <div class="pc-opciones-pill">
                            <?php foreach (Emergencia::IMPACTO as $k => $txt): ?>
                                <label><input type="radio" name="nivel_impacto" value="<?= $k ?>" <?= ($d['nivel_impacto'] ?? '') === $k ? 'checked' : '' ?> required><span><?= e($txt) ?></span></label>
                            <?php endforeach; ?>
                        </div></div>
                    <div class="col-md-5 form-group"><label>Dirección que lo atiende *</label>
                        <select name="direccion_id" class="form-control m-input" required>
                            <?php foreach ($direcciones as $dir): ?><option value="<?= (int) $dir['id'] ?>" <?= (int) ($d['direccion_id'] ?? 0) === (int) $dir['id'] ? 'selected' : '' ?>><?= e($dir['siglas']) ?> · <?= e($dir['nombre']) ?></option><?php endforeach; ?>
                        </select></div>
                </div>
            </div></div>
        </div>

        <div class="col-lg-5">
            <div class="m-portlet"><div class="m-portlet__body pc-portlet-pad">
                <h4 class="pc-subtitulo mt-0">¿Dónde?</h4>
                <div class="form-group"><label>Colonia o comunidad</label>
                    <input name="localidad" value="<?= e($locNombre) ?>" class="form-control m-input" list="pc_localidades" autocomplete="off" placeholder="Escribe para buscar o agregar">
                    <datalist id="pc_localidades"><?php foreach ($localidades as $l): ?><option value="<?= e($l['nombre']) ?>"><?php endforeach; ?></datalist>
                    <div class="m-radio-inline mt-2">
                        <label class="m-radio m-radio--solid"><input type="radio" name="localidad_tipo" value="colonia" <?= ($d['localidad_tipo'] ?? 'colonia') !== 'comunidad' ? 'checked' : '' ?>> Colonia<span></span></label>
                        <label class="m-radio m-radio--solid"><input type="radio" name="localidad_tipo" value="comunidad" <?= ($d['localidad_tipo'] ?? '') === 'comunidad' ? 'checked' : '' ?>> Comunidad<span></span></label>
                    </div></div>
                <div class="form-group"><label>Domicilio o referencia</label>
                    <input name="domicilio" value="<?= $v('domicilio') ?>" class="form-control m-input" maxlength="250"></div>
                <label>Coordenada <small class="text-muted">(da clic en el mapa o usa tu ubicación)</small></label>
                <div id="pc_bit_mapa" class="pc-bit-mapa" data-editable="1"></div>
                <div class="d-flex mt-2">
                    <input name="latitud" id="pc_lat" value="<?= $v('latitud') ?>" class="form-control m-input mr-2" placeholder="Latitud" inputmode="decimal">
                    <input name="longitud" id="pc_lng" value="<?= $v('longitud') ?>" class="form-control m-input" placeholder="Longitud" inputmode="decimal">
                </div>
                <div class="d-flex justify-content-between">
                    <button type="button" class="btn btn-link pc-color px-0" id="pc_gps"><i class="la la-crosshairs"></i> Usar mi ubicación actual</button>
                    <button type="button" class="btn btn-link text-muted px-0" id="pc_gps_quitar">Quitar punto</button>
                </div>
                <small class="d-block text-muted" id="pc_gps_msg"></small>
            </div></div>
            <div class="d-flex justify-content-between mb-4">
                <a href="<?= $ev ? url('bitacora/ver', ['id' => $ev['id']]) : url('bitacora') ?>" class="btn btn-secondary m-btn m-btn--pill">Cancelar</a>
                <button class="btn btn-pc m-btn m-btn--pill" id="pc_guardar"><i class="la la-check"></i> <?= $ev ? 'Guardar cambios' : 'Registrar evento' ?></button>
            </div>
            <?php if (!$ev): ?><p class="text-muted small">Al registrar se genera el folio. Después agregas, solo si aplican: cronometría, lesionados, fuerza de tarea, vehículos y fotos.</p><?php endif; ?>
        </div>
    </form>
</div>
