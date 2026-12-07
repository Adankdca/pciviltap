<?php /** CURSOS (panel): lista con cifras. Variables: $lista */ ?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <div class="m-portlet">
        <div class="m-portlet__body pc-portlet-pad">
            <div class="d-flex align-items-center mb-3">
                <h4 class="pc-subtitulo m-0"><?= count($lista) ?> curso(s)</h4>
                <a href="<?= url('cursos') ?>" target="_blank" rel="noopener" class="btn btn-link pc-color ml-auto"><i class="la la-external-link"></i> Ver en el portal</a>
                <a href="<?= url('capacitacion/nuevo') ?>" class="btn btn-pc m-btn m-btn--pill btn-sm"><i class="la la-plus"></i> Nuevo curso</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover pc-tabla mb-0">
                    <thead><tr><th>Curso</th><th class="text-center">Módulos</th><th class="text-center">Preguntas</th>
                        <th class="text-center">Inscritos</th><th class="text-center">Concluyeron</th><th class="text-center">Aprobados</th><th>Estado</th><th></th></tr></thead>
                    <tbody>
                    <?php if (!$lista): ?><tr><td colspan="8" class="text-center text-muted py-5">Aún no hay cursos. Crea el primero con "Nuevo curso".</td></tr><?php endif; ?>
                    <?php foreach ($lista as $c): ?>
                        <tr>
                            <td><strong><?= e($c['nombre']) ?></strong><small class="d-block text-muted">Mínimo para aprobar: <?= (int) $c['calificacion_minima'] ?> · creó <?= e($c['creo']) ?></small></td>
                            <td class="text-center"><?= (int) $c['modulos'] ?> / <?= Curso::MAX_MODULOS ?></td>
                            <td class="text-center"><?= (int) $c['preguntas'] ?></td>
                            <td class="text-center"><?= (int) $c['inscritos'] ?></td>
                            <td class="text-center"><?= (int) $c['concluidos'] ?></td>
                            <td class="text-center"><?= (int) $c['aprobados'] ?></td>
                            <td><?= (int) $c['activo'] ? ((int) $c['preguntas'] ? '<span class="text-success">Publicado</span>' : '<span class="text-warning">Sin preguntas</span>') : '<span class="text-muted">Oculto</span>' ?></td>
                            <td class="text-right text-nowrap">
                                <a href="<?= url('capacitacion/participantes', ['id' => $c['id']]) ?>" class="btn btn-sm btn-link pc-color">Participantes</a>
                                <a href="<?= url('capacitacion/editar', ['id' => $c['id']]) ?>" class="btn btn-sm btn-outline-pc m-btn m-btn--pill">Editar</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
