<?php
/** Detalle de un curso (portal). Variables: $curso, $modulos, $cursante, $insc */
require __DIR__ . '/../portal/_encabezado.php';
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <?php require __DIR__ . '/_barra.php'; ?>
    <div class="row">
        <div class="col-lg-8">
            <div class="m-portlet">
                <div class="m-portlet__body pc-portlet-pad">
                    <span class="pc-seccion__pre">Curso</span>
                    <h2 class="pc-curso-titulo"><?= e($curso['nombre']) ?></h2>
                    <?php if ($curso['descripcion']): ?><div class="pc-curso-desc"><?= nl2br(e($curso['descripcion'])) ?></div><?php endif; ?>
                    <h4 class="pc-subtitulo">Contenido</h4>
                    <?php foreach ($modulos as $m): ?>
                        <div class="pc-cmod pc-cmod--fijo">
                            <span class="pc-cmod__num"><?= (int) $m['numero'] ?></span>
                            <span class="pc-cmod__txt"><strong><?= e($m['titulo']) ?></strong>
                                <small><?= $m['archivo'] ? 'Guía de estudio · ' : '' ?>Examen de <?= (int) $m['preguntas'] ?> preguntas</small></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="m-portlet">
                <div class="m-portlet__body pc-portlet-pad">
                    <dl class="pc-datos">
                        <dt>Módulos</dt><dd><?= count($modulos) ?></dd>
                        <dt>Calificación mínima para aprobar</dt><dd><?= (int) $curso['calificacion_minima'] ?> de 100</dd>
                        <dt>Exámenes</dt><dd>Una sola vez por módulo</dd>
                        <dt>Constancia</dt><dd>Por correo, si apruebas</dd>
                    </dl>
                    <?php if ($insc): ?>
                        <a href="<?= url('cursos/estudiar', ['id' => $insc['id']]) ?>" class="btn btn-pc m-btn m-btn--pill btn-block"><i class="la la-play"></i> <?= $insc['estatus'] === 'concluido' ? 'Ver mi resultado' : 'Continuar el curso' ?></a>
                    <?php elseif ($cursante): ?>
                        <form method="post" action="<?= url('cursos/inscribir') ?>"><?= csrf_campo() ?><input type="hidden" name="curso" value="<?= (int) $curso['id'] ?>">
                            <button class="btn btn-pc m-btn m-btn--pill btn-block"><i class="la la-check"></i> Inscribirme al curso</button></form>
                    <?php else: ?>
                        <a href="<?= url('cursos/registro', ['curso' => $curso['id']]) ?>" class="btn btn-pc m-btn m-btn--pill btn-block"><i class="la la-user-plus"></i> Registrarme para tomarlo</a>
                        <a href="<?= url('cursos/acceso', ['curso' => $curso['id']]) ?>" class="btn btn-outline-pc m-btn m-btn--pill btn-block">Ya tengo cuenta</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
