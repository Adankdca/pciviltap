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
            <!-- Vistas por etapa (cada tarjeta filtra la tabla) -->
            <div class="pc-dat-resumen pc-vistas">
                <?php foreach (Reduccion::VISTAS as $k => [$txt]): ?>
                    <a href="<?= url('drr/solicitudes', ['vista' => $k, 'tipo' => $tipo ?: null, 'q' => $texto ?: null]) ?>"
                       class="pc-dat-cifra pc-vistas__<?= $k ?> <?= $vistaActual === $k ? 'is-activa' : '' ?>"><strong><?= (int) $conteos[$k] ?></strong><span><?= e($txt) ?></span></a>
                <?php endforeach; ?>
            </div>

            <!-- Filtros -->
            <form method="get" class="pc-bit-card pc-bit-filtros">
                <input type="hidden" name="r" value="drr/solicitudes"><input type="hidden" name="vista" value="<?= e($vistaActual) ?>">
                <label class="pc-bit-filtros__q">Buscar
                    <span class="pc-bit-filtros__buscar"><i class="la la-search"></i><input name="q" value="<?= e($texto) ?>" class="form-control m-input" placeholder="Folio, empresa, contacto, colonia…"></span></label>
                <label>Tipo
                    <select name="tipo" class="form-control m-input">
                        <option value="">Capacitaciones y comités</option>
                        <option value="capacitacion" <?= $tipo === 'capacitacion' ? 'selected' : '' ?>>Solo capacitaciones</option>
                        <option value="comite" <?= $tipo === 'comite' ? 'selected' : '' ?>>Solo comités</option>
                    </select></label>
                <div class="pc-bit-filtros__btns">
                    <a href="<?= url('drr/solicitudes', ['vista' => $vistaActual]) ?>" class="btn btn-secondary m-btn m-btn--pill">Limpiar</a>
                    <button class="btn btn-pc m-btn m-btn--pill"><i class="la la-filter"></i> Filtrar</button>
                </div>
            </form>

            <!-- Tabla -->
            <div class="pc-bit-card pc-bit-card--tabla">
                <div class="pc-bit-tabla__cab">
                    <h4 class="pc-bit-card__tit m-0">Solicitudes · <?= e(Reduccion::VISTAS[$vistaActual][0]) ?> <span class="pc-bit-total"><?= count($lista) ?> <?= count($lista) === 1 ? 'solicitud' : 'solicitudes' ?></span></h4>
                    <span class="ml-auto"></span>
            <?php if ($puedeCatalogo): ?>
                <a href="<?= url('drr/catalogo') ?>" class="btn btn-outline-pc m-btn m-btn--pill btn-sm"><i class="la la-cog"></i> Catálogo y ajustes</a>
            <?php endif; ?>
                </div>
                <div class="table-responsive">
                        <table class="table pc-bit-tabla mb-0">
                            <thead><tr><th>Folio</th><th>Solicitud</th><th>Solicitante</th><th>Recibida</th><th>Estatus</th><th class="text-right">Acciones</th></tr></thead>
                            <tbody>
                            <?php if (!$lista): ?><tr><td colspan="6" class="text-center text-muted py-5">No hay solicitudes en esta vista.</td></tr><?php endif; ?>
                            <?php foreach ($lista as $s):
                                $esCap = $s['tipo'] === 'capacitacion';
                                $vence = $s['estatus'] === 'recibido' && Servicio::fechaLimite($s['creado_en'], (int) $aj['dias_respuesta']) <= $hoy; ?>
                                <tr>
                                    <td class="pc-bit-tabla__folio text-nowrap"><?= e($s['folio']) ?></td>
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
                                    <td class="text-right"><a href="<?= url('drr/solicitud', ['id' => $s['id']]) ?>" class="btn btn-sm btn-secondary m-btn m-btn--pill pc-bit-abrir">Abrir <i class="la la-angle-right"></i></a></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                </div>
                <div class="pc-bit-tabla__pie">Mostrando <?= count($lista) ?> <?= count($lista) === 1 ? 'solicitud' : 'solicitudes' ?></div>
            </div>
        </div>
        <div class="col-xl-3">
            <div class="pc-bit-card pc-prox-card">
                <h4 class="pc-bit-card__tit"><i class="la la-calendar pc-color"></i> Próximas fechas</h4>
                <?php if (!$proximos): ?><p class="text-muted small mb-0">No hay capacitaciones ni visitas agendadas.</p><?php endif; ?>
                <?php foreach ($proximos as $p): $f = strtotime($p['tipo'] === 'capacitacion' ? $p['agenda_inicio'] : $p['visita_fecha']); ?>
                    <a href="<?= url('drr/solicitud', ['id' => $p['id']]) ?>" class="pc-prox">
                        <span class="pc-prox__dia"><b><?= date('d', $f) ?></b><?= $meses[(int) date('n', $f)] ?></span>
                        <span class="pc-prox__txt"><strong><?= $p['tipo'] === 'capacitacion' ? e($p['capacitacion_nombre']) : 'Visita · comité' ?></strong>
                            <small><?= date('H:i', $f) ?> h · <?= e($p['tipo'] === 'capacitacion' ? $p['sol_nombre'] : $p['colonia']) ?></small></span>
                    </a>
                <?php endforeach; ?>
                <a href="<?= url('reduccion') ?>" target="_blank" rel="noopener" class="d-block small pc-color mt-3"><i class="la la-external-link"></i> Ver la página pública</a>
            </div>
        </div>
    </div>
</div>
