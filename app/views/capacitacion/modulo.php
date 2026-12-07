<?php
/**
 * Módulo 1 o 2 de un curso: datos, guía de estudio y preguntas de opción múltiple.
 * Variables: $curso, $numero, $mod (null si aún no existe), $preguntas, $editar (pregunta en edición), $pform (POST rechazado), $errores
 */
// Valores del formulario de pregunta: lo que se rechazó, la pregunta en edición, o vacío con 4 opciones
if ($pform) {
    $ptexto = $pform['texto'] ?? ''; $pops = array_values((array) ($pform['opciones'] ?? [])); $pcorr = $pform['correcta'] ?? null; $pid = (int) ($pform['pregunta_id'] ?? 0);
} elseif ($editar) {
    $ptexto = $editar['texto']; $pops = array_column($editar['opciones'], 'texto'); $pid = (int) $editar['id'];
    $pcorr = array_search(1, array_map('intval', array_column($editar['opciones'], 'correcta')), true);
} else {
    $ptexto = ''; $pops = ['', '', '', '']; $pcorr = null; $pid = 0;
}
while (count($pops) < 2) $pops[] = '';
$letras = range('A', 'Z');
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <a href="<?= url('capacitacion/editar', ['id' => $curso['id']]) ?>" class="pc-volver"><i class="la la-arrow-left"></i> Volver al curso</a>
    <?php if ($errores): ?><div class="alert alert-danger"><?php foreach ($errores as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>

    <div class="row">
        <!-- Datos y guía del módulo -->
        <div class="col-lg-4">
            <form method="post" action="<?= url('capacitacion/modulo-guardar') ?>" enctype="multipart/form-data" class="m-portlet">
                <div class="m-portlet__body pc-portlet-pad">
                    <?= csrf_campo() ?>
                    <input type="hidden" name="id" value="<?= (int) $curso['id'] ?>"><input type="hidden" name="n" value="<?= (int) $numero ?>">
                    <h4 class="pc-subtitulo mt-0">Módulo <?= (int) $numero ?> · parte <?= (int) $numero ?></h4>
                    <div class="form-group"><label>Título del módulo *</label>
                        <input name="titulo" value="<?= e($mod['titulo'] ?? '') ?>" class="form-control m-input" maxlength="200" required placeholder="Ej. Evaluación de la escena"></div>
                    <div class="form-group"><label>Indicaciones (opcional)</label>
                        <textarea name="descripcion" rows="3" class="form-control m-input" placeholder="Qué debe estudiar el cursante antes del examen"><?= e($mod['descripcion'] ?? '') ?></textarea></div>
                    <div class="form-group mb-0"><label>Guía de estudio</label>
                        <?php if (!empty($mod['archivo'])): ?>
                            <a href="<?= url('capacitacion/archivo', ['id' => $curso['id'], 'n' => $numero, 'ver' => 1]) ?>" target="_blank" rel="noopener" class="pc-guia">
                                <i class="la la-file-text"></i><span><?= e($mod['archivo_nombre']) ?><small>Clic para verla · si subes otra, la reemplaza</small></span></a>
                        <?php endif; ?>
                        <input type="file" name="guia" class="form-control m-input" accept=".pdf,.doc,.docx,.ppt,.pptx,.jpg,.jpeg,.png">
                        <small class="text-muted">PDF, Word, PowerPoint o imagen · máximo <?= MAX_UPLOAD_MB ?> MB</small></div>
                </div>
                <div class="m-portlet__foot pc-portlet-pad py-3 text-right">
                    <button class="btn btn-pc m-btn m-btn--pill"><i class="la la-check"></i> Guardar módulo</button>
                </div>
            </form>
        </div>

        <!-- Preguntas -->
        <div class="col-lg-8">
            <?php if (!$mod): ?>
                <div class="m-portlet"><div class="m-portlet__body pc-portlet-pad text-muted">Guarda primero el título del módulo; después podrás capturar sus preguntas.</div></div>
            <?php else: ?>
                <form method="post" action="<?= url('capacitacion/pregunta-guardar') ?>" class="m-portlet" id="pc_form_pregunta">
                    <div class="m-portlet__body pc-portlet-pad">
                        <?= csrf_campo() ?>
                        <input type="hidden" name="id" value="<?= (int) $curso['id'] ?>"><input type="hidden" name="n" value="<?= (int) $numero ?>">
                        <?php if ($pid): ?><input type="hidden" name="pregunta_id" value="<?= $pid ?>"><?php endif; ?>
                        <h4 class="pc-subtitulo mt-0"><?= $pid ? 'Editar pregunta' : 'Agregar pregunta' ?></h4>
                        <div class="form-group"><label>Pregunta *</label>
                            <textarea name="texto" rows="2" class="form-control m-input" maxlength="500" required placeholder="Escribe la pregunta"><?= e($ptexto) ?></textarea></div>
                        <label>Opciones · marca la respuesta correcta *</label>
                        <div id="pc_opciones">
                            <?php foreach ($pops as $i => $o): ?>
                                <div class="pc-opcion">
                                    <label class="pc-opcion__correcta" title="Respuesta correcta">
                                        <input type="radio" name="correcta" value="<?= $i ?>" <?= $pcorr !== null && $pcorr !== false && (string) $pcorr === (string) $i ? 'checked' : '' ?> required>
                                        <span class="pc-opcion__letra"><?= $letras[$i] ?></span></label>
                                    <input name="opciones[]" value="<?= e($o) ?>" class="form-control m-input" maxlength="300" placeholder="Opción <?= $letras[$i] ?>">
                                    <button type="button" class="btn btn-sm btn-link text-danger pc-opcion__quitar" title="Quitar opción"><i class="la la-close"></i></button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <button type="button" class="btn btn-sm btn-link pc-color px-0" id="pc_agregar_opcion" data-max="<?= Curso::MAX_OPCIONES ?>"><i class="la la-plus"></i> Agregar opción</button>
                        <small class="d-block text-muted">De 2 a <?= Curso::MAX_OPCIONES ?> opciones. La correcta es la que tiene el círculo marcado en verde.</small>
                    </div>
                    <div class="m-portlet__foot pc-portlet-pad py-3 text-right">
                        <?php if ($pid): ?><a href="<?= url('capacitacion/modulo', ['id' => $curso['id'], 'n' => $numero]) ?>" class="btn btn-secondary m-btn m-btn--pill">Cancelar</a><?php endif; ?>
                        <button class="btn btn-pc m-btn m-btn--pill"><i class="la la-check"></i> <?= $pid ? 'Guardar pregunta' : 'Agregar pregunta' ?></button>
                    </div>
                </form>

                <div class="m-portlet">
                    <div class="m-portlet__body pc-portlet-pad">
                        <h4 class="pc-subtitulo mt-0">Examen del módulo · <?= count($preguntas) ?> pregunta(s)</h4>
                        <?php if (!$preguntas): ?><p class="text-muted mb-0">Aún no hay preguntas. Mientras no tenga, el módulo no aparece al cursante.</p><?php endif; ?>
                        <?php foreach ($preguntas as $k => $p): ?>
                            <div class="pc-preg">
                                <div class="pc-preg__cab">
                                    <span class="pc-preg__num"><?= $k + 1 ?></span>
                                    <strong><?= e($p['texto']) ?></strong>
                                    <span class="ml-auto text-nowrap">
                                        <a href="<?= url('capacitacion/modulo', ['id' => $curso['id'], 'n' => $numero, 'pregunta' => $p['id']]) ?>#pc_form_pregunta" class="btn btn-sm btn-link pc-color">Editar</a>
                                        <form method="post" action="<?= url('capacitacion/pregunta-quitar') ?>" class="pc-quitar d-inline">
                                            <?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int) $curso['id'] ?>"><input type="hidden" name="n" value="<?= (int) $numero ?>">
                                            <input type="hidden" name="pregunta_id" value="<?= (int) $p['id'] ?>">
                                            <button type="button" class="btn btn-sm btn-link text-danger pc-quitar__pedir">Quitar</button>
                                            <span class="pc-quitar__confirmar" hidden>¿Seguro? <button class="btn btn-sm btn-danger m-btn m-btn--pill">Sí</button>
                                                <button type="button" class="btn btn-sm btn-link pc-quitar__no">No</button></span>
                                        </form>
                                    </span>
                                </div>
                                <ol class="pc-preg__ops" type="A">
                                    <?php foreach ($p['opciones'] as $o): ?>
                                        <li class="<?= (int) $o['correcta'] ? 'correcta' : '' ?>"><?= e($o['texto']) ?><?= (int) $o['correcta'] ? ' <i class="la la-check"></i>' : '' ?></li>
                                    <?php endforeach; ?>
                                </ol>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
