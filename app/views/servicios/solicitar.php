<?php
/**
 * Solicitud de un servicio DAE. El formulario cambia según el flujo: poda, traslado o evento.
 * Variables: $tipo, $d (lo capturado), $errores, $cal (calendario; null en poda)
 */
require __DIR__ . '/../portal/_encabezado.php';
$v = fn($k) => e((string) ($d[$k] ?? ''));
$flujo = $tipo['flujo'];
$reqs = array_filter(explode("\n", (string) $tipo['requisitos']));
$calRuta = 'servicios/solicitar'; $calParams = ['tipo' => $tipo['clave']]; $calElegir = true;
$sino = function ($campo, $etiqueta) use ($d) {
    $val = isset($d[$campo]) && $d[$campo] !== null ? (string) $d[$campo] : '';
    $h = '<div class="form-group col-md-6"><label class="d-block">' . $etiqueta . ' *</label><div class="m-radio-inline">';
    foreach (['1' => 'Sí', '0' => 'No'] as $k => $txt) {
        $h .= '<label class="m-radio m-radio--solid"><input type="radio" name="' . $campo . '" value="' . $k . '" required' . ($val === $k ? ' checked' : '') . '> ' . $txt . '<span></span></label>';
    }
    return $h . '</div></div>';
};
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <form method="post" enctype="multipart/form-data" class="row" id="pc_form_servicio">
        <?= csrf_campo() ?><input type="hidden" name="tipo" value="<?= e($tipo['clave']) ?>">
        <div class="col-lg-8">
            <?php if ($errores): ?><div class="alert alert-danger"><?php foreach ($errores as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>

            <?php if ($flujo !== 'poda'): ?>
                <div class="m-portlet"><div class="m-portlet__body pc-portlet-pad">
                    <h4 class="pc-subtitulo mt-0">1. Fecha del servicio</h4>
                    <p class="text-muted small">Elige en el calendario un día con ambulancias disponibles.</p>
                    <div class="row">
                        <div class="col-md-7"><?php require __DIR__ . '/_calendario.php'; ?></div>
                        <div class="col-md-5">
                            <div class="form-group"><label>Fecha elegida *</label>
                                <input type="date" name="fecha_servicio" id="fecha_servicio" value="<?= $v('fecha_servicio') ?>" min="<?= date('Y-m-d') ?>" class="form-control m-input" required></div>
                            <div class="form-group"><label><?= $flujo === 'traslado' ? 'Hora de salida *' : 'Hora de inicio *' ?></label>
                                <input type="time" name="hora_inicio" value="<?= $v('hora_inicio') ?>" class="form-control m-input" required></div>
                            <?php if ($flujo === 'evento'): ?>
                                <div class="form-group"><label>Hora de término *</label>
                                    <input type="time" name="hora_fin" value="<?= $v('hora_fin') ?>" class="form-control m-input" required></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div></div>
            <?php endif; ?>

            <div class="m-portlet"><div class="m-portlet__body pc-portlet-pad">
                <h4 class="pc-subtitulo mt-0"><?= $flujo === 'poda' ? '1' : '2' ?>. Datos del solicitante</h4>
                <div class="row">
                    <div class="col-md-12 form-group"><label>Nombre completo *</label>
                        <input name="sol_nombre" value="<?= $v('sol_nombre') ?>" class="form-control m-input" maxlength="200" required autocomplete="name"></div>
                    <div class="col-md-6 form-group"><label>Teléfono * <small class="text-muted">(10 dígitos)</small></label>
                        <input name="sol_telefono" value="<?= $v('sol_telefono') ?>" class="form-control m-input" maxlength="15" inputmode="tel" required autocomplete="tel"></div>
                    <div class="col-md-6 form-group"><label>Correo electrónico <small class="text-muted">(para avisarte del avance)</small></label>
                        <input type="email" name="sol_correo" value="<?= $v('sol_correo') ?>" class="form-control m-input" maxlength="150" autocomplete="email"></div>
                </div>
            </div></div>

            <div class="m-portlet"><div class="m-portlet__body pc-portlet-pad">
                <?php if ($flujo === 'poda'): ?>
                    <h4 class="pc-subtitulo mt-0">2. El árbol</h4>
                    <div class="row">
                        <div class="col-md-8 form-group"><label>Dirección donde está el árbol *</label>
                            <input name="domicilio" value="<?= $v('domicilio') ?>" class="form-control m-input" maxlength="250" required placeholder="Calle, número"></div>
                        <div class="col-md-4 form-group"><label>Colonia</label>
                            <input name="colonia" value="<?= $v('colonia') ?>" class="form-control m-input" maxlength="120"></div>
                        <div class="col-md-12 form-group"><label>Referencias</label>
                            <input name="referencias" value="<?= $v('referencias') ?>" class="form-control m-input" maxlength="250" placeholder="Entre qué calles, frente a qué negocio"></div>
                        <?= $sino('hay_cables', '¿Hay cables cerca?') ?>
                        <?= $sino('sobre_techo', '¿Está encima de algún techo?') ?>
                        <div class="col-md-12 form-group"><label>¿Qué se observa? *</label>
                            <textarea name="descripcion" rows="3" class="form-control m-input" maxlength="3000" required
                                      placeholder="Ej. Rama seca grande sobre el techo de la casa vecina, toca los cables de luz, el tronco está inclinado"><?= $v('descripcion') ?></textarea></div>
                        <div class="col-md-12 form-group mb-0"><label>Fotografías del árbol * <small class="text-muted">(<?= ServicioPublicoController::FOTOS_MIN ?> a <?= ServicioPublicoController::FOTOS_MAX ?>, desde diferentes ángulos)</small></label>
                            <input type="file" name="fotos[]" id="pc_fotos" multiple accept=".jpg,.jpeg,.png" class="form-control m-input" required
                                   data-min="<?= ServicioPublicoController::FOTOS_MIN ?>" data-max="<?= ServicioPublicoController::FOTOS_MAX ?>">
                            <div id="pc_fotos_previa" class="pc-fotos-previa"></div>
                            <small class="text-muted">JPG o PNG. Puedes tomarlas desde el celular.</small></div>
                    </div>
                <?php elseif ($flujo === 'traslado'): ?>
                    <h4 class="pc-subtitulo mt-0">3. Paciente y traslado</h4>
                    <div class="row">
                        <div class="col-md-9 form-group"><label>Nombre completo del paciente *</label>
                            <input name="paciente_nombre" value="<?= $v('paciente_nombre') ?>" class="form-control m-input" maxlength="200" required></div>
                        <div class="col-md-3 form-group"><label>Edad *</label>
                            <input type="number" name="paciente_edad" value="<?= $v('paciente_edad') ?>" min="0" max="120" class="form-control m-input" required></div>
                        <div class="col-md-12 form-group"><label>Diagnóstico o estado del paciente *</label>
                            <textarea name="paciente_condicion" rows="3" class="form-control m-input" maxlength="3000" required
                                      placeholder="Ej. Postoperado de cadera, no camina, requiere oxígeno"><?= $v('paciente_condicion') ?></textarea></div>
                        <div class="col-md-6 form-group"><label>Origen: de dónde sale *</label>
                            <input name="origen" value="<?= $v('origen') ?>" class="form-control m-input" maxlength="250" required placeholder="Hospital, domicilio..."></div>
                        <div class="col-md-6 form-group"><label>Destino: a dónde va *</label>
                            <input name="destino" value="<?= $v('destino') ?>" class="form-control m-input" maxlength="250" required></div>
                        <div class="col-md-7 form-group"><label>Familiar o contacto *</label>
                            <input name="contacto_nombre" value="<?= $v('contacto_nombre') ?>" class="form-control m-input" maxlength="200" required></div>
                        <div class="col-md-5 form-group"><label>Teléfono del contacto *</label>
                            <input name="contacto_telefono" value="<?= $v('contacto_telefono') ?>" class="form-control m-input" maxlength="15" inputmode="tel" required></div>
                        <div class="col-md-6 form-group"><label>Historial clínico *</label>
                            <input type="file" name="historial" accept=".pdf,.jpg,.jpeg,.png" class="form-control m-input" required></div>
                        <div class="col-md-6 form-group"><label>Alta del paciente <small class="text-muted">(si viene de hospital)</small></label>
                            <input type="file" name="alta" accept=".pdf,.jpg,.jpeg,.png" class="form-control m-input"></div>
                        <div class="col-md-12 form-group mb-0"><label>Comentarios</label>
                            <textarea name="descripcion" rows="2" class="form-control m-input" maxlength="3000"><?= $v('descripcion') ?></textarea>
                            <small class="text-muted">PDF o imagen, máximo <?= MAX_UPLOAD_MB ?> MB. Estos datos solo los ve el personal de la DAE.</small></div>
                    </div>
                <?php else: ?>
                    <h4 class="pc-subtitulo mt-0">3. El evento</h4>
                    <div class="row">
                        <div class="col-md-12 form-group"><label>Nombre del evento *</label>
                            <input name="evento_nombre" value="<?= $v('evento_nombre') ?>" class="form-control m-input" maxlength="200" required></div>
                        <div class="col-md-8 form-group"><label>Lugar del evento *</label>
                            <input name="domicilio" value="<?= $v('domicilio') ?>" class="form-control m-input" maxlength="250" required placeholder="Nombre del lugar, calle y número"></div>
                        <div class="col-md-4 form-group"><label>Colonia</label>
                            <input name="colonia" value="<?= $v('colonia') ?>" class="form-control m-input" maxlength="120"></div>
                        <div class="col-md-5 form-group"><label>Afluencia esperada *</label>
                            <input type="number" name="afluencia" value="<?= $v('afluencia') ?>" min="1" class="form-control m-input" required placeholder="Número de personas"></div>
                        <div class="col-md-12 form-group mb-0"><label>Comentarios</label>
                            <textarea name="descripcion" rows="2" class="form-control m-input" maxlength="3000" placeholder="Tipo de evento, si es al aire libre, actividades de riesgo"><?= $v('descripcion') ?></textarea></div>
                    </div>
                <?php endif; ?>
            </div></div>

            <div class="m-portlet"><div class="m-portlet__body pc-portlet-pad d-flex flex-wrap align-items-center">
                <label class="m-checkbox m-checkbox--solid mb-0 mr-3">
                    <input type="checkbox" name="acepto" value="1" required> Acepto el <a href="<?= url('datos-personales') ?>" target="_blank" rel="noopener" class="pc-color">aviso de privacidad</a><span></span></label>
                <button class="btn btn-pc m-btn m-btn--pill ml-auto" id="pc_enviar_servicio"><i class="la la-send"></i> Enviar solicitud</button>
            </div></div>
        </div>

        <div class="col-lg-4">
            <div class="m-portlet pc-examen-lado"><div class="m-portlet__body pc-portlet-pad">
                <span class="pc-seccion__pre">Servicio</span>
                <h4 class="pc-estudio__titulo"><?= e($tipo['nombre']) ?></h4>
                <p class="text-muted small"><?= e($tipo['descripcion']) ?></p>
                <?php if ($reqs): ?><h5 class="pc-subtitulo">Requisitos</h5><ol class="pc-serv__lista"><?php foreach ($reqs as $r): ?><li><?= e($r) ?></li><?php endforeach; ?></ol><?php endif; ?>
                <p class="small mb-0"><i class="la la-clock-o"></i> Te respondemos en <strong><?= (int) $tipo['dias_respuesta'] ?> días hábiles</strong><?= (int) $tipo['requiere_pago'] ? '. <i class="la la-money"></i> Este servicio <strong>lleva pago</strong>: te enviaremos la orden al autorizarlo.' : '.' ?></p>
            </div></div>
        </div>
    </form>
</div>
