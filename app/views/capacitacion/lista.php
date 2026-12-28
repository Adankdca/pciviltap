<?php /** CURSOS (panel): lista con cifras. Variables: $lista */ ?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <div class="pc-bit-card pc-bit-card--tabla">
        <div class="pc-bit-tabla__cab">
            <h4 class="pc-bit-card__tit m-0">Cursos en línea <span class="pc-bit-total"><?= count($lista) ?> curso<?= count($lista) === 1 ? '' : 's' ?></span></h4>
            <span class="ml-auto"></span>
            <a href="<?= url('cursos') ?>" target="_blank" rel="noopener" class="btn btn-outline-pc m-btn m-btn--pill btn-sm"><i class="la la-external-link"></i> Ver en el portal</a>
            <a href="<?= url('capacitacion/nuevo') ?>" class="btn btn-pc m-btn m-btn--pill btn-sm"><i class="la la-plus"></i> Nuevo curso</a>
        </div>
            <div class="table-responsive">
                <table class="table pc-bit-tabla mb-0">
                    <thead><tr><th>Curso</th><th class="text-center">Módulos</th><th class="text-center">Preguntas</th>
                        <th class="text-center">Inscritos</th><th class="text-center">Concluyeron</th><th class="text-center">Aprobados</th><th>Estado</th><th class="text-right">Acciones</th></tr></thead>
                    <tbody>
                    <?php if (!$lista): ?><tr><td colspan="8" class="text-center text-muted py-5">Aún no hay cursos. Crea el primero con "Nuevo curso".</td></tr><?php endif; ?>
                    <?php foreach ($lista as $c): ?>
                        <tr>
                            <td><strong><?= e($c['nombre']) ?></strong><small class="d-block text-muted">Mínimo para aprobar: <?= (int) $c['calificacion_minima'] ?></small>
                                <small class="d-block pc-curso-creo" title="<?= e($c['creo_correo']) ?>"><i class="la la-user"></i> Dio de alta: <strong><?= e($c['creo']) ?></strong><?= $c['creo_dir'] ? ' · ' . e($c['creo_dir']) : '' ?> · <?= date('d/m/Y', strtotime($c['creado_en'])) ?></small></td>
                            <td class="text-center"><?= (int) $c['modulos'] ?> / <?= Curso::MAX_MODULOS ?></td>
                            <td class="text-center"><?= (int) $c['preguntas'] ?></td>
                            <td class="text-center"><?= (int) $c['inscritos'] ?></td>
                            <td class="text-center"><?= (int) $c['concluidos'] ?></td>
                            <td class="text-center"><?= (int) $c['aprobados'] ?></td>
                            <td><?= (int) $c['activo'] ? ((int) $c['preguntas'] ? '<span class="pc-dat-est pc-dat-est--success">Publicado</span>' : '<span class="pc-dat-est pc-dat-est--warning">Sin preguntas</span>') : '<span class="pc-dat-est pc-dat-est--metal">Oculto</span>' ?></td>
                            <td class="text-right text-nowrap">
                                <a href="<?= url('capacitacion/participantes', ['id' => $c['id']]) ?>" class="btn btn-sm btn-link pc-color">Participantes</a>
                                <a href="<?= url('capacitacion/editar', ['id' => $c['id']]) ?>" class="btn btn-sm btn-secondary m-btn m-btn--pill pc-bit-abrir"><i class="la la-pencil"></i> Editar</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <div class="pc-bit-tabla__pie">Mostrando <?= count($lista) ?> curso<?= count($lista) === 1 ? '' : 's' ?></div>
    </div>
</div>
