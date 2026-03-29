

CREATE DATABASE IF NOT EXISTS calculadora_impuestos
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE calculadora_impuestos;

CREATE TABLE IF NOT EXISTS tipos_impuesto (
    id                  TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo              VARCHAR(20)   NOT NULL UNIQUE,      
    nombre              VARCHAR(50)   NOT NULL,
    porcentaje          DECIMAL(5,2)  NOT NULL,
    descripcion         VARCHAR(100)  NULL,
    activo              BOOLEAN       NOT NULL DEFAULT TRUE,
    created_at          DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP
);


CREATE TABLE IF NOT EXISTS temporadas (
    id                  TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo              VARCHAR(20)   NOT NULL UNIQUE,      
    nombre              VARCHAR(50)   NOT NULL,
    porcentaje_descuento DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    descripcion         VARCHAR(100)  NULL,
    activo              BOOLEAN       NOT NULL DEFAULT TRUE,
    created_at          DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
);


CREATE TABLE IF NOT EXISTS historial_calculos (
    id                      BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    
    -- Datos de entrada
    precio_unitario         DECIMAL(12,2)   NOT NULL,
    cantidad                INT UNSIGNED    NOT NULL,
    
    -- Referencias normalizadas
    tipo_impuesto_id        TINYINT UNSIGNED NOT NULL,
    temporada_id            TINYINT UNSIGNED NOT NULL,
    
    -- Valores calculados (almacenados para auditoría y velocidad)
    subtotal_bruto          DECIMAL(14,2)   NOT NULL,
    descuento_cantidad      DECIMAL(14,2)   NOT NULL DEFAULT 0.00,
    descuento_temporada     DECIMAL(14,2)   NOT NULL DEFAULT 0.00,
    total_descuentos        DECIMAL(14,2)   NOT NULL DEFAULT 0.00,
    base_imponible          DECIMAL(14,2)   NOT NULL,
    monto_impuesto          DECIMAL(14,2)   NOT NULL DEFAULT 0.00,
    total_final             DECIMAL(14,2)   NOT NULL,
    
    -- Auditoría
    fecha_calculo           DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ip_address              VARCHAR(45)     NULL,           
    user_agent              VARCHAR(255)    NULL,
    
    -- Soft delete (buena práctica)
    deleted_at              DATETIME        NULL,
    
    INDEX idx_fecha_calculo (fecha_calculo DESC),
    INDEX idx_tipo_impuesto (tipo_impuesto_id),
    INDEX idx_temporada     (temporada_id),
    INDEX idx_total_final   (total_final DESC),
    INDEX idx_deleted       (deleted_at)                     
);



-- Tipos de Impuesto
INSERT IGNORE INTO tipos_impuesto (codigo, nombre, porcentaje, descripcion) VALUES
('iva',         'IVA',                  19.00, 'Impuesto al Valor Agregado Colombia'),
('lujo',        'Impuesto al Lujo',      8.00, 'Impuesto sobre bienes de lujo'),
('importacion', 'Impuesto de Importación',15.00, 'Arancel de importación'),
('ninguno',     'Sin Impuesto',          0.00, 'Operación exenta de impuesto');

-- Temporadas / Descuentos
INSERT IGNORE INTO temporadas (codigo, nombre, porcentaje_descuento, descripcion) VALUES
('normal',      'Precio Normal',         0.00, 'Sin descuento por temporada'),
('navidad',     'Navidad',              10.00, 'Descuento especial de Navidad'),
('blackfriday', 'Black Friday',         20.00, 'Descuento Black Friday'),
('liquidacion', 'Liquidación',          30.00, 'Liquidación total de inventario');



INSERT INTO historial_calculos (
    precio_unitario, cantidad,
    tipo_impuesto_id, temporada_id,
    subtotal_bruto, descuento_cantidad, descuento_temporada, total_descuentos,
    base_imponible, monto_impuesto, total_final
) VALUES
(50000.00,  5,  1, 1, 250000.00, 0.00,     0.00,     0.00,     250000.00,  47500.00,  297500.00),   
(120000.00,12,  2, 2,1440000.00,28800.00,141120.00,169920.00,1270080.00,101606.40,1371686.40),   
(35000.00, 60,  3, 3,2100000.00,210000.00,378000.00,588000.00,1512000.00,226800.00,1738800.00),   
(15000.00,  1,  4, 1,  15000.00,     0.00,     0.00,     0.00,  15000.00,       0.00,   15000.00),   
(80000.00,110,  1, 4,8800000.00,1320000.00,2244000.00,3564000.00,5236000.00,994840.00,6230840.00); 



CREATE OR REPLACE VIEW vista_historial_completo AS
SELECT 
    h.id,
    h.precio_unitario,
    h.cantidad,
    h.subtotal_bruto,
    ti.nombre AS tipo_impuesto,
    ti.porcentaje AS porcentaje_impuesto,
    t.nombre AS temporada,
    t.porcentaje_descuento,
    h.descuento_cantidad,
    h.descuento_temporada,
    h.total_descuentos,
    h.base_imponible,
    h.monto_impuesto,
    h.total_final,
    h.fecha_calculo
FROM historial_calculos h
JOIN tipos_impuesto ti ON h.tipo_impuesto_id = ti.id
JOIN temporadas t ON h.temporada_id = t.id
WHERE h.deleted_at IS NULL
ORDER BY h.fecha_calculo DESC;