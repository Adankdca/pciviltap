<?php
/** SERVICIOS DE EMERGENCIAS (DAE): tipos de servicio y calendario de ambulancias. Variables: $tipos, $cal */
require __DIR__ . '/../portal/_encabezado.php';
$iconos = ['poda' => 'fas fa-tree', 'traslado' => 'fas fa-ambulance', 'evento' => 'fas fa-users'];
$calRuta = 'servicios'; $calParams = [];
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <div class="m-portlet pc-atlas-intro">
        <div class="m-portlet__body pc-portlet-pad">
            <span class="pc-seccion__pre">Dirección de Administración de la Emergencia</span>
            <h2 class="pc-tramites-intro__titulo">SERVICIOS DE EMERGENCIAS</h2>
            <p class="mb-0">Solicita en línea la valoración de un árbol en riesgo o una ambulancia para un traslado o para cubrir tu evento.
                Al enviar tu solicitud recibes un <strong>folio y una clave</strong> para consultar el avance.
                <strong>Para una emergencia en este momento, llama al 911.</strong></p>
        </div>
    </div>

    <div class="row">
        <div class="col-xl-7">
            <div class="row">
                <?php foreach ($tipos as $k => $t): $reqs = array_filter(explode("\n", (string) $t['requisitos'])); ?>
                    <div class="col-md-6 col-xl-12 d-flex">
                        <div class="pc-tram pc-serv mb-4">
                            <a href="<?= url('servicios/solicitar', ['tipo' => $t['clave']]) ?>" class="pc-serv__link">
                                <span class="pc-serv__icono pc-tram__portada--c<?= $k % 4 ?>"><i class="<?= $iconos[$t['flujo']] ?>"></i></span>
                                <span class="pc-tram__body">
                                    <strong class="pc-tram__titulo"><?= e($t['nombre']) ?></strong>
                                    <small class="pc-tram__resumen"><?= e($t['descripcion']) ?></small>
                                    <span class="pc-tram__chips">
                                        <span class="<?= (int) $t['requiere_pago'] ? '' : 'pc-tram__chip--ok' ?>"><i class="la la-<?= (int) $t['requiere_pago'] ? 'money' : 'check' ?>"></i>
                                            <?= (int) $t['requiere_pago'] ? 'Con pago' : 'Sin costo' ?></span>
                                        <span><i class="la la-clock-o"></i> Respuesta en <?= (int) $t['dias_respuesta'] ?> días hábiles</span>
                                    </span>
                                </span>
                            </a>
                            <?php if ($reqs): ?>
                                <details class="pc-serv__req">
                                    <summary><i class="la la-file-text"></i> Requisitos (<?= count($reqs) ?>)</summary>
                                    <ol><?php foreach ($reqs as $r): ?><li><?= e($r) ?></li><?php endforeach; ?></ol>
                                </details>
                            <?php endif; ?>
                            <a href="<?= url('servicios/solicitar', ['tipo' => $t['clave']]) ?>" class="pc-tram__pie">
                                <span class="pc-tram__doc"><?= $t['flujo'] === 'poda' ? 'Opinión técnica si se requiere' : 'Según disponibilidad' ?></span>
                                <span class="pc-tram__ir">Solicitar <i class="la la-arrow-right"></i></span></a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="m-portlet">
                <div class="m-portlet__body pc-portlet-pad">
                    <h4 class="pc-subtitulo mt-0">Disponibilidad de ambulancias</h4>
                    <p class="text-muted small">Antes de solicitar una ambulancia, revisa que la fecha tenga unidades disponibles.</p>
                    <?php require __DIR__ . '/_calendario.php'; ?>
                </div>
            </div>
        </div>
    </div>
    <p class="text-muted small mt-2 mb-5">¿Ya enviaste tu solicitud? <a href="<?= url('tramite/consulta') ?>" class="pc-color">Consulta su avance con tu folio y clave</a>.</p>
</div>
