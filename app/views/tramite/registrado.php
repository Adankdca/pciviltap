<?php
/**
 * Fin del PASO 1: muestra folio y clave de acceso (la clave solo se ve aquí).
 * Variables: $tramite, $clave (null si recargaron la página), $pasos
 */
require __DIR__ . '/../portal/_encabezado.php';
?>

<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">

    <div class="m-portlet pc-no-imprimir">
        <div class="m-portlet__body pc-portlet-pad">
            <?php require __DIR__ . '/_pasos.php'; ?>
        </div>
    </div>

    <div class="m-portlet pc-acuse">
        <div class="m-portlet__body pc-portlet-pad">

            <div class="pc-acuse__logos">
                <img src="<?= asset('img/logos/tapachula-2024-2027.png') ?>" alt="Tapachula">
                <img src="<?= asset('img/logos/pc-tapachula.png') ?>" alt="Protección Civil Tapachula">
            </div>

            <h2 class="pc-seccion__titulo text-center mb-1">Trámite registrado</h2>
            <p class="text-center text-muted mb-4">Acuse de registro · <?= date('d/m/Y H:i', strtotime($tramite['creado_en'])) ?></p>

            <div class="pc-credenciales">
                <div class="pc-credencial">
                    <span>Folio</span>
                    <strong><?= e($tramite['folio']) ?></strong>
                </div>
                <div class="pc-credencial pc-credencial--clave">
                    <span>Clave de acceso</span>
                    <?php if ($clave): ?>
                        <strong><?= e($clave) ?></strong>
                    <?php else: ?>
                        <strong class="pc-credencial--oculta">• • • • • • • •</strong>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($clave): ?>
                <div class="alert alert-warning pc-no-imprimir">
                    <i class="la la-warning"></i>
                    <strong>Guarda tu folio y tu clave de acceso.</strong> La clave solo se muestra esta vez.
                    Imprime o guarda este acuse; los necesitarás para subir tu expediente y consultar tu trámite.
                </div>
            <?php else: ?>
                <div class="alert alert-metal pc-no-imprimir">
                    Por seguridad, la clave de acceso solo se muestra al momento del registro.
                </div>
            <?php endif; ?>

            <table class="table pc-tabla-datos">
                <tr><th>Trámite</th><td><?= e($tramite['tipo_nombre']) ?></td></tr>
                <tr><th>Solicitante</th><td><?= e($tramite['sol_nombre']) ?><?= $tramite['sol_razon_social'] ? ' · ' . e($tramite['sol_razon_social']) : '' ?></td></tr>
                <?php $txt = TramiteTipo::etiquetas(TramiteTipo::modoRegistro($tramite)); ?>
                <tr><th><?= e($txt['nombre']) ?></th><td><?= e($tramite['nombre_evento_establecimiento']) ?></td></tr>
                <tr><th>Domicilio</th><td><?= e($tramite['domicilio']) ?><?= $tramite['colonia'] ? ', ' . e($tramite['colonia']) : '' ?></td></tr>
                <?php if ($tramite['fecha_evento']): ?>
                    <tr><th><?= e($txt['fecha']) ?></th><td><?= date('d/m/Y', strtotime($tramite['fecha_evento'])) ?></td></tr>
                <?php endif; ?>
                <tr><th>Siguiente paso</th><td>Subir tu expediente con todos los requisitos en un solo archivo.</td></tr>
            </table>

            <p class="pc-acuse__consulta">
                Consulta tu trámite en <strong><?= e(BASE_URL) ?>index.php?r=tramite/consulta</strong>
            </p>

            <div class="pc-form-botones pc-no-imprimir">
                <button type="button" class="btn btn-outline-pc m-btn m-btn--pill" onclick="window.print()">
                    <i class="la la-print"></i> Imprimir acuse</button>
                <a href="<?= url('tramite/ver', ['folio' => $tramite['folio']]) ?>" class="btn btn-pc m-btn m-btn--pill">
                    Continuar: subir expediente <i class="la la-arrow-right"></i></a>
            </div>
        </div>
    </div>
</div>
