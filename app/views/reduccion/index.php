<?php
/** CAPACITACIONES Y COMITÉS (DRR): requisitos y tipos de capacitación. Variables: $tipos, $aj */
require __DIR__ . '/../portal/_encabezado.php';
$reqCap = Reduccion::lineas($aj['requisitos_capacitacion']);
$reglas = Reduccion::lineas($aj['reglas_capacitacion']);
$reqCom = Reduccion::lineas($aj['requisitos_comite']);
$dinero = fn($v) => '$' . number_format((float) $v, 2);
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <div class="m-portlet pc-atlas-intro">
        <div class="m-portlet__body pc-portlet-pad">
            <span class="pc-seccion__pre">Dirección de Reducción de Riesgos</span>
            <h2 class="pc-tramites-intro__titulo">CAPACITACIONES Y COMITÉS</h2>
            <p class="mb-0">Solicita en línea una capacitación en materia de Protección Civil para tu empresa, institución o grupo,
                o la conformación de un comité de Protección Civil en tu colonia. Al enviar tu solicitud recibes un
                <strong>folio y una clave</strong> para consultar el avance.</p>
        </div>
    </div>

    <div class="row">
        <div class="col-xl-7">
            <div class="pc-tram pc-serv pc-drr-card mb-4">
                <a href="<?= url('reduccion/solicitar', ['tipo' => 'capacitacion']) ?>" class="pc-serv__link">
                    <span class="pc-serv__icono pc-tram__portada--c0"><i class="fas fa-chalkboard-teacher"></i></span>
                    <span class="pc-tram__body">
                        <strong class="pc-tram__titulo">Solicitud de capacitación</strong>
                        <small class="pc-tram__resumen">Para empresas, instituciones o personas físicas. Al concluir, cada participante recibe su constancia.</small>
                        <span class="pc-tram__chips">
                            <span><i class="la la-money"></i> Costo por persona</span>
                            <span><i class="la la-clock-o"></i> Mínimo 8 horas en 2 días</span>
                        </span>
                    </span>
                </a>
                <?php if ($reqCap): ?>
                    <details class="pc-serv__req" open>
                        <summary><i class="la la-file-text"></i> Requisitos (<?= count($reqCap) ?>)</summary>
                        <ol><?php foreach ($reqCap as $r): ?><li><?= e($r) ?></li><?php endforeach; ?></ol>
                    </details>
                <?php endif; ?>
                <?php if ($reglas): ?>
                    <details class="pc-serv__req">
                        <summary><i class="la la-info-circle"></i> Cómo funciona</summary>
                        <ol><?php foreach ($reglas as $r): ?><li><?= e($r) ?></li><?php endforeach; ?></ol>
                    </details>
                <?php endif; ?>
                <a href="<?= url('reduccion/solicitar', ['tipo' => 'capacitacion']) ?>" class="pc-tram__pie">
                    <span class="pc-tram__doc">Constancia de participación</span>
                    <span class="pc-tram__ir">Solicitar <i class="la la-arrow-right"></i></span></a>
            </div>

            <h4 class="pc-subtitulo">Tipos de capacitación</h4>
            <div class="pc-drr-tipos">
                <?php foreach ($tipos as $k => $t): $temas = Reduccion::lineas($t['temas']); ?>
                    <div class="pc-drr-tipo">
                        <div class="pc-drr-tipo__cab">
                            <span class="pc-drr-tipo__num"><?= $k + 1 ?></span>
                            <strong><?= e($t['nombre']) ?></strong>
                        </div>
                        <?php if ($temas): ?><ul><?php foreach ($temas as $tm): ?><li><?= e($tm) ?></li><?php endforeach; ?></ul><?php endif; ?>
                        <div class="pc-drr-tipo__pie">
                            <?php if ((float) $t['precio_persona'] > 0): ?><span><i class="la la-money"></i> <?= $dinero($t['precio_persona']) ?> por persona</span><?php endif; ?>
                            <?php if ($t['max_personas']): ?><span><i class="la la-users"></i> Hasta <?= (int) $t['max_personas'] ?> personas</span><?php endif; ?>
                            <a href="<?= url('reduccion/solicitar', ['tipo' => 'capacitacion', 'capacitacion' => $t['id']]) ?>" class="pc-color ml-auto">Solicitar <i class="la la-arrow-right"></i></a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="col-xl-5">
            <div class="pc-tram pc-serv pc-drr-card mb-4">
                <a href="<?= url('reduccion/solicitar', ['tipo' => 'comite']) ?>" class="pc-serv__link">
                    <span class="pc-serv__icono pc-tram__portada--c2"><i class="fas fa-users"></i></span>
                    <span class="pc-tram__body">
                        <strong class="pc-tram__titulo">Conformar un comité en mi colonia</strong>
                        <small class="pc-tram__resumen">Vecinos que se organizan para prevenir y responder ante emergencias, con el respaldo de Protección Civil.</small>
                        <span class="pc-tram__chips">
                            <span class="pc-tram__chip--ok"><i class="la la-check"></i> Sin costo</span>
                            <span><i class="la la-users"></i> Hasta <?= (int) $aj['comite_max_integrantes'] ?> integrantes</span>
                        </span>
                    </span>
                </a>
                <?php if ($reqCom): ?>
                    <details class="pc-serv__req" open>
                        <summary><i class="la la-file-text"></i> Requisitos (<?= count($reqCom) ?>)</summary>
                        <ol><?php foreach ($reqCom as $r): ?><li><?= e($r) ?></li><?php endforeach; ?></ol>
                    </details>
                <?php endif; ?>
                <a href="<?= url('reduccion/solicitar', ['tipo' => 'comite']) ?>" class="pc-tram__pie">
                    <span class="pc-tram__doc">Documento del comité validado</span>
                    <span class="pc-tram__ir">Solicitar <i class="la la-arrow-right"></i></span></a>
            </div>
        </div>
    </div>
    <p class="text-muted small mt-2 mb-5">¿Ya enviaste tu solicitud? <a href="<?= url('tramite/consulta') ?>" class="pc-color">Consulta su avance con tu folio y clave</a>.</p>
</div>
