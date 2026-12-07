<?php /** Barra de la cuenta del cursante (portal). Variables: $cursante (null = sin sesión) */ ?>
<div class="pc-cbarra">
    <?php if (!empty($cursante)): ?>
        <span class="pc-cbarra__hola"><i class="la la-user"></i> <?= e($cursante['nombre']) ?></span>
        <a href="<?= url('cursos/mis-cursos') ?>"><i class="la la-graduation-cap"></i> Mis cursos</a>
        <a href="<?= url('cursos/cuenta') ?>"><i class="la la-key"></i> Mi cuenta</a>
        <a href="<?= url('cursos/salir') ?>"><i class="la la-sign-out"></i> Salir</a>
    <?php else: ?>
        <span class="pc-cbarra__hola">¿Ya tienes cuenta?</span>
        <a href="<?= url('cursos/acceso') ?>"><i class="la la-sign-in"></i> Entrar</a>
        <a href="<?= url('cursos/registro') ?>" class="pc-cbarra__pri"><i class="la la-user-plus"></i> Registrarme</a>
    <?php endif; ?>
</div>
