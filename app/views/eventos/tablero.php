<?php
/**
 * TABLERO DE EVENTOS: indicadores, eventos por tipo, por mes y los más recientes.
 * Variables: $resumen, $porTipo (por dirección si $dir = 0), $porMes, $lista, $f, $tipos, $localidades, $direcciones, $dir, $ruta, $qdir
 */
$r = $resumen;
$maxTipo = max(1, ...array_map(fn($t) => (int) $t['total'], $porTipo ?: [['total' => 1]]));
$maxMes  = max(1, ...array_values($porMes ?: [1]));
$mesesEs = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
$q = fn(array $extra) => url('eventos/lista', array_filter(['dir' => $qdir['dir'] ?? null, 'desde' => $f['desde'], 'hasta' => $f['hasta'],
                                                             'localidad' => $f['localidad'] ?: null] + $extra));
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">

    <?php require __DIR__ . '/_filtros.php'; ?>

    <!-- Indicadores -->
    <div class="row">
        <div class="col-sm-6 col-xl-3 mb-4">
            <div class="pc-kpi"><span class="pc-kpi__icono"><i class="flaticon-event-calendar-symbol"></i></span>
                <span><strong><?= number_format($r['eventos']) ?></strong><small>Comunicados</small></span></div>
        </div>
        <div class="col-sm-6 col-xl-3 mb-4">
            <div class="pc-kpi"><span class="pc-kpi__icono"><i class="flaticon-users"></i></span>
                <span><strong><?= number_format($r['asistentes']) ?></strong>
                    <small>Personas atendidas<?= $r['mujeres'] + $r['hombres'] ? ' · ' . number_format($r['mujeres']) . ' M / ' . number_format($r['hombres']) . ' H' : '' ?></small></span></div>
        </div>
        <div class="col-sm-6 col-xl-3 mb-4">
            <div class="pc-kpi"><span class="pc-kpi__icono"><i class="flaticon-placeholder-2"></i></span>
                <span><strong><?= number_format($r['colonias'] + $r['comunidades']) ?></strong>
                    <small><?= number_format($r['colonias']) ?> colonias · <?= number_format($r['comunidades']) ?> comunidades</small></span></div>
        </div>
        <div class="col-sm-6 col-xl-3 mb-4">
            <div class="pc-kpi"><span class="pc-kpi__icono"><i class="flaticon-home-2"></i></span>
                <span><strong><?= number_format($r['escuelas'] + $r['inmuebles']) ?></strong>
                    <small><?= number_format($r['escuelas']) ?> escuelas · <?= number_format($r['inmuebles']) ?> inmuebles</small></span></div>
        </div>
    </div>

    <div class="row">
        <!-- Eventos por tipo: barras horizontales (una sola serie) -->
        <div class="col-lg-6 mb-4">
            <div class="m-portlet m-portlet--full-height mb-0">
                <div class="m-portlet__body pc-portlet-pad">
                    <h4 class="pc-subtitulo mt-0"><?= $dir ? 'Comunicados por tipo' : 'Comunicados por dirección' ?></h4>
                    <?php if ($dir && !$porTipo): ?>
                        <p class="text-muted mb-0">Esta dirección aún no tiene tipos de comunicado.
                            <?php if ($puedeTipos): ?><a href="<?= url('eventos/tipos', $qdir) ?>" class="pc-color">Agregarlos</a><?php endif; ?></p>
                    <?php endif; ?>
                    <div class="pc-barras">
                        <?php foreach ($porTipo as $t): $n = (int) $t['total']; ?>
                            <a href="<?= e($dir ? $q(['tipo' => $t['id']]) : url('eventos/lista', ['dir' => $t['id'], 'desde' => $f['desde'], 'hasta' => $f['hasta']])) ?>" class="pc-barra" title="<?= e($t['nombre']) ?>: <?= $n ?> comunicado(s), <?= number_format($t['asistentes']) ?> personas">
                                <span class="pc-barra__nombre"><?= e($t['nombre']) ?></span>
                                <span class="pc-barra__pista"><span class="pc-barra__valor" style="width: <?= $n ? max(2, round($n / $maxTipo * 100)) : 0 ?>%"></span></span>
                                <span class="pc-barra__num <?= $n ? '' : 'text-muted' ?>"><?= $n ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
        <!-- Eventos por mes: columnas (una sola serie) -->
        <div class="col-lg-6 mb-4">
            <div class="m-portlet m-portlet--full-height mb-0">
                <div class="m-portlet__body pc-portlet-pad">
                    <h4 class="pc-subtitulo mt-0">Comunicados por mes</h4>
                    <div class="pc-columnas">
                        <?php $paso = (int) ceil(count($porMes) / 12); $i = 0;   /* más de 12 meses: se rotula 1 de cada $paso */
                        foreach ($porMes as $mes => $n): [$a, $m] = explode('-', $mes); $rotulo = $i++ % $paso === 0; ?>
                            <div class="pc-columna" title="<?= $mesesEs[(int) $m - 1] . ' ' . $a ?>: <?= $n ?> comunicado(s)">
                                <span class="pc-columna__num"><?= $n ?: '' ?></span>
                                <span class="pc-columna__barra" style="height: <?= $n ? max(3, round($n / $maxMes * 100)) : 0 ?>%"></span>
                                <?php if ($rotulo): ?><span class="pc-columna__mes"><?= $mesesEs[(int) $m - 1] ?><?= count($porMes) > 12 ? ' ' . substr($a, 2) : '' ?></span><?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Más recientes -->
    <div class="m-portlet">
        <div class="m-portlet__body pc-portlet-pad">
            <div class="d-flex align-items-center mb-3">
                <h4 class="pc-subtitulo m-0">Comunicados más recientes</h4>
                <a href="<?= e($q(['tipo' => $f['tipo'] ?: null])) ?>" class="ml-auto pc-color">Ver todos <i class="la la-angle-right"></i></a>
                <?php if ($puedeCapturar): ?>
                <a href="<?= url('eventos/nuevo', $qdir) ?>" class="btn btn-pc m-btn m-btn--pill btn-sm ml-3"><i class="la la-plus"></i> Registrar comunicado</a>
                <?php endif; ?>
            </div>
            <?php require __DIR__ . '/_tabla.php'; ?>
        </div>
    </div>
</div>
