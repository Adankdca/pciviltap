<?php require __DIR__ . '/_menu.php'; ?>
<?php
/**
 * Barra de filtros del módulo de eventos (tablero y lista).
 * Variables: $f (filtros vigentes), $tipos, $localidades, $direcciones (DG y admin), $dir, $ruta, $qdir
 */
?>
<form method="get" class="m-portlet pc-ev-filtros">
    <div class="m-portlet__body">
        <input type="hidden" name="r" value="<?= e($ruta) ?>">
        <div class="row align-items-end">
            <?php if ($direcciones): /* la Dirección General y el administrador eligen la dirección */ ?>
                <div class="col-md-2 form-group mb-md-0"><label>Dirección</label>
                    <select name="dir" class="form-control m-input" onchange="this.form.tipo.value=''; this.form.submit()">
                        <option value="0" <?= $dir === 0 ? 'selected' : '' ?>>Todas</option>
                        <?php foreach ($direcciones as $d): ?>
                            <option value="<?= (int) $d['id'] ?>" <?= (int) $d['id'] === $dir ? 'selected' : '' ?>><?= e($d['siglas']) ?></option>
                        <?php endforeach; ?>
                    </select></div>
            <?php endif; ?>
            <div class="col-md-2 form-group mb-md-0"><label>Desde</label>
                <input type="date" name="desde" value="<?= e($f['desde']) ?>" class="form-control m-input"></div>
            <div class="col-md-2 form-group mb-md-0"><label>Hasta</label>
                <input type="date" name="hasta" value="<?= e($f['hasta']) ?>" class="form-control m-input"></div>
            <div class="col-md form-group mb-md-0"><label>Tipo de comunicado</label>
                <select name="tipo" class="form-control m-input">
                    <option value="">Todos</option>
                    <?php foreach ($tipos as $t): ?>
                        <option value="<?= (int) $t['id'] ?>" <?= (int) $t['id'] === $f['tipo'] ? 'selected' : '' ?>><?= e($t['nombre']) ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div class="col-md form-group mb-md-0"><label>Colonia / comunidad</label>
                <select name="localidad" class="form-control m-input">
                    <option value="">Todas</option>
                    <?php foreach ($localidades as $l): ?>
                        <option value="<?= (int) $l['id'] ?>" <?= (int) $l['id'] === $f['localidad'] ? 'selected' : '' ?>><?= e($l['nombre']) ?> (<?= e($l['tipo']) ?>)</option>
                    <?php endforeach; ?>
                </select></div>
            <?php if ($ruta === 'eventos/lista'): ?>
                <div class="col-md form-group mb-md-0"><label>Buscar</label>
                    <input name="q" value="<?= e($f['q']) ?>" class="form-control m-input" placeholder="Título o lugar"></div>
            <?php endif; ?>
            <div class="col-md-auto">
                <button class="btn btn-pc m-btn m-btn--pill"><i class="la la-filter"></i> Filtrar</button>
                <a href="<?= url($ruta, $qdir) ?>" class="btn btn-link pc-color">Limpiar</a>
            </div>
        </div>
    </div>
</form>
