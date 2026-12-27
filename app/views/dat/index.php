<?php
/**
 * DAT · Tecnologías: selector de sección (4 tarjetas) y, dentro de PCIVILTAP e Infraestructura VHF,
 * sus vistas: equipos (resumen, filtros y tabla), mantenimiento (solo VHF: pendientes y realizados) y mapa.
 * Mismo orden visual que Eventos: filtros arriba, tabla con encabezado y acciones, pie con el conteo.
 * Variables: $tab, $ver, $pestanas, $f, $conteos; según la vista: $lista, $conteo, $proximos, $dictamenes, $pendientes, $realizados, $puntos
 */
$plural = fn(int $n, string $uno, string $varios) => $n . ' ' . ($n === 1 ? $uno : $varios);
$total = array_sum($conteo ?? []);
$hoy = date('Y-m-d');
$fecha = fn($f) => $f ? date('d/m/Y', strtotime($f)) : '—';
$descSeccion = [
    'pciviltap'   => $plural($conteos['pciviltap'], 'estación', 'estaciones'),
    'vhf'         => $plural($conteos['vhf'], 'equipo', 'equipos'),
    'multialerta' => 'Sección reservada',
    'eventos'     => 'Mapa de ubicaciones',
];
$subSeccion = ['pciviltap' => 'Estaciones hidrometeorológicas', 'vhf' => 'Radios base, móviles y portátiles', 'multialerta' => 'Equipos de alertamiento', 'eventos' => 'Ubicación de los equipos'];
$vistas = $tab === 'vhf'
    ? ['equipos' => ['Equipos', 'la-list'], 'mantenimiento' => ['Mantenimiento', 'la-wrench'], 'mapa' => ['Mapa', 'la-map']]
    : ['equipos' => ['Estaciones', 'la-list'], 'mapa' => ['Mapa', 'la-map']];
$pendientesN = count($pendientes ?? []);
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">

    <!-- Secciones del DAT -->
    <nav class="pc-dat-secciones">
        <?php foreach ($pestanas as $k => [$txt, $ico]): ?>
            <a href="<?= url('dat', ['tab' => $k]) ?>" class="pc-dat-seccion <?= $tab === $k ? 'is-activa' : '' ?> <?= $k === 'multialerta' ? 'is-pendiente' : '' ?>">
                <i class="<?= $ico ?>"></i>
                <span><b><?= e($txt) ?></b><small><?= e($subSeccion[$k]) ?></small></span>
                <em><?= e($descSeccion[$k]) ?></em>
            </a>
        <?php endforeach; ?>
    </nav>

<?php if ($tab === 'pciviltap' || $tab === 'vhf'): ?>
    <!-- Vistas de la sección -->
    <div class="pc-dat-vistas pc-dat-vistas--botones pc-dat-vistas--compacto">
        <?php foreach ($vistas as $k => [$txt, $ico]): ?>
            <a href="<?= url('dat', ['tab' => $tab, 'ver' => $k]) ?>" class="<?= $ver === $k ? 'is-activa' : '' ?>"><i class="la <?= $ico ?>"></i> <?= $txt ?>
                <?php if ($k === 'mantenimiento' && $pendientesN): ?><span class="pc-dat-vistas__num"><?= $pendientesN ?></span><?php endif; ?></a>
        <?php endforeach; ?>
        <span class="ml-auto"></span>
        <a href="<?= url('dat/nuevo', ['seccion' => $tab]) ?>" class="pc-dat-vistas__nuevo"><i class="la la-plus"></i> <?= $tab === 'vhf' ? 'Registrar equipo' : 'Registrar estación' ?></a>
    </div>
<?php endif; ?>

<?php if ($tab === 'pciviltap' && $ver === 'equipos'): ?>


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
            <a href="<?= url('dat/nuevo', ['seccion' => 'pciviltap']) ?>" class="btn btn-pc m-btn m-btn--pill btn-sm"><i class="la la-plus"></i> Registrar estación</a>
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



