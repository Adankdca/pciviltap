<?php
/**
 * Alta / edición de un evento.
 * Variables: $evento (null = nuevo), $d (valores del formulario), $errores, $tipos, $localidades, $archivos, $dir
 */
$v = fn($k) => e((string) ($d[$k] ?? ''));
$esAdmin = usuario_actual()['rol'] === 'admin';
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <?php require __DIR__ . '/_menu.php'; ?>

    <?php if (!$tipos): ?>
        <div class="alert alert-warning">Tu dirección aún no tiene tipos de comunicado, por eso no puedes registrar.
            <?= $puedeTipos ? '<a href="' . url('eventos/tipos', $qdir) . '" class="alert-link">Agrégalos aquí</a>.' : 'Pídele a tu director que los agregue en "Tipos de comunicado".' ?></div>
    <?php endif; ?>
    <?php if ($errores): ?>
        <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errores as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form method="post" action="<?= url('eventos/guardar') ?>" enctype="multipart/form-data" id="pc_form_evento">
        <?= csrf_campo() ?>
        <input type="hidden" name="dir" value="<?= (int) $dir ?>">
        <?php if ($evento): ?><input type="hidden" name="id" value="<?= (int) $evento['id'] ?>"><?php endif; ?>

        <div class="row">
            <div class="col-lg-8">
                <div class="m-portlet">
                    <div class="m-portlet__body pc-portlet-pad">
                        <h4 class="pc-subtitulo mt-0">Comunicado</h4>
                        <div class="row">
                            <div class="col-md-5 form-group"><label>Tipo de comunicado *</label>
                                <select name="evento_tipo_id" class="form-control m-input" required>
                                    <option value="">— Selecciona —</option>
                                    <?php foreach ($tipos as $t): ?>
                                        <option value="<?= (int) $t['id'] ?>" <?= (int) ($d['evento_tipo_id'] ?? 0) === (int) $t['id'] ? 'selected' : '' ?>><?= e($t['nombre']) ?></option>
                                    <?php endforeach; ?>
                                </select></div>
                            <div class="col-md-7 form-group"><label>Título *</label>
                                <input name="titulo" value="<?= $v('titulo') ?>" class="form-control m-input" maxlength="200" required
                                       placeholder="Ej. Capacitación al personal de la Escuela Primaria Benito Juárez"></div>
                            <div class="col-6 col-md-3 form-group"><label>Fecha *</label>
                                <input type="date" name="fecha" value="<?= $v('fecha') ?>" class="form-control m-input" required></div>
                            <div class="col-6 col-md-3 form-group"><label>Hora</label>
                                <input type="time" name="hora" value="<?= $v('hora') ?>" class="form-control m-input"></div>
                            <div class="col-4 col-md-2 form-group"><label>Personas</label>
                                <input type="number" min="0" name="asistentes" value="<?= $v('asistentes') ?>" class="form-control m-input"></div>
                            <div class="col-4 col-md-2 form-group"><label>Mujeres</label>
                                <input type="number" min="0" name="mujeres" value="<?= $v('mujeres') ?>" class="form-control m-input"></div>
                            <div class="col-4 col-md-2 form-group"><label>Hombres</label>
                                <input type="number" min="0" name="hombres" value="<?= $v('hombres') ?>" class="form-control m-input"></div>
                        </div>

                        <div class="form-group mb-0"><label>Descripción</label>
                            <!-- Editor de texto enriquecido (Quill); al enviar se copia al campo oculto "descripcion" -->
                            <div id="pc_editor" class="pc-editor"><?= limpiar_html($d['descripcion'] ?? '') /* siempre limpio: viene de la base o de un envío con errores */ ?></div>
                            <textarea name="descripcion" id="pc_descripcion" hidden></textarea>
                        </div>
                    </div>
                </div>

                <div class="m-portlet">
                    <div class="m-portlet__body pc-portlet-pad">
                        <?php $imgActual = null; foreach ($archivos as $a) { if ($a['tipo'] === 'imagen') { $imgActual = $a; } } ?>
                        <h4 class="pc-subtitulo mt-0">Imagen del comunicado</h4>
                        <p class="text-muted small">Una sola imagen: es la que se publica en el portal junto al comunicado.</p>
                        <div class="pc-img-com">
                            <div class="pc-img-com__vista" id="pc_img_vista">
                                <?php if ($imgActual): ?>
                                    <img src="<?= url('eventos/archivo', ['id' => $imgActual['id']]) ?>" alt="Imagen actual">
                                <?php else: ?>
                                    <span><i class="la la-image"></i>Sin imagen</span>
                                <?php endif; ?>
                            </div>
                            <label class="pc-dropzone pc-img-com__elegir" for="pc_imagen">
                                <i class="la la-camera"></i>
                                <span class="pc-archivo-nombre"><?= $imgActual ? 'Cambiar imagen' : 'Elegir imagen' ?> (JPG o PNG)</span>
                                <small>Máximo <?= MAX_UPLOAD_MB ?> MB · se reduce automáticamente<?= $imgActual ? ' · la nueva reemplaza a la actual' : '' ?></small>
                                <input type="file" name="imagen" id="pc_imagen" accept=".jpg,.jpeg,.png,image/jpeg,image/png">
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <?php /* Sección "¿Dónde?" oculta a petición del área. Los campos siguen en el formulario para que,
                         al editar un comunicado que ya tenía colonia, lugar o GPS, esos datos no se borren.
                         Para volver a mostrarla, quita el atributo hidden. */ ?>
                <div class="m-portlet" hidden>
                    <div class="m-portlet__body pc-portlet-pad">
                        <h4 class="pc-subtitulo mt-0">¿Dónde?</h4>
                        <div class="form-group"><label>Colonia o comunidad</label>
                            <input name="localidad" value="<?= $v('localidad') ?>" class="form-control m-input" list="pc_localidades" autocomplete="off"
                                   placeholder="Escribe para buscar o agregar">
                            <datalist id="pc_localidades">
                                <?php foreach ($localidades as $l): ?><option value="<?= e($l['nombre']) ?>"><?php endforeach; ?>
                            </datalist>
                            <div class="m-radio-inline mt-2">
                                <label class="m-radio m-radio--solid"><input type="radio" name="localidad_tipo" value="colonia" <?= ($d['localidad_tipo'] ?? 'colonia') !== 'comunidad' ? 'checked' : '' ?>> Colonia (urbana)<span></span></label>
                                <label class="m-radio m-radio--solid"><input type="radio" name="localidad_tipo" value="comunidad" <?= ($d['localidad_tipo'] ?? '') === 'comunidad' ? 'checked' : '' ?>> Comunidad (rural)<span></span></label>
                            </div>
                        </div>
                        <div class="form-group"><label>Tipo de lugar</label>
                            <select name="lugar_tipo" class="form-control m-input">
                                <option value="">—</option>
                                <?php foreach (Evento::LUGARES as $k => $nombre): ?>
                                    <option value="<?= e($k) ?>" <?= ($d['lugar_tipo'] ?? '') === $k ? 'selected' : '' ?>><?= e($nombre) ?></option>
                                <?php endforeach; ?>
                            </select></div>
                        <div class="form-group"><label>Nombre del lugar</label>
                            <input name="lugar_nombre" value="<?= $v('lugar_nombre') ?>" class="form-control m-input" maxlength="200"
                                   placeholder="Ej. Esc. Primaria Benito Juárez"></div>
                        <div class="form-group"><label>Domicilio o referencia</label>
                            <input name="domicilio" value="<?= $v('domicilio') ?>" class="form-control m-input" maxlength="250"></div>
                        <div class="form-group mb-0"><label>Ubicación GPS</label>
                            <div class="d-flex">
                                <input name="latitud" id="pc_lat" value="<?= $v('latitud') ?>" class="form-control m-input mr-2" placeholder="Latitud">
                                <input name="longitud" id="pc_lng" value="<?= $v('longitud') ?>" class="form-control m-input" placeholder="Longitud">
                            </div>
                            <button type="button" class="btn btn-link pc-color px-0" id="pc_gps"><i class="la la-crosshairs"></i> Usar mi ubicación actual</button>
                            <small class="d-block text-muted" id="pc_gps_msg"></small>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between">
                    <a href="<?= $evento ? url('eventos/ver', ['id' => $evento['id']] + ($qdir)) : url('eventos', $qdir) ?>"
                       class="btn btn-secondary m-btn m-btn--pill">Cancelar</a>
                    <button class="btn btn-pc m-btn m-btn--pill" id="pc_guardar"><i class="la la-check"></i> Guardar comunicado</button>
                </div>
            </div>
        </div>
    </form>

    <?php if ($archivos): /* formularios aparte: un <form> no puede ir dentro de otro */ ?>
        <div class="m-portlet mt-4">
            <div class="m-portlet__body pc-portlet-pad">
                <h4 class="pc-subtitulo mt-0">Archivos guardados (<?= count($archivos) ?>)</h4>
                <div class="pc-docs">
                    <?php foreach ($archivos as $a): ?>
                        <div class="pc-doc">
                            <span class="pc-doc__icono"><i class="la la-<?= $a['tipo'] === 'imagen' ? 'image' : 'file-pdf-o' ?>"></i></span>
                            <span class="pc-doc__titulo"><?= e($a['nombre_original']) ?>
                                <small class="d-block text-muted"><?= number_format($a['tamano'] / 1048576, 2) ?> MB</small></span>
                            <form method="post" action="<?= url('eventos/quitar-archivo') ?>" class="pc-quitar">
                                <?= csrf_campo() ?>
                                <input type="hidden" name="dir" value="<?= (int) $dir ?>">
                                <input type="hidden" name="archivo_id" value="<?= (int) $a['id'] ?>">
                                <button type="button" class="btn btn-sm btn-link text-danger pc-quitar__pedir"><i class="la la-trash"></i> Quitar</button>
                                <span class="pc-quitar__confirmar" hidden>¿Seguro?
                                    <button class="btn btn-sm btn-danger m-btn m-btn--pill">Sí, quitar</button>
                                    <button type="button" class="btn btn-sm btn-link pc-quitar__no">No</button></span>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
