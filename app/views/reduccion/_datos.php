<?php
/** Tabla con los datos de la solicitud DRR (portal y panel). Variables: $s, $integrantes */
?>
<table class="table pc-tabla-datos">
    <tr><th>Solicitud</th><td><?= e(Reduccion::titulo($s)) ?></td></tr>
    <?php if ($s['tipo'] === 'capacitacion'): ?>
        <tr><th><?= $s['sol_persona'] === 'fisica' ? 'Persona física' : 'Persona moral' ?></th><td><?= e($s['sol_nombre']) ?><?= $s['sol_rfc'] ? ' · RFC ' . e($s['sol_rfc']) : '' ?></td></tr>
        <tr><th>Personas a capacitar</th><td><?= (int) $s['personas'] ?></td></tr>
    <?php endif; ?>
    <tr><th><?= $s['tipo'] === 'capacitacion' ? 'Contacto' : 'Solicitante' ?></th>
        <td><?= e($s['contacto_nombre']) ?> · <?= e($s['contacto_telefono']) ?> · <?= e($s['contacto_correo']) ?>
            <?= $s['tipo'] === 'comite' && $s['sol_rfc'] ? ' · RFC ' . e($s['sol_rfc']) : '' ?></td></tr>
    <tr><th>Dirección</th><td><?= e($s['domicilio']) ?><?= $s['colonia'] ? ', col. ' . e($s['colonia']) : '' ?><?= $s['localidad'] ? ', ' . e($s['localidad']) : '' ?><?= $s['municipio'] ? ', ' . e($s['municipio']) : '' ?></td></tr>
    <?php if ($s['descripcion']): ?><tr><th><?= $s['tipo'] === 'capacitacion' ? 'Comentarios' : 'Solicitud' ?></th><td style="white-space:pre-line"><?= e($s['descripcion']) ?></td></tr><?php endif; ?>
    <?php if ($s['tipo'] === 'comite' && $integrantes): ?>
        <tr><th>Integrantes (<?= count($integrantes) ?>)</th><td>
            <ol class="pc-drr-lista mb-0"><?php foreach ($integrantes as $it): ?>
                <li><?= e($it['nombre']) ?><?= $it['telefono'] ? ' <small class="text-muted">· ' . e($it['telefono']) . '</small>' : '' ?></li>
            <?php endforeach; ?></ol></td></tr>
    <?php endif; ?>
</table>
