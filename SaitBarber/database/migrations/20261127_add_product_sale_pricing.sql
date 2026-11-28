ALTER TABLE venta_detalle
    ADD COLUMN IF NOT EXISTS precio_catalogo DECIMAL(10, 2) NULL AFTER descripcion,
    ADD COLUMN IF NOT EXISTS precio_especial DECIMAL(10, 2) NULL AFTER precio_catalogo,
    ADD COLUMN IF NOT EXISTS descuento_unitario DECIMAL(10, 2) NOT NULL DEFAULT 0.00 AFTER precio_especial;

UPDATE venta_detalle
SET precio_catalogo = precio_unitario
WHERE precio_catalogo IS NULL;
