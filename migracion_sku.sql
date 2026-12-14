-- Ejecutar una sola vez sobre una base de datos existente.
ALTER TABLE productos
    ADD COLUMN sku VARCHAR(30) NULL AFTER nombre;

UPDATE productos
SET sku = CONCAT('SKU-', LPAD(id, 6, '0'))
WHERE sku IS NULL;

ALTER TABLE productos
    MODIFY COLUMN sku VARCHAR(30) NOT NULL,
    ADD UNIQUE KEY productos_sku_unique (sku);
