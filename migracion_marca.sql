-- Ejecutar una sola vez en la base de datos existente del hosting.
ALTER TABLE productos
    ADD COLUMN marca VARCHAR(25) NOT NULL DEFAULT 'Sin marca' AFTER nombre;
