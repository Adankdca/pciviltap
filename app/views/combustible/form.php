<?php
/**
 * Captura de un formato de combustible (hasta 8 vehículos).
 * Variables: $fmt (null = nuevo), $cab, $renglones, $errores, $unidades (para autollenar)
 * Lo normal: capturar al pedir el combustible (unidad, nombre, litros solicitados), imprimir, y al regresar
 * de la gasolinera completar litros autorizados, importe, ticket, km final y recorrido.
 */
$rv = fn($r, $k) => e((string) ($r[$k] ?? ''));
$filas = $renglones ?: [[]];
$datosUnidades = array_map(fn($u) => [
    'id' => (int) $u['id'], 'econ' => $u['numero_economico'], 'desc' => $u['descripcion'], 'marca' => (string) $u['marca'],
    'modelo' => $u['anio'] ? (string) $u['anio'] : '', 'placas' => $u['placas'] ?: 'S/P', 'serie' => (string) $u['numero_serie'],
    'cap' => $u['capacidad_tanque'] ? (int) $u['capacidad_tanque'] : '', 'comb' => (string) $u['combustible'],
    'km' => $u['ultimo_km'] !== null ? (int) $u['ultimo_km'] : '', 'nombre' => (string) $u['ultimo_nombre'],
], $unidades);
$renglon = function (array $r, int $i) use ($unidades, $rv) { ?>
    <div class="pc-comb-renglon">
        <div class="pc-comb-renglon__cab">
            <span class="pc-comb-num"><?= $i + 1 ?></span>
            <select name="unidad_id[]" class="form-control m-input pc-comb-unidad">
                <option value="">— Elige la unidad —</option>
                <?php foreach ($unidades as $u): ?>
                    <option value="<?= (int) $u['id'] ?>" <?= (int) ($r['unidad_id'] ?? 0) === (int) $u['id'] ? 'selected' : '' ?>>
                        <?= e($u['numero_economico'] . ' · ' . $u['descripcion'] . ($u['placas'] ? ' · ' . $u['placas'] : '')) ?></option>
                <?php endforeach; ?>
            </select>
            <span class="pc-comb-info small text-muted"></span>
            <button type="button" class="btn btn-sm btn-link text-danger pc-comb-quitar ml-auto" title="Quitar vehículo"><i class="la la-close"></i></button>
        </div>
        <div class="row">
            <div class="col-md-4 form-group"><label>Nombre (quien conduce)</label>
                <input name="nombre[]" value="<?= $rv($r, 'nombre') ?>" class="form-control m-input text-uppercase pc-comb-nombre" maxlength="150"></div>
            <div class="col-md-2 col-6 form-group"><label>Capacidad tanque (L)</label>
                <input name="capacidad[]" value="<?= $rv($r, 'capacidad') ?>" class="form-control m-input pc-comb-cap" inputmode="numeric"></div>
            <div class="col-md-3 col-6 form-group"><label>No. de serie</label>
                <input name="serie[]" value="<?= $rv($r, 'serie') ?>" class="form-control m-input text-uppercase pc-comb-serie" maxlength="40"></div>
            <div class="col-md-3 col-6 form-group"><label>Lts. solicitados *</label>
                <input name="lts_sol[]" value="<?= $rv($r, 'lts_sol') ?>" class="form-control m-input pc-comb-sol" inputmode="decimal"></div>
        </div>
        <div class="row pc-comb-carga">
            <div class="col-md-2 col-6 form-group"><label>Lts. autorizados</label>
                <input name="lts_aut[]" value="<?= $rv($r, 'lts_aut') ?>" class="form-control m-input pc-comb-aut" inputmode="decimal"></div>
            <div class="col-md-2 col-6 form-group"><label>Importe $</label>
                <input name="importe[]" value="<?= $rv($r, 'importe') ?>" class="form-control m-input pc-comb-imp" inputmode="decimal"></div>
            <div class="col-md-2 col-6 form-group"><label>Ticket</label>
                <input name="ticket[]" value="<?= $rv($r, 'ticket') ?>" class="form-control m-input" maxlength="40"></div>
            <div class="col-md-2 col-6 form-group"><label>Km inicial <small class="text-muted">(última carga)</small></label>
                <input name="km_ini[]" value="<?= $rv($r, 'km_ini') ?>" class="form-control m-input pc-comb-kmi" inputmode="numeric"></div>
            <div class="col-md-2 col-6 form-group"><label>Km final <small class="text-muted">(en gasolinera)</small></label>
                <input name="km_fin[]" value="<?= $rv($r, 'km_fin') ?>" class="form-control m-input" inputmode="numeric"></div>
            <div class="col-md-12 form-group mb-0"><label>Recorrido</label>
                <input name="recorrido[]" value="<?= $rv($r, 'recorrido') ?>" class="form-control m-input" maxlength="500" placeholder="Ej. PC - ZONA EL NARANJO PARA VERIFICACIÓN DE MAQUINARIA"></div>
        </div>
    </div>
<?php };
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <a href="<?= url('combustible') ?>" class="pc-volver"><i class="la la-arrow-left"></i> Formatos de combustible</a>
    <?php if ($errores): ?><div class="alert alert-danger"><?php foreach ($errores as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>
    <form method="post" action="<?= url('combustible/guardar') ?>" class="m-portlet" id="pc_form_comb" data-max="<?= Combustible::MAX_RENGLONES ?>">
        <div class="m-portlet__body pc-portlet-pad">
            <?= csrf_campo() ?><?php if ($fmt): ?><input type="hidden" name="id" value="<?= (int) $fmt['id'] ?>"><?php endif; ?>
            <h4 class="pc-subtitulo mt-0">Datos del formato</h4>
            <div class="row">
                <div class="col-md-2 form-group"><label>Fecha *</label>
                    <input type="date" name="fecha" value="<?= e($cab['fecha']) ?>" class="form-control m-input" required></div>
                <div class="col-md-3 form-group"><label>Combustible *</label>
                    <div class="m-radio-inline pt-2">
                        <?php foreach (Combustible::TIPOS as $k => $txt): ?>
                            <label class="m-radio m-radio--solid"><input type="radio" name="combustible" value="<?= $k ?>" <?= $cab['combustible'] === $k ? 'checked' : '' ?>> <?= $txt ?><span></span></label>
                        <?php endforeach; ?>
                    </div></div>
                <div class="col-md-7 form-group"><label>Área *</label>
                    <input name="area" value="<?= e($cab['area']) ?>" class="form-control m-input text-uppercase" maxlength="150" required></div>
            </div>

            <div class="d-flex flex-wrap align-items-center">
                <h4 class="pc-subtitulo mb-0">Vehículos <small class="text-muted">(hasta <?= Combustible::MAX_RENGLONES ?> por hoja)</small></h4>
                <div class="pc-comb-totales ml-auto small">
                    Solicitados <b id="pc_comb_tsol">0</b> L · Autorizados <b id="pc_comb_taut">0</b> L · Importe <b id="pc_comb_timp">$0.00</b></div>
            </div>
            <p class="text-muted small mt-1">Al elegir la unidad se llenan sus datos, el último nombre que la usó y el km inicial (el km final de su última carga).
                Lo de la gasolinera (autorizados, importe, ticket, km final, recorrido) se puede capturar después, editando el formato.</p>
            <div id="pc_comb_renglones">
                <?php foreach ($filas as $i => $r) $renglon($r, $i); ?>
            </div>
            <template id="pc_comb_plantilla"><?php $renglon([], 0); ?></template>
            <button type="button" class="btn btn-sm btn-outline-pc m-btn m-btn--pill" id="pc_comb_agregar"><i class="la la-plus"></i> Agregar vehículo</button>

            <div class="form-group mt-4 mb-0"><label>Observaciones <small class="text-muted">(opcional, se imprimen bajo la nota)</small></label>
                <input name="observaciones" value="<?= e((string) ($cab['observaciones'] ?? '')) ?>" class="form-control m-input" maxlength="500"></div>
        </div>
        <div class="m-portlet__foot pc-portlet-pad py-3 d-flex flex-wrap justify-content-end">
            <button class="btn btn-outline-pc m-btn m-btn--pill mr-2 mb-1"><i class="la la-check"></i> Guardar</button>
            <button class="btn btn-pc m-btn m-btn--pill mb-1" name="imprimir" value="1"><i class="la la-print"></i> Guardar e imprimir</button>
        </div>
    </form>
</div>
<script>window.PC_COMB_UNIDADES = <?= json_encode($datosUnidades, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
