<?php
/**
 * DAT · Tecnologías: selector de sección (4 tarjetas) y, en PCIVILTAP, resumen por estatus, filtros y tabla de estaciones.
 * Mismo orden visual que Eventos: filtros arriba, tabla con encabezado y acciones, pie con el conteo.
 * Variables: $tab, $pestanas, $f; en pciviltap: $lista, $conteo, $proximos
 */
$plural = fn(int $n, string $uno, string $varios) => $n . ' ' . ($n === 1 ? $uno : $varios);
$total = array_sum($conteo ?? []);
$hoy = date('Y-m-d');
$descSeccion = [
    'pciviltap'   => isset($conteo) ? $plural($total, 'estación', 'estaciones') : 'Estaciones hidrometeorológicas',
    'vhf'         => 'Próxima entrega',
    'multialerta' => 'Sección reservada',
    'eventos'     => 'Sección reservada',
];
$subSeccion = ['pciviltap' => 'Estaciones hidrometeorológicas', 'vhf' => 'Radios base, móviles y portátiles', 'multialerta' => 'Equipos de alertamiento', 'eventos' => 'Generar, consultar e imprimir'];
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">

    <!-- Secciones del DAT -->
    <nav class="pc-dat-secciones">
        <?php foreach ($pestanas as $k => [$txt, $ico]): ?>
            <a href="<?= url('dat', ['tab' => $k]) ?>" class="pc-dat-seccion <?= $tab === $k ? 'is-activa' : '' ?> <?= $k !== 'pciviltap' ? 'is-pendiente' : '' ?>">
                <i class="<?= $ico ?>"></i>
                <span><b><?= e($txt) ?></b><small><?= e($subSeccion[$k]) ?></small></span>
                <em><?= e($tab === $k || $k !== 'pciviltap' ? $descSeccion[$k] : 'Estaciones') ?></em>
            </a>
        <?php endforeach; ?>
    </nav>

