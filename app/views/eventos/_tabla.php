<?php
/** Tabla de eventos. Variables: $lista, $dir (0 = todas: se muestra la dirección), $qdir */
?>
<div class="table-responsive">
    <table class="table pc-bit-tabla mb-0">
        <thead><tr><th>Fecha</th><th>Comunicado</th><th>Colonia / lugar</th><th class="text-center">Personas</th><th class="text-center">Imagen</th><th class="text-right">Acciones</th></tr></thead>
        <tbody>
        <?php if (!$lista): ?>
            <tr><td colspan="6" class="text-center text-muted py-5">No hay comunicados con estos filtros.</td></tr>
        <?php endif; ?>
        <?php foreach ($lista as $ev): ?>
            <tr>
                <td class="text-nowrap"><?= date('d/m/Y', strtotime($ev['fecha'])) ?>
                    <small class="d-block text-muted">EV-<?= str_pad($ev['id'], 5, '0', STR_PAD_LEFT) ?></small></td>
                <td><strong><?= e($ev['titulo']) ?></strong><small class="d-block text-muted"><?php if (!$dir): ?><span class="pc-ev-sigla"><?= e($ev['direccion']) ?></span> <?php endif; ?><?= e($ev['tipo']) ?></small></td>
                <td><?= e($ev['localidad'] ?? '—') ?><small class="d-block text-muted"><?= e($ev['lugar_nombre'] ?? '') ?></small></td>
                <td class="text-center"><?= $ev['asistentes'] !== null ? number_format($ev['asistentes']) : '—' ?></td>
                <td class="text-center text-nowrap text-muted">
                    <?php if ($ev['fotos']): ?><span title="Fotos"><i class="la la-image"></i> <?= (int) $ev['fotos'] ?></span><?php endif; ?>
                    <?php if ($ev['documentos']): ?><span title="PDF" class="ml-2"><i class="la la-file-pdf-o"></i> <?= (int) $ev['documentos'] ?></span><?php endif; ?>
                </td>
                <td class="text-right"><a href="<?= url('eventos/ver', ['id' => $ev['id']] + ($qdir)) ?>" class="btn btn-sm btn-secondary m-btn m-btn--pill pc-bit-abrir">Abrir <i class="la la-angle-right"></i></a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
