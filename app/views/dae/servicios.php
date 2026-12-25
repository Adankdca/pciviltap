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
            <!-- Vistas por etapa (cada tarjeta filtra la tabla) -->
            <div class="pc-dat-resumen pc-vistas">
                <?php foreach (Servicio::VISTAS as $k => [$txt]): ?>
                    <a href="<?= url('dae/servicios', ['vista' => $k, 'tipo' => $tipo ?: null, 'q' => $texto ?: null]) ?>"
                       class="pc-dat-cifra pc-vistas__<?= $k ?> <?= $vistaActual === $k ? 'is-activa' : '' ?>"><strong><?= (int) $conteos[$k] ?></strong><span><?= e($txt) ?></span></a>
                <?php endforeach; ?>
            </div>

            <!-- Filtros -->
            <form method="get" class="pc-bit-card pc-bit-filtros">
                <input type="hidden" name="r" value="dae/servicios"><input type="hidden" name="vista" value="<?= e($vistaActual) ?>">
                <label class="pc-bit-filtros__q">Buscar
                    <span class="pc-bit-filtros__buscar"><i class="la la-search"></i><input name="q" value="<?= e($texto) ?>" class="form-control m-input" placeholder="Folio, solicitante, domicilio, paciente…"></span></label>
                <label>Servicio
                    <select name="tipo" class="form-control m-input">
                        <option value="">Todos los servicios</option>
                        <?php foreach ($tipos as $t): ?><option value="<?= (int) $t['id'] ?>" <?= $tipo === (int) $t['id'] ? 'selected' : '' ?>><?= e($t['nombre']) ?></option><?php endforeach; ?>
                    </select></label>
                <div class="pc-bit-filtros__btns">
                    <a href="<?= url('dae/servicios', ['vista' => $vistaActual]) ?>" class="btn btn-secondary m-btn m-btn--pill">Limpiar</a>
                    <button class="btn btn-pc m-btn m-btn--pill"><i class="la la-filter"></i> Filtrar</button>
                </div>
            </form>

            <!-- Tabla -->
            <div class="pc-bit-card pc-bit-card--tabla">
                <div class="pc-bit-tabla__cab">
                    <h4 class="pc-bit-card__tit m-0">Servicios · <?= e(Servicio::VISTAS[$vistaActual][0]) ?> <span class="pc-bit-total"><?= count($lista) ?> <?= count($lista) === 1 ? 'servicio' : 'servicios' ?></span></h4>
                    <span class="ml-auto"></span>
            <?php if (usuario_actual()['rol'] === 'admin' || (usuario_actual()['rol'] === 'director' && usuario_actual()['direccion'] === 'DAE')): ?>
                <a href="<?= url('dae/tipos') ?>" class="btn btn-outline-pc m-btn m-btn--pill btn-sm"><i class="la la-cog"></i> Tipos de servicio</a>
            <?php endif; ?>
            <a href="<?= url('servicios') ?>" target="_blank" rel="noopener" class="btn btn-outline-pc m-btn m-btn--pill btn-sm"><i class="la la-external-link"></i> Página pública</a>
                </div>
                <div class="table-responsive">
                        <table class="table pc-bit-tabla mb-0">
                            <thead><tr><th>Folio</th><th>Servicio</th><th>Solicitante / lugar</th><th><?= $vistaActual === 'agenda' ? 'Agendado' : 'Recibido' ?></th><th>Estatus</th><th class="text-right">Acciones</th></tr></thead>
                            <tbody>
                            <?php if (!$lista): ?><tr><td colspan="6" class="text-center text-muted py-5">No hay servicios en esta vista.</td></tr><?php endif; ?>
                            <?php foreach ($lista as $s):
                                $limite = Servicio::fechaLimite($s['creado_en'], (int) $s['dias_respuesta']);
                                $vence = $s['estatus'] === 'recibido' && $limite <= $hoy; ?>
                                <tr>
                                    <td class="pc-bit-tabla__folio text-nowrap"><?= e($s['folio']) ?></td>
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
                                    <td class="text-right"><a href="<?= url('dae/servicio', ['id' => $s['id']]) ?>" class="btn btn-sm btn-secondary m-btn m-btn--pill pc-bit-abrir">Abrir <i class="la la-angle-right"></i></a></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                </div>
                <div class="pc-bit-tabla__pie">Mostrando <?= count($lista) ?> <?= count($lista) === 1 ? 'servicio' : 'servicios' ?></div>
            </div>
        </div>
        <div class="col-xl-3">
            <div class="pc-bit-card pc-prox-card">
                <h4 class="pc-bit-card__tit"><i class="la la-calendar pc-color"></i> Próximos servicios</h4>
                <?php if (!$proximos): ?><p class="text-muted small mb-0">No hay servicios agendados.</p><?php endif; ?>
                <?php foreach ($proximos as $p): $f = strtotime($p['agenda_fecha']); ?>
                    <a href="<?= url('dae/servicio', ['id' => $p['id']]) ?>" class="pc-prox">
                        <span class="pc-prox__dia"><b><?= date('d', $f) ?></b><?= ['', 'ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'][(int) date('n', $f)] ?></span>
                        <span class="pc-prox__txt"><strong><?= e($p['tipo_nombre']) ?></strong>
                            <small><?= date('H:i', $f) ?> h<?= $p['unidad_economico'] ? ' · Unidad ' . e($p['unidad_economico']) : '' ?><?= $p['estatus'] !== 'agendado' ? ' · ' . e(Servicio::CORTO[$p['estatus']]) : '' ?></small></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
