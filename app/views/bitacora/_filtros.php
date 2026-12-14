<?php
/** Filtros de la bitácora (lista y tablero). Variables: $f, $tipos, $rutaFiltro */
?>
<form method="get" class="pc-bit-card pc-bit-filtros">
    <input type="hidden" name="r" value="<?= e($rutaFiltro) ?>">
    <label class="pc-bit-filtros__q">Buscar
        <span class="pc-bit-filtros__buscar"><i class="la la-search"></i><input name="q" value="<?= e($f['q']) ?>" class="form-control m-input" placeholder="Folio, evento, domicilio o quién reportó"></span></label>
    <label>Desde<input type="date" name="desde" value="<?= e($f['desde']) ?>" class="form-control m-input"></label>
    <label>Hasta<input type="date" name="hasta" value="<?= e($f['hasta']) ?>" class="form-control m-input"></label>
    <label>Tipo de fenómeno
        <select name="tipo" class="form-control m-input">
            <option value="">Todos los tipos</option>
            <?php foreach ($tipos as $t): ?><option value="<?= (int) $t['id'] ?>" <?= $f['tipo'] === (int) $t['id'] ? 'selected' : '' ?>><?= e($t['nombre']) ?></option><?php endforeach; ?>
        </select></label>
    <label>Nivel de impacto
        <select name="impacto" class="form-control m-input">
            <option value="">Todos los niveles</option>
            <?php foreach (Emergencia::IMPACTO as $k => $txt): ?><option value="<?= $k ?>" <?= $f['impacto'] === $k ? 'selected' : '' ?>><?= e($txt) ?></option><?php endforeach; ?>
        </select></label>
    <div class="pc-bit-filtros__btns">
        <a href="<?= url($rutaFiltro) ?>" class="btn btn-secondary m-btn m-btn--pill">Limpiar</a>
        <button class="btn btn-pc m-btn m-btn--pill"><i class="la la-filter"></i> Filtrar</button>
    </div>
</form>
