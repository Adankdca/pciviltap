<?php
/** Inicio de sesión del cursante y recuperación de contraseña. Variables: $error, $correo, $aviso, $cursoId */
require __DIR__ . '/../portal/_encabezado.php';
?>
<div class="m-container m-container--responsive m-container--xxl m-page__container pc-contenido">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-5">
            <?php if ($aviso): ?>
                <div class="alert alert-success">Tu cuenta quedó registrada. Te enviamos tu contraseña a <strong><?= e($aviso) ?></strong>; revisa también la carpeta de spam.</div>
            <?php endif; ?>
            <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
            <form method="post" action="<?= url('cursos/acceso') ?>" class="m-portlet">
                <div class="m-portlet__body pc-portlet-pad">
                    <?= csrf_campo() ?><?php if ($cursoId): ?><input type="hidden" name="curso" value="<?= (int) $cursoId ?>"><?php endif; ?>
                    <h4 class="pc-subtitulo mt-0">Entrar a mis cursos</h4>
                    <div class="form-group"><label>Correo electrónico</label>
                        <input type="email" name="correo" value="<?= e($correo) ?>" class="form-control m-input" required autocomplete="username"></div>
                    <div class="form-group"><label>Contraseña</label>
                        <input type="password" name="password" class="form-control m-input" required autocomplete="current-password"></div>
                    <button class="btn btn-pc m-btn m-btn--pill btn-block"><i class="la la-sign-in"></i> Entrar</button>
                    <p class="text-center mt-3 mb-0">¿No tienes cuenta? <a href="<?= url('cursos/registro', $cursoId ? ['curso' => $cursoId] : []) ?>" class="pc-color">Regístrate</a></p>
                </div>
            </form>
            <details class="m-portlet pc-recuperar">
                <summary class="pc-portlet-pad">¿Olvidaste tu contraseña?</summary>
                <form method="post" action="<?= url('cursos/recuperar') ?>" class="pc-portlet-pad pt-0">
                    <?= csrf_campo() ?>
                    <p class="text-muted small">Escribe tu correo y te enviaremos una contraseña nueva.</p>
                    <div class="d-flex"><input type="email" name="correo" class="form-control m-input mr-2" required placeholder="tu@correo.com">
                        <button class="btn btn-outline-pc m-btn m-btn--pill text-nowrap">Enviar</button></div>
                </form>
            </details>
        </div>
    </div>
</div>
