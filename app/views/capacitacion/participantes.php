<?php
/** Participantes de un curso con su avance y resultado. Variables: $curso, $lista, $modulos */
$f = fn($x) => $x === null ? '<span class="text-muted">—</span>' : number_format((float) $x, 1);
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <a href="<?= url('capacitacion/editar', ['id' => $curso['id']]) ?>" class="pc-volver"><i class="la la-arrow-left"></i> Volver al curso</a>
    <div class="m-portlet">
        <div class="m-portlet__body pc-portlet-pad">
            <div class="d-flex flex-wrap align-items-center mb-3">
                <h4 class="pc-subtitulo m-0"><?= count($lista) ?> participante(s)</h4>
                <span class="ml-auto text-muted small">Mínimo para aprobar: <strong><?= (int) $curso['calificacion_minima'] ?></strong></span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover pc-tabla mb-0">
                    <thead><tr><th>Cursante</th><th>Inscripción</th>
                        <?php foreach ($modulos as $n => $m): ?><th class="text-center">Módulo <?= $n ?></th><?php endforeach; ?>
                        <th class="text-center">Final</th><th>Resultado</th><th>Constancia</th><th></th></tr></thead>
                    <tbody>
                    <?php if (!$lista): ?><tr><td colspan="<?= 6 + count($modulos) ?>" class="text-center text-muted py-5">Nadie se ha inscrito todavía.</td></tr><?php endif; ?>
                    <?php foreach ($lista as $p): ?>
                        <tr>
                            <td><strong><?= e($p['nombre']) ?></strong><small class="d-block text-muted"><?= e($p['correo']) ?><?= $p['institucion'] ? ' · ' . e($p['institucion']) : '' ?></small></td>
                            <td class="text-nowrap"><?= date('d/m/Y', strtotime($p['inscrito_en'])) ?></td>
                            <?php foreach ($modulos as $n => $m): ?><td class="text-center"><?= $f($p['mod' . $n]) ?></td><?php endforeach; ?>
                            <td class="text-center"><strong><?= $f($p['calificacion']) ?></strong></td>
                            <td><?php if ($p['estatus'] !== 'concluido'): ?><span class="m-badge m-badge--metal m-badge--wide">En curso</span>
                                <?php elseif ((int) $p['aprobado']): ?><span class="m-badge m-badge--success m-badge--wide">Aprobado</span>
                                <?php else: ?><span class="m-badge m-badge--danger m-badge--wide">No aprobado</span><?php endif; ?>
                                <?php if ((int) $p['intentos_previos']): ?><small class="d-block text-muted">Con nueva oportunidad</small><?php endif; ?></td>
                            <td><?= $p['certificado'] ? '<i class="la la-check text-success"></i> Subida' : '<span class="text-muted">—</span>' ?>
                                <?php if ($p['resultado_enviado_en']): ?><small class="d-block text-muted">Enviado <?= date('d/m/Y', strtotime($p['resultado_enviado_en'])) ?></small><?php endif; ?></td>
                            <td class="text-right"><a href="<?= url('capacitacion/inscripcion', ['id' => $p['id']]) ?>" class="btn btn-sm btn-outline-pc m-btn m-btn--pill">Ver</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
