<?php
/**
 * Formatos únicos de combustible y recorrido. Variables: $lista, $f (filtros), $puedeBorrar
 * ?imprimir=ID (después de "Guardar e imprimir") abre el PDF en otra pestaña.
 */
$imprimir = (int) ($_GET['imprimir'] ?? 0);
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <a href="<?= url('unidades') ?>" class="pc-volver"><i class="la la-arrow-left"></i> Unidades</a>
    <div class="m-portlet">
        <div class="m-portlet__body pc-portlet-pad">
            <form class="d-flex flex-wrap align-items-center mb-3" method="get">
                <input type="hidden" name="r" value="combustible">
                <input name="q" value="<?= e($f['q']) ?>" class="form-control m-input mr-2 mb-2" style="max-width:260px" placeholder="No. económico, nombre, placas o ticket">
                <label class="mb-2 mr-1 small text-muted">Del</label>
                <input type="date" name="desde" value="<?= e($f['desde']) ?>" class="form-control m-input mr-2 mb-2" style="max-width:160px">
                <label class="mb-2 mr-1 small text-muted">al</label>
                <input type="date" name="hasta" value="<?= e($f['hasta']) ?>" class="form-control m-input mr-2 mb-2" style="max-width:160px">
                <button class="btn btn-outline-pc m-btn m-btn--pill mb-2"><i class="la la-search"></i> Buscar</button>
                <?php if ($f['q'] !== '' || $f['desde'] !== '' || $f['hasta'] !== ''): ?><a href="<?= url('combustible') ?>" class="btn btn-link mb-2">Quitar filtros</a><?php endif; ?>
                <a href="<?= url('combustible/ajustes') ?>" class="btn btn-outline-pc m-btn m-btn--pill ml-auto mb-2 mr-2"><i class="la la-pencil-square"></i> Firmantes y nota</a>
                <a href="<?= url('combustible/nuevo') ?>" class="btn btn-pc m-btn m-btn--pill mb-2"><i class="la la-plus"></i> Nuevo formato</a>
            </form>
            <?php if (!$lista): ?>
                <div class="text-center text-muted py-5"><i class="la la-tint" style="font-size:2.4rem"></i>
                    <p class="mb-0 mt-2">Aún no hay formatos de combustible<?= ($f['q'] !== '' || $f['desde'] || $f['hasta']) ? ' con esos filtros' : '' ?>.</p></div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover pc-tabla mb-0">
                        <thead><tr><th>Fecha</th><th>Combustible</th><th>Vehículos</th><th class="text-right">Lts. solicitados</th>
                            <th class="text-right">Lts. autorizados</th><th class="text-right">Importe</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($lista as $r): ?>
                            <tr>
                                <td class="text-nowrap"><strong><?= date('d/m/Y', strtotime($r['fecha'])) ?></strong></td>
                                <td><?= e(Combustible::TIPOS[$r['combustible']]) ?></td>
                                <td><span class="pc-color font-weight-bold"><?= (int) $r['vehiculos'] ?></span> · <small class="text-muted"><?= e((string) $r['economicos']) ?></small></td>
                                <td class="text-right"><?= $r['solicitados'] !== null ? number_format((float) $r['solicitados'], 2) : '—' ?></td>
                                <td class="text-right"><?= $r['autorizados'] !== null ? number_format((float) $r['autorizados'], 2) : '—' ?></td>
                                <td class="text-right"><?= $r['importe'] !== null ? '$' . number_format((float) $r['importe'], 2) : '—' ?></td>
                                <td class="text-right text-nowrap">
                                    <a href="<?= url('combustible/pdf', ['id' => $r['id']]) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-pc m-btn m-btn--pill" title="Imprimir"><i class="la la-print"></i> PDF</a>
                                    <a href="<?= url('combustible/editar', ['id' => $r['id']]) ?>" class="btn btn-sm btn-outline-pc m-btn m-btn--pill" title="Editar o capturar lo que falta"><i class="la la-pencil"></i></a>
                                    <?php if ($puedeBorrar): ?>
                                        <form method="post" action="<?= url('combustible/quitar') ?>" class="d-inline" onsubmit="return confirm('¿Borrar el formato del <?= date('d/m/Y', strtotime($r['fecha'])) ?>? No se puede deshacer.')">
                                            <?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                            <button class="btn btn-sm btn-link text-danger" title="Borrar"><i class="la la-trash"></i></button></form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php if ($imprimir): ?>
    <script>window.open(<?= json_encode(url('combustible/pdf', ['id' => $imprimir])) ?>, '_blank');</script>
<?php endif; ?>
