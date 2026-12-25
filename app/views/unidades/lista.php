<?php
/**
 * Registro de unidades. Clic en la foto o en el número económico abre la galería de la unidad.
 * Variables: $lista, $f (filtros), $resumen, $galerias [unidad_id => [foto_id, ...]]
 */
require __DIR__ . '/_vigencia.php';
$kpis = [
    ['Unidades', (int) $resumen['total'], 'flaticon-truck', []],
    ['Activas', (int) $resumen['activas'], 'flaticon-like', ['estado' => 'activa']],
    ['Ambulancias', (int) $resumen['ambulancias'], 'flaticon-alarm', ['amb' => 1]],
    ['Documentos vencidos', (int) $resumen['vencidos'], 'flaticon-warning-sign', ['docs' => 'vencidos']],
    ['Por vencer (' . Unidad::DIAS_AVISO . ' días)', (int) $resumen['por_vencer'], 'flaticon-calendar-1', ['docs' => 'por_vencer']],
];
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <div class="row">
        <?php foreach ($kpis as [$txt, $n, $ico, $filtro]): ?>
            <div class="col-sm-6 col-xl mb-4">
                <a href="<?= url('unidades', $filtro) ?>" class="pc-kpi"><span class="pc-kpi__icono"><i class="<?= $ico ?>"></i></span>
                    <span><strong><?= $n ?></strong><small><?= e($txt) ?></small></span></a>
            </div>
        <?php endforeach; ?>
    </div>
    <!-- Filtros -->
    <form method="get" class="pc-bit-card pc-bit-filtros">
        <input type="hidden" name="r" value="unidades">
        <?php if ($f['docs']): ?><input type="hidden" name="docs" value="<?= e($f['docs']) ?>"><?php endif; ?>
        <label class="pc-bit-filtros__q">Buscar
            <span class="pc-bit-filtros__buscar"><i class="la la-search"></i><input name="q" value="<?= e($f['q']) ?>" class="form-control m-input" placeholder="No. económico, descripción, marca, placas"></span></label>
        <label>Estado
            <select name="estado" class="form-control m-input">
                <option value="">Todos los estados</option>
                <?php foreach (Unidad::ESTADOS as $k => $txt): ?><option value="<?= $k ?>" <?= $f['estado'] === $k ? 'selected' : '' ?>><?= $txt ?></option><?php endforeach; ?>
                <option value="sin" <?= $f['estado'] === 'sin' ? 'selected' : '' ?>>Sin capturar</option>
            </select></label>
        <label class="m-checkbox m-checkbox--solid pc-filtro-check"><input type="checkbox" name="amb" value="1" <?= $f['amb'] ? 'checked' : '' ?>> Solo ambulancias<span></span></label>
        <div class="pc-bit-filtros__btns">
            <a href="<?= url('unidades') ?>" class="btn btn-secondary m-btn m-btn--pill">Limpiar</a>
            <button class="btn btn-pc m-btn m-btn--pill"><i class="la la-filter"></i> Filtrar</button>
        </div>
    </form>

    <!-- Tabla -->
    <div class="pc-bit-card pc-bit-card--tabla">
        <div class="pc-bit-tabla__cab">
            <h4 class="pc-bit-card__tit m-0">Unidades registradas <span class="pc-bit-total"><?= count($lista) ?> unidad<?= count($lista) === 1 ? '' : 'es' ?></span></h4>
            <?php if ($f['docs']): ?><small class="text-muted">documentos <?= $f['docs'] === 'vencidos' ? 'vencidos' : 'por vencer' ?></small><?php endif; ?>
            <span class="ml-auto"></span>
            <a href="<?= url('combustible') ?>" class="btn btn-outline-pc m-btn m-btn--pill btn-sm"><i class="la la-tint"></i> Formatos de combustible</a>
            <a href="<?= url('unidades/nueva') ?>" class="btn btn-pc m-btn m-btn--pill btn-sm"><i class="la la-plus"></i> Nueva unidad</a>
        </div>
        <div class="table-responsive">
                <table class="table pc-bit-tabla mb-0 pc-tabla-unidades">
                    <thead><tr><th></th><th>No. econ.</th><th>Descripción</th><th>Marca · modelo</th><th>Placas</th><th>Estado</th>
                        <th>Tarjeta de circ.</th><th>Póliza</th><th>Último mtto.</th><th class="text-right">Gasto <?= date('Y') ?></th><th class="text-right">Acciones</th></tr></thead>
                    <tbody>
                    <?php if (!$lista): ?><tr><td colspan="11" class="text-center text-muted py-5">No hay unidades con esos filtros.</td></tr><?php endif; ?>
                    <?php foreach ($lista as $un): $fotos = $galerias[(int) $un['id']] ?? []; $gal = 'unidad' . (int) $un['id']; ?>
                        <tr>
                            <td class="pc-unidad-foto">
                                <?php if ($fotos): ?>
                                    <?php foreach ($fotos as $i => $fid): ?>
                                        <a href="<?= url('unidades/foto', ['id' => $fid]) ?>" class="glightbox <?= $i ? 'd-none' : '' ?>" data-gallery="<?= $gal ?>" data-type="image"
                                           data-title="<?= e($un['numero_economico'] . ' · ' . $un['descripcion']) ?>">
                                            <?php if (!$i): ?><img src="<?= url('unidades/foto', ['id' => $fid]) ?>" alt="" loading="lazy"><span><?= count($fotos) ?></span><?php endif; ?></a>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <a href="<?= url('unidades/ver', ['id' => $un['id']]) ?>#fotos" class="pc-unidad-foto__sin" title="Sin fotos: agrégalas"><i class="la la-camera"></i></a>
                                <?php endif; ?>
                            </td>
                            <td><strong class="pc-bit-tabla__folio"><?= e($un['numero_economico']) ?></strong>
                                <?php if ((int) $un['es_ambulancia']): ?><span class="d-block small text-danger"><i class="fas fa-ambulance"></i> Ambulancia</span><?php endif; ?></td>
                            <td><?= e($un['descripcion']) ?></td>
                            <td><?= e($un['marca'] ?? '') ?><?= $un['anio'] ? ' · ' . (int) $un['anio'] : '' ?></td>
                            <td class="text-nowrap"><?= $un['placas'] ? e($un['placas']) : '<span class="text-muted">S/P</span>' ?></td>
                            <td><?= $un['estado'] ? '<span class="m-badge m-badge--' . Unidad::COLORES[$un['estado']] . ' m-badge--wide">' . Unidad::ESTADOS[$un['estado']] . '</span>' : '<span class="text-muted small">Sin capturar</span>' ?></td>
                            <td class="text-nowrap"><?= $vig($un['tc_vigencia']) ?></td>
                            <td class="text-nowrap"><?= $vig($un['poliza_vigencia']) ?></td>
                            <td class="text-nowrap"><?= $un['ultimo_mtto'] ? date('d/m/Y', strtotime($un['ultimo_mtto'])) : '<span class="text-muted">—</span>' ?></td>
                            <td class="text-right text-nowrap"><?= (float) $un['gasto_anio'] > 0 ? '$' . number_format((float) $un['gasto_anio'], 2) : '<span class="text-muted">—</span>' ?></td>
                            <td class="text-right text-nowrap"><a href="<?= url('unidades/ver', ['id' => $un['id']]) ?>" class="btn btn-sm btn-secondary m-btn m-btn--pill pc-bit-abrir">Abrir <i class="la la-angle-right"></i></a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <div class="pc-bit-tabla__pie">Mostrando <?= count($lista) ?> unidad(es) · gasto en mantenimiento <?= date('Y') ?>: <strong>$<?= number_format((float) $resumen['gasto_anio'], 2) ?></strong>.
            Da clic en la foto para ver la galería de la unidad.</div>
    </div>
</div>
