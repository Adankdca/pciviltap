<?php
/** Avance del cursante en un curso: guías, exámenes y resultado. Variables: $curso, $insc, $modulos, $cursante */
require __DIR__ . '/../portal/_encabezado.php';
$fin = $insc['estatus'] === 'concluido';
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <?php require __DIR__ . '/_barra.php'; ?>
    <div class="row">
        <div class="col-lg-8">
            <?php if ($curso['archivo']): ?>
                <a href="<?= url('cursos/material', ['id' => $insc['id'], 'ver' => 1]) ?>" target="_blank" rel="noopener" class="pc-guia mb-3">
                    <i class="la la-file-text"></i><span>Material general del curso<small><?= e($curso['archivo_nombre']) ?></small></span></a>
            <?php endif; ?>
            <?php foreach ($modulos as $m): $t = $m['intento']; ?>
                <div class="m-portlet pc-estudio">
                    <div class="m-portlet__body pc-portlet-pad">
                        <div class="d-flex align-items-start">
                            <span class="pc-cmod__num"><?= (int) $m['numero'] ?></span>
                            <div class="flex-grow-1 ml-3">
                                <span class="pc-seccion__pre">Módulo <?= (int) $m['numero'] ?></span>
                                <h4 class="pc-estudio__titulo"><?= e($m['titulo']) ?></h4>
                                <?php if ($m['descripcion']): ?><p class="text-muted mb-2"><?= nl2br(e($m['descripcion'])) ?></p><?php endif; ?>
                            </div>
                            <?php if ($t): ?><span class="pc-estudio__cal"><b><?= number_format((float) $t['calificacion'], 1) ?></b><small><?= (int) $t['aciertos'] ?> de <?= (int) $t['total'] ?></small></span><?php endif; ?>
                        </div>
                        <div class="pc-estudio__acciones">
                            <span class="pc-estudio__paso"><span>1</span>
                                <?php if ($m['archivo']): ?>
                                    <a href="<?= url('cursos/material', ['id' => $insc['id'], 'n' => $m['numero'], 'ver' => 1]) ?>" target="_blank" rel="noopener" class="btn btn-outline-pc m-btn m-btn--pill"><i class="la la-book"></i> Estudiar la guía</a>
                                <?php else: ?><span class="text-muted">Este módulo no tiene guía</span><?php endif; ?></span>
                            <span class="pc-estudio__paso"><span>2</span>
                                <?php if ($t): ?><span class="text-success"><i class="la la-check-circle"></i> Examen presentado el <?= date('d/m/Y', strtotime($t['terminado_en'])) ?></span>
                                <?php else: ?><a href="<?= url('cursos/examen', ['id' => $insc['id'], 'n' => $m['numero']]) ?>" class="btn btn-pc m-btn m-btn--pill"><i class="la la-pencil"></i> Presentar examen · <?= (int) $m['preguntas'] ?> preguntas</a><?php endif; ?></span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="col-lg-4">
            <div class="m-portlet"><div class="m-portlet__body pc-portlet-pad">
                <div class="pc-resultado <?= $fin ? ((int) $insc['aprobado'] ? 'pc-resultado--ok' : 'pc-resultado--no') : '' ?>">
                    <small>Calificación final</small>
                    <strong><?= $fin ? number_format((float) $insc['calificacion'], 1) : '—' ?></strong>
                    <span><?= !$fin ? 'Presenta todos los exámenes' : ((int) $insc['aprobado'] ? '¡Aprobaste!' : 'No aprobado') ?> · mínimo <?= (int) $curso['calificacion_minima'] ?></span>
                </div>
                <?php if ($insc['certificado']): ?>
                    <a href="<?= url('cursos/certificado', ['id' => $insc['id']]) ?>" class="btn btn-pc m-btn m-btn--pill btn-block mt-3"><i class="la la-download"></i> Descargar mi constancia</a>
                <?php elseif ($fin && (int) $insc['aprobado']): ?>
                    <p class="text-muted small mt-3 mb-0">La Secretaría revisará tu resultado y te enviará tu constancia a <strong><?= e($cursante['correo']) ?></strong>.</p>
                <?php elseif ($fin): ?>
                    <p class="text-muted small mt-3 mb-0">Si necesitas otra oportunidad, comunícate con la Secretaría de Protección Civil.</p>
                <?php else: ?>
                    <p class="text-muted small mt-3 mb-0">Cada examen se presenta una sola vez. La calificación final es el promedio de los módulos.</p>
                <?php endif; ?>
            </div></div>
        </div>
    </div>
</div>
