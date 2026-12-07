<?php
/** Cursos del cursante con su avance. Variables: $lista, $cursante */
require __DIR__ . '/../portal/_encabezado.php';
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <?php require __DIR__ . '/_barra.php'; ?>
    <?php if (!$lista): ?>
        <div class="m-portlet"><div class="m-portlet__body text-center py-5">
            <p class="text-muted">Aún no te inscribes a ningún curso.</p>
            <a href="<?= url('cursos') ?>" class="btn btn-pc m-btn m-btn--pill">Ver cursos disponibles</a></div></div>
    <?php endif; ?>
    <div class="row">
        <?php foreach ($lista as $m): $tot = max(1, (int) $m['modulos']); $hechos = min($tot, (int) $m['presentados']); $fin = $m['estatus'] === 'concluido'; ?>
            <div class="col-md-6 col-xl-4 d-flex">
                <a href="<?= url('cursos/estudiar', ['id' => $m['id']]) ?>" class="pc-tram pc-curso mb-4">
                    <span class="pc-tram__body">
                        <strong class="pc-tram__titulo"><?= e($m['curso']) ?></strong>
                        <?php if ($fin): ?>
                            <span class="pc-curso__final <?= (int) $m['aprobado'] ? 'ok' : 'no' ?>">
                                <b><?= number_format((float) $m['calificacion'], 1) ?></b> <?= (int) $m['aprobado'] ? 'Aprobado' : 'No aprobado' ?></span>
                            <small><?= $m['certificado'] ? 'Tu constancia está lista para descargar.' : ((int) $m['aprobado'] ? 'La Secretaría te enviará tu constancia por correo.' : 'Mínimo para aprobar: ' . (int) $m['calificacion_minima']) ?></small>
                        <?php else: ?>
                            <small><?= $hechos ?> de <?= $tot ?> examen(es) presentados</small>
                            <span class="pc-avance"><span style="width:<?= round($hechos * 100 / $tot) ?>%"></span></span>
                        <?php endif; ?>
                    </span>
                    <span class="pc-tram__pie"><span class="pc-tram__doc">Inscrito el <?= date('d/m/Y', strtotime($m['inscrito_en'])) ?></span>
                        <span class="pc-tram__ir"><?= $fin ? 'Ver resultado' : 'Continuar' ?> <i class="la la-arrow-right"></i></span></span>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
</div>
