-- =====================================================================
-- PCIVILTAP · 18 · Unidades: Formato único de combustible y recorrido
--
--  * unidades: no. de serie, capacidad del tanque y tipo de combustible (datos que pide el formato).
--  * comb_formatos: una hoja del formato (fecha, gasolina o diésel, área).
--  * comb_cargas: un renglón por vehículo (hasta 8 por hoja, como el formato impreso).
--    Los datos del vehículo se copian al renglón para que la hoja no cambie si después se edita la unidad.
--  * comb_ajustes: firmantes (Elaboró, Solicitó y autorizó, Revisó, Cotejó, Autorizó), encabezado y nota.
--
-- Se puede correr más de una vez.
-- =====================================================================

SET NAMES utf8mb4;

ALTER TABLE unidades
    ADD COLUMN IF NOT EXISTS numero_serie     VARCHAR(40) NULL AFTER placas,
    ADD COLUMN IF NOT EXISTS capacidad_tanque SMALLINT UNSIGNED NULL AFTER numero_serie,
    ADD COLUMN IF NOT EXISTS combustible      ENUM('gasolina','diesel') NULL AFTER capacidad_tanque;

CREATE TABLE IF NOT EXISTS comb_formatos (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    fecha          DATE NOT NULL,
    combustible    ENUM('gasolina','diesel') NOT NULL,
    area           VARCHAR(150) NOT NULL,
    observaciones  VARCHAR(500) NULL,
    creado_por     INT NULL,
    creado_en      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_comb_fecha (fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS comb_cargas (
    id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
    formato_id         INT UNSIGNED NOT NULL,
    unidad_id          INT UNSIGNED NOT NULL,
    orden              TINYINT UNSIGNED NOT NULL DEFAULT 0,
    nombre             VARCHAR(150) NULL,
    numero_economico   VARCHAR(20) NOT NULL,
    capacidad_tanque   SMALLINT UNSIGNED NULL,
    marca              VARCHAR(100) NULL,
    modelo             VARCHAR(10) NULL,
    placas             VARCHAR(20) NULL,
    numero_serie       VARCHAR(40) NULL,
    litros_solicitados DECIMAL(8,2) NULL,
    litros_autorizados DECIMAL(8,2) NULL,
    importe            DECIMAL(10,2) NULL,
    ticket             VARCHAR(40) NULL,
    km_inicial         INT UNSIGNED NULL,
    km_final           INT UNSIGNED NULL,
    recorrido          VARCHAR(500) NULL,
    PRIMARY KEY (id),
    KEY idx_comb_unidad (unidad_id),
    CONSTRAINT fk_comb_formato FOREIGN KEY (formato_id) REFERENCES comb_formatos (id) ON DELETE CASCADE,
    CONSTRAINT fk_comb_unidad  FOREIGN KEY (unidad_id)  REFERENCES unidades (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS comb_ajustes (
    clave VARCHAR(40) NOT NULL,
    valor TEXT NULL,
    PRIMARY KEY (clave)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Valores iniciales tomados del formato vigente (se cambian en Unidades → Combustible → Firmantes y nota)
INSERT IGNORE INTO comb_ajustes (clave, valor) VALUES
('encabezado', 'OFICIALIA MAYOR\nDIRECCION DE ADQUISICIONES Y SERVICIOS\nDEPARTAMENTO DE COMBUSTIBLE Y MANTENIMIENTO VEHICULAR\nFORMATO UNICO DE COMBUSTIBLE Y RECORRIDO'),
('area',       'SECRETARIA DE PROTECCIÓN CIVIL MUNICIPAL'),
('f1_titulo', 'ELABORÓ'),               ('f1_nombre', 'ING. LUIS MARIO ZAPATA GONZALEZ'),        ('f1_cargo', 'DIRECTOR DE ADMINISTRACIÓN DE EMERGENCIA'),
('f2_titulo', 'SOLICITÓ Y AUTORIZÓ'),   ('f2_nombre', 'C. HERBERT ANTONIO ENRIQUE SCHROEDER BEJARANO'), ('f2_cargo', 'SECRETARIO DE PROTECCIÓN CIVIL MUNICIPAL'),
('f3_titulo', 'REVISÓ'),                ('f3_nombre', 'C.P. BRUNO ESPINOSA MARTINEZ'),           ('f3_cargo', 'JEFE DEL DEPTO. DE COMBUSTIBLE Y MTTO. VEHICULAR'),
('f4_titulo', 'COTEJÓ'),                ('f4_nombre', 'LIC. CARLOS ALBERTO LOPEZ TOLEDO'),       ('f4_cargo', 'DIRECTOR DE ADQUISICIONES Y SERVICIOS'),
('f5_titulo', 'AUTORIZÓ'),              ('f5_nombre', 'C.P. DAYTON VENTURA MONTECINOS'),         ('f5_cargo', 'OFICIAL MAYOR'),
('nota',       'ESTE COMBUSTIBLE FUE PROPORCIONADO EN DONACIÓN POR PEMEX EN COORDINACIÓN CON GOBIERNO DEL ESTADO MEDIANTE EL NUMERO DE CONVENIO SEINFRA/PEMEX/003/2026. Y ACUERDO DE DONACIÓN No. DAS/088/2026 CON FICHA GRS/DE/107/2026');
