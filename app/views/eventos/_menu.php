<?php
/**
 * Pestañas del módulo de eventos y nombre de la dirección que se está viendo.
 * Variables: $tab (tablero | lista | nuevo | tipos), $qdir, $puedeTipos, $nombreDir, $puedeCapturar (opcional)
 */
$tabsEv = [
    'tablero' => ['eventos',       'flaticon-analytics', 'Tablero'],
    'lista'   => ['eventos/lista', 'flaticon-list-1',    'Comunicados registrados'],
];
if ($puedeCapturar ?? true) $tabsEv['nuevo'] = ['eventos/nuevo', 'flaticon-add', 'Registrar comunicado'];
if ($puedeTipos)            $tabsEv['tipos'] = ['eventos/tipos', 'flaticon-interface-9', 'Tipos de comunicado'];
?>
<div class="pc-ev-menu">
    <span class="pc-ev-menu__dir"><i class="flaticon-network"></i> <?= e($nombreDir) ?></span>
    <nav class="pc-ev-menu__tabs">
        <?php foreach ($tabsEv as $tabClave => [$tabRuta, $tabIcono, $tabTexto]): /* nombres propios: este archivo comparte variables con la vista */ ?>
            <a href="<?= url($tabRuta, $qdir) ?>" class="<?= ($tab ?? '') === $tabClave ? 'activa' : '' ?>"><i class="<?= $tabIcono ?>"></i> <?= e($tabTexto) ?></a>
        <?php endforeach; ?>
    </nav>
</div>
