
USE ecoloop;

ALTER TABLE recoleccion
    ADD COLUMN IF NOT EXISTS foto VARCHAR(255) NULL AFTER observaciones;
