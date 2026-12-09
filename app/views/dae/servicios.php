<?php
/**
 * Bandeja de servicios DAE.
 * Variables: $lista, $conteos, $proximos, $tipos, $vistaActual, $tipo, $texto
 */
$iconos = ['poda' => 'fa-tree', 'traslado' => 'fa-ambulance', 'evento' => 'fa-users'];
$hoy = date('Y-m-d');
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <div class="row">
        <div class="col-xl-9">
            <div class="m-portlet">
                <div class="m-portlet__body pc-portlet-pad">
                    <div class="pc-tabs mb-3">
                        <?php foreach (Servicio::VISTAS as $k => [$txt]): ?>
                            <a href="<?= url('dae/servicios', ['vista' => $k, 'tipo' => $tipo ?: null, 'q' => $texto ?: null]) ?>"
                               class="pc-tabs__item <?= $vistaActual === $k ? 'pc-tabs__item--activa' : '' ?>"><?= e($txt) ?> <span><?= (int) $conteos[$k] ?></span></a>
                        <?php endforeach; ?>
                    </div>
                    <form class="d-flex flex-wrap mb-3" method="get">
                        <input type="hidden" name="r" value="dae/servicios"><input type="hidden" name="vista" value="<?= e($vistaActual) ?>">
                        <select name="tipo" class="form-control m-input mr-2 mb-2" style="max-width:280px" onchange="this.form.submit()">
                            <option value="">Todos los servicios</option>
                            <?php foreach ($tipos as $t): ?><option value="<?= (int) $t['id'] ?>" <?= $tipo === (int) $t['id'] ? 'selected' : '' ?>><?= e($t['nombre']) ?></option><?php endforeach; ?>
                        </select>
                        <input name="q" value="<?= e($texto) ?>" class="form-control m-input mr-2 mb-2" style="max-width:320px" placeholder="Folio, solicitante, domicilio, paciente…">
                        <button class="btn btn-outline-pc m-btn m-btn--pill mb-2"><i class="la la-search"></i> Buscar</button>
                        <?php if (usuario_actual()['rol'] === 'admin' || (usuario_actual()['rol'] === 'director' && usuario_actual()['direccion'] === 'DAE')): ?>
                            <a href="<?= url('dae/tipos') ?>" class="btn btn-link pc-color ml-auto mb-2"><i class="la la-cog"></i> Tipos de servicio</a>
                        <?php endif; ?>
                    </form>
                    <div class="table-responsive">
                        <table class="table table-hover pc-tabla mb-0">
                            <thead><tr><th>Folio</th><th>Servicio</th><th>Solicitante / lugar</th><th><?= $vistaActual === 'agenda' ? 'Agendado' : 'Recibido' ?></th><th>Estatus</th><th></th></tr></thead>
                            <tbody>
                            <?php if (!$lista): ?><tr><td colspan="6" class="text-center text-muted py-5">No hay servicios en esta vista.</td></tr><?php endif; ?>
                            <?php foreach ($lista as $s):
                                $limite = Servicio::fechaLimite($s['creado_en'], (int) $s['dias_respuesta']);
                                $vence = $s['estatus'] === 'recibido' && $limite <= $hoy; ?>
                                <tr>
                                    <td class="pc-tabla__folio"><?= e($s['folio']) ?></td>
                                    <td class="text-nowrap"><i class="fas <?= $iconos[$s['flujo']] ?> pc-color mr-1"></i> <?= e($s['tipo_nombre']) ?></td>
                                    <td><strong><?= e($s['flujo'] === 'traslado' ? $s['paciente_nombre'] : ($s['flujo'] === 'evento' ? $s['evento_nombre'] : $s['sol_nombre'])) ?></strong>
                                        <small class="d-block text-muted"><?= e($s['flujo'] === 'traslado' ? $s['origen'] . ' → ' . $s['destino'] : $s['domicilio']) ?></small></td>
                                    <td class="text-nowrap">
                                        <?php if ($vistaActual === 'agenda' && $s['agenda_fecha']): ?>
                                            <strong><?= date('d/m/Y H:i', strtotime($s['agenda_fecha'])) ?></strong>
                                            <?php if ($s['unidad_economico']): ?><small class="d-block text-muted">Unidad <?= e($s['unidad_economico']) ?></small><?php endif; ?>
                                        <?php else: ?>
                                            <?= date('d/m/Y', strtotime($s['creado_en'])) ?>
                                            <?php if ($s['fecha_servicio']): ?><small class="d-block text-muted">Pide: <?= date('d/m/Y', strtotime($s['fecha_servicio'])) ?></small><?php endif; ?>
                                            <?php if ($vence): ?><span class="m-badge m-badge--danger m-badge--wide">Responder hoy o vencido</span><?php endif; ?>
                                        <?php endif; ?></td>
                                    <td><span class="m-badge m-badge--<?= Servicio::COLORES[$s['estatus']] ?> m-badge--wide"><?= e(Servicio::CORTO[$s['estatus']]) ?></span></td>
                                    <td class="text-right"><a href="<?= url('dae/servicio', ['id' => $s['id']]) ?>" class="btn btn-sm btn-outline-pc m-btn m-btn--pill">Abrir</a></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3">
            <div class="m-portlet"><div class="m-portlet__body pc-portlet-pad">
                <h4 class="pc-subtitulo mt-0"><i class="la la-calendar"></i> Próximos servicios</h4>
                <?php if (!$proximos): ?><p class="text-muted small mb-0">No hay servicios agendados.</p><?php endif; ?>
                <?php foreach ($proximos as $p): $f = strtotime($p['agenda_fecha']); ?>
                    <a href="<?= url('dae/servicio', ['id' => $p['id']]) ?>" class="pc-prox">
                        <span class="pc-prox__dia"><b><?= date('d', $f) ?></b><?= ['', 'ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'][(int) date('n', $f)] ?></span>
                        <span class="pc-prox__txt"><strong><?= e($p['tipo_nombre']) ?></strong>
                            <small><?= date('H:i', $f) ?> h<?= $p['unidad_economico'] ? ' · Unidad ' . e($p['unidad_economico']) : '' ?><?= $p['estatus'] !== 'agendado' ? ' · ' . e(Servicio::CORTO[$p['estatus']]) : '' ?></small></span>
                    </a>
                <?php endforeach; ?>
                <a href="<?= url('servicios') ?>" target="_blank" rel="noopener" class="d-block small pc-color mt-3"><i class="la la-external-link"></i> Ver el calendario público</a>
            </div></div>
        </div>
    </div>
</div>
