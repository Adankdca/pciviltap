<?php
/**
 * DAT: página con las 4 pestañas. En PCIVILTAP: altas y bajas (lista con filtro por estatus y acciones).
 * Variables: $tab, $pestanas, $f; en pciviltap: $lista, $conteo, $proximos
 */
$total = array_sum($conteo ?? []);
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <div class="m-portlet pc-dat-tabs-caja"><div class="m-portlet__body py-0">
    <ul class="nav nav-tabs m-tabs-line m-tabs-line--brand pc-dat-tabs mb-0" role="tablist">
        <?php foreach ($pestanas as $k => [$txt, $ico]): ?>
            <li class="nav-item m-tabs__item"><a class="nav-link m-tabs__link <?= $tab === $k ? 'active' : '' ?>" href="<?= url('dat', ['tab' => $k]) ?>"><i class="<?= $ico ?>"></i> <?= e($txt) ?></a></li>
        <?php endforeach; ?>
    </ul>
    </div></div>

<?php if ($tab === 'pciviltap'): ?>
    <div class="row">
        <div class="col-sm-6 col-xl mb-4">
            <a href="<?= url('dat', ['tab' => 'pciviltap']) ?>" class="pc-kpi"><span class="pc-kpi__icono"><i class="flaticon-dashboard"></i></span>
                <span><strong><?= $total ?></strong><small>Estaciones</small></span></a>
        </div>
        <?php foreach (['activa_en_red', 'activa_sin_internet', 'instalada_caida', 'en_mantenimiento', 'en_stock'] as $k): ?>
            <div class="col-sm-6 col-xl mb-4">
                <a href="<?= url('dat', ['tab' => 'pciviltap', 'estatus' => $k]) ?>" class="pc-kpi pc-kpi--<?= Dat::ESTATUS[$k][1] ?>">
                    <span class="pc-kpi__icono"><i class="la la-circle"></i></span>
                    <span><strong><?= (int) ($conteo[$k] ?? 0) ?></strong><small><?= e(Dat::ESTATUS[$k][0]) ?></small></span></a>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if ($proximos): ?>
        <div class="alert alert-warning pc-dat-proximos">
            <strong><i class="la la-wrench"></i> Servicios sugeridos vencidos o en los próximos <?= Dat::DIAS_AVISO ?> días:</strong>
            <?php foreach ($proximos as $p): $vencido = $p['proxima_fecha'] < date('Y-m-d'); ?>
                <a href="<?= url('dat/estacion', ['id' => $p['id'], 'pest' => 'mantenimiento']) ?>" class="pc-dat-chip <?= $vencido ? 'pc-dat-chip--vencido' : '' ?>">
                    <?= e($p['no_inventario']) ?> · <?= date('d/m/Y', strtotime($p['proxima_fecha'])) ?><?= $vencido ? ' (vencido)' : '' ?></a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="m-portlet">
        <div class="m-portlet__body pc-portlet-pad">
            <div class="d-flex flex-wrap align-items-center mb-3">
                <h4 class="pc-subtitulo m-0 mr-3">Altas y bajas</h4>
                <form class="d-flex flex-wrap align-items-center" method="get">
                    <input type="hidden" name="r" value="dat"><input type="hidden" name="tab" value="pciviltap">
                    <input name="q" value="<?= e($f['q']) ?>" class="form-control m-input mr-2 my-1" style="max-width:270px" placeholder="Inventario, modelo, MAC, serie, sitio">
                    <select name="estatus" class="form-control m-input mr-2 my-1" style="max-width:210px" onchange="this.form.submit()">
                        <option value="">Todos los estatus</option>
                        <?php foreach (Dat::ESTATUS as $k => [$txt]): ?><option value="<?= $k ?>" <?= $f['estatus'] === $k ? 'selected' : '' ?>><?= e($txt) ?></option><?php endforeach; ?>
                    </select>
                    <button class="btn btn-outline-pc m-btn m-btn--pill my-1"><i class="la la-search"></i> Buscar</button>
                    <?php if ($f['q'] !== '' || $f['estatus'] !== ''): ?><a href="<?= url('dat', ['tab' => 'pciviltap']) ?>" class="btn btn-link my-1">Quitar filtros</a><?php endif; ?>
                </form>
                <a href="<?= url('dat/nuevo') ?>" class="btn btn-pc m-btn m-btn--pill ml-auto my-1"><i class="la la-plus"></i> Registrar nueva estación</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover pc-tabla mb-0">
                    <thead><tr><th>Código</th><th>Modelo</th><th>MAC Address</th><th>Estatus actual</th><th>Ubicación actual</th><th>Último servicio</th><th class="text-right">Acciones</th></tr></thead>
                    <tbody>
                    <?php if (!$lista): ?><tr><td colspan="7" class="text-center text-muted py-5"><?= $total ? 'No hay estaciones con esos filtros.' : 'Aún no hay estaciones registradas.' ?></td></tr><?php endif; ?>
                    <?php foreach ($lista as $q): $baja = $q['estatus'] === 'baja_definitiva'; ?>
                        <tr class="<?= $baja ? 'pc-dat-baja' : '' ?>">
                            <td><a href="<?= url('dat/estacion', ['id' => $q['id']]) ?>" class="pc-tabla__folio"><?= e($q['no_inventario']) ?></a></td>
                            <td><?= e(trim(($q['marca'] ?? '') . ' ' . ($q['modelo'] ?? ''))) ?: '<span class="text-muted">—</span>' ?></td>
                            <td class="text-nowrap"><?= $q['mac_address'] ? '<code>' . e($q['mac_address']) . '</code>' : '<span class="text-muted">—</span>' ?></td>
                            <td><?= Dat::estatus($q['estatus']) ?></td>
                            <td><?php if ($q['sitio']): ?><?= e($q['sitio']) ?>
                                <?php elseif ($q['tipo_asignacion']): ?><?= e(Dat::ASIGNACIONES[$q['tipo_asignacion']]) ?><?= $q['numero_economico'] ? ' ' . e($q['numero_economico']) : '' ?>
                                <?php else: ?><span class="text-muted">Sin resguardo</span><?php endif; ?></td>
                            <td class="text-nowrap"><?= $q['ultimo_mtto'] ? date('d/m/Y', strtotime($q['ultimo_mtto'])) : '<span class="text-muted">—</span>' ?></td>
                            <td class="text-right text-nowrap">
                                <a href="<?= url('dat/estacion', ['id' => $q['id']]) ?>" class="btn btn-sm btn-outline-pc m-btn m-btn--pill" title="Resguardo y mantenimiento">Expediente</a>
                                <button type="button" class="btn btn-sm btn-link pc-color pc-dat-historial" data-id="<?= (int) $q['id'] ?>" data-titulo="<?= e($q['no_inventario']) ?>"><i class="la la-history"></i> Historial</button>
                                <?php if ($baja): ?>
                                    <button type="button" class="btn btn-sm btn-link text-success pc-dat-estatus" data-id="<?= (int) $q['id'] ?>" data-titulo="<?= e($q['no_inventario']) ?>" data-accion="reactivar">Reactivar</button>
                                <?php else: ?>
                                    <button type="button" class="btn btn-sm btn-link text-danger pc-dat-estatus" data-id="<?= (int) $q['id'] ?>" data-titulo="<?= e($q['no_inventario']) ?>" data-accion="baja" data-actual="<?= e($q['estatus']) ?>">Dar de baja</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="text-muted small mt-3 mb-0"><?= count($lista) ?> de <?= $total ?> estación(es)<?= !empty($conteo['baja_definitiva']) ? ' · ' . (int) $conteo['baja_definitiva'] . ' dada(s) de baja' : '' ?>.
                El estatus solo cambia con un movimiento, para que el historial siempre esté completo.</p>
        </div>
    </div>

    <div class="m-portlet"><div class="m-portlet__body pc-portlet-pad d-flex align-items-center">
        <span class="pc-kpi__icono mr-3"><i class="flaticon-graphic"></i></span>
        <div><h4 class="pc-subtitulo m-0">PCIVILTAP Live</h4>
            <span class="text-muted">En espera del archivo de la propuesta para integrarlo.</span></div>
    </div></div>

    <?php require __DIR__ . '/_modales.php'; ?>

<?php else: ?>
    <div class="m-portlet"><div class="m-portlet__body pc-portlet-pad text-center py-5">
        <i class="<?= $pestanas[$tab][1] ?> pc-dat-reservada__icono"></i>
        <h4 class="pc-subtitulo mt-3"><?= e($pestanas[$tab][0]) ?></h4>
        <p class="text-muted mb-0"><?= $tab === 'vhf'
            ? 'Siguiente entrega: equipos (radios base, móviles y portátiles), resguardo con trazabilidad y mantenimiento.'
            : 'Sección reservada: se integrará cuando el área entregue su información.' ?></p>
    </div></div>
<?php endif; ?>
</div>
