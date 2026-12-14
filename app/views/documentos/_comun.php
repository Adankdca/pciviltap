<?php
/**
 * Funciones de presentación del explorador (portal y panel).
 *   $docIcono($ext)        → clases del ícono y familia del archivo
 *   $docMeta($carpeta)     → "3 carpetas · 12 archivos · 125 MB"
 *   $docRutaTexto($arbol, $carpetaId) → "Actas Sesiones Ordinarias › V Sesión Fiestas Patrias › Anexos"
 */
$docIcono = function (string $ext): array {
    $fam = Documento::FAMILIAS[strtolower($ext)] ?? ['otro', strtoupper($ext)];
    $ico = ['pdf' => 'fa-file-pdf', 'word' => 'fa-file-word', 'excel' => 'fa-file-excel', 'ppt' => 'fa-file-powerpoint', 'img' => 'fa-file-image'][$fam[0]] ?? 'fa-file';
    return ['far ' . $ico, $fam[0], $fam[1]];
};
$docMeta = function (array $c): string {
    $p = [];
    if ($c['sub_total']) $p[] = $c['sub_total'] . ' carpeta' . ($c['sub_total'] === 1 ? '' : 's');
    $p[] = $c['arch_total'] ? $c['arch_total'] . ' archivo' . ($c['arch_total'] === 1 ? '' : 's') : 'Sin archivos todavía';
    if ($c['bytes_total']) $p[] = Documento::tamano((int) $c['bytes_total']);
    return implode(' · ', $p);
};
$docRutaTexto = function (array $arbol, int $carpetaId): string {
    return implode(' › ', array_column(Documento::ruta($arbol, $carpetaId), 'nombre'));
};
