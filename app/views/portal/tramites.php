<?php
/**
 * TRÁMITES Y SERVICIOS (DIAR)
 * Variables: $categorias (TramiteTipo::catalogoPublico), $requisitos (por tipo), $presentacion (app/config/tramites_portal.php), $titulo, $miga
 *
 * Cada tarjeta lleva a tramite/nuevo&tipo=ID: el registro abre con ese trámite ya seleccionado.
 * Portada: public/img/tramites/<CLAVE>.jpg si existe; si no, la portada ilustrada con el ícono.
 * "Consultar requisitos": abre en el visor la ficha oficial public/img/requisitos/<CLAVE>.jpg (con su PDF);
 * si el trámite aún no tiene ficha, muestra la lista de requisitos capturada en el sistema.
 */
$total = array_sum(array_map('count', $categorias));
$docs  = ['dictamen' => 'Dictamen', 'opinion_tecnica' => 'Opinión técnica', 'autorizacion' => 'Autorización'];
$dirFichas = __DIR__ . '/../../../public/img/requisitos/';
require __DIR__ . '/_encabezado.php';
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">

    <!-- Presentación -->
    <div class="m-portlet pc-atlas-intro">
        <div class="m-portlet__body pc-portlet-pad">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <span class="pc-seccion__pre">Dirección de Identificación y Análisis de Riesgos</span>
                    <h2 class="pc-tramites-intro__titulo">TRÁMITES DIAR</h2>
                    <p class="mb-3">Elige el trámite que necesitas y regístralo en línea. Al terminar el registro recibirás un
                        <strong>folio</strong> y una <strong>clave</strong> para subir tu expediente y consultar el avance en cualquier momento.</p>
                    <div class="pc-atlas-cifras">
                        <span><strong><?= $total ?></strong> trámites en línea</span>
                        <?php foreach ($categorias as $nombre => $tipos): ?>
                            <span><strong><?= count($tipos) ?></strong> <?= e(mb_strtolower($nombre)) ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="col-lg-4 text-lg-right mt-4 mt-lg-0">
                    <a href="<?= url('tramite/consulta') ?>" class="btn btn-outline-pc m-btn m-btn--pill">
                        <i class="la la-search"></i> Consultar mi trámite</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Cómo funciona -->
    <ol class="pc-tram-pasos">
        <li><span>1</span><div><strong>Elige y regístrate</strong><small>Datos del solicitante y del lugar</small></div></li>
        <li><span>2</span><div><strong>Sube tu expediente</strong><small>Todos los requisitos en un archivo</small></div></li>
        <li><span>3</span><div><strong>Revisión de la DIAR</strong><small>Observaciones, visita y pago si aplica</small></div></li>
        <li><span>4</span><div><strong>Recibe tu documento</strong><small>Dictamen, opinión técnica o autorización</small></div></li>
    </ol>

    <!-- Buscador -->
    <div class="pc-atlas-buscar">
        <i class="la la-search"></i>
        <input type="search" id="pc_tram_buscar" class="form-control m-input" placeholder="Buscar un trámite: carrera, tortillería, escuela, ambulancia…" autocomplete="off">
    </div>
    <p class="text-center text-muted py-4" id="pc_tram_sin" hidden>No se encontraron trámites con ese nombre.</p>

    <!-- Categorías en acordeón -->
    <div id="pc_tramites">
        <?php $i = 0; foreach ($categorias as $nombre => $tipos):
            $cat = $presentacion['categorias'][$nombre] ?? ['icono' => 'fas fa-folder-open', 'descripcion' => ''];
            $slug = 'cat' . $i; $abierta = $i++ === 0; ?>
            <div class="pc-atlas-cat pc-tram-cat">
                <button type="button" class="pc-atlas-cat__head <?= $abierta ? '' : 'collapsed' ?>" data-toggle="collapse"
                        data-target="#tram_<?= $slug ?>" aria-expanded="<?= $abierta ? 'true' : 'false' ?>">
                    <span class="pc-atlas-cat__icono"><i class="<?= e($cat['icono']) ?>"></i></span>
                    <span class="pc-atlas-cat__txt">
                        <strong><?= e($nombre) ?></strong>
                        <small><?= e($cat['descripcion']) ?></small>
                    </span>
                    <span class="pc-atlas-cat__num"><span class="pc-tram-cat__cuenta"><?= count($tipos) ?></span> trámites</span>
                    <i class="la la-angle-down pc-atlas-cat__flecha"></i>
                </button>

                <div id="tram_<?= $slug ?>" class="collapse <?= $abierta ? 'show' : '' ?>">
                    <div class="pc-atlas-cat__body">
                        <div class="row pc-tram-grid">
                            <?php foreach ($tipos as $t):
                                $p = $presentacion['tramites'][$t['clave']] ?? ['icono' => $cat['icono'], 'resumen' => ''];
                                $foto = is_file(__DIR__ . '/../../../public/img/tramites/' . $t['clave'] . '.jpg')
                                      ? BASE_URL . 'img/tramites/' . $t['clave'] . '.jpg' : null; ?>
                                <div class="col-sm-6 col-lg-4 col-xl-3 pc-tram-item"
                                     data-buscar="<?= e(mb_strtolower($t['nombre'] . ' ' . $p['resumen'] . ' ' . $nombre)) ?>">
                                    <?php $iniciar = url('tramite/nuevo', ['tipo' => $t['id']]);
                                          $ficha = is_file($dirFichas . $t['clave'] . '.jpg') ? BASE_URL . 'img/requisitos/' . $t['clave'] : null;
                                          $reqs  = $requisitos[$t['id']] ?? []; ?>
                                    <div class="pc-tram">
                                        <a href="<?= $iniciar ?>" class="pc-tram__link">
                                            <span class="pc-tram__portada pc-tram__portada--c<?= ($i - 1) % 4 ?>">
                                                <?php if ($foto): ?>
                                                    <img src="<?= e($foto) ?>" alt="<?= e($t['nombre']) ?>" loading="lazy">
                                                <?php else: ?>
                                                    <i class="<?= e($p['icono']) ?> pc-tram__icono"></i>
                                                    <i class="<?= e($p['icono']) ?> pc-tram__icono-fondo" aria-hidden="true"></i>
                                                <?php endif; ?>
                                                <span class="pc-tram__clave"><?= e($t['clave']) ?></span>
                                            </span>
                                            <span class="pc-tram__body">
                                                <strong class="pc-tram__titulo"><?= e($t['nombre']) ?></strong>
                                                <small class="pc-tram__resumen"><?= e($p['resumen']) ?></small>
                                                <span class="pc-tram__chips">
                                                    <span class="<?= (int) $t['requiere_pago'] ? '' : 'pc-tram__chip--ok' ?>">
                                                        <i class="la la-<?= (int) $t['requiere_pago'] ? 'money' : 'check' ?>"></i>
                                                        <?= (int) $t['requiere_pago'] ? 'Con pago' : 'Sin pago' ?></span>
                                                    <?php if ((int) $t['requiere_visita']): ?><span><i class="la la-map-marker"></i> Visita</span><?php endif; ?>
                                                    <?php if ($t['dias_anticipacion'] !== null): ?><span><i class="la la-calendar"></i> <?= (int) $t['dias_anticipacion'] ?> días antes</span><?php endif; ?>
                                                </span>
                                            </span>
                                        </a>

                                        <!-- Consultar requisitos: ficha oficial (imagen) o lista del sistema, en el visor -->
                                        <?php if ($ficha): ?>
                                            <a href="<?= e($ficha) ?>.jpg" class="glightbox pc-tram__req" data-gallery="req-<?= e($t['clave']) ?>"
                                               data-title="Requisitos: <?= e($t['nombre']) ?>" data-description=".pc-req-desc-<?= e($t['clave']) ?>">
                                                <i class="la la-file-text"></i> Consultar requisitos
                                                <span class="pc-tram__req-num"><?= count($reqs) ?></span></a>
                                            <div class="glightbox-desc pc-req-desc-<?= e($t['clave']) ?>" hidden>
                                                <div class="pc-req-pie">
                                                    <a href="<?= e($ficha) ?>.pdf" download class="btn btn-sm btn-outline-pc m-btn m-btn--pill"><i class="la la-download"></i> Descargar PDF</a>
                                                    <a href="<?= $iniciar ?>" class="btn btn-sm btn-pc m-btn m-btn--pill">Iniciar este trámite <i class="la la-arrow-right"></i></a>
                                                </div>
                                            </div>
                                        <?php elseif ($reqs): ?>
                                            <a href="#pc_req_<?= e($t['clave']) ?>" class="glightbox pc-tram__req" data-gallery="req-<?= e($t['clave']) ?>" data-type="inline" data-width="760px" data-height="auto">
                                                <i class="la la-file-text"></i> Consultar requisitos
                                                <span class="pc-tram__req-num"><?= count($reqs) ?></span></a>
                                            <div id="pc_req_<?= e($t['clave']) ?>" class="pc-req-lista" style="display:none">
                                                <span class="pc-seccion__pre">Requisitos</span>
                                                <h3><?= e($t['nombre']) ?></h3>
                                                <p class="text-muted">Integra todos los requisitos en un solo archivo (expediente).</p>
                                                <ol>
                                                    <?php foreach ($reqs as $r): ?>
                                                        <li><strong><?= e($r['nombre']) ?></strong>
                                                            <?php if ($r['descripcion']): ?><small><?= e($r['descripcion']) ?></small><?php endif; ?></li>
                                                    <?php endforeach; ?>
                                                </ol>
                                                <a href="<?= $iniciar ?>" class="btn btn-pc m-btn m-btn--pill">Iniciar este trámite <i class="la la-arrow-right"></i></a>
                                            </div>
                                        <?php else: ?>
                                            <span class="pc-tram__req pc-tram__req--sin"><i class="la la-clock-o"></i> Requisitos en actualización</span>
                                        <?php endif; ?>

                                        <a href="<?= $iniciar ?>" class="pc-tram__pie">
                                            <span class="pc-tram__doc"><?= e($docs[$t['documento_emitido']] ?? 'Dictamen') ?></span>
                                            <span class="pc-tram__ir">Iniciar trámite <i class="la la-arrow-right"></i></span>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <p class="text-muted small mt-4 mb-5">¿Ya iniciaste un trámite? <a href="<?= url('tramite/consulta') ?>" class="pc-color">Consulta su avance con tu folio y clave</a>.</p>
</div>
