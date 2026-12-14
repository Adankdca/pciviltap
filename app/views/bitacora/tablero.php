<?php
/**
 * Tablero interno de la bitácora.
 * Variables: $f, $tipos, $r (resumen), $porTipo, $porClas, $porColonia, $porImpacto, $porMes, $puntos
 */
$rutaFiltro = 'bitacora/tablero';
$mesesEs = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
// Meses completos del rango (los meses sin eventos también se muestran)
$meses = [];
for ($m = new DateTime(substr($f['desde'], 0, 7) . '-01'); $m->format('Y-m') <= substr($f['hasta'], 0, 7); $m->modify('+1 month')) $meses[$m->format('Y-m')] = (int) ($porMes[$m->format('Y-m')] ?? 0);
$maxMes = max([1, ...array_values($meses)]);
$barras = function (array $datos, string $titulo, ?callable $enlace = null) {
    $max = max([1, ...array_map(fn($x) => (int) $x['n'], $datos)]);
    ?><div class="m-portlet m-portlet--full-height mb-0"><div class="m-portlet__body pc-portlet-pad">
        <h4 class="pc-subtitulo mt-0"><?= e($titulo) ?></h4>
        <?php if (!$datos): ?><p class="text-muted mb-0">Sin eventos en el periodo.</p><?php endif; ?>
        <div class="pc-barras">
            <?php foreach ($datos as $x): $n = (int) $x['n']; $et = $x['etiqueta']; ?>
                <<?= $enlace ? 'a href="' . e($enlace($x)) . '"' : 'div' ?> class="pc-barra" title="<?= e($et) ?>: <?= $n ?>">
                    <span class="pc-barra__nombre"><?= e(Emergencia::IMPACTO[$et] ?? $et) ?></span>
                    <span class="pc-barra__pista"><span class="pc-barra__valor" style="width: <?= max(2, round($n / $max * 100)) ?>%"></span></span>
                    <span class="pc-barra__num"><?= $n ?></span>
                </<?= $enlace ? 'a' : 'div' ?>>
            <?php endforeach; ?>
        </div>
    </div></div><?php
};
$tipoId = array_column($tipos, 'id', 'nombre');
$kpis = [
    [number_format((int) $r['eventos']), 'Eventos', 'flaticon-list-3'],
    [number_format((int) $r['lesionados']), 'Lesionados', 'flaticon-users'],
    [number_format((int) $r['fallecidos']), 'Fallecidos', 'flaticon-danger'],
    [$r['respuesta'] !== null ? round((float) $r['respuesta']) . ' min' : '—', 'Respuesta promedio' . ($r['con_tiempo'] ? ' · ' . (int) $r['con_tiempo'] . ' con hora' : ''), 'flaticon-stopwatch'],
    [number_format((int) $r['colonias']), 'Colonias atendidas', 'flaticon-placeholder-1'],
];
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <a href="<?= url('bitacora', array_filter($f)) ?>" class="pc-volver"><i class="la la-arrow-left"></i> Ver la lista</a>
    <?php require __DIR__ . '/_filtros.php'; ?>
    <div class="row">
        <?php foreach ($kpis as [$n, $txt, $ico]): ?>
            <div class="col-sm-6 col-xl mb-4"><div class="pc-kpi"><span class="pc-kpi__icono"><i class="<?= $ico ?>"></i></span>
                <span><strong><?= e((string) $n) ?></strong><small><?= e($txt) ?></small></span></div></div>
        <?php endforeach; ?>
    </div>
    <div class="row">
        <div class="col-lg-6 mb-4"><?php $barras($porTipo, 'Eventos por tipo de fenómeno', fn($x) => url('bitacora/tablero', array_filter(['tipo' => $tipoId[$x['etiqueta']] ?? null] + $f))); ?></div>
        <div class="col-lg-6 mb-4">
            <div class="m-portlet m-portlet--full-height mb-0"><div class="m-portlet__body pc-portlet-pad">
                <h4 class="pc-subtitulo mt-0">Eventos por mes</h4>
                <div class="pc-columnas">
                    <?php $paso = (int) ceil(count($meses) / 12); $i = 0;
                    foreach ($meses as $mes => $n): [$a, $m] = explode('-', $mes); ?>
                        <div class="pc-columna" title="<?= $mesesEs[(int) $m - 1] . ' ' . $a ?>: <?= $n ?> evento(s)">
                            <span class="pc-columna__num"><?= $n ?: '' ?></span>
                            <span class="pc-columna__barra" style="height: <?= $n ? max(3, round($n / $maxMes * 100)) : 0 ?>%"></span>
                            <?php if ($i++ % $paso === 0): ?><span class="pc-columna__mes"><?= $mesesEs[(int) $m - 1] ?><?= count($meses) > 12 ? ' ' . substr($a, 2) : '' ?></span><?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div></div>
        </div>
        <div class="col-lg-6 mb-4"><?php $barras($porClas, 'Clasificaciones más frecuentes'); ?></div>
        <div class="col-lg-6 mb-4"><?php $barras($porColonia, 'Colonias con más eventos'); ?></div>
        <div class="col-lg-4 mb-4"><?php $barras($porImpacto, 'Nivel de impacto'); ?></div>
        <div class="col-lg-8 mb-4">
            <div class="m-portlet m-portlet--full-height mb-0"><div class="m-portlet__body pc-portlet-pad">
                <h4 class="pc-subtitulo mt-0">Mapa de eventos <small class="text-muted"><?= count($puntos) ?> con coordenada</small></h4>
                <div id="pc_bit_mapa_tablero" class="pc-bit-mapa pc-bit-mapa--tablero"
                     data-puntos="<?= e(json_encode(array_map(fn($p) => [(float) $p['latitud'], (float) $p['longitud'], $p['folio'] . ' · ' . $p['nombre'], $p['tipo'], url('bitacora/ver', ['id' => $p['id']])], $puntos), JSON_UNESCAPED_UNICODE)) ?>"></div>
            </div></div>
        </div>
    </div>
</div>
