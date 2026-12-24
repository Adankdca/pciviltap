-- =====================================================================
-- PCIVILTAP · 19 · Datos de facturación para la orden de pago
--
-- Cuando el área envía los datos para pagar en Tesorería, el solicitante puede marcar "Requiere factura"
-- y capturar RFC, nombre o razón social, tipo de persona, domicilio y su constancia de situación fiscal (PDF).
-- Esos datos salen en la orden de pago que imprime para llevar a Tesorería.
-- Una fila por solicitud de cualquier módulo: tramite (DIAR), servicio (DAE), drr (DRR).
-- Se puede correr más de una vez.
-- =====================================================================
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS facturacion (
    modulo         VARCHAR(15) NOT NULL,
    solicitud_id   INT UNSIGNED NOT NULL,
    requiere       TINYINT(1) NOT NULL DEFAULT 0,
    persona        ENUM('fisica','moral') NULL,
    rfc            VARCHAR(13) NULL,
    razon_social   VARCHAR(250) NULL,
    domicilio      VARCHAR(500) NULL,
    csf_archivo    VARCHAR(255) NULL,
    csf_nombre     VARCHAR(255) NULL,
    actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (modulo, solicitud_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