<?php elseif ($tab === 'vhf' && $ver === 'equipos'): $totalVivos = array_sum($dictamenes); ?>

    <!-- Resumen por dictamen (cada tarjeta filtra la tabla) -->
    <div class="pc-dat-resumen pc-dat-resumen--5">
        <a href="<?= url('dat', ['tab' => 'vhf']) ?>" class="pc-dat-cifra <?= $f['dictamen'] === '' ? 'is-activa' : '' ?>">
            <strong><?= $totalVivos ?></strong><span>Equipos en servicio</span></a>
        <?php foreach (Dat::DICTAMENES as $k => [$txt, $color]): ?>
            <a href="<?= url('dat', ['tab' => 'vhf', 'dictamen' => $k]) ?>" class="pc-dat-cifra pc-dat-cifra--<?= $color ?> <?= $f['dictamen'] === $k ? 'is-activa' : '' ?>">
                <strong><?= (int) ($dictamenes[$k] ?? 0) ?></strong><span>Dictamen <?= mb_strtolower($txt) ?></span></a>
        <?php endforeach; ?>
        <a href="<?= url('dat', ['tab' => 'vhf', 'dictamen' => 'sin']) ?>" class="pc-dat-cifra pc-dat-cifra--metal <?= $f['dictamen'] === 'sin' ? 'is-activa' : '' ?>">
            <strong><?= (int) ($dictamenes['sin'] ?? 0) ?></strong><span>Sin inspección</span></a>
    </div>

    <!-- Filtros -->
    <form method="get" class="pc-bit-card pc-bit-filtros">
        <input type="hidden" name="r" value="dat"><input type="hidden" name="tab" value="vhf">
        <?php if ($f['dictamen'] !== ''): ?><input type="hidden" name="dictamen" value="<?= e($f['dictamen']) ?>"><?php endif; ?>
        <label class="pc-bit-filtros__q">Buscar
            <span class="pc-bit-filtros__buscar"><i class="la la-search"></i><input name="q" value="<?= e($f['q']) ?>" class="form-control m-input" placeholder="Serie, inventario, modelo, frecuencia, sitio o portador"></span></label>
        <label>Tipo de equipo
            <select name="tipo" class="form-control m-input">
                <option value="">Todos los tipos</option>
                <?php foreach (Dat::TIPOS_VHF as $k => $txt): ?><option value="<?= $k ?>" <?= $f['tipo'] === $k ? 'selected' : '' ?>><?= e($txt) ?></option><?php endforeach; ?>
            </select></label>
        <label>Estatus
            <select name="estatus" class="form-control m-input">
                <option value="">Todos los estatus</option>
                <?php foreach (Dat::ESTATUS_VHF as $k => [$txt]): ?><option value="<?= $k ?>" <?= $f['estatus'] === $k ? 'selected' : '' ?>><?= e($txt) ?></option><?php endforeach; ?>
            </select></label>
        <div class="pc-bit-filtros__btns">
            <a href="<?= url('dat', ['tab' => 'vhf']) ?>" class="btn btn-secondary m-btn m-btn--pill">Limpiar</a>
            <button class="btn btn-pc m-btn m-btn--pill"><i class="la la-filter"></i> Filtrar</button>
        </div>
    </form>

    <?php if ($pendientesN): ?>
        <a href="<?= url('dat', ['tab' => 'vhf', 'ver' => 'mantenimiento']) ?>" class="pc-dat-aviso pc-dat-aviso--enlace">
            <i class="la la-wrench"></i>
            <div><b><?= $plural($pendientesN, 'pendiente', 'pendientes') ?> de mantenimiento</b><small>Equipos con dictamen malo y servicios programados</small></div>
            <span class="ml-auto pc-color">Ver mantenimiento <i class="la la-angle-right"></i></span>
        </a>
    <?php endif; ?>

    <!-- Tabla de equipos -->
    <div class="pc-bit-card pc-bit-card--tabla">
        <div class="pc-bit-tabla__cab">
            <h4 class="pc-bit-card__tit m-0">Equipos registrados <span class="pc-bit-total"><?= $plural(count($lista), 'equipo', 'equipos') ?></span></h4>
            <?php if ($f['estatus'] !== '' || $f['q'] !== '' || $f['tipo'] !== '' || $f['dictamen'] !== ''): ?><small class="text-muted">con los filtros aplicados</small><?php endif; ?>
            <span class="ml-auto"></span>
            <a href="<?= url('dat/nuevo', ['seccion' => 'vhf']) ?>" class="btn btn-pc m-btn m-btn--pill btn-sm"><i class="la la-plus"></i> Registrar equipo</a>
        </div>
        <div class="table-responsive">
            <table class="table pc-bit-tabla mb-0">
                <thead><tr><th>No. inventario</th><th>Equipo</th><th>Frecuencias</th><th>Dictamen</th><th>Estatus</th><th>Ubicación / portador</th><th>Inspección</th><th class="text-right">Acciones</th></tr></thead>
                <tbody>
                <?php if (!$lista): ?><tr><td colspan="8" class="text-center text-muted py-5"><?= $total ? 'No hay equipos con esos filtros.' : 'Aún no hay equipos registrados. Empieza con "Registrar equipo".' ?></td></tr><?php endif; ?>
                <?php foreach ($lista as $q): $baja = $q['estatus'] === 'baja_definitiva'; ?>
                    <tr class="<?= $baja ? 'pc-dat-baja' : '' ?>">
                        <td class="pc-bit-tabla__folio text-nowrap"><?= e($q['no_inventario']) ?></td>
                        <td><strong><?= e(Dat::TIPOS_VHF[$q['tipo']] ?? $q['tipo']) ?></strong>
                            <small class="d-block text-muted"><?= e(trim(($q['marca'] ?? '') . ' ' . ($q['modelo'] ?? ''))) ?: 'Sin marca ni modelo' ?><?= $q['numero_serie'] ? ' · Serie ' . e($q['numero_serie']) : '' ?></small></td>
                        <td><?= $q['frecuencias'] ? '<small>' . e($q['frecuencias']) . '</small>' : '<span class="text-muted">—</span>' ?></td>
                        <td><?= Dat::dictamen($q['dictamen']) ?></td>
                        <td><?= Dat::estatus($q['estatus']) ?></td>
                        <td><?php if ($q['tipo_asignacion']): ?><?= e(Dat::ASIGNACIONES[$q['tipo_asignacion']]) ?><?= $q['numero_economico'] ? ' ' . e($q['numero_economico']) : '' ?><?= $q['sitio'] ? '<small class="d-block text-muted">' . e($q['sitio']) . '</small>' : '' ?>
                            <?php else: ?><span class="text-muted">Pendiente de asignar</span><?php endif; ?>
                            <?php if ($q['resguardante']): ?><small class="d-block text-muted"><i class="la la-user"></i> <?= e($q['resguardante']) ?></small><?php endif; ?></td>
                        <td class="text-nowrap"><?= $q['ultimo_mtto'] ? 'Última ' . $fecha($q['ultimo_mtto']) : '<span class="text-muted">Sin inspección</span>' ?>
                            <?php if ($q['programado'] && !$baja): $venc = $q['programado'] < $hoy; ?><small class="d-block <?= $venc ? 'text-danger' : 'text-muted' ?>">Programado <?= $fecha($q['programado']) ?><?= $venc ? ' · vencido' : '' ?></small><?php endif; ?></td>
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
        <div class="pc-bit-tabla__pie">Mostrando <?= count($lista) ?> de <?= $plural($total, 'equipo', 'equipos') ?><?= !empty($conteo['baja_definitiva']) ? ' · ' . (int) $conteo['baja_definitiva'] . ' dado(s) de baja' : '' ?>.
            El dictamen se actualiza con cada inspección o mantenimiento registrado.</div>
    </div>

