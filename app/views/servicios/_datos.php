<?php
/** Tabla con los datos de la solicitud según su flujo. Variables: $s */
$hora = fn($h) => $h ? substr($h, 0, 5) : '';
?>
<table class="table pc-tabla-datos">
    <tr><th>Servicio</th><td><?= e($s['tipo_nombre']) ?></td></tr>
    <tr><th>Solicitante</th><td><?= e($s['sol_nombre']) ?> · <?= e($s['sol_telefono']) ?><?= $s['sol_correo'] ? ' · ' . e($s['sol_correo']) : '' ?></td></tr>
    <?php if ($s['flujo'] === 'poda'): ?>
        <tr><th>Ubicación del árbol</th><td><?= e($s['domicilio']) ?><?= $s['colonia'] ? ', ' . e($s['colonia']) : '' ?><?= $s['referencias'] ? '<small class="d-block text-muted">' . e($s['referencias']) . '</small>' : '' ?></td></tr>
        <tr><th>Condiciones</th><td>Cables cerca: <b><?= $s['hay_cables'] === null ? '—' : ((int) $s['hay_cables'] ? 'sí' : 'no') ?></b> ·
            Encima de un techo: <b><?= $s['sobre_techo'] === null ? '—' : ((int) $s['sobre_techo'] ? 'sí' : 'no') ?></b></td></tr>
    <?php else: ?>
        <tr><th>Fecha solicitada</th><td><?= date('d/m/Y', strtotime($s['fecha_servicio'])) ?> · <?= $hora($s['hora_inicio']) ?><?= $s['hora_fin'] ? ' a ' . $hora($s['hora_fin']) . ' h' : ' h' ?></td></tr>
        <?php if ($s['flujo'] === 'traslado'): ?>
            <tr><th>Paciente</th><td><?= e($s['paciente_nombre']) ?> · <?= (int) $s['paciente_edad'] ?> años<small class="d-block" style="white-space:pre-line"><?= e($s['paciente_condicion']) ?></small></td></tr>
            <tr><th>Traslado</th><td><?= e($s['origen']) ?> <i class="la la-arrow-right"></i> <?= e($s['destino']) ?></td></tr>
            <tr><th>Contacto</th><td><?= e($s['contacto_nombre']) ?> · <?= e($s['contacto_telefono']) ?></td></tr>
        <?php else: ?>
            <tr><th>Evento</th><td><?= e($s['evento_nombre']) ?> · <?= number_format((int) $s['afluencia']) ?> personas</td></tr>
            <tr><th>Lugar</th><td><?= e($s['domicilio']) ?><?= $s['colonia'] ? ', ' . e($s['colonia']) : '' ?></td></tr>
        <?php endif; ?>
    <?php endif; ?>
    <?php if ($s['descripcion']): ?><tr><th><?= $s['flujo'] === 'poda' ? 'Lo que se observa' : 'Comentarios' ?></th><td style="white-space:pre-line"><?= e($s['descripcion']) ?></td></tr><?php endif; ?>
</table>
