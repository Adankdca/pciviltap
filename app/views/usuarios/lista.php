<?php
/** USUARIOS: lista con filtros. Variables: $lista, $f, $roles, $direcciones */
$etiquetaRol = ['admin' => 'danger', 'director' => 'brand', 'revisor' => 'info', 'capturista' => 'metal'];
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <form method="get" class="m-portlet pc-ev-filtros">
        <div class="m-portlet__body">
            <input type="hidden" name="r" value="usuarios">
            <div class="row align-items-end">
                <div class="col-md form-group mb-md-0"><label>Buscar</label>
                    <input name="q" value="<?= e($f['q']) ?>" class="form-control m-input" placeholder="Nombre o correo"></div>
                <div class="col-md-2 form-group mb-md-0"><label>Dirección</label>
                    <select name="direccion" class="form-control m-input"><option value="">Todas</option>
                        <?php foreach ($direcciones as $d): ?><option value="<?= (int) $d['id'] ?>" <?= (int) $d['id'] === $f['direccion'] ? 'selected' : '' ?>><?= e($d['siglas']) ?></option><?php endforeach; ?>
                    </select></div>
                <div class="col-md-2 form-group mb-md-0"><label>Rol</label>
                    <select name="rol" class="form-control m-input"><option value="">Todos</option>
                        <?php foreach ($roles as $r): ?><option value="<?= e($r['clave']) ?>" <?= $r['clave'] === $f['rol'] ? 'selected' : '' ?>><?= e($r['nombre']) ?></option><?php endforeach; ?>
                    </select></div>
                <div class="col-md-2 form-group mb-md-0"><label>Estado</label>
                    <select name="estado" class="form-control m-input">
                        <option value="">Todos</option>
                        <option value="activos" <?= $f['estado'] === 'activos' ? 'selected' : '' ?>>Activos</option>
                        <option value="inactivos" <?= $f['estado'] === 'inactivos' ? 'selected' : '' ?>>Inactivos</option>
                    </select></div>
                <div class="col-md-auto">
                    <button class="btn btn-pc m-btn m-btn--pill"><i class="la la-filter"></i> Filtrar</button>
                    <a href="<?= url('usuarios') ?>" class="btn btn-link pc-color">Limpiar</a>
                </div>
            </div>
        </div>
    </form>

    <div class="m-portlet">
        <div class="m-portlet__body pc-portlet-pad">
            <div class="d-flex align-items-center mb-3">
                <h4 class="pc-subtitulo m-0"><?= count($lista) ?> usuario(s)</h4>
                <a href="<?= url('usuarios/nuevo') ?>" class="btn btn-pc m-btn m-btn--pill btn-sm ml-auto"><i class="la la-user-plus"></i> Nuevo usuario</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover pc-tabla mb-0">
                    <thead><tr><th>Nombre</th><th>Dirección</th><th>Rol</th><th>Último acceso</th><th>Estado</th><th></th></tr></thead>
                    <tbody>
                    <?php if (!$lista): ?><tr><td colspan="6" class="text-center text-muted py-5">No hay usuarios con estos filtros.</td></tr><?php endif; ?>
                    <?php foreach ($lista as $u): ?>
                        <tr class="<?= (int) $u['activo'] ? '' : 'pc-usr-inactivo' ?>">
                            <td><strong><?= e($u['nombre']) ?></strong><small class="d-block text-muted"><?= e($u['correo']) ?></small></td>
                            <td><?= $u['direccion'] ? '<span class="pc-ev-sigla">' . e($u['direccion']) . '</span>' : '<span class="text-muted">—</span>' ?>
                                <?php if ((int) $u['ver_todas'] && $u['rol'] !== 'admin'): ?><small class="d-block text-muted"><i class="flaticon-network"></i> Consulta todas</small><?php endif; ?>
                                <?php if ((int) ($u['administra_cursos'] ?? 0) && $u['rol'] !== 'admin'): ?><small class="d-block text-muted"><i class="flaticon-presentation"></i> Administra cursos</small><?php endif; ?>
                                <?php if ((int) ($u['captura_bitacora'] ?? 0) && $u['rol'] === 'capturista'): ?><small class="d-block text-muted"><i class="flaticon-list-3"></i> Captura en la bitácora</small><?php endif; ?>
                                <?php if (($ext = Usuario::listaAtiende($u['atiende_extra'] ?? null)) && $u['rol'] !== 'admin'): ?><small class="d-block text-muted"><i class="flaticon-add-circular-button"></i> También atiende: <?= e(implode(', ', $ext)) ?></small><?php endif; ?></td>
                            <td><span class="m-badge m-badge--<?= $etiquetaRol[$u['rol']] ?? 'metal' ?> m-badge--wide"><?= e($u['rol_nombre']) ?></span></td>
                            <td class="text-nowrap"><?= $u['ultimo_acceso'] ? date('d/m/Y H:i', strtotime($u['ultimo_acceso'])) : '<span class="text-muted">Nunca</span>' ?>
                                <?php if ((int) $u['debe_cambiar']): ?><small class="d-block text-warning">Contraseña temporal</small><?php endif; ?></td>
                            <td><?= (int) $u['activo'] ? '<span class="text-success">Activo</span>' : '<span class="text-muted">Inactivo</span>' ?></td>
                            <td class="text-right"><a href="<?= url('usuarios/editar', ['id' => $u['id']]) ?>" class="btn btn-sm btn-outline-pc m-btn m-btn--pill">Editar</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