<?php elseif ($tab === 'vhf' && $ver === 'mantenimiento'): ?>

    <!-- Pendientes -->
    <div class="pc-bit-card pc-bit-card--tabla">
        <div class="pc-bit-tabla__cab">
            <h4 class="pc-bit-card__tit m-0">Pendientes <span class="pc-bit-total"><?= $plural($pendientesN, 'pendiente', 'pendientes') ?></span></h4>
            <small class="text-muted">Equipos con dictamen malo y servicios programados (resaltados si vencen en <?= Dat::DIAS_AVISO ?> días o menos)</small>
        </div>
        <div class="table-responsive">
            <table class="table pc-bit-tabla mb-0">
                <thead><tr><th>No. inventario</th><th>Equipo</th><th>Motivo</th><th>Fecha</th><th>Trabajo</th><th>Ubicación / portador</th><th class="text-right">Acciones</th></tr></thead>
                <tbody>
                <?php if (!$pendientes): ?><tr><td colspan="7" class="text-center text-muted py-5">No hay pendientes: ningún equipo con dictamen malo ni servicios programados.</td></tr><?php endif; ?>
                <?php foreach ($pendientes as $p): $venc = $p['motivo'] === 'programado' && $p['fecha_programada'] < $hoy; ?>
                    <tr class="<?= $venc ? 'pc-dat-vencido' : '' ?>">
                        <td class="pc-bit-tabla__folio text-nowrap"><?= e($p['no_inventario']) ?></td>
                        <td><strong><?= e(Dat::TIPOS_VHF[$p['tipo']] ?? $p['tipo']) ?></strong><small class="d-block text-muted"><?= e(trim(($p['marca'] ?? '') . ' ' . ($p['modelo'] ?? ''))) ?></small></td>
                        <td><?php if ($p['motivo'] === 'malo'): ?><span class="pc-dat-est pc-dat-est--danger">Dictamen malo</span>
                            <?php else: ?><span class="pc-dat-est pc-dat-est--<?= $venc ? 'danger' : ($p['proximo'] ? 'warning' : 'info') ?>"><?= e(Dat::TIPOS_SERVICIO[$p['mtto_tipo']]) ?> programado</span><?php endif; ?></td>
                        <td class="text-nowrap"><?= $p['motivo'] === 'programado' ? $fecha($p['fecha_programada']) . ($venc ? '<small class="d-block text-danger">vencido</small>' : '') : '<span class="text-muted">—</span>' ?></td>
                        <td><?= $p['motivo'] === 'programado' ? e(mb_strimwidth($p['descripcion'], 0, 90, '…')) : '<span class="text-muted">Requiere mantenimiento</span>' ?></td>
                        <td><?= e($p['sitio'] ?? '—') ?><?= $p['resguardante'] ? '<small class="d-block text-muted"><i class="la la-user"></i> ' . e($p['resguardante']) . '</small>' : '' ?></td>
                        <td class="text-right text-nowrap"><a href="<?= url('dat/estacion', ['id' => $p['id'], '#' => 'sec-mantenimiento']) ?>" class="btn btn-sm btn-secondary m-btn m-btn--pill pc-bit-abrir">Atender <i class="la la-angle-right"></i></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Realizados -->
    <div class="pc-bit-card pc-bit-card--tabla">
        <div class="pc-bit-tabla__cab">
            <h4 class="pc-bit-card__tit m-0">Historial realizado <span class="pc-bit-total">últimos <?= count($realizados) ?></span></h4>
            <small class="text-muted">La línea de tiempo completa de cada equipo está en su expediente</small>
        </div>
        <div class="table-responsive">
            <table class="table pc-bit-tabla mb-0">
                <thead><tr><th>Fecha</th><th>No. inventario</th><th>Servicio</th><th>Dictamen</th><th>Repuestos</th><th>Técnico</th><th class="text-center">Fotos</th><th class="text-right">Acciones</th></tr></thead>
                <tbody>
                <?php if (!$realizados): ?><tr><td colspan="8" class="text-center text-muted py-5">Aún no hay inspecciones ni mantenimientos realizados.</td></tr><?php endif; ?>
                <?php foreach ($realizados as $m): ?>
                    <tr>
                        <td class="text-nowrap"><?= $fecha($m['fecha_realizada']) ?></td>
                        <td class="pc-bit-tabla__folio text-nowrap"><?= e($m['no_inventario']) ?><small class="d-block text-muted font-weight-normal"><?= e(Dat::TIPOS_VHF[$m['equipo_tipo']] ?? '') ?></small></td>
                        <td><?= e(Dat::TIPOS_SERVICIO[$m['tipo']] ?? $m['tipo']) ?><small class="d-block text-muted"><?= e(mb_strimwidth($m['descripcion'], 0, 70, '…')) ?></small></td>
                        <td><?= $m['dictamen'] ? Dat::dictamen($m['dictamen']) : '<span class="text-muted">—</span>' ?></td>
                        <td><?= $m['refacciones'] ? '<small>' . e($m['refacciones']) . '</small>' : '<span class="text-muted">—</span>' ?></td>
                        <td><?= e($m['tecnico'] ?? '—') ?></td>
                        <td class="text-center text-muted"><i class="la la-image"></i> <?= (int) $m['fotos'] ?></td>
                        <td class="text-right"><a href="<?= url('dat/estacion', ['id' => $m['equipo_id'], '#' => 'sec-mantenimiento']) ?>" class="btn btn-sm btn-secondary m-btn m-btn--pill pc-bit-abrir">Abrir <i class="la la-angle-right"></i></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php elseif ($ver === 'mapa' && ($tab === 'pciviltap' || $tab === 'vhf')):
    // Puntos del mapa: colores por dictamen (VHF) o por estatus (PCIVILTAP)
    $colores = ['success' => '#2fa877', 'info' => '#3b7fd9', 'danger' => '#d33a3a', 'warning' => '#e0a31a', 'metal' => '#9a9ca6', 'dark' => '#3a3b42'];
    $datosMapa = array_map(function ($p) use ($tab, $colores, $fecha) {
        $clase = $tab === 'vhf' ? ($p['dictamen'] ?: 'sin') : $p['estatus'];
        $color = $tab === 'vhf' ? (Dat::DICTAMENES[$p['dictamen']][1] ?? 'metal') : (Dat::ESTATUS[$p['estatus']][1] ?? 'metal');
        return [
            'id' => (int) $p['id'], 'lat' => (float) $p['latitud'], 'lng' => (float) $p['longitud'],
            'inv' => $p['no_inventario'], 'modelo' => trim(($p['marca'] ?? '') . ' ' . ($p['modelo'] ?? '')),
            'tipo' => $p['tipo'], 'tipoTxt' => Dat::TIPOS_VHF[$p['tipo']] ?? 'Estación',
            'zona' => $p['tipo_asignacion'] === 'bodega' ? 'bodega' : ($p['zona'] ?: ''),
            'clase' => $clase, 'color' => $colores[$color],
            'estado' => $tab === 'vhf' ? 'Dictamen: ' . (Dat::DICTAMENES[$p['dictamen']][0] ?? 'sin inspección') : (Dat::ESTATUS[$p['estatus']][0] ?? $p['estatus']),
            'sitio' => $p['sitio'], 'portador' => (string) $p['resguardante'],
            'asignacion' => Dat::ASIGNACIONES[$p['tipo_asignacion']] . ($p['numero_economico'] ? ' ' . $p['numero_economico'] : ''),
            'ultima' => $p['ultima'] ? $fecha($p['ultima']) : 'Sin registro',
            'url' => url('dat/estacion', ['id' => $p['id']]),
        ];
    }, $puntos);
    $leyenda = $tab === 'vhf'
        ? ['excelente' => ['Excelente', '#2fa877'], 'bueno' => ['Bueno', '#e0a31a'], 'malo' => ['Malo', '#d33a3a'], 'sin' => ['Sin inspección', '#9a9ca6']]
        : array_map(fn($x) => [$x[0], $colores[$x[1]]], array_diff_key(Dat::ESTATUS, ['baja_definitiva' => 1]));
