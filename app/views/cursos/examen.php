<?php
/** Examen de un módulo: todas las preguntas en una página. Variables: $curso, $insc, $mod, $preguntas, $cursante */
require __DIR__ . '/../portal/_encabezado.php';
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <form method="post" action="<?= url('cursos/examen-enviar') ?>" id="pc_examen" class="row">
        <?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int) $insc['id'] ?>"><input type="hidden" name="n" value="<?= (int) $mod['numero'] ?>">
        <div class="col-lg-8">
            <?php foreach ($preguntas as $k => $p): ?>
                <fieldset class="m-portlet pc-pregunta">
                    <div class="m-portlet__body pc-portlet-pad">
                        <legend><span class="pc-preg__num"><?= $k + 1 ?></span> <?= e($p['texto']) ?></legend>
                        <?php foreach ($p['opciones'] as $o): ?>
                            <label class="pc-respuesta">
                                <input type="radio" name="r[<?= (int) $p['id'] ?>]" value="<?= (int) $o['id'] ?>">
                                <span><?= e($o['texto']) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
            <?php endforeach; ?>
        </div>
        <div class="col-lg-4">
            <div class="m-portlet pc-examen-lado"><div class="m-portlet__body pc-portlet-pad">
                <span class="pc-seccion__pre">Módulo <?= (int) $mod['numero'] ?></span>
                <h4 class="pc-estudio__titulo"><?= e($mod['titulo']) ?></h4>
                <p class="pc-examen-cuenta"><b id="pc_contestadas">0</b> de <b><?= count($preguntas) ?></b> contestadas</p>
                <span class="pc-avance"><span id="pc_avance" style="width:0"></span></span>
                <p class="text-muted small mt-3">Solo tienes <strong>una oportunidad</strong>. Revisa tus respuestas antes de terminar; las preguntas sin contestar cuentan como incorrectas.</p>
                <div id="pc_falta" class="text-danger small mb-2" hidden></div>
                <button type="button" class="btn btn-pc m-btn m-btn--pill btn-block" id="pc_terminar"><i class="la la-check"></i> Terminar examen</button>
                <div id="pc_confirmar" hidden>
                    <p class="small mb-2">¿Enviar tus respuestas? Ya no podrás cambiarlas.</p>
                    <button class="btn btn-pc m-btn m-btn--pill btn-block" id="pc_enviar">Sí, enviar respuestas</button>
                    <button type="button" class="btn btn-link btn-block" id="pc_no">Seguir revisando</button>
                </div>
                <a href="<?= url('cursos/estudiar', ['id' => $insc['id']]) ?>" class="d-block text-center small mt-2 pc-color">Salir sin enviar</a>
            </div></div>
        </div>
    </form>
</div>
