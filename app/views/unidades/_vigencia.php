<?php
/** Muestra una fecha de vigencia con su semáforo. Uso: $vig = fn(?string $fecha) => ... (se define al incluir) */
$vig = function (?string $fecha): string {
    $st = Unidad::vigencia($fecha);
    if (!$st) return '<span class="text-muted">—</span>';
    $txt = date('d/m/Y', strtotime($fecha));
    return $st === 'vigente' ? $txt
        : '<span class="m-badge m-badge--' . ($st === 'vencido' ? 'danger' : 'warning') . ' m-badge--wide">' . $txt . ($st === 'vencido' ? ' · vencida' : ' · por vencer') . '</span>';
};
