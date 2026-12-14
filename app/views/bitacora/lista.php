<?php
/** Bitácora de emergencias: lista con filtros. Variables: $f, $lista, $tipos, $puedeAdmin */
$rutaFiltro = 'bitacora';
$plural = fn(int $n, string $uno, string $varios) => $n . ' ' . ($n === 1 ? $uno : $varios);
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <?php require __DIR__ . '/_filtros.php'; ?>

    <div class="pc-bit-card pc-bit-card--tabla">
        <div class="pc-bit-tabla__cab">
            <h4 class="pc-bit-card__tit m-0">Eventos registrados <span class="pc-bit-total"><?= $plural(count($lista), 'evento', 'eventos') ?></span></h4>
            <small class="text-muted">del <?= date('d/m/Y', strtotime($f['desde'])) ?> al <?= date('d/m/Y', strtotime($f['hasta'])) ?></small>
            <span class="ml-auto"></span>
            <a href="<?= url('bitacora/tablero', array_filter($f)) ?>" class="btn btn-outline-pc m-btn m-btn--pill btn-sm"><i class="la la-bar-chart"></i> Tablero</a>
            <?php if ($puedeAdmin): ?><a href="<?= url('bitacora/catalogos') ?>" class="btn btn-outline-pc m-btn m-btn--pill btn-sm"><i class="la la-cog"></i> Catálogos</a><?php endif; ?>
            <a href="<?= url('bitacora/nuevo') ?>" class="btn btn-pc m-btn m-btn--pill btn-sm"><i class="la la-plus"></i> Registrar evento</a>
        </div>
        <div class="table-responsive">
            <table class="table pc-bit-tabla mb-0">
                <thead><tr><th>Folio</th><th>Fecha y hora</th><th>Evento</th><th>Ubicación</th><th>Impacto</th><th>Partes registradas</th><th class="text-right">Acciones</th></tr></thead>
                <tbody>
                <?php if (!$lista): ?><tr><td colspan="7" class="text-center text-muted py-5">No hay eventos con esos filtros.</td></tr><?php endif; ?>
                <?php foreach ($lista as $e):
                    $chips = array_filter([
                        (int) $e['lesionados'] ? $plural((int) $e['lesionados'], 'lesionado', 'lesionados') : null,
                        (int) $e['unidades'] ? $plural((int) $e['unidades'], 'unidad', 'unidades') : null,
                        (int) $e['fotos'] ? $plural((int) $e['fotos'], 'foto', 'fotos') : null,
                    ]); ?>
                    <tr>
                        <td class="pc-bit-tabla__folio text-nowrap"><?= e($e['folio']) ?></td>
                        <td class="text-nowrap"><?= date('d/m/Y', strtotime($e['fecha'])) ?><?= $e['hora'] ? ' · ' . substr($e['hora'], 0, 5) : '' ?></td>
                        <td><strong><?= e($e['nombre']) ?></strong><small class="d-block text-muted"><?= e($e['clasificacion']) ?></small></td>
                        <td><?= e($e['localidad'] ?? '') ?: '<span class="text-muted">—</span>' ?><?php if ($e['domicilio']): ?><small class="d-block text-muted"><?= e($e['domicilio']) ?></small><?php endif; ?></td>
                        <td><span class="pc-bit-imp pc-bit-imp--<?= e($e['nivel_impacto']) ?>"><?= ucfirst($e['nivel_impacto']) ?></span></td>
                        <td><?= $chips ? '<span class="pc-bit-partes-chip">' . e(implode(' · ', $chips)) . '</span>' : '<span class="text-muted small">Solo datos generales</span>' ?></td>
                        <td class="text-right"><a href="<?= url('bitacora/ver', ['id' => $e['id']]) ?>" class="btn btn-sm btn-secondary m-btn m-btn--pill pc-bit-abrir">Abrir <i class="la la-angle-right"></i></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="pc-bit-tabla__pie">Mostrando <?= $plural(count($lista), 'evento', 'eventos') ?><?= count($lista) >= 500 ? ' (los 500 más recientes; usa los filtros para acotar)' : '' ?></div>
    </div>
</div>