?>
    <div class="pc-bit-card pc-bit-filtros pc-dat-mapa-filtros">
        <label>Zona
            <select class="form-control m-input" data-filtro="zona">
                <option value="">Todas las zonas</option>
                <?php foreach (Dat::ZONAS as $k => $txt): ?><option value="<?= $k ?>"><?= e($txt) ?></option><?php endforeach; ?>
                <option value="bodega">Bodega</option>
            </select></label>
        <?php if ($tab === 'vhf'): ?>
            <label>Tipo de equipo
                <select class="form-control m-input" data-filtro="tipo">
                    <option value="">Todos los tipos</option>
                    <?php foreach (Dat::TIPOS_VHF as $k => $txt): ?><option value="<?= $k ?>"><?= e($txt) ?></option><?php endforeach; ?>
                </select></label>
        <?php endif; ?>
        <label><?= $tab === 'vhf' ? 'Dictamen' : 'Estatus' ?>
            <select class="form-control m-input" data-filtro="clase">
                <option value="">Todos</option>
                <?php foreach ($leyenda as $k => [$txt]): ?><option value="<?= $k ?>"><?= e($txt) ?></option><?php endforeach; ?>
            </select></label>
        <div class="pc-dat-mapa-cuenta"><b class="pc-dat-mapa-n"><?= count($datosMapa) ?></b> de <?= count($datosMapa) ?> <?= $tab === 'vhf' ? 'equipos' : 'estaciones' ?> en el mapa</div>
    </div>

    <div class="pc-bit-card pc-dat-mapa-card">
        <div id="pc-dat-mapa-general" class="pc-dat-mapa-general" data-puntos="<?= e(json_encode($datosMapa, JSON_UNESCAPED_UNICODE)) ?>"></div>
        <div class="pc-dat-leyenda">
            <?php foreach ($leyenda as [$txt, $color]): ?><span><i style="background:<?= $color ?>"></i><?= e($txt) ?></span><?php endforeach; ?>
            <small class="ml-auto text-muted">Solo aparecen los equipos con sitio y coordenadas en su resguardo vigente.</small>
        </div>
    </div>