<?php if ($tab === 'pciviltap'): ?>

    <!-- Resumen por estatus (cada tarjeta filtra la tabla) -->
    <div class="pc-dat-resumen">
        <a href="<?= url('dat', ['tab' => 'pciviltap']) ?>" class="pc-dat-cifra <?= $f['estatus'] === '' ? 'is-activa' : '' ?>">
            <strong><?= $total ?></strong><span>Todas</span></a>
        <?php foreach (Dat::ESTATUS as $k => [$txt, $color]): ?>
            <a href="<?= url('dat', ['tab' => 'pciviltap', 'estatus' => $k]) ?>" class="pc-dat-cifra pc-dat-cifra--<?= $color ?> <?= $f['estatus'] === $k ? 'is-activa' : '' ?>">
                <strong><?= (int) ($conteo[$k] ?? 0) ?></strong><span><?= e($txt) ?></span></a>
        <?php endforeach; ?>
    </div>

    <!-- Filtros -->
    <form method="get" class="pc-bit-card pc-bit-filtros">
        <input type="hidden" name="r" value="dat"><input type="hidden" name="tab" value="pciviltap">
        <label class="pc-bit-filtros__q">Buscar
            <span class="pc-bit-filtros__buscar"><i class="la la-search"></i><input name="q" value="<?= e($f['q']) ?>" class="form-control m-input" placeholder="Código, marca, modelo, MAC, serie o sitio"></span></label>
        <label>Estatus
            <select name="estatus" class="form-control m-input">
                <option value="">Todos los estatus</option>
                <?php foreach (Dat::ESTATUS as $k => [$txt]): ?><option value="<?= $k ?>" <?= $f['estatus'] === $k ? 'selected' : '' ?>><?= e($txt) ?></option><?php endforeach; ?>
            </select></label>
        <div class="pc-bit-filtros__btns">
            <a href="<?= url('dat', ['tab' => 'pciviltap']) ?>" class="btn btn-secondary m-btn m-btn--pill">Limpiar</a>
            <button class="btn btn-pc m-btn m-btn--pill"><i class="la la-filter"></i> Filtrar</button>
        </div>
    </form>

    <?php if ($proximos): ?>
        <div class="pc-dat-aviso">
            <i class="la la-wrench"></i>
            <div><b>Servicios por atender</b><small>Vencidos o sugeridos en los próximos <?= Dat::DIAS_AVISO ?> días</small></div>
            <div class="pc-dat-aviso__lista">
                <?php foreach ($proximos as $p): $vencido = $p['proxima_fecha'] < $hoy; ?>
                    <a href="<?= url('dat/estacion', ['id' => $p['id'], '#' => 'sec-mantenimiento']) ?>" class="pc-dat-chip <?= $vencido ? 'pc-dat-chip--vencido' : '' ?>">
                        <b><?= e($p['no_inventario']) ?></b> · <?= date('d/m/Y', strtotime($p['proxima_fecha'])) ?><?= $vencido ? ' · vencido' : '' ?></a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Tabla de estaciones -->
    <div class="pc-bit-card pc-bit-card--tabla">
        <div class="pc-bit-tabla__cab">
            <h4 class="pc-bit-card__tit m-0">Estaciones registradas <span class="pc-bit-total"><?= $plural(count($lista), 'estación', 'estaciones') ?></span></h4>
            <?php if ($f['estatus'] !== '' || $f['q'] !== ''): ?><small class="text-muted">con los filtros aplicados</small><?php endif; ?>
            <span class="ml-auto"></span>
            <a href="<?= url('dat/nuevo') ?>" class="btn btn-pc m-btn m-btn--pill btn-sm"><i class="la la-plus"></i> Registrar estación</a>
        </div>
        <div class="table-responsive">
            <table class="table pc-bit-tabla mb-0">
                <thead><tr><th>Código</th><th>Equipo</th><th>MAC Address</th><th>Estatus</th><th>Ubicación actual</th><th>Mantenimiento</th><th class="text-right">Acciones</th></tr></thead>
                <tbody>
                <?php if (!$lista): ?><tr><td colspan="7" class="text-center text-muted py-5"><?= $total ? 'No hay estaciones con esos filtros.' : 'Aún no hay estaciones registradas. Empieza con "Registrar estación".' ?></td></tr><?php endif; ?>
                <?php foreach ($lista as $q): $baja = $q['estatus'] === 'baja_definitiva'; $vencido = $q['proximo_mtto'] && $q['proximo_mtto'] < $hoy && !$baja; ?>
                    <tr class="<?= $baja ? 'pc-dat-baja' : '' ?>">
                        <td class="pc-bit-tabla__folio text-nowrap"><?= e($q['no_inventario']) ?></td>
                        <td><strong><?= e(trim(($q['marca'] ?? '') . ' ' . ($q['modelo'] ?? ''))) ?: '<span class="text-muted font-weight-normal">Sin marca ni modelo</span>' ?></strong>
                            <?php if ($q['numero_serie']): ?><small class="d-block text-muted">Serie <?= e($q['numero_serie']) ?></small><?php endif; ?></td>
                        <td class="text-nowrap"><?= $q['mac_address'] ? '<span class="pc-dat-mac">' . e($q['mac_address']) . '</span>' : '<span class="text-muted">—</span>' ?></td>
                        <td><?= Dat::estatus($q['estatus']) ?></td>
                        <td><?php if ($q['sitio']): ?><?= e($q['sitio']) ?>
                            <?php elseif ($q['tipo_asignacion']): ?><?= e(Dat::ASIGNACIONES[$q['tipo_asignacion']]) ?><?= $q['numero_economico'] ? ' ' . e($q['numero_economico']) : '' ?>
                            <?php else: ?><span class="text-muted">Sin resguardo</span><?php endif; ?>
                            <?php if ($q['resguardante']): ?><small class="d-block text-muted"><i class="la la-user"></i> <?= e($q['resguardante']) ?></small><?php endif; ?></td>
                        <td class="text-nowrap"><?= $q['ultimo_mtto'] ? 'Último ' . date('d/m/Y', strtotime($q['ultimo_mtto'])) : '<span class="text-muted">Sin servicios</span>' ?>
                            <?php if ($q['proximo_mtto'] && !$baja): ?><small class="d-block <?= $vencido ? 'text-danger' : 'text-muted' ?>">Próximo <?= date('d/m/Y', strtotime($q['proximo_mtto'])) ?><?= $vencido ? ' · vencido' : '' ?></small><?php endif; ?></td>
                        <td class="text-right text-nowrap">
                            <button type="button" class="btn btn-sm pc-dat-icono pc-dat-historial" data-id="<?= (int) $q['id'] ?>" data-titulo="<?= e($q['no_inventario']) ?>" title="Ver historial"><i class="la la-history"></i></button>
                            <?php if ($baja): ?>
                                <button type="button" class="btn btn-sm pc-dat-icono pc-dat-icono--ok pc-dat-estatus" data-id="<?= (int) $q['id'] ?>" data-titulo="<?= e($q['no_inventario']) ?>" data-accion="reactivar" title="Reactivar"><i class="la la-refresh"></i></button>
                            <?php else: ?>
                                <button type="button" class="btn btn-sm pc-dat-icono pc-dat-icono--baja pc-dat-estatus" data-id="<?= (int) $q['id'] ?>" data-titulo="<?= e($q['no_inventario']) ?>" data-accion="baja" data-actual="<?= e($q['estatus']) ?>" title="Dar de baja"><i class="la la-ban"></i></button>
                            <?php endif; ?>
                            <a href="<?= url('dat/estacion', ['id' => $q['id']]) ?>" class="btn btn-sm btn-secondary m-btn m-btn--pill pc-bit-abrir">Abrir <i class="la la-angle-right"></i></a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="pc-bit-tabla__pie">Mostrando <?= count($lista) ?> de <?= $plural($total, 'estación', 'estaciones') ?><?= !empty($conteo['baja_definitiva']) ? ' · ' . (int) $conteo['baja_definitiva'] . ' dada(s) de baja' : '' ?>.
            El estatus solo cambia con un movimiento, para que el historial siempre esté completo.</div>
    </div>

    <!-- PCIVILTAP Live -->
    <div class="pc-bit-card pc-dat-proxima">
        <i class="flaticon-graphic"></i>
        <div><b>PCIVILTAP Live</b><small>En espera del archivo de la propuesta para integrarlo.</small></div>
        <span class="pc-bit-estado pc-bit-estado--captura">Pendiente</span>
    </div>

    <?php require __DIR__ . '/_modales.php'; ?>

<?php else: ?>
    <div class="pc-bit-card pc-dat-reservada">
        <i class="<?= $pestanas[$tab][1] ?>"></i>
        <h4 class="pc-bit-card__tit"><?= e($pestanas[$tab][0]) ?></h4>
        <p class="text-muted mb-0"><?= $tab === 'vhf'
            ? 'Siguiente entrega: equipos (radios base, móviles y portátiles), resguardo con trazabilidad y mantenimiento.'
            : 'Sección reservada: se integrará cuando el área entregue su información.' ?></p>
    </div>
<?php endif; ?>
</div>
