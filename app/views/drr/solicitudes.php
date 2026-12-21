<?php
/**
 * Bandeja de la DRR: capacitaciones y comités.
 * Variables: $lista, $conteos, $proximos, $aj, $puedeCatalogo, $vistaActual, $tipo, $texto
 */
$hoy = date('Y-m-d');
$meses = ['', 'ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <div class="row">
        <div class="col-xl-9">
            <div class="m-portlet">
                <div class="m-portlet__body pc-portlet-pad">
                    <div class="pc-tabs mb-3">
                        <?php foreach (Reduccion::VISTAS as $k => [$txt]): ?>
                            <a href="<?= url('drr/solicitudes', ['vista' => $k, 'tipo' => $tipo ?: null, 'q' => $texto ?: null]) ?>"
                               class="pc-tabs__item <?= $vistaActual === $k ? 'pc-tabs__item--activa' : '' ?>"><?= e($txt) ?> <span><?= (int) $conteos[$k] ?></span></a>
                        <?php endforeach; ?>
                    </div>
                    <form class="d-flex flex-wrap mb-3" method="get">
                        <input type="hidden" name="r" value="drr/solicitudes"><input type="hidden" name="vista" value="<?= e($vistaActual) ?>">
                        <select name="tipo" class="form-control m-input mr-2 mb-2" style="max-width:260px" onchange="this.form.submit()">
                            <option value="">Capacitaciones y comités</option>
                            <option value="capacitacion" <?= $tipo === 'capacitacion' ? 'selected' : '' ?>>Solo capacitaciones</option>
                            <option value="comite" <?= $tipo === 'comite' ? 'selected' : '' ?>>Solo comités</option>
                        </select>
                        <input name="q" value="<?= e($texto) ?>" class="form-control m-input mr-2 mb-2" style="max-width:320px" placeholder="Folio, empresa, contacto, colonia…">
                        <button class="btn btn-outline-pc m-btn m-btn--pill mb-2"><i class="la la-search"></i> Buscar</button>
                        <?php if ($puedeCatalogo): ?>
                            <a href="<?= url('drr/catalogo') ?>" class="btn btn-link pc-color ml-auto mb-2"><i class="la la-cog"></i> Catálogo y ajustes</a>
                        <?php endif; ?>
                    </form>
                    <div class="table-responsive">
                        <table class="table table-hover pc-tabla mb-0">
                            <thead><tr><th>Folio</th><th>Solicitud</th><th>Solicitante</th><th>Recibida</th><th>Estatus</th><th></th></tr></thead>
                            <tbody>
                            <?php if (!$lista): ?><tr><td colspan="6" class="text-center text-muted py-5">No hay solicitudes en esta vista.</td></tr><?php endif; ?>
                            <?php foreach ($lista as $s):
                                $esCap = $s['tipo'] === 'capacitacion';
                                $vence = $s['estatus'] === 'recibido' && Servicio::fechaLimite($s['creado_en'], (int) $aj['dias_respuesta']) <= $hoy; ?>
                                <tr>
                                    <td class="pc-tabla__folio"><?= e($s['folio']) ?></td>
                                    <td><i class="<?= Reduccion::TIPOS[$s['tipo']]['icono'] ?> pc-color mr-1"></i>
                                        <?= $esCap ? e($s['capacitacion_nombre']) : 'Comité' ?>
                                        <small class="d-block text-muted"><?= $esCap ? (int) $s['personas'] . ' persona(s)' : e($s['colonia']) ?></small></td>
                                    <td><strong><?= e($s['sol_nombre']) ?></strong>
                                        <small class="d-block text-muted"><?= e($s['contacto_telefono']) ?></small></td>
                                    <td class="text-nowrap"><?= date('d/m/Y', strtotime($s['creado_en'])) ?>
                                        <?php if ($s['estatus'] === 'agendado' && $s['agenda_inicio']): ?><small class="d-block text-muted">Imparte: <?= date('d/m/Y', strtotime($s['agenda_inicio'])) ?></small><?php endif; ?>
                                        <?php if ($s['estatus'] === 'visita_programada' && $s['visita_fecha']): ?><small class="d-block text-muted">Visita: <?= date('d/m/Y', strtotime($s['visita_fecha'])) ?></small><?php endif; ?>
                                        <?php if ($vence): ?><span class="m-badge m-badge--danger m-badge--wide">Responder hoy o vencido</span><?php endif; ?></td>
                                    <td><span class="m-badge m-badge--<?= Reduccion::COLOR[$s['estatus']] ?? 'metal' ?> m-badge--wide"><?= e(Reduccion::CORTO[$s['estatus']] ?? $s['estatus']) ?></span></td>
                                    <td class="text-right"><a href="<?= url('drr/solicitud', ['id' => $s['id']]) ?>" class="btn btn-sm btn-outline-pc m-btn m-btn--pill">Abrir</a></td>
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
                <h4 class="pc-subtitulo mt-0"><i class="la la-calendar"></i> Próximas fechas</h4>
                <?php if (!$proximos): ?><p class="text-muted small mb-0">No hay capacitaciones ni visitas agendadas.</p><?php endif; ?>
                <?php foreach ($proximos as $p): $f = strtotime($p['tipo'] === 'capacitacion' ? $p['agenda_inicio'] : $p['visita_fecha']); ?>
                    <a href="<?= url('drr/solicitud', ['id' => $p['id']]) ?>" class="pc-prox">
                        <span class="pc-prox__dia"><b><?= date('d', $f) ?></b><?= $meses[(int) date('n', $f)] ?></span>
                        <span class="pc-prox__txt"><strong><?= $p['tipo'] === 'capacitacion' ? e($p['capacitacion_nombre']) : 'Visita · comité' ?></strong>
                            <small><?= date('H:i', $f) ?> h · <?= e($p['tipo'] === 'capacitacion' ? $p['sol_nombre'] : $p['colonia']) ?></small></span>
                    </a>
                <?php endforeach; ?>
                <a href="<?= url('reduccion') ?>" target="_blank" rel="noopener" class="d-block small pc-color mt-3"><i class="la la-external-link"></i> Ver la página pública</a>
            </div></div>
        </div>
    </div>
</div>