<?php elseif ($tab === 'eventos'):
    // Mapa general: estaciones PCIVILTAP y radios VHF con coordenadas, cada tipo con su ícono y color por estatus / dictamen
    $colores = ['success' => '#2fa877', 'info' => '#3b7fd9', 'danger' => '#d33a3a', 'warning' => '#e0a31a', 'metal' => '#9a9ca6', 'dark' => '#3a3b42'];
    $iconos = ['estacion' => 'la-cloud', 'radio_base' => 'la-wifi', 'radio_movil' => 'la-car', 'portatil' => 'la-mobile'];
    $datosMapa = [];
    foreach ($puntos as $sec => $lista) {
        foreach ($lista as $p) {
            $vhfP = $sec === 'vhf';
            $color = $vhfP ? (Dat::DICTAMENES[$p['dictamen']][1] ?? 'metal') : (Dat::ESTATUS[$p['estatus']][1] ?? 'metal');
            $datosMapa[] = [
                'id' => (int) $p['id'], 'lat' => (float) $p['latitud'], 'lng' => (float) $p['longitud'],
                'sec' => $sec, 'inv' => $p['no_inventario'], 'modelo' => trim(($p['marca'] ?? '') . ' ' . ($p['modelo'] ?? '')),
                'tipo' => $p['tipo'], 'tipoTxt' => $vhfP ? (Dat::TIPOS_VHF[$p['tipo']] ?? 'Radio') : 'Estación PCIVILTAP',
                'icono' => $iconos[$p['tipo']] ?? 'la-map-marker',
                'zona' => $p['tipo_asignacion'] === 'bodega' ? 'bodega' : ($p['zona'] ?: ''),
                'clase' => '', 'color' => $colores[$color],
                'estado' => $vhfP ? 'Dictamen: ' . (Dat::DICTAMENES[$p['dictamen']][0] ?? 'sin inspección') : (Dat::ESTATUS[$p['estatus']][0] ?? $p['estatus']),
                'sitio' => $p['sitio'], 'portador' => (string) $p['resguardante'],
                'asignacion' => Dat::ASIGNACIONES[$p['tipo_asignacion']] . ($p['numero_economico'] ? ' ' . $p['numero_economico'] : ''),
                'ultima' => $p['ultima'] ? $fecha($p['ultima']) : 'Sin registro',
                'url' => url('dat/estacion', ['id' => $p['id']]),
            ];
        }
    }
    $nPc = count($puntos['pciviltap']); $nVhf = count($puntos['vhf']);
