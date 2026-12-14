<?php
/**
 * Árbol de carpetas (recursivo). Abre las ramas que llevan a la carpeta actual.
 * Variables: $arbol, $actual (o null), $migas, $docUrl (fn(int $id): string)
 */
$abiertas = array_flip(array_map('intval', array_column($migas, 'id')));
$pintar = function (array $ids, int $nivel) use (&$pintar, $arbol, $actual, $abiertas, $docUrl) {
    echo '<ul class="pc-arbol__nivel">';
    foreach ($ids as $id) {
        $c = $arbol[$id];
        $esActual = $actual && (int) $actual['id'] === $id;
        $abierta = isset($abiertas[$id]);
        $link = '<a href="' . e($docUrl($id)) . '" class="pc-arbol__link' . ($esActual ? ' pc-arbol__link--actual' : '') . '"'
              . ($esActual ? ' aria-current="page"' : '') . ' title="' . e($c['nombre']) . '">'
              . '<i class="fas fa-folder' . ($abierta ? '-open' : '') . '"></i><span>' . e($c['nombre']) . '</span>'
              . ($c['arch_total'] ? '<small>' . (int) $c['arch_total'] . '</small>' : '') . '</a>';
        if ($c['hijas']) {
            echo '<li><details' . ($abierta ? ' open' : '') . '><summary><i class="la la-angle-right pc-arbol__flecha"></i>' . $link . '</summary>';
            $pintar($c['hijas'], $nivel + 1);
            echo '</details></li>';
        } else {
            echo '<li><span class="pc-arbol__sin"></span>' . $link . '</li>';
        }
    }
    echo '</ul>';
};
$pintar(Documento::raices($arbol), 0);
