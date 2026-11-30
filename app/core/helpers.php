<?php
// Funciones de ayuda usadas en todo el sistema

/** Escapa texto para imprimirlo en HTML (protección XSS). Úsala SIEMPRE al imprimir datos. */
function e(?string $texto): string
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES, 'UTF-8');
}

/** Genera una URL interna: url('tickets/ver', ['id' => 5]) */
function url(string $ruta, array $params = []): string
{
    $params = ['r' => $ruta] + $params;
    return BASE_URL . 'index.php?' . http_build_query($params);
}

/** Token CSRF: evita que otro sitio envíe formularios en nombre del usuario */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_campo(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function verificar_csrf(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Solicitud no válida (CSRF).');
    }
}

/** Mensajes de una sola vez (como TempData en MVC) */
function flash(string $tipo, string $mensaje): void
{
    $_SESSION['flash'] = ['tipo' => $tipo, 'mensaje' => $mensaje];
}

function obtener_flash(): ?array
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function usuario_actual(): ?array
{
    return $_SESSION['usuario'] ?? null;
}

/** Ruta a un archivo de public/assets: asset('img/logos/dae.png') */
function asset(string $ruta): string
{
    $ruta = ltrim($ruta, '/');
    // Agrega la fecha de modificación (?v=...) para que el navegador descargue
    // la versión nueva del archivo cada vez que cambie, en lugar de usar la de caché.
    $archivo = __DIR__ . '/../../public/assets/' . $ruta;
    $version = is_file($archivo) ? '?v=' . filemtime($archivo) : '';
    return BASE_URL . 'assets/' . $ruta . $version;
}

/** Contenido del portal (app/config/portal.php), se carga una sola vez */
function portal(?string $clave = null)
{
    static $datos = null;
    if ($datos === null) {
        $datos = require __DIR__ . '/../config/portal.php';
    }
    return $clave === null ? $datos : ($datos[$clave] ?? []);
}

/** Fecha en español: fecha_larga('2026-12-14 10:00') → "lunes 14 de diciembre de 2026" */
function fecha_larga(string $fecha): string
{
    $dias  = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
    $meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto',
              'septiembre', 'octubre', 'noviembre', 'diciembre'];
    $t = strtotime($fecha);
    return $dias[(int) date('w', $t)] . ' ' . date('j', $t) . ' de ' . $meses[(int) date('n', $t) - 1] . ' de ' . date('Y', $t);
}
