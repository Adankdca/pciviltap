<?php
/**
 * Bandeja / listado de trámites (panel).
 * Variables: $lista, $conteo, $texto, $filtro, $ruta, $subtitulo
 */
$tarjetas = [
    'enviado'      => ['Expedientes nuevos', 'flaticon-file-2'],
    'en_revision'  => ['En revisión',        'flaticon-search-1'],
    'validado'     => ['Por autorizar',      'flaticon-signs-1'],
    'pago_enviado' => ['Pagos por validar',  'flaticon-coins'],
];
/** Semáforo por días sin movimiento */
$semaforo = function (int $dias): string {
    return $dias <= 3 ? 'success' : ($dias <= 7 ? 'warning' : 'danger');
};
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">

    <!-- Tarjetas de conteo -->
    <div class="row">
        <?php foreach ($tarjetas as $est => [$texto_t, $icono]): ?>
            <div class="col-sm-6 col-xl-3 mb-4">
                <a href="<?= url('panel/todos', ['estatus' => $est]) ?>" class="pc-kpi">
                    <span class="pc-kpi__icono"><i class="<?= e($icono) ?>"></i></span>
                    <span><strong><?= (int) $conteo[$est] ?></strong><small><?= e($texto_t) ?></small></span>
                </a>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if (!empty($agenda)): ?>
        <!-- Agenda: visitas de inspección por realizar -->
        <div class="m-portlet pc-agenda">
            <div class="m-portlet__body pc-portlet-pad">
                <h4 class="pc-subtitulo mt-0"><i class="la la-calendar"></i> Próximas visitas de inspección</h4>
                <div class="table-responsive">
                    <table class="table pc-tabla mb-0">
                        <thead><tr><th>Fecha</th><th>Folio</th><th>Establecimiento / domicilio</th><th>Inspector</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($agenda as $v): $f = strtotime($v['fecha_programada']);
                            $hoy = date('Y-m-d', $f) === date('Y-m-d'); $vencida = $f < strtotime('today'); ?>
                            <tr>
                                <td class="text-nowrap"><strong><?= date('d/m/Y', $f) ?></strong> <?= date('H:i', $f) ?>
                                    <?php if ($hoy): ?><span class="m-badge m-badge--brand ml-1">Hoy</span><?php endif; ?>
                                    <?php if ($vencida): ?><span class="m-badge m-badge--danger ml-1">Sin registrar</span><?php endif; ?></td>
                                <td class="pc-tabla__folio"><?= e($v['folio']) ?></td>
                                <td><?= e($v['nombre_evento_establecimiento']) ?>
                                    <small class="d-block text-muted"><?= e($v['domicilio']) ?><?= $v['colonia'] ? ', ' . e($v['colonia']) : '' ?></small></td>
                                <td><?= e($v['inspector'] ?? '—') ?></td>
                                <td class="text-right"><a href="<?= url('panel/ver', ['id' => $v['id']]) ?>" class="btn btn-sm btn-outline-pc m-btn m-btn--pill">Abrir</a></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="m-portlet">
        <div class="m-portlet__head">
            <div class="m-portlet__head-caption">
                <div class="m-portlet__head-title">
                    <h3 class="m-portlet__head-text"><?= e($subtitulo) ?></h3>
                </div>
            </div>
        </div>
        <div class="m-portlet__body">
            <form method="get" class="pc-filtros">
                <input type="hidden" name="r" value="<?= e($ruta) ?>">
                <input name="q" class="form-control m-input" placeholder="Buscar por número de folio, p. ej. 00012 o DIAR-CAR" value="<?= e($texto) ?>">
                <?php if ($ruta === 'panel/todos'): ?>
                    <select name="estatus" class="form-control m-input">
                        <option value="">Todos los estatus</option>
                        <?php foreach (Tramite::ESTATUS_CORTO as $clave => $nombre): ?>
                            <option value="<?= e($clave) ?>" <?= $filtro === $clave ? 'selected' : '' ?>>
                                <?= e($nombre) ?> (<?= (int) $conteo[$clave] ?>)</option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
                <button class="btn btn-pc m-btn m-btn--pill"><i class="la la-search"></i> Buscar</button>
            </form>

            <div class="table-responsive">
                <table class="table table-hover pc-tabla">
                    <thead>
                        <tr>
                            <th>Folio</th><th>Trámite</th><th>Solicitante / evento</th>
                            <th>Estatus</th><th>Revisor</th><th class="text-center">Días</th><th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$lista): ?>
                            <tr><td colspan="7" class="text-center text-muted py-5">No hay trámites que mostrar.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($lista as $t): ?>
                            <tr>
                                <td class="pc-tabla__folio"><?= e($t['folio']) ?></td>
                                <td><?= e($t['tipo_nombre']) ?>
                                    <?php if ((int) $t['requiere_pago'] === 0): ?><small class="d-block text-muted">Sin pago</small><?php endif; ?></td>
                                <td><?= e($t['sol_nombre']) ?>
                                    <small class="d-block text-muted"><?= e($t['nombre_evento_establecimiento']) ?>
                                        <?= $t['fecha_evento'] ? ' · ' . date('d/m/Y', strtotime($t['fecha_evento'])) : '' ?></small></td>
                                <td><span class="m-badge m-badge--<?= e(Tramite::COLORES[$t['estatus']] ?? 'metal') ?> m-badge--wide">
                                    <?= e(Tramite::ESTATUS_CORTO[$t['estatus']] ?? $t['estatus']) ?></span></td>
                                <td><?= e($t['revisor'] ?? '—') ?></td>
                                <td class="text-center">
                                    <?php if ($t['dias'] === null): ?>
                                        <span class="pc-dias-cerrado" title="Trámite cerrado: ya no cuenta días">—</span>
                                    <?php else: ?>
                                        <span class="m-badge m-badge--<?= $semaforo((int) $t['dias']) ?> pc-dias" title="Días sin movimiento"><?= (int) $t['dias'] ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-right"><a href="<?= url('panel/ver', ['id' => $t['id']]) ?>" class="btn btn-sm btn-outline-pc m-btn m-btn--pill">Abrir</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="text-muted mb-0 pc-leyenda">
                Días sin movimiento:
                <span class="m-badge m-badge--success pc-dias">0–3</span>
                <span class="m-badge m-badge--warning pc-dias">4–7</span>
                <span class="m-badge m-badge--danger pc-dias">8+</span>
                <span class="pc-dias-cerrado ml-3">—</span> trámite cerrado
            </p>
        </div>
    </div>
</div>
