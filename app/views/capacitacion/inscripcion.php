<?php
/**
 * Resultado de un cursante en un curso: datos, exámenes con sus respuestas, nueva oportunidad,
 * constancia y envío del resultado por correo.
 * Variables: $i (inscripción con cursante y curso), $intentos
 */
$concluido = $i['estatus'] === 'concluido';
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <a href="<?= url('capacitacion/participantes', ['id' => $i['curso_id']]) ?>" class="pc-volver"><i class="la la-arrow-left"></i> Volver a participantes</a>
    <div class="row">
        <div class="col-lg-4">
            <div class="m-portlet">
                <div class="m-portlet__body pc-portlet-pad">
                    <div class="pc-resultado <?= $concluido ? ((int) $i['aprobado'] ? 'pc-resultado--ok' : 'pc-resultado--no') : '' ?>">
                        <small><?= e($i['curso']) ?></small>
                        <strong><?= $concluido ? number_format((float) $i['calificacion'], 1) : '—' ?></strong>
                        <span><?= !$concluido ? 'En curso' : ((int) $i['aprobado'] ? 'Aprobado' : 'No aprobado') ?> · mínimo <?= (int) $i['calificacion_minima'] ?></span>
                    </div>
                    <dl class="pc-datos mt-4 mb-0">
                        <dt>Correo</dt><dd><?= e($i['correo']) ?></dd>
                        <?php if ($i['telefono']): ?><dt>Teléfono</dt><dd><?= e($i['telefono']) ?></dd><?php endif; ?>
                        <?php if ($i['curp']): ?><dt>CURP</dt><dd><?= e($i['curp']) ?></dd><?php endif; ?>
                        <?php if ($i['institucion']): ?><dt>Institución</dt><dd><?= e($i['institucion']) ?></dd><?php endif; ?>
                        <?php if ($i['municipio']): ?><dt>Municipio</dt><dd><?= e($i['municipio']) ?></dd><?php endif; ?>
                        <dt>Inscripción</dt><dd><?= date('d/m/Y H:i', strtotime($i['inscrito_en'])) ?></dd>
                        <?php if ($i['concluido_en']): ?><dt>Concluyó</dt><dd><?= date('d/m/Y H:i', strtotime($i['concluido_en'])) ?></dd><?php endif; ?>
                    </dl>
                </div>
            </div>

            <div class="m-portlet">
                <div class="m-portlet__body pc-portlet-pad">
                    <h4 class="pc-subtitulo mt-0">Constancia</h4>
                    <?php if ($i['certificado']): ?>
                        <a href="<?= url('capacitacion/ver-certificado', ['id' => $i['id'], 'ver' => 1]) ?>" target="_blank" rel="noopener" class="pc-guia">
                            <i class="la la-certificate"></i><span><?= e($i['certificado_nombre']) ?><small>Subida el <?= date('d/m/Y', strtotime($i['certificado_subido_en'])) ?> · clic para verla</small></span></a>
                    <?php endif; ?>
                    <form method="post" action="<?= url('capacitacion/certificado') ?>" enctype="multipart/form-data">
                        <?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int) $i['id'] ?>">
                        <div class="d-flex">
                            <input type="file" name="certificado" accept=".pdf,.jpg,.jpeg,.png" class="form-control m-input mr-2" required>
                            <button class="btn btn-pc m-btn m-btn--pill text-nowrap"><i class="la la-upload"></i> <?= $i['certificado'] ? 'Reemplazar' : 'Subir' ?></button>
                        </div>
                        <small class="text-muted">PDF o imagen. Se adjunta al enviar el resultado.</small>
                    </form>

                    <h4 class="pc-subtitulo">Enviar resultado por correo</h4>
                    <?php if (!$concluido): ?>
                        <p class="text-muted small mb-0">Disponible cuando el cursante termine los exámenes.</p>
                    <?php else: ?>
                        <form method="post" action="<?= url('capacitacion/enviar-resultado') ?>">
                            <?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int) $i['id'] ?>">
                            <textarea name="mensaje" rows="3" class="form-control m-input mb-2" maxlength="2000" placeholder="Mensaje opcional para el cursante"></textarea>
                            <button class="btn btn-pc m-btn m-btn--pill btn-block"><i class="la la-send"></i> Enviar a <?= e($i['correo']) ?></button>
                            <small class="d-block text-muted mt-1">Lleva su calificación, si aprobó<?= $i['certificado'] ? ' y la constancia adjunta' : ' (aún sin constancia)' ?>.
                                <?php if ($i['resultado_enviado_en']): ?>Último envío: <?= date('d/m/Y H:i', strtotime($i['resultado_enviado_en'])) ?>.<?php endif; ?></small>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="m-portlet">
                <div class="m-portlet__body pc-portlet-pad">
                    <div class="d-flex flex-wrap align-items-center mb-2">
                        <h4 class="pc-subtitulo m-0">Exámenes presentados</h4>
                        <?php if ($intentos): ?>
                            <form method="post" action="<?= url('capacitacion/habilitar') ?>" class="pc-quitar ml-auto">
                                <?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int) $i['id'] ?>">
                                <button type="button" class="btn btn-sm btn-outline-pc m-btn m-btn--pill pc-quitar__pedir"><i class="la la-refresh"></i> Habilitar nueva oportunidad</button>
                                <span class="pc-quitar__confirmar" hidden>Volverá a presentar los exámenes. ¿Continuar?
                                    <button class="btn btn-sm btn-pc m-btn m-btn--pill">Sí, habilitar</button>
                                    <button type="button" class="btn btn-sm btn-link pc-quitar__no">No</button></span>
                            </form>
                        <?php endif; ?>
                    </div>
                    <?php if (!$intentos): ?><p class="text-muted mb-0">Aún no presenta ningún examen.</p><?php endif; ?>
                    <?php foreach ($intentos as $t): ?>
                        <details class="pc-intento <?= (int) $t['vigente'] ? '' : 'pc-intento--anterior' ?>" <?= (int) $t['vigente'] ? 'open' : '' ?>>
                            <summary>
                                <strong>Módulo <?= (int) $t['numero'] ?> · <?= e($t['titulo']) ?></strong>
                                <span><?= (int) $t['aciertos'] ?> de <?= (int) $t['total'] ?> · <b><?= number_format((float) $t['calificacion'], 1) ?></b></span>
                                <small><?= date('d/m/Y H:i', strtotime($t['terminado_en'])) ?><?= (int) $t['vigente'] ? '' : ' · oportunidad anterior' ?></small>
                            </summary>
                            <ol class="pc-intento__resp">
                                <?php foreach ($t['respuestas'] as $r): ?>
                                    <li class="<?= (int) $r['correcta'] ? 'bien' : 'mal' ?>">
                                        <span><?= e($r['pregunta']) ?></span>
                                        <small><i class="la la-<?= (int) $r['correcta'] ? 'check' : 'close' ?>"></i>
                                            Respondió: <?= $r['respuesta'] !== null ? e($r['respuesta']) : '<em>sin contestar</em>' ?>
                                            <?php if (!(int) $r['correcta']): ?> · Correcta: <?= e($r['correcta_texto']) ?><?php endif; ?></small>
                                    </li>
                                <?php endforeach; ?>
                            </ol>
                        </details>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>
