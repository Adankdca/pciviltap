<?php
/**
 * Bitácora general: quién hizo qué y desde dónde.
 */
class Bitacora
{
    public static function registrar(?int $usuarioId, string $accion, ?string $detalle = null): void
    {
        Database::conectar()->prepare(
            'INSERT INTO bitacora (usuario_id, accion, detalle, ip) VALUES (:u, :a, :d, :ip)'
        )->execute([
            ':u'  => $usuarioId,
            ':a'  => $accion,
            ':d'  => $detalle !== null ? mb_substr($detalle, 0, 500) : null,
            ':ip' => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    }
}
