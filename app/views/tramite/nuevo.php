<?php
/**
 * PASO 1 — Registro del trámite (formulario en 3 secciones).
 * Variables: $datos, $errores, $grupos (tipos por categoría), $requisitos (por tipo)
 * Sin JavaScript se ven las 3 secciones juntas; con JavaScript se recorren con Siguiente/Anterior.
 */
$pasos = Tramite::pasos(['estatus' => 'nuevo', 'requiere_pago' => 1]);   // paso 1 = actual
require __DIR__ . '/../portal/_encabezado.php';
?>

<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">

    <div class="m-portlet">
        <div class="m-portlet__body pc-portlet-pad">
            <?php require __DIR__ . '/_pasos.php'; ?>
        </div>
    </div>

    <?php if ($errores): ?>
        <div class="alert alert-danger">
            <strong>Revisa lo siguiente:</strong>
            <ul class="mb-0 mt-2">
                <?php foreach ($errores as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= url('tramite/nuevo') ?>" id="pc_form_registro" class="m-portlet" novalidate>
        <?= csrf_campo() ?>

        <!-- Navegación de las 3 secciones -->
        <div class="pc-subpasos" id="pc_subpasos">
            <button type="button" class="pc-subpaso pc-subpaso--activo" data-ir="1"><span>1</span> Tipo de trámite</button>
            <button type="button" class="pc-subpaso" data-ir="2"><span>2</span> Datos del solicitante</button>
            <button type="button" class="pc-subpaso" data-ir="3"><span>3</span> Evento o establecimiento</button>
        </div>

        <div class="m-portlet__body pc-portlet-pad">

            <!-- ============ SECCIÓN 1: tipo de trámite ============ -->
            <section class="pc-seccion-form" data-seccion="1">
                <h4 class="pc-subtitulo mt-0">¿Qué trámite deseas realizar?</h4>
                <div class="form-group">
                    <label for="tramite_tipo_id">Tipo de trámite *</label>
                    <select name="tramite_tipo_id" id="tramite_tipo_id" class="form-control m-input" required>
                        <option value="">— Selecciona —</option>
                        <?php foreach ($grupos as $categoria => $tipos): ?>
                            <optgroup label="<?= e($categoria) ?>">
                                <?php foreach ($tipos as $t):
                                    $modo  = TramiteTipo::modoRegistro($t);
                                    $rango = TramiteTipo::RANGO_EMPLEADOS[$t['clave']] ?? [1, null]; ?>
                                    <option value="<?= (int) $t['id'] ?>"
                                            data-categoria="<?= (int) $t['categoria_id'] ?>"
                                            data-modo="<?= e($modo) ?>"
                                            data-etiquetas="<?= e(json_encode(TramiteTipo::etiquetas($modo), JSON_UNESCAPED_UNICODE)) ?>"
                                            data-emp-min="<?= (int) $rango[0] ?>" data-emp-max="<?= e((string) ($rango[1] ?? '')) ?>"
                                            data-emp-texto="<?= e(TramiteTipo::textoRangoEmpleados($t['clave'])) ?>"
                                            data-anticipacion="<?= e((string) ($t['dias_anticipacion'] ?? '')) ?>"
                                            data-pago="<?= (int) $t['requiere_pago'] ?>"
                                            <?= (string) $datos['tramite_tipo_id'] === (string) $t['id'] ? 'selected' : '' ?>>
                                        <?= e($t['nombre']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Requisitos del tipo elegido (los llena JavaScript) -->
                <div id="pc_requisitos_box" class="pc-requisitos-box" style="display:none">
                    <p class="mb-2"><strong>Requisitos de este trámite.</strong>
                        En el siguiente paso subirás <strong>un solo archivo</strong> (PDF, ZIP, RAR, Word, Excel o imagen) que los contenga todos.</p>
                    <ol id="pc_requisitos_lista" class="pc-requisitos-lista"></ol>
                    <p id="pc_requisitos_vacio" class="text-muted mb-0" style="display:none">
                        La lista de requisitos de este trámite se publicará próximamente. Puedes registrarlo y consultar los requisitos en la Secretaría.</p>
                    <p id="pc_aviso_pago" class="pc-nota mt-3 mb-0"></p>
                </div>
            </section>

            <!-- ============ SECCIÓN 2: solicitante ============ -->
            <section class="pc-seccion-form" data-seccion="2">
                <h4 class="pc-subtitulo mt-0">Datos del solicitante</h4>
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label>Tipo de persona *</label>
                        <select name="sol_tipo_persona" id="sol_tipo_persona" class="form-control m-input">
                            <option value="fisica" <?= $datos['sol_tipo_persona'] === 'fisica' ? 'selected' : '' ?>>Persona física</option>
                            <option value="moral"  <?= $datos['sol_tipo_persona'] === 'moral'  ? 'selected' : '' ?>>Persona moral</option>
                        </select>
                    </div>
                    <div class="col-md-8 form-group">
                        <label for="sol_nombre" id="lbl_nombre">Nombre completo *</label>
                        <input name="sol_nombre" id="sol_nombre" class="form-control m-input" maxlength="200" required value="<?= e($datos['sol_nombre']) ?>">
                    </div>
                    <div class="col-md-8 form-group" id="grupo_razon">
                        <label for="sol_razon_social">Razón social *</label>
                        <input name="sol_razon_social" id="sol_razon_social" class="form-control m-input" maxlength="200" value="<?= e($datos['sol_razon_social']) ?>">
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="sol_rfc">RFC (opcional)</label>
                        <input name="sol_rfc" id="sol_rfc" class="form-control m-input text-uppercase" maxlength="13" value="<?= e($datos['sol_rfc']) ?>">
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="sol_telefono">Teléfono (10 dígitos) *</label>
                        <input name="sol_telefono" id="sol_telefono" class="form-control m-input" inputmode="numeric" maxlength="10" pattern="\d{10}" required value="<?= e($datos['sol_telefono']) ?>">
                    </div>
                    <div class="col-md-8 form-group">
                        <label for="sol_correo">Correo electrónico *</label>
                        <input type="email" name="sol_correo" id="sol_correo" class="form-control m-input" maxlength="150" required value="<?= e($datos['sol_correo']) ?>">
                    </div>
                </div>
            </section>

            <!-- ============ SECCIÓN 3: evento / establecimiento ============ -->
            <section class="pc-seccion-form" data-seccion="3">
                <h4 class="pc-subtitulo mt-0">Datos del evento o establecimiento</h4>
                <div class="row">
                    <div class="col-md-12 form-group">
                        <label for="nombre_evento_establecimiento"><span id="lbl_nombre_lugar">Nombre del evento o establecimiento</span> *</label>
                        <input name="nombre_evento_establecimiento" id="nombre_evento_establecimiento" class="form-control m-input" maxlength="200" required value="<?= e($datos['nombre_evento_establecimiento']) ?>">
                    </div>
                    <div class="col-md-8 form-group">
                        <label for="domicilio">Domicilio *</label>
                        <input name="domicilio" id="domicilio" class="form-control m-input" maxlength="250" required value="<?= e($datos['domicilio']) ?>">
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="colonia">Colonia</label>
                        <input name="colonia" id="colonia" class="form-control m-input" maxlength="120" value="<?= e($datos['colonia']) ?>">
                    </div>
                    <div class="col-md-4 form-group pc-solo-fecha">
                        <label for="fecha_evento"><span id="lbl_fecha">Fecha del evento</span> *</label>
                        <input type="date" name="fecha_evento" id="fecha_evento" class="form-control m-input" value="<?= e($datos['fecha_evento']) ?>">
                        <small class="form-text text-muted" id="ayuda_fecha"></small>
                    </div>
                    <div class="col-md-4 form-group pc-solo-fecha">
                        <label for="aforo"><span id="lbl_aforo">Aforo (personas o unidades)</span> *</label>
                        <input name="aforo" id="aforo" class="form-control m-input" inputmode="numeric" value="<?= e($datos['aforo']) ?>">
                    </div>
                    <div class="col-md-4 form-group pc-solo-empresa">
                        <label for="num_empleados">Número de empleados *</label>
                        <input name="num_empleados" id="num_empleados" class="form-control m-input" inputmode="numeric" value="<?= e($datos['num_empleados']) ?>">
                        <small class="form-text text-muted" id="ayuda_empleados"></small>
                    </div>
                    <div class="col-md-12 form-group">
                        <label for="comentarios_solicitante">Comentarios (opcional)</label>
                        <textarea name="comentarios_solicitante" id="comentarios_solicitante" class="form-control m-input" rows="3" maxlength="2000"><?= e($datos['comentarios_solicitante']) ?></textarea>
                    </div>
                </div>
                <div class="pc-nota">
                    <i class="la la-info-circle"></i>
                    Al registrar se generará tu <strong>folio</strong> y una <strong>clave de acceso</strong>.
                    Con ellos subirás tu expediente y consultarás el avance de tu trámite.
                </div>
            </section>

            <!-- Botones -->
            <div class="pc-form-botones">
                <button type="button" class="btn btn-secondary m-btn m-btn--pill" id="pc_btn_anterior">
                    <i class="la la-arrow-left"></i> Anterior</button>
                <span id="pc_error_seccion" class="pc-error-seccion"></span>
                <button type="button" class="btn btn-pc m-btn m-btn--pill" id="pc_btn_siguiente">
                    Siguiente <i class="la la-arrow-right"></i></button>
                <button type="submit" class="btn btn-pc m-btn m-btn--pill" id="pc_btn_registrar">
                    <i class="la la-check"></i> Registrar y generar folio</button>
            </div>
        </div>
    </form>
</div>

<script>
    // Requisitos por tipo de trámite (vienen de la base de datos)
    window.PC_REQUISITOS = <?= json_encode($requisitos, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    // Si hubo errores del servidor, abrir en la sección 1 para que se revise todo
    window.PC_HAY_ERRORES = <?= $errores ? 'true' : 'false' ?>;
</script>
