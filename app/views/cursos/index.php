<?php
/** CURSOS (portal): catálogo. Variables: $lista, $cursante, $mis (inscripciones del cursante por curso) */
require __DIR__ . '/../portal/_encabezado.php';
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <?php require __DIR__ . '/_barra.php'; ?>

    <div class="m-portlet pc-atlas-intro">
        <div class="m-portlet__body pc-portlet-pad">
            <span class="pc-seccion__pre">Capacitación en línea</span>
            <h2 class="pc-tramites-intro__titulo">CURSOS DE PROTECCIÓN CIVIL</h2>
            <p class="mb-0">Regístrate una sola vez: te enviamos tu usuario y contraseña a tu correo. Estudia la guía de cada módulo, presenta su examen
                y al terminar recibes tu calificación. Si apruebas, la Secretaría te envía tu <strong>constancia</strong> por correo.</p>
        </div>
    </div>

    <ol class="pc-tram-pasos">
        <li><span>1</span><div><strong>Regístrate</strong><small>Recibes tu contraseña por correo</small></div></li>
        <li><span>2</span><div><strong>Estudia la guía</strong><small>De cada módulo del curso</small></div></li>
        <li><span>3</span><div><strong>Presenta el examen</strong><small>Opción múltiple, una vez por módulo</small></div></li>
        <li><span>4</span><div><strong>Recibe tu constancia</strong><small>Por correo, si apruebas</small></div></li>
    </ol>

    <?php if (!$lista): ?>
        <div class="m-portlet"><div class="m-portlet__body text-center text-muted py-5">Por el momento no hay cursos disponibles.</div></div>
    <?php endif; ?>
    <div class="row">
        <?php foreach ($lista as $k => $c): $mi = $mis[$c['id']] ?? null; ?>
            <div class="col-md-6 col-xl-4 d-flex">
                <a href="<?= url('cursos/ver', ['id' => $c['id']]) ?>" class="pc-tram pc-curso mb-4">
                    <span class="pc-tram__portada pc-tram__portada--c<?= $k % 4 ?>">
                        <i class="fas fa-graduation-cap pc-tram__icono"></i><i class="fas fa-graduation-cap pc-tram__icono-fondo" aria-hidden="true"></i>
                        <?php if ($mi): ?><span class="pc-curso__estado"><?= $mi['estatus'] === 'concluido' ? 'Concluido · ' . number_format((float) $mi['calificacion'], 1) : 'Inscrito' ?></span><?php endif; ?>
                    </span>
                    <span class="pc-tram__body">
                        <strong class="pc-tram__titulo"><?= e($c['nombre']) ?></strong>
                        <small class="pc-tram__resumen"><?= e(mb_strimwidth((string) $c['descripcion'], 0, 180, '…')) ?></small>
                        <span class="pc-tram__chips">
                            <span><i class="la la-book"></i> <?= (int) $c['modulos'] ?> módulo(s)</span>
                            <span><i class="la la-list-ol"></i> <?= (int) $c['preguntas'] ?> preguntas</span>
                            <span><i class="la la-trophy"></i> Mínimo <?= (int) $c['calificacion_minima'] ?></span>
                        </span>
                    </span>
                    <span class="pc-tram__pie"><span class="pc-tram__doc">Constancia</span><span class="pc-tram__ir"><?= $mi ? 'Continuar' : 'Ver curso' ?> <i class="la la-arrow-right"></i></span></span>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
</div>
