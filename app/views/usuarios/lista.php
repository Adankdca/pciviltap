<?php
/** USUARIOS: lista con filtros. Variables: $lista, $f, $roles, $direcciones */
$etiquetaRol = ['admin' => 'danger', 'director' => 'brand', 'revisor' => 'info', 'capturista' => 'metal'];
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <!-- Filtros -->
    <form method="get" class="pc-bit-card pc-bit-filtros">
        <input type="hidden" name="r" value="usuarios">
        <label class="pc-bit-filtros__q">Buscar
            <span class="pc-bit-filtros__buscar"><i class="la la-search"></i><input name="q" value="<?= e($f['q']) ?>" class="form-control m-input" placeholder="Nombre o correo"></span></label>
        <label>Dirección
            <select name="direccion" class="form-control m-input"><option value="">Todas</option>
                <?php foreach ($direcciones as $d): ?><option value="<?= (int) $d['id'] ?>" <?= (int) $d['id'] === $f['direccion'] ? 'selected' : '' ?>><?= e($d['siglas']) ?></option><?php endforeach; ?>
            </select></label>
        <label>Rol
            <select name="rol" class="form-control m-input"><option value="">Todos</option>
                <?php foreach ($roles as $r): ?><option value="<?= e($r['clave']) ?>" <?= $r['clave'] === $f['rol'] ? 'selected' : '' ?>><?= e($r['nombre']) ?></option><?php endforeach; ?>
            </select></label>
        <label>Estado
            <select name="estado" class="form-control m-input">
                <option value="">Todos</option>
                <option value="activos" <?= $f['estado'] === 'activos' ? 'selected' : '' ?>>Activos</option>
                <option value="inactivos" <?= $f['estado'] === 'inactivos' ? 'selected' : '' ?>>Inactivos</option>
            </select></label>
        <div class="pc-bit-filtros__btns">
            <a href="<?= url('usuarios') ?>" class="btn btn-secondary m-btn m-btn--pill">Limpiar</a>
            <button class="btn btn-pc m-btn m-btn--pill"><i class="la la-filter"></i> Filtrar</button>
        </div>
    </form>

    <!-- Tabla -->
    <div class="pc-bit-card pc-bit-card--tabla">
        <div class="pc-bit-tabla__cab">
            <h4 class="pc-bit-card__tit m-0">Usuarios del sistema <span class="pc-bit-total"><?= count($lista) ?> usuario<?= count($lista) === 1 ? '' : 's' ?></span></h4>
            <span class="ml-auto"></span>
            <a href="<?= url('usuarios/nuevo') ?>" class="btn btn-pc m-btn m-btn--pill btn-sm"><i class="la la-user-plus"></i> Nuevo usuario</a>
        </div>
        <div class="table-responsive">
                <table class="table pc-bit-tabla mb-0">
                    <thead><tr><th>Nombre</th><th>Dirección</th><th>Rol</th><th>Último acceso</th><th>Estado</th><th class="text-right">Acciones</th></tr></thead>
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
                            <td><?= (int) $u['activo'] ? '<span class="pc-dat-est pc-dat-est--success">Activo</span>' : '<span class="pc-dat-est pc-dat-est--metal">Inactivo</span>' ?></td>
                            <td class="text-right"><a href="<?= url('usuarios/editar', ['id' => $u['id']]) ?>" class="btn btn-sm btn-secondary m-btn m-btn--pill pc-bit-abrir"><i class="la la-pencil"></i> Editar</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
        </div>
        <div class="pc-bit-tabla__pie">Mostrando <?= count($lista) ?> usuario<?= count($lista) === 1 ? '' : 's' ?>. Solo el administrador crea usuarios y restablece contraseñas.</div>
    </div>
</div>
