-- Ejecutar una sola vez en la base de datos existente del hosting.
ALTER TABLE productos
    ADD COLUMN categoria VARCHAR(50) NOT NULL DEFAULT '' AFTER marca;
