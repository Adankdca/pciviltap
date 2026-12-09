<?php
/**
 * Calendario de ambulancias de un mes (disponibilidad por unidad).
 * Variables: $cal (ServicioPublicoController::calendario), $calRuta y $calParams para cambiar de mes,
 *            $calElegir = true: los días libres se pueden elegir (llenan el campo #fecha_servicio)
 */
$meses = ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$ini = new DateTime($cal['inicio']);
$hoy = date('Y-m-d');
$calElegir = $calElegir ?? false;
?>
<div class="pc-cal" id="pc_cal">
    <div class="pc-cal__cab">
        <?php if ($cal['anterior']): ?><a href="<?= url($calRuta, $calParams + ['mes' => $cal['anterior']]) ?>#pc_cal" class="pc-cal__nav" title="Mes anterior"><i class="la la-angle-left"></i></a>
        <?php else: ?><span class="pc-cal__nav pc-cal__nav--off"><i class="la la-angle-left"></i></span><?php endif; ?>
        <strong><?= ucfirst($meses[(int) $ini->format('n')]) ?> <?= $ini->format('Y') ?></strong>
        <?php if ($cal['siguiente']): ?><a href="<?= url($calRuta, $calParams + ['mes' => $cal['siguiente']]) ?>#pc_cal" class="pc-cal__nav" title="Mes siguiente"><i class="la la-angle-right"></i></a>
        <?php else: ?><span class="pc-cal__nav pc-cal__nav--off"><i class="la la-angle-right"></i></span><?php endif; ?>
    </div>
    <div class="pc-cal__grid">
        <?php foreach (['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'] as $dn): ?><span class="pc-cal__dn"><?= $dn ?></span><?php endforeach; ?>
        <?php for ($i = 1; $i < (int) $ini->format('N'); $i++): ?><span></span><?php endfor; ?>
        <?php for ($dia = clone $ini; $dia->format('Y-m-d') <= $cal['fin']; $dia->modify('+1 day')):
            $f = $dia->format('Y-m-d');
            $libres = $cal['total'] - (int) ($cal['ocupacion'][$f] ?? 0);
            $estado = $f < $hoy ? 'pasado' : ($libres > 0 ? 'libre' : 'lleno');
            $titulo = $estado === 'pasado' ? '' : ($estado === 'libre' ? $libres . ' de ' . $cal['total'] . ' ambulancias disponibles' : 'Sin ambulancias disponibles');
            if ($calElegir && $estado === 'libre'): ?>
                <button type="button" class="pc-cal__dia pc-cal__dia--libre" data-fecha="<?= $f ?>" title="<?= e($titulo) ?>">
                    <b><?= $dia->format('j') ?></b><small><?= $libres ?> libre<?= $libres === 1 ? '' : 's' ?></small></button>
            <?php else: ?>
                <span class="pc-cal__dia pc-cal__dia--<?= $estado ?><?= $f === $hoy ? ' pc-cal__dia--hoy' : '' ?>" title="<?= e($titulo) ?>">
                    <b><?= $dia->format('j') ?></b><?php if ($estado !== 'pasado'): ?><small><?= $estado === 'libre' ? $libres . ' libre' . ($libres === 1 ? '' : 's') : 'Lleno' ?></small><?php endif; ?></span>
            <?php endif; ?>
        <?php endfor; ?>
    </div>
    <div class="pc-cal__ley">
        <span><i class="pc-cal__punto pc-cal__punto--libre"></i> Disponible</span>
        <span><i class="pc-cal__punto pc-cal__punto--lleno"></i> Sin ambulancias</span>
        <span class="text-muted"><?= (int) $cal['total'] ?> ambulancias en servicio</span>
    </div>
</div>
