<?php
/**
 * Detalle de un evento de la bitácora. Las partes II a VI se muestran cuando tienen datos;
 * las vacías quedan como botones "Agregar …" para no llenar la pantalla con lo que no aplica.
 * Variables: $ev, $lesionados, $fuerza, $vehiculos, $fotos, $puedeAdmin, $catLesion, $catCondicion, $catUnidad, $catDependencia
 */
$id = (int) $ev['id'];
$colores = ['municipal' => 'info', 'estatal' => 'warning', 'federal' => 'danger'];
$hayCrono = (bool) array_filter(array_map(fn($k) => $ev[$k], array_keys(Emergencia::CRONOMETRIA)));
$h = fn($t) => $t ? substr($t, 0, 5) : '';
$opciones = function (array $cat, $actual) {
    $o = '<option value="">—</option>';
    foreach ($cat as $c) $o .= '<option value="' . (int) $c['id'] . '"' . ((int) $actual === (int) $c['id'] ? ' selected' : '') . '>' . e($c['nombre']) . '</option>';
    return $o;
};
$quitar = function (string $parte, int $filaId) use ($id) {
    ?><form method="post" action="<?= url('bitacora/fila-quitar') ?>" class="pc-quitar d-inline">
        <?= csrf_campo() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="parte" value="<?= $parte ?>"><input type="hidden" name="fila_id" value="<?= $filaId ?>">
        <button type="button" class="btn btn-sm btn-link text-danger pc-quitar__pedir">Quitar</button>
        <span class="pc-quitar__confirmar" hidden><button class="btn btn-sm btn-danger m-btn m-btn--pill">Sí</button><button type="button" class="btn btn-sm btn-link pc-quitar__no">No</button></span>
    </form><?php
};
/* Formularios de cada parte (alta y edición usan el mismo) */
$formLesionado = function (?array $x) use ($id, $opciones, $catLesion, $catCondicion) {
    ?><form method="post" action="<?= url('bitacora/fila') ?>" class="pc-bit-fila-form">
        <?= csrf_campo() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="parte" value="lesionado">
        <?php if ($x): ?><input type="hidden" name="fila_id" value="<?= (int) $x['id'] ?>"><?php endif; ?>
        <div class="row">
            <div class="col-md-4 form-group"><label>Tipo de lesión</label><select name="tipo_lesion_id" class="form-control m-input"><?= $opciones($catLesion, $x['tipo_lesion_id'] ?? 0) ?></select></div>
            <div class="col-md-4 form-group"><label>Condición</label><select name="condicion_id" class="form-control m-input"><?= $opciones($catCondicion, $x['condicion_id'] ?? 0) ?></select></div>
            <div class="col-md-4 form-group"><label>Trasladado a</label><input name="trasladado_a" value="<?= e($x['trasladado_a'] ?? '') ?>" class="form-control m-input" maxlength="200" placeholder="Hospital, clínica…"></div>
            <div class="col-md-5 form-group"><label>Nombre</label><input name="nombre" value="<?= e($x['nombre'] ?? '') ?>" class="form-control m-input" maxlength="200" placeholder="Si se conoce"></div>
            <div class="col-md-2 form-group"><label>Edad</label><input type="number" name="edad" value="<?= e((string) ($x['edad'] ?? '')) ?>" min="0" max="120" class="form-control m-input"></div>
            <div class="col-md-2 form-group"><label>Sexo</label><select name="sexo" class="form-control m-input">
                <?php foreach (Emergencia::SEXO as $k => $t): ?><option value="<?= $k ?>" <?= ($x['sexo'] ?? 'no_especificado') === $k ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select></div>
            <div class="col-md-3 form-group"><label>Nacionalidad</label><input name="nacionalidad" value="<?= e($x['nacionalidad'] ?? '') ?>" class="form-control m-input" maxlength="80" placeholder="Mexicana"></div>
            <div class="col-12 form-group"><label>Rasgos o comentarios</label><input name="rasgos" value="<?= e($x['rasgos'] ?? '') ?>" class="form-control m-input" maxlength="500"></div>
        </div>
        <button class="btn btn-pc m-btn m-btn--pill btn-sm"><i class="la la-check"></i> <?= $x ? 'Guardar' : 'Agregar lesionado' ?></button>
    </form><?php
};
$formFuerza = function (?array $x) use ($id, $opciones, $catUnidad, $catDependencia) {
    ?><form method="post" action="<?= url('bitacora/fila') ?>" class="pc-bit-fila-form">
        <?= csrf_campo() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="parte" value="fuerza">
        <?php if ($x): ?><input type="hidden" name="fila_id" value="<?= (int) $x['id'] ?>"><?php endif; ?>
        <div class="row">
            <div class="col-md-4 form-group"><label>Dependencia *</label><select name="dependencia_id" class="form-control m-input" required><?= $opciones($catDependencia, $x['dependencia_id'] ?? 0) ?></select></div>
            <div class="col-md-2 form-group"><label>Elementos</label><input type="number" name="elementos" value="<?= e((string) ($x['elementos'] ?? '')) ?>" min="0" class="form-control m-input"></div>
            <div class="col-md-2 form-group"><label>Unidades</label><input type="number" name="unidades" value="<?= e((string) ($x['unidades'] ?? '')) ?>" min="0" class="form-control m-input"></div>
            <div class="col-md-4 form-group"><label>Tipo de unidad</label><select name="tipo_unidad_id" class="form-control m-input"><?= $opciones($catUnidad, $x['tipo_unidad_id'] ?? 0) ?></select></div>
        </div>
        <button class="btn btn-pc m-btn m-btn--pill btn-sm"><i class="la la-check"></i> <?= $x ? 'Guardar' : 'Agregar fuerza de tarea' ?></button>
    </form><?php
};
$formVehiculo = function (?array $x) use ($id) {
    ?><form method="post" action="<?= url('bitacora/fila') ?>" class="pc-bit-fila-form">
        <?= csrf_campo() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="parte" value="vehiculo">
        <?php if ($x): ?><input type="hidden" name="fila_id" value="<?= (int) $x['id'] ?>"><?php endif; ?>
        <div class="row">
            <div class="col-md-3 form-group"><label>Tipo</label><select name="tipo" class="form-control m-input">
                <?php foreach (Emergencia::VEHICULO as $k => $t): ?><option value="<?= $k ?>" <?= ($x['tipo'] ?? 'terrestre') === $k ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select></div>
            <div class="col-md-3 form-group"><label>Marca</label><input name="marca" value="<?= e($x['marca'] ?? '') ?>" class="form-control m-input" maxlength="80"></div>
            <div class="col-md-3 form-group"><label>Modelo</label><input name="modelo" value="<?= e($x['modelo'] ?? '') ?>" class="form-control m-input" maxlength="80"></div>
            <div class="col-md-3 form-group"><label>Color</label><input name="color" value="<?= e($x['color'] ?? '') ?>" class="form-control m-input" maxlength="50"></div>
            <div class="col-md-3 form-group"><label>Placas</label><input name="placas" value="<?= e($x['placas'] ?? '') ?>" class="form-control m-input text-uppercase" maxlength="20"></div>
            <div class="col-md-4 form-group"><label>Estado del vehículo</label><input name="estado" value="<?= e($x['estado'] ?? '') ?>" class="form-control m-input" maxlength="100" placeholder="Daños leves, pérdida total…"></div>
            <div class="col-md-5 form-group"><label>Causa del accidente</label><input name="causa" value="<?= e($x['causa'] ?? '') ?>" class="form-control m-input" maxlength="250"></div>
            <div class="col-12 form-group"><label>Descripción</label><textarea name="descripcion" rows="2" class="form-control m-input" maxlength="2000"><?= e($x['descripcion'] ?? '') ?></textarea></div>
        </div>
        <button class="btn btn-pc m-btn m-btn--pill btn-sm"><i class="la la-check"></i> <?= $x ? 'Guardar' : 'Agregar vehículo' ?></button>
    </form><?php
};
$nCrono = count(array_filter(array_map(fn($k) => $ev[$k], array_keys(Emergencia::CRONOMETRIA))));
$nElem = array_sum(array_column($fuerza, 'elementos'));
$nUnid = array_sum(array_column($fuerza, 'unidades'));
/* clave => [título, ícono, número de parte, para qué sirve, registros, texto del conteo] */
$partes = [
    'cronometria' => ['Cronometría', 'la-clock-o', 'II', 'Horas clave de la atención', $nCrono, $nCrono . ' de ' . count(Emergencia::CRONOMETRIA) . ' horas'],
    'lesionado'   => ['Lesionados', 'la-medkit', 'III', 'Personas atendidas o trasladadas', count($lesionados), count($lesionados) . ' persona(s)'],
    'fuerza'      => ['Fuerza de tarea', 'la-users', 'IV', 'Dependencias, elementos y unidades', count($fuerza), $nElem . ' elementos · ' . $nUnid . ' unidades'],
    'vehiculo'    => ['Vehículo siniestrado', 'la-car', 'V', 'Datos de los vehículos involucrados', count($vehiculos), count($vehiculos) . ' vehículo(s)'],
    'fotos'       => ['Fotos', 'la-camera', 'VI', 'Evidencia fotográfica del evento', count($fotos), count($fotos) . ' foto(s)'],
];
/* Encabezado de cada parte: número, título y estado */
$cab = function (string $k) use ($partes) {
    [$txt, $ico, $num, , $n, $conteo] = $partes[$k];
    ?><header class="pc-bit-sec__cab">
        <i class="la <?= $ico ?>"></i>
        <h4>Parte <?= $num ?> · <?= $txt ?></h4>
        <?php if ($n): ?><span class="pc-bit-estado pc-bit-estado--ok"><i class="la la-check-circle"></i> <?= e($conteo) ?></span>
        <?php else: ?><span class="pc-bit-estado pc-bit-estado--captura">En captura</span><?php endif; ?>
    </header><?php
};
$totalPartes = count(array_filter($partes, fn($p) => $p[4]));
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <a href="<?= url('bitacora') ?>" class="pc-volver"><i class="la la-arrow-left"></i> Volver a la bitácora</a>

    <!-- Barra del folio -->
    <div class="pc-bit-folio">
        <span class="pc-bit-folio__num">FOLIO: <?= e($ev['folio']) ?></span>
        <span><small>Tipo:</small> <?= e($ev['tipo']) ?></span>
        <span><small>Clasificación:</small> <?= e($ev['clasificacion']) ?></span>
        <span><small>Impacto:</small> <b class="pc-bit-imp pc-bit-imp--<?= e($ev['nivel_impacto']) ?>"><?= e(Emergencia::IMPACTO[$ev['nivel_impacto']]) ?></b></span>
    </div>

    <div class="row">
        <!-- Parte I: resumen -->
        <div class="col-lg-8">
            <div class="pc-bit-card pc-bit-card--marca pc-bit-card--par">
                <h4 class="pc-bit-card__tit">Resumen general del evento</h4>
                <dl class="pc-bit-resumen">
                    <dt>Evento</dt><dd><strong><?= e($ev['nombre']) ?></strong></dd>
                    <dt>Fecha / hora</dt><dd><?= e(fecha_larga($ev['fecha'])) ?><?= $ev['hora'] ? ' · ' . $h($ev['hora']) . ' h' : '' ?></dd>
                    <dt>Ubicación</dt><dd><?= e(implode(' · ', array_filter([$ev['domicilio'], $ev['localidad'] ? $ev['localidad'] . ' (' . $ev['localidad_tipo'] . ')' : null]))) ?: '<span class="text-muted">Sin ubicación</span>' ?></dd>
                    <dt>Reportado por</dt><dd><?= $ev['reportado_por'] ? e($ev['reportado_por']) : '<span class="text-muted">No se registró</span>' ?></dd>
                    <dt>Descripción</dt><dd><?= $ev['descripcion'] ? '<div class="pc-bit-desc">' . limpiar_html($ev['descripcion']) . '</div>' : '<span class="text-muted">Sin descripción</span>' ?></dd>
                </dl>
                <?php if ($ev['latitud'] !== null): ?>
                    <div id="pc_bit_mapa" class="pc-bit-mapa pc-bit-mapa--ver" data-lat="<?= e($ev['latitud']) ?>" data-lng="<?= e($ev['longitud']) ?>"></div>
                    <small class="text-muted"><?= e($ev['latitud']) ?>, <?= e($ev['longitud']) ?> ·
                        <a href="https://www.google.com/maps?q=<?= e($ev['latitud']) ?>,<?= e($ev['longitud']) ?>" target="_blank" rel="noopener" class="pc-color">Abrir en Google Maps</a></small>
                <?php endif; ?>
            </div>
        </div>

        <!-- Datos de control -->
        <div class="col-lg-4">
            <div class="pc-bit-card pc-bit-card--par">
                <h4 class="pc-bit-card__tit">Datos de control y registro</h4>
                <dl class="pc-bit-control">
                    <dt>Dirección que atiende</dt><dd><?= e($ev['direccion']) ?></dd>
                    <dt>Capturó</dt><dd><?= e($ev['capturo']) ?></dd>
                    <dt>Fecha de captura</dt><dd><?= date('d/m/Y H:i', strtotime($ev['creado_en'])) ?></dd>
                    <dt>Última edición</dt><dd><?= $ev['actualizado_en'] ? date('d/m/Y H:i', strtotime($ev['actualizado_en'])) . ' · ' . e($ev['actualizo'] ?? '') : '<span class="text-muted">Sin cambios</span>' ?></dd>
                    <dt>Partes registradas</dt><dd><?= $totalPartes ?> de <?= count($partes) ?></dd>
                </dl>
                <div class="pc-bit-control__acc">
                    <a href="<?= url('bitacora/editar', ['id' => $id]) ?>" class="btn btn-sm btn-outline-pc m-btn m-btn--pill"><i class="la la-pencil"></i> Editar datos generales</a>
                    <?php if ($puedeAdmin): ?>
                        <form method="post" action="<?= url('bitacora/eliminar') ?>" class="pc-quitar">
                            <?= csrf_campo() ?><input type="hidden" name="id" value="<?= $id ?>">
                            <button type="button" class="btn btn-sm btn-link text-danger pc-quitar__pedir"><i class="la la-trash"></i> Eliminar</button>
                            <span class="pc-quitar__confirmar" hidden><small>Se borra con todas sus partes y fotos.</small>
                                <button class="btn btn-sm btn-danger m-btn m-btn--pill">Sí, eliminar</button><button type="button" class="btn btn-sm btn-link pc-quitar__no">No</button></span>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Tarjetas de las partes -->
    <h3 class="pc-bit-h3">Partes del registro</h3>
    <p class="pc-bit-ayuda">Agrega solo las que aplican; cada parte se guarda por separado.</p>
    <div class="pc-bit-partes">
        <?php foreach ($partes as $k => [$txt, $ico, $num, $para, $n]): ?>
            <div class="pc-bit-pcard <?= $n ? 'is-ok' : '' ?>" data-card="<?= $k ?>">
                <div class="pc-bit-pcard__cab">
                    <i class="la <?= $ico ?>"></i>
                    <div><b><?= $txt ?></b><small>Parte <?= $num ?></small></div>
                    <?php if ($n): ?><span class="pc-bit-pcard__num"><?= $n ?></span><?php endif; ?>
                </div>
                <p><?= $para ?></p>
                <div class="pc-bit-pcard__pie">
                    <?php if ($n): ?>
                        <span class="pc-bit-estado pc-bit-estado--ok"><i class="la la-check-circle"></i> Agregada</span>
                        <a href="#<?= $k ?>" class="pc-color small">Ver <i class="la la-angle-down"></i></a>
                    <?php else: ?>
                        <button type="button" class="btn btn-sm btn-outline-pc m-btn m-btn--pill pc-bit-mostrar" data-parte="<?= $k ?>"><i class="la la-plus"></i> Agregar</button>
                        <span class="pc-bit-pendiente">Pendiente</span>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

            <section class="pc-bit-sec pc-bit-parte" id="cronometria" <?= $hayCrono ? '' : 'hidden' ?>>
                <?php $cab('cronometria'); ?>
                <div class="pc-bit-sec__body">
                <?php if ($hayCrono): ?>
                    <ol class="pc-crono">
                        <?php $prev = null; foreach (Emergencia::CRONOMETRIA as $k => $txt): if (!$ev[$k]) continue; $min = Emergencia::minutos($prev, $ev[$k]); ?>
                            <li><b><?= $h($ev[$k]) ?></b><span><?= e($txt) ?></span><?php if ($min !== null): ?><small>+<?= $min ?> min</small><?php endif; ?></li>
                        <?php $prev = $ev[$k]; endforeach; ?>
                    </ol>
                    <?php if (($r = Emergencia::minutos($ev['hora_salida'], $ev['hora_lugar'])) !== null): ?><p class="small mb-2">Tiempo de respuesta (salida → en el lugar): <strong><?= $r ?> min</strong></p><?php endif; ?>
                <?php endif; ?>
                <details <?= $hayCrono ? '' : 'open' ?>>
                    <summary class="small pc-color"><?= $hayCrono ? 'Editar horas' : 'Capturar horas' ?></summary>
                    <form method="post" action="<?= url('bitacora/cronometria') ?>" class="mt-2">
                        <?= csrf_campo() ?><input type="hidden" name="id" value="<?= $id ?>">
                        <div class="row">
                            <?php foreach (Emergencia::CRONOMETRIA as $k => $txt): ?>
                                <div class="col-6 col-md-4 col-xl-2 form-group"><label class="small"><?= e($txt) ?></label>
                                    <input type="time" name="<?= $k ?>" value="<?= $h($ev[$k]) ?>" class="form-control m-input"></div>
                            <?php endforeach; ?>
                        </div>
                        <button class="btn btn-pc m-btn m-btn--pill btn-sm"><i class="la la-check"></i> Guardar cronometría</button>
                    </form>
                </details>
                </div>
            </section>

            <section class="pc-bit-sec pc-bit-parte" id="lesionado" <?= $lesionados ? '' : 'hidden' ?>>
                <?php $cab('lesionado'); ?>
                <div class="pc-bit-sec__body">
                <?php foreach ($lesionados as $x): ?>
                    <div class="pc-bit-fila">
                        <div class="pc-bit-fila__txt">
                            <strong><?= e($x['nombre'] ?: 'Sin nombre') ?></strong>
                            <small><?= implode(' · ', array_filter([$x['edad'] !== null ? $x['edad'] . ' años' : null, $x['sexo'] !== 'no_especificado' ? Emergencia::SEXO[$x['sexo']] : null, $x['nacionalidad']])) ?></small>
                            <span><?= e($x['lesion'] ?? 'Lesión sin especificar') ?><?= $x['condicion'] ? ' · <b class="pc-bit-cond pc-bit-cond--' . (str_starts_with($x['condicion'], 'Fallec') ? 'grave' : (str_starts_with($x['condicion'], 'Crítico') ? 'alerta' : 'ok')) . '">' . e($x['condicion']) . '</b>' : '' ?>
                                <?= $x['trasladado_a'] ? ' · trasladado a ' . e($x['trasladado_a']) : '' ?></span>
                            <?php if ($x['rasgos']): ?><small><?= e($x['rasgos']) ?></small><?php endif; ?>
                        </div>
                        <div class="pc-bit-fila__acc"><details class="pc-bit-editar"><summary class="btn btn-sm btn-link pc-color">Editar</summary><?php $formLesionado($x); ?></details><?php $quitar('lesionado', (int) $x['id']); ?></div>
                    </div>
                <?php endforeach; ?>
                <details class="pc-bit-nuevo<?= $lesionados ? '' : ' pc-bit-nuevo--solo' ?>" <?= $lesionados ? '' : 'open' ?>><summary class="btn btn-sm btn-outline-pc m-btn m-btn--pill"><i class="la la-plus"></i> Agregar lesionado</summary><?php $formLesionado(null); ?></details>
                <small class="d-block text-muted mt-2"><i class="la la-lock"></i> Datos personales: solo se ven en el panel.</small>
                </div>
            </section>

            <section class="pc-bit-sec pc-bit-parte" id="fuerza" <?= $fuerza ? '' : 'hidden' ?>>
                <?php $cab('fuerza'); ?>
                <div class="pc-bit-sec__body">
                <?php foreach ($fuerza as $x): ?>
                    <div class="pc-bit-fila">
                        <div class="pc-bit-fila__txt"><strong><?= e($x['dependencia'] ?? '—') ?></strong>
                            <span><?= (int) $x['elementos'] ?> elemento(s) · <?= (int) $x['unidades'] ?> unidad(es)<?= $x['tipo_unidad'] ? ' · ' . e($x['tipo_unidad']) : '' ?></span></div>
                        <div class="pc-bit-fila__acc"><details class="pc-bit-editar"><summary class="btn btn-sm btn-link pc-color">Editar</summary><?php $formFuerza($x); ?></details><?php $quitar('fuerza', (int) $x['id']); ?></div>
                    </div>
                <?php endforeach; ?>
                <details class="pc-bit-nuevo<?= $fuerza ? '' : ' pc-bit-nuevo--solo' ?>" <?= $fuerza ? '' : 'open' ?>><summary class="btn btn-sm btn-outline-pc m-btn m-btn--pill"><i class="la la-plus"></i> Agregar dependencia</summary><?php $formFuerza(null); ?></details>
                </div>
            </section>

            <section class="pc-bit-sec pc-bit-parte" id="vehiculo" <?= $vehiculos ? '' : 'hidden' ?>>
                <?php $cab('vehiculo'); ?>
                <div class="pc-bit-sec__body">
                <?php foreach ($vehiculos as $x): ?>
                    <div class="pc-bit-fila">
                        <div class="pc-bit-fila__txt"><strong><?= e(trim(($x['marca'] ?? '') . ' ' . ($x['modelo'] ?? '')) ?: 'Vehículo') ?> <small><?= Emergencia::VEHICULO[$x['tipo']] ?></small></strong>
                            <span><?= implode(' · ', array_map('e', array_filter([$x['color'], $x['placas'] ? 'Placas ' . $x['placas'] : null, $x['estado']]))) ?></span>
                            <?php if ($x['causa']): ?><small>Causa: <?= e($x['causa']) ?></small><?php endif; ?>
                            <?php if ($x['descripcion']): ?><small><?= e($x['descripcion']) ?></small><?php endif; ?></div>
                        <div class="pc-bit-fila__acc"><details class="pc-bit-editar"><summary class="btn btn-sm btn-link pc-color">Editar</summary><?php $formVehiculo($x); ?></details><?php $quitar('vehiculo', (int) $x['id']); ?></div>
                    </div>
                <?php endforeach; ?>
                <details class="pc-bit-nuevo<?= $vehiculos ? '' : ' pc-bit-nuevo--solo' ?>" <?= $vehiculos ? '' : 'open' ?>><summary class="btn btn-sm btn-outline-pc m-btn m-btn--pill"><i class="la la-plus"></i> Agregar vehículo</summary><?php $formVehiculo(null); ?></details>
                </div>
            </section>

            <section class="pc-bit-sec pc-bit-parte" id="fotos" <?= $fotos ? '' : 'hidden' ?>>
                <?php $cab('fotos'); ?>
                <div class="pc-bit-sec__body">
                <div class="pc-galeria pc-galeria--unidad">
                    <?php foreach ($fotos as $i => $fo): $src = url('bitacora/foto', ['id' => $fo['id']]); ?>
                        <div class="pc-galeria__celda">
                            <a href="<?= $src ?>" class="glightbox pc-galeria__item" data-gallery="bitacora" data-type="image" data-title="<?= e($fo['descripcion'] ?: $ev['folio'] . ' · foto ' . ($i + 1)) ?>"><img src="<?= $src ?>" alt="" loading="lazy"></a>
                            <form method="post" action="<?= url('bitacora/foto-accion') ?>" class="pc-bit-foto-desc pc-quitar">
                                <?= csrf_campo() ?><input type="hidden" name="foto_id" value="<?= (int) $fo['id'] ?>">
                                <input name="descripcion" value="<?= e($fo['descripcion'] ?? '') ?>" maxlength="300" placeholder="Descripción" class="form-control form-control-sm m-input">
                                <div class="d-flex justify-content-between">
                                    <button class="btn btn-sm btn-link pc-color px-0">Guardar</button>
                                    <button type="button" class="btn btn-sm btn-link text-danger px-0 pc-quitar__pedir">Quitar</button>
                                    <span class="pc-quitar__confirmar" hidden><button name="quitar" value="1" class="btn btn-sm btn-danger m-btn m-btn--pill">Sí</button><button type="button" class="btn btn-sm btn-link pc-quitar__no">No</button></span>
                                </div>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
                <form method="post" action="<?= url('bitacora/fotos') ?>" enctype="multipart/form-data" class="pc-doc-herr__form mt-3">
                    <?= csrf_campo() ?><input type="hidden" name="id" value="<?= $id ?>">
                    <input type="file" name="fotos[]" multiple accept=".jpg,.jpeg,.png" class="form-control m-input" required>
                    <input name="descripcion" maxlength="300" class="form-control m-input" placeholder="Descripción (si subes una sola foto)">
                    <button class="btn btn-pc m-btn m-btn--pill"><i class="la la-upload"></i> Subir fotos</button>
                </form>
                </div>
            </section>
</div>
