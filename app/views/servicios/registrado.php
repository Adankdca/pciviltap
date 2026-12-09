<?php
/** Acuse de la solicitud: folio y clave (la clave solo se ve aquí). Variables: $s, $clave */
require __DIR__ . '/../portal/_encabezado.php';
$limite = Servicio::fechaLimite($s['creado_en'], (int) $s['dias_respuesta']);
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <div class="m-portlet pc-acuse">
        <div class="m-portlet__body pc-portlet-pad">
            <div class="pc-acuse__logos">
                <img src="<?= asset('img/logos/tapachula-2024-2027.png') ?>" alt="Tapachula">
                <img src="<?= asset('img/logos/pc-tapachula.png') ?>" alt="Protección Civil Tapachula">
            </div>
            <h2 class="pc-seccion__titulo text-center mb-1">Solicitud registrada</h2>
            <p class="text-center text-muted mb-4">Dirección de Administración de la Emergencia · <?= date('d/m/Y H:i', strtotime($s['creado_en'])) ?></p>
            <div class="pc-credenciales">
                <div class="pc-credencial"><span>Folio</span><strong><?= e($s['folio']) ?></strong></div>
                <div class="pc-credencial pc-credencial--clave"><span>Clave de acceso</span>
                    <?= $clave ? '<strong>' . e($clave) . '</strong>' : '<strong class="pc-credencial--oculta">• • • • • • • •</strong>' ?></div>
            </div>
            <?php if ($clave): ?>
                <div class="alert alert-warning pc-no-imprimir"><i class="la la-warning"></i> <strong>Guarda tu folio y tu clave de acceso.</strong>
                    La clave solo se muestra esta vez<?= $s['sol_correo'] ? ' (también te la enviamos a ' . e($s['sol_correo']) . ')' : '' ?>.</div>
            <?php endif; ?>
            <?php require __DIR__ . '/_datos.php'; ?>
            <div class="alert alert-metal"><i class="la la-clock-o"></i> Te daremos respuesta a más tardar el
                <strong><?= e(fecha_larga($limite)) ?></strong><?= $s['flujo'] === 'poda' ? ' con la fecha de la verificación.' : '.' ?></div>
            <p class="pc-acuse__consulta">Consulta el avance en <strong><?= e(BASE_URL) ?>index.php?r=tramite/consulta</strong></p>
            <div class="pc-form-botones pc-no-imprimir">
                <button type="button" class="btn btn-outline-pc m-btn m-btn--pill" onclick="window.print()"><i class="la la-print"></i> Imprimir acuse</button>
                <a href="<?= url('servicios/ver', ['folio' => $s['folio']]) ?>" class="btn btn-pc m-btn m-btn--pill">Ver mi solicitud <i class="la la-arrow-right"></i></a>
            </div>
        </div>
    </div>
</div>
