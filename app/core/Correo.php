<?php
require_once __DIR__ . '/../lib/PHPMailer/Exception.php';
require_once __DIR__ . '/../lib/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/../lib/PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;

/**
 * Envío de correos con PHPMailer (SMTP de Gmail).
 * La cuenta se configura en app/config/correo.php (plantilla: correo.ejemplo.php).
 * Sin configuración, o con modo 'registro', el correo se guarda en storage/correos/ en vez de enviarse.
 * Todo envío queda en la tabla correos_enviados.
 */
class Correo
{
    private static function config(): array
    {
        $archivo = __DIR__ . '/../config/correo.php';
        return is_file($archivo) ? require $archivo : ['modo' => 'registro', 'de_nombre' => DEPENDENCIA];
    }

    /**
     * Envía un correo con la plantilla institucional.
     * $adjuntos = [ruta absoluta => nombre visible]. Devuelve true si se envió o registró.
     */
    public static function enviar(string $para, string $asunto, string $contenidoHtml, array $adjuntos = []): bool
    {
        $cfg = self::config();
        $html = self::plantilla($asunto, $contenidoHtml);

        if (($cfg['modo'] ?? 'registro') !== 'smtp') {
            $nombre = date('Ymd_His') . '_' . preg_replace('/[^a-z0-9]+/i', '_', $para) . '.html';
            $lista = $adjuntos ? '<p><b>Adjuntos:</b> ' . htmlspecialchars(implode(', ', $adjuntos)) . '</p>' : '';
            @file_put_contents(STORAGE_PATH . '/correos/' . $nombre,
                "<p><b>Para:</b> " . htmlspecialchars($para) . "<br><b>Asunto:</b> " . htmlspecialchars($asunto) . "</p>$lista<hr>$html");
            self::bitacora($para, $asunto, 'registrado', 'Sin cuenta de correo configurada: guardado en storage/correos/' . $nombre);
            return true;
        }

        $m = new PHPMailer(true);
        try {
            $m->isSMTP();
            $m->Host = $cfg['host'];
            $m->Port = (int) $cfg['puerto'];
            $m->SMTPSecure = $cfg['seguridad'] === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
            $m->SMTPAuth = true;
            $m->Username = $cfg['usuario'];
            $m->Password = $cfg['password'];
            $m->CharSet = 'UTF-8';
            $m->Timeout = 20;
            $m->setFrom($cfg['de_correo'], $cfg['de_nombre']);
            $m->addAddress($para);
            $m->isHTML(true);
            $m->Subject = $asunto;
            $m->Body = $html;
            $m->AltBody = trim(html_entity_decode(strip_tags(str_replace(['<br>', '</p>'], "\n", $contenidoHtml)), ENT_QUOTES, 'UTF-8'));
            foreach ($adjuntos as $ruta => $nombre) {
                $m->addAttachment($ruta, $nombre);
            }
            $m->send();
            self::bitacora($para, $asunto, 'enviado', null);
            return true;
        } catch (Throwable $ex) {
            self::bitacora($para, $asunto, 'error', mb_substr($m->ErrorInfo ?: $ex->getMessage(), 0, 500));
            return false;
        }
    }

    private static function bitacora(string $para, string $asunto, string $estado, ?string $detalle): void
    {
        try {
            Database::conectar()->prepare('INSERT INTO correos_enviados (para, asunto, estado, detalle) VALUES (:p, :a, :e, :d)')
                ->execute([':p' => mb_substr($para, 0, 150), ':a' => mb_substr($asunto, 0, 255), ':e' => $estado, ':d' => $detalle]);
        } catch (Throwable $ex) {
            // el registro del envío nunca debe impedir la operación
        }
    }

    /** Plantilla HTML sencilla (estilos en línea: los clientes de correo ignoran las hojas de estilo) */
    private static function plantilla(string $titulo, string $contenido): string
    {
        $t = htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8');
        $dep = htmlspecialchars(DEPENDENCIA, ENT_QUOTES, 'UTF-8');
        $anio = date('Y');
        return <<<HTML
<div style="background:#f4f5f8;padding:24px 12px;font-family:Arial,Helvetica,sans-serif">
  <div style="max-width:600px;margin:0 auto;background:#fff;border-radius:8px;overflow:hidden">
    <div style="background:#8c1d24;color:#fff;padding:18px 24px">
      <div style="font-size:12px;letter-spacing:1px;opacity:.85">{$dep}</div>
      <div style="font-size:19px;font-weight:bold;margin-top:4px">{$t}</div>
    </div>
    <div style="padding:24px;color:#3f4047;font-size:15px;line-height:1.6">{$contenido}</div>
    <div style="padding:14px 24px;background:#fafafa;color:#9a9caa;font-size:12px">
      Este correo se envió automáticamente desde el Sistema Integral de Protección Civil (PCIVILTAP). No lo respondas.<br>© {$anio} {$dep}
    </div>
  </div>
</div>
HTML;
    }
}
