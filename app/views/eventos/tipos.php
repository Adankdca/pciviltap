<?php
/**
 * TIPOS DE EVENTO de una dirección (los administra su director).
 * Variables: $tipos (activos e inactivos, con cuántos eventos tiene cada uno), $dir, $qdir, $errores
 * No se borran: un tipo que ya no se usa se desactiva y deja de aparecer al capturar,
 * pero sus eventos y estadísticas se conservan.
 */
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <?php require __DIR__ . '/_menu.php'; ?>

    <?php if ($errores): ?>
        <div class="alert alert-danger"><?php foreach ($errores as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div>
    <?php endif; ?>

    <div class="row">
        <div class="col-lg-4 mb-4">
            <div class="m-portlet mb-0">
                <div class="m-portlet__body pc-portlet-pad">
                    <h4 class="pc-subtitulo mt-0">Agregar tipo de comunicado</h4>
                    <p class="text-muted small">Clasifican los comunicados de tu dirección (por ejemplo: capacitación, simulacro, recorrido).
                        Aparecen al registrar un comunicado y en las gráficas del tablero.</p>
                    <form method="post" action="<?= url('eventos/tipo-guardar') ?>">
                        <?= csrf_campo() ?>
                        <input type="hidden" name="dir" value="<?= (int) $dir ?>">
                        <input type="hidden" name="activo" value="1">
                        <div class="form-group"><label>Nombre *</label>
                            <input name="nombre" class="form-control m-input" maxlength="150" required placeholder="Ej. Capacitación"></div>
                        <button class="btn btn-pc m-btn m-btn--pill btn-block"><i class="la la-plus"></i> Agregar</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="m-portlet">
                <div class="m-portlet__body pc-portlet-pad">
                    <h4 class="pc-subtitulo mt-0"><?= count($tipos) ?> tipo(s) de comunicado</h4>
                    <?php if (!$tipos): ?>
                        <p class="text-muted py-4 text-center mb-0">Todavía no hay tipos. Agrega el primero para poder registrar comunicados.</p>
                    <?php endif; ?>
                    <?php foreach ($tipos as $t): ?>
                        <form method="post" action="<?= url('eventos/tipo-guardar') ?>" class="pc-tipo <?= (int) $t['activo'] ? '' : 'pc-tipo--inactivo' ?>">
                            <?= csrf_campo() ?>
                            <input type="hidden" name="dir" value="<?= (int) $dir ?>">
                            <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                            <span class="pc-tipo__clave" title="Clave"><?= e($t['clave']) ?></span>
                            <input name="nombre" value="<?= e($t['nombre']) ?>" class="form-control m-input pc-tipo__nombre" maxlength="150" required aria-label="Nombre">
                            <input name="orden" type="number" value="<?= (int) $t['orden'] ?>" class="form-control m-input pc-tipo__orden" title="Orden en las listas" aria-label="Orden">
                            <label class="m-checkbox m-checkbox--solid pc-tipo__activo mb-0">
                                <input type="checkbox" name="activo" value="1" <?= (int) $t['activo'] ? 'checked' : '' ?>> Activo<span></span></label>
                            <span class="pc-tipo__eventos"><?= (int) $t['eventos'] ?> comunicado(s)</span>
                            <button class="btn btn-sm btn-outline-pc m-btn m-btn--pill"><i class="la la-check"></i> Guardar</button>
                        </form>
                    <?php endforeach; ?>
                    <p class="text-muted small mt-3 mb-0">Los tipos no se borran: si uno ya no se usa, desmarca <strong>Activo</strong>.
                        Deja de aparecer al registrar comunicados, pero los anteriores se conservan.</p>
                </div>
            </div>
        </div>
    </div>
</div>
