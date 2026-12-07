<?php
/**
 * Alta y edición del curso, con acceso a sus 2 módulos.
 * Variables: $curso (null = nuevo), $d, $errores, $modulos (por número)
 */
$v = fn($k) => e((string) ($d[$k] ?? ''));
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <a href="<?= url('capacitacion') ?>" class="pc-volver"><i class="la la-arrow-left"></i> Volver a cursos</a>
    <?php if ($errores): ?><div class="alert alert-danger"><?php foreach ($errores as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>

    <div class="row">
        <div class="col-lg-7">
            <form method="post" action="<?= url('capacitacion/guardar') ?>" enctype="multipart/form-data" class="m-portlet">
                <div class="m-portlet__body pc-portlet-pad">
                    <?= csrf_campo() ?>
                    <?php if ($curso): ?><input type="hidden" name="id" value="<?= (int) $curso['id'] ?>"><?php endif; ?>
                    <h4 class="pc-subtitulo mt-0">1. Datos del curso</h4>
                    <div class="form-group"><label>Nombre del curso *</label>
                        <input name="nombre" value="<?= $v('nombre') ?>" class="form-control m-input" maxlength="200" required placeholder="Ej. Primeros auxilios básicos"></div>
                    <div class="form-group"><label>Descripción</label>
                        <textarea name="descripcion" rows="5" class="form-control m-input" maxlength="5000" placeholder="De qué trata el curso, a quién va dirigido y qué aprenderá el cursante"><?= $v('descripcion') ?></textarea></div>
                    <div class="row">
                        <div class="col-md-5 form-group"><label>Calificación mínima para aprobar *</label>
                            <input type="number" name="calificacion_minima" min="1" max="100" value="<?= $v('calificacion_minima') ?>" class="form-control m-input" required>
                            <small class="text-muted">De 0 a 100. La final es el promedio de los módulos.</small></div>
                        <div class="col-md-7 form-group"><label>Archivo del curso (opcional)</label>
                            <input type="file" name="archivo" class="form-control m-input" accept=".pdf,.doc,.docx,.ppt,.pptx,.jpg,.jpeg,.png">
                            <small class="text-muted">Temario o presentación general: PDF, Word, PowerPoint o imagen.
                                <?php if ($curso && $curso['archivo']): ?><br>Actual: <a href="<?= url('capacitacion/archivo', ['id' => $curso['id'], 'ver' => 1]) ?>" target="_blank" rel="noopener" class="pc-color"><?= e($curso['archivo_nombre']) ?></a> (si subes otro, lo reemplaza)<?php endif; ?></small></div>
                    </div>
                    <label class="m-checkbox m-checkbox--solid mb-0">
                        <input type="checkbox" name="activo" value="1" <?= !empty($d['activo']) ? 'checked' : '' ?>> Publicado en el portal (desmárcalo para ocultarlo)<span></span></label>
                </div>
                <div class="m-portlet__foot pc-portlet-pad py-3 text-right">
                    <button class="btn btn-pc m-btn m-btn--pill"><i class="la la-check"></i> <?= $curso ? 'Guardar cambios' : 'Crear curso' ?></button>
                </div>
            </form>
        </div>

        <div class="col-lg-5">
            <div class="m-portlet">
                <div class="m-portlet__body pc-portlet-pad">
                    <h4 class="pc-subtitulo mt-0">2. Módulos y exámenes</h4>
                    <?php if (!$curso): ?>
                        <p class="text-muted mb-0">Primero crea el curso; después podrás agregar hasta <?= Curso::MAX_MODULOS ?> módulos, cada uno con su guía de estudio y su examen.</p>
                    <?php else: ?>
                        <p class="text-muted small">Cada módulo tiene una guía de estudio y su examen de opción múltiple. Un módulo sin preguntas no aparece al cursante.</p>
                        <?php for ($n = 1; $n <= Curso::MAX_MODULOS; $n++): $m = $modulos[$n] ?? null; ?>
                            <a href="<?= url('capacitacion/modulo', ['id' => $curso['id'], 'n' => $n]) ?>" class="pc-cmod <?= $m ? '' : 'pc-cmod--vacio' ?>">
                                <span class="pc-cmod__num"><?= $n ?></span>
                                <span class="pc-cmod__txt">
                                    <strong><?= $m ? e($m['titulo']) : 'Módulo ' . $n . ' (parte ' . $n . ')' ?></strong>
                                    <small><?= $m ? ((int) $m['preguntas'] . ' pregunta(s) · ' . ($m['archivo'] ? 'con guía de estudio' : 'sin guía de estudio')) : 'Sin crear · clic para agregarlo' ?></small>
                                </span>
                                <i class="la la-angle-right"></i>
                            </a>
                        <?php endfor; ?>
                        <a href="<?= url('capacitacion/participantes', ['id' => $curso['id']]) ?>" class="btn btn-outline-pc m-btn m-btn--pill btn-block mt-3"><i class="la la-users"></i> Ver participantes y resultados</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
