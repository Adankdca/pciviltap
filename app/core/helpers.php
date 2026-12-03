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

/** Módulos del panel por dirección (app/config/modulos.php) */
function modulos(): array
{
    static $m = null;
    return $m ??= require __DIR__ . '/../config/modulos.php';
}

/** Página de inicio del panel según la dirección del usuario (DIAR → bandeja, DRR → eventos) */
function inicio_panel(?array $u = null): string
{
    $u = $u ?? usuario_actual();
    if (!$u || $u['rol'] === 'admin') {
        return 'panel';
    }
    if ($u['rol'] === 'capturista') {
        return 'eventos';                       // el capturista solo registra eventos, en cualquier dirección
    }
    return modulos()[$u['direccion'] ?? '']['inicio'] ?? 'panel';
}

/** Menú del panel: el de su dirección (el capturista, solo eventos); el administrador ve todos y Usuarios */
function menu_panel(?array $u = null): array
{
    $u = $u ?? usuario_actual();
    if ($u && $u['rol'] === 'admin') {
        return array_merge(...array_column(modulos(), 'menu')) + ['usuarios' => ['Usuarios', 'flaticon-users']];
    }
    $menu = modulos()[$u['direccion'] ?? '']['menu'] ?? [];
    if (($u['rol'] ?? '') === 'capturista') {
        $menu = array_intersect_key($menu, ['eventos' => 1]);
    }
    return $menu;
}

/**
 * Limpia el HTML del editor de texto enriquecido (Quill): deja solo etiquetas de formato
 * y quita todo lo demás (scripts, estilos, eventos onclick...). Protección contra XSS.
 * Equivale a pasar el HTML por un "sanitizer" con lista blanca.
 */
function limpiar_html(?string $html): ?string
{
    $html = trim(str_replace("\u{FEFF}", '', (string) $html));   // carácter invisible que a veces deja el editor
    if ($html === '' || trim(strip_tags($html)) === '') {
        return null;
    }
    $permitidas = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'ol', 'ul', 'li', 'h2', 'h3', 'h4', 'blockquote', 'a'];
    $dom = new DOMDocument();
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="UTF-8"><div id="raiz">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    $raiz = $dom->getElementById('raiz');

    $limpiar = function (DOMNode $nodo) use (&$limpiar, $permitidas, $dom) {
        foreach (iterator_to_array($nodo->childNodes) as $hijo) {
            if ($hijo instanceof DOMElement) {
                $tag = strtolower($hijo->tagName);
                if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed'], true)) {
                    $nodo->removeChild($hijo);            // se elimina con todo su contenido
                    continue;
                }
                $limpiar($hijo);
                if (!in_array($tag, $permitidas, true)) {  // etiqueta no permitida: se conserva solo su texto
                    while ($hijo->firstChild) {
                        $nodo->insertBefore($hijo->firstChild, $hijo);
                    }
                    $nodo->removeChild($hijo);
                    continue;
                }
                $href = $tag === 'a' ? $hijo->getAttribute('href') : '';
                foreach (iterator_to_array($hijo->attributes) as $attr) {
                    $hijo->removeAttribute($attr->name);   // fuera todos los atributos (onclick, style, class...)
                }
                if ($tag === 'a' && preg_match('#^(https?://|mailto:)#i', $href)) {
                    $hijo->setAttribute('href', $href);
                    $hijo->setAttribute('target', '_blank');
                    $hijo->setAttribute('rel', 'noopener');
                }
            } elseif ($hijo instanceof DOMComment) {
                $nodo->removeChild($hijo);
            }
        }
    };
    $limpiar($raiz);

    $salida = '';
    foreach ($raiz->childNodes as $hijo) {
        $salida .= $dom->saveHTML($hijo);
    }
    return $salida;
}

/**
 * Reduce una foto si es muy grande (las de celular pesan 3-8 MB) y la endereza según su EXIF.
 * Usa GD (incluida en XAMPP). Si GD no está disponible, deja el archivo como está.
 */
function reducir_imagen(string $ruta, string $mime, int $ladoMax): void
{
    if (!function_exists('imagecreatefromjpeg')) {
        return;
    }
    $img = $mime === 'image/png' ? @imagecreatefrompng($ruta) : @imagecreatefromjpeg($ruta);
    if (!$img) {
        return;
    }
    // Fotos de celular: la orientación viene en el EXIF, no en los píxeles
    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $o = (int) (@exif_read_data($ruta)['Orientation'] ?? 1);
        $giro = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
        if ($giro) {
            $img = imagerotate($img, $giro, 0);
        }
    }
    $w = imagesx($img);
    $h = imagesy($img);
    $escala = min(1, $ladoMax / max($w, $h));
    if ($escala < 1) {
        $nueva = imagecreatetruecolor((int) round($w * $escala), (int) round($h * $escala));
        if ($mime === 'image/png') {
            imagealphablending($nueva, false);
            imagesavealpha($nueva, true);
        }
        imagecopyresampled($nueva, $img, 0, 0, 0, 0, imagesx($nueva), imagesy($nueva), $w, $h);
        imagedestroy($img);
        $img = $nueva;
    }
    $mime === 'image/png' ? imagepng($img, $ruta, 7) : imagejpeg($img, $ruta, 82);
    imagedestroy($img);
}
