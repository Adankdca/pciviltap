<?php
/**
 * Formatos únicos de combustible y recorrido. Variables: $lista, $f (filtros), $puedeBorrar
 * ?imprimir=ID (después de "Guardar e imprimir") abre el PDF en otra pestaña.
 */
$imprimir = (int) ($_GET['imprimir'] ?? 0);
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <a href="<?= url('unidades') ?>" class="pc-volver"><i class="la la-arrow-left"></i> Unidades</a>
    <!-- Filtros -->
    <form method="get" class="pc-bit-card pc-bit-filtros">
        <input type="hidden" name="r" value="combustible">
        <label class="pc-bit-filtros__q">Buscar
            <span class="pc-bit-filtros__buscar"><i class="la la-search"></i><input name="q" value="<?= e($f['q']) ?>" class="form-control m-input" placeholder="No. económico, nombre, placas o ticket"></span></label>
        <label>Desde<input type="date" name="desde" value="<?= e($f['desde']) ?>" class="form-control m-input"></label>
        <label>Hasta<input type="date" name="hasta" value="<?= e($f['hasta']) ?>" class="form-control m-input"></label>
        <div class="pc-bit-filtros__btns">
            <a href="<?= url('combustible') ?>" class="btn btn-secondary m-btn m-btn--pill">Limpiar</a>
            <button class="btn btn-pc m-btn m-btn--pill"><i class="la la-filter"></i> Filtrar</button>
        </div>
    </form>

    <!-- Tabla -->
    <div class="pc-bit-card pc-bit-card--tabla">
        <div class="pc-bit-tabla__cab">
            <h4 class="pc-bit-card__tit m-0">Formatos de combustible <span class="pc-bit-total"><?= count($lista) ?> formato<?= count($lista) === 1 ? '' : 's' ?></span></h4>
            <span class="ml-auto"></span>
            <a href="<?= url('combustible/ajustes') ?>" class="btn btn-outline-pc m-btn m-btn--pill btn-sm"><i class="la la-pencil-square"></i> Firmantes y nota</a>
            <a href="<?= url('combustible/nuevo') ?>" class="btn btn-pc m-btn m-btn--pill btn-sm"><i class="la la-plus"></i> Nuevo formato</a>
        </div>
            <?php if (!$lista): ?>
                <div class="text-center text-muted py-5"><i class="la la-tint" style="font-size:2.4rem"></i>
                    <p class="mb-0 mt-2">Aún no hay formatos de combustible<?= ($f['q'] !== '' || $f['desde'] || $f['hasta']) ? ' con esos filtros' : '' ?>.</p></div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table pc-bit-tabla mb-0">
                        <thead><tr><th>Fecha</th><th>Combustible</th><th>Vehículos</th><th class="text-right">Lts. solicitados</th>
                            <th class="text-right">Lts. autorizados</th><th class="text-right">Importe</th><th class="text-right">Acciones</th></tr></thead>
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
        <div class="pc-bit-tabla__pie">Mostrando <?= count($lista) ?> formato<?= count($lista) === 1 ? '' : 's' ?></div>
    </div>
</div>
<?php if ($imprimir): ?>
    <script>window.open(<?= json_encode(url('combustible/pdf', ['id' => $imprimir])) ?>, '_blank');</script>
<?php endif; ?>
