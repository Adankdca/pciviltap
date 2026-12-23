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
    <div class="m-portlet">
        <div class="m-portlet__body pc-portlet-pad">
            <form class="d-flex flex-wrap align-items-center mb-3" method="get">
                <input type="hidden" name="r" value="unidades">
                <input name="q" value="<?= e($f['q']) ?>" class="form-control m-input mr-2 mb-2" style="max-width:300px" placeholder="No. económico, descripción, marca, placas">
                <select name="estado" class="form-control m-input mr-2 mb-2" style="max-width:190px" onchange="this.form.submit()">
                    <option value="">Todos los estados</option>
                    <?php foreach (Unidad::ESTADOS as $k => $txt): ?><option value="<?= $k ?>" <?= $f['estado'] === $k ? 'selected' : '' ?>><?= $txt ?></option><?php endforeach; ?>
                    <option value="sin" <?= $f['estado'] === 'sin' ? 'selected' : '' ?>>Sin capturar</option>
                </select>
                <label class="m-checkbox m-checkbox--solid mr-3 mb-2"><input type="checkbox" name="amb" value="1" <?= $f['amb'] ? 'checked' : '' ?> onchange="this.form.submit()"> Solo ambulancias<span></span></label>
                <button class="btn btn-outline-pc m-btn m-btn--pill mb-2"><i class="la la-search"></i> Buscar</button>
                <?php if ($f['q'] !== '' || $f['estado'] !== '' || $f['amb'] || $f['docs']): ?><a href="<?= url('unidades') ?>" class="btn btn-link mb-2">Quitar filtros</a><?php endif; ?>
                <a href="<?= url('combustible') ?>" class="btn btn-outline-pc m-btn m-btn--pill ml-auto mb-2 mr-2"><i class="la la-tint"></i> Formatos de combustible</a>
                <a href="<?= url('unidades/nueva') ?>" class="btn btn-pc m-btn m-btn--pill mb-2"><i class="la la-plus"></i> Nueva unidad</a>
            </form>
            <div class="table-responsive">
                <table class="table table-hover pc-tabla mb-0 pc-tabla-unidades">
                    <thead><tr><th></th><th>No. econ.</th><th>Descripción</th><th>Marca · modelo</th><th>Placas</th><th>Estado</th>
                        <th>Tarjeta de circ.</th><th>Póliza</th><th>Último mtto.</th><th class="text-right">Gasto <?= date('Y') ?></th><th></th></tr></thead>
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
                            <td><strong class="pc-tabla__folio"><?= e($un['numero_economico']) ?></strong>
                                <?php if ((int) $un['es_ambulancia']): ?><span class="d-block small text-danger"><i class="fas fa-ambulance"></i> Ambulancia</span><?php endif; ?></td>
                            <td><?= e($un['descripcion']) ?></td>
                            <td><?= e($un['marca'] ?? '') ?><?= $un['anio'] ? ' · ' . (int) $un['anio'] : '' ?></td>
                            <td class="text-nowrap"><?= $un['placas'] ? e($un['placas']) : '<span class="text-muted">S/P</span>' ?></td>
                            <td><?= $un['estado'] ? '<span class="m-badge m-badge--' . Unidad::COLORES[$un['estado']] . ' m-badge--wide">' . Unidad::ESTADOS[$un['estado']] . '</span>' : '<span class="text-muted small">Sin capturar</span>' ?></td>
                            <td class="text-nowrap"><?= $vig($un['tc_vigencia']) ?></td>
                            <td class="text-nowrap"><?= $vig($un['poliza_vigencia']) ?></td>
                            <td class="text-nowrap"><?= $un['ultimo_mtto'] ? date('d/m/Y', strtotime($un['ultimo_mtto'])) : '<span class="text-muted">—</span>' ?></td>
                            <td class="text-right text-nowrap"><?= (float) $un['gasto_anio'] > 0 ? '$' . number_format((float) $un['gasto_anio'], 2) : '<span class="text-muted">—</span>' ?></td>
                            <td class="text-right text-nowrap"><a href="<?= url('unidades/ver', ['id' => $un['id']]) ?>" class="btn btn-sm btn-outline-pc m-btn m-btn--pill">Ver</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="text-muted small mt-3 mb-0"><?= count($lista) ?> unidad(es) · gasto en mantenimiento <?= date('Y') ?>: <strong>$<?= number_format((float) $resumen['gasto_anio'], 2) ?></strong>.
                Da clic en la foto para ver la galería de la unidad.</p>
        </div>
    </div>
</div>