?>
    <div class="pc-bit-card pc-bit-filtros pc-dat-mapa-filtros">
        <div class="pc-dat-capas">
            <span class="pc-dat-capas__tit">Mostrar</span>
            <label class="pc-dat-capa"><input type="radio" name="capa" value="" data-filtro-radio="sec" checked> <span>Todos <b><?= $nPc + $nVhf ?></b></span></label>
            <label class="pc-dat-capa"><input type="radio" name="capa" value="pciviltap" data-filtro-radio="sec"> <span><i class="la la-cloud"></i> PCIVILTAP <b><?= $nPc ?></b></span></label>
            <label class="pc-dat-capa"><input type="radio" name="capa" value="vhf" data-filtro-radio="sec"> <span><i class="la la-wifi"></i> Infraestructura VHF <b><?= $nVhf ?></b></span></label>
        </div>
        <label>Zona
            <select class="form-control m-input" data-filtro="zona">
                <option value="">Todas las zonas</option>
                <?php foreach (Dat::ZONAS as $k => $txt): ?><option value="<?= $k ?>"><?= e($txt) ?></option><?php endforeach; ?>
                <option value="bodega">Bodega</option>
            </select></label>
        <label>Tipo de equipo
            <select class="form-control m-input" data-filtro="tipo">
                <option value="">Todos los tipos</option>
                <option value="estacion">Estación PCIVILTAP</option>
                <?php foreach (Dat::TIPOS_VHF as $k => $txt): ?><option value="<?= $k ?>"><?= e($txt) ?></option><?php endforeach; ?>
            </select></label>
        <div class="pc-dat-mapa-cuenta"><b class="pc-dat-mapa-n"><?= count($datosMapa) ?></b> de <?= count($datosMapa) ?> equipos en el mapa</div>
    </div>

    <div class="pc-bit-card pc-dat-mapa-card">
        <div id="pc-dat-mapa-general" class="pc-dat-mapa-general" data-puntos="<?= e(json_encode($datosMapa, JSON_UNESCAPED_UNICODE)) ?>"></div>
        <div class="pc-dat-leyenda">
            <b class="mr-1">Equipos:</b>
            <span><em class="pc-dat-pin-ley"><i class="la la-cloud"></i></em>Estación PCIVILTAP</span>
            <span><em class="pc-dat-pin-ley pc-dat-pin-ley--vhf"><i class="la la-wifi"></i></em>Radio base</span>
            <span><em class="pc-dat-pin-ley pc-dat-pin-ley--vhf"><i class="la la-car"></i></em>Radio móvil</span>
            <span><em class="pc-dat-pin-ley pc-dat-pin-ley--vhf"><i class="la la-mobile"></i></em>Portátil</span>
        </div>
        <div class="pc-dat-leyenda pc-dat-leyenda--2">
            <b class="mr-1">Color:</b>
            <span><i style="background:#2fa877"></i>Activa en red / dictamen excelente</span>
            <span><i style="background:#e0a31a"></i>En mantenimiento / dictamen bueno</span>
            <span><i style="background:#d33a3a"></i>Caída / dictamen malo</span>
            <span><i style="background:#3b7fd9"></i>Activa sin internet</span>
            <span><i style="background:#9a9ca6"></i>En stock / sin inspección</span>
            <small class="ml-auto text-muted">Solo aparecen los equipos con sitio y coordenadas en su resguardo vigente.</small>
        </div>
    </div>

<?php else: ?>
    <div class="pc-bit-card pc-dat-reservada">
        <i class="<?= $pestanas[$tab][1] ?>"></i>
        <h4 class="pc-bit-card__tit"><?= e($pestanas[$tab][0]) ?></h4>
        <p class="text-muted mb-0">Sección reservada: se integrará cuando el área entregue su información.</p>
    </div>
<?php endif; ?>

<?php if (in_array($tab, ['pciviltap', 'vhf'], true)): $secModal = $tab; require __DIR__ . '/_modales.php'; endif; ?>
</div>
