-- =====================================================================
-- EcoLoop - Esquema de base de datos (MySQL / MariaDB)
-- Gestión, clasificación y trazabilidad de residuos sólidos
-- UDI - Sede Barrancabermeja - Área de Bienestar Universitario
-- Base de datos normalizada (3NF)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS ecoloop
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE ecoloop;

-- ---------------------------------------------------------------------
-- Tabla: rol  (catálogo de roles del sistema)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS rol (
    id_rol      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre      VARCHAR(60)  NOT NULL UNIQUE,
    descripcion VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tabla: usuario  (cuentas de acceso al sistema)
-- La contraseña se almacena en TEXTO PLANO (sin hash), visible en phpMyAdmin
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS usuario (
    id_usuario    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre        VARCHAR(80)  NOT NULL,
    apellido      VARCHAR(80)  NOT NULL,
    correo        VARCHAR(120) NOT NULL UNIQUE,
    username      VARCHAR(50)  NOT NULL UNIQUE,
    password      VARCHAR(255) NOT NULL,
    id_rol        INT UNSIGNED NOT NULL,
    estado        ENUM('activo','inactivo') NOT NULL DEFAULT 'activo',
    creado_en     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_usuario_rol FOREIGN KEY (id_rol) REFERENCES rol(id_rol)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tabla: tipo_material  (catálogo dinámico de materiales residuos)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tipo_material (
    id_material INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre      VARCHAR(80) NOT NULL,
    categoria   ENUM('aprovechable','no_aprovechable','organico') NOT NULL,
    unidad      ENUM('kg','l') NOT NULL DEFAULT 'kg',
    activo      TINYINT(1) NOT NULL DEFAULT 1,
    creado_en   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tabla: zona  (catálogo dinámico de zonas / dependencias del campus)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS zona (
    id_zona      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre       VARCHAR(100) NOT NULL,
    dependencia  VARCHAR(120) NULL,
    activo       TINYINT(1) NOT NULL DEFAULT 1,
    creado_en    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tabla: recoleccion  (registro de recolecciones en el centro de acopio)
-- Los registros NUNCA se eliminan físicamente: se marcan como
-- 'corregido' o 'anulado' (borrado lógico) para trazabilidad total.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS recoleccion (
    id_recoleccion      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_usuario          INT UNSIGNED NOT NULL,           -- responsable del registro
    id_material         INT UNSIGNED NOT NULL,
    id_zona             INT UNSIGNED NOT NULL,
    cantidad            DECIMAL(10,2) NOT NULL,          -- siempre > 0
    unidad              ENUM('kg','l') NOT NULL DEFAULT 'kg',
    observaciones       TEXT NULL,
    foto                VARCHAR(255) NULL,               -- ruta relativa de la foto de evidencia (public/uploads/recolecciones)
    fecha               DATE NOT NULL,                   -- asignada por el servidor
    hora                TIME NOT NULL,                   -- asignada por el servidor
    estado              ENUM('activo','corregido','anulado') NOT NULL DEFAULT 'activo',
    modificado_por      INT UNSIGNED NULL,               -- usuario que corrigió/anuló
    motivo_cambio       VARCHAR(255) NULL,               -- motivo de la corrección/anulación
    fecha_modificacion  DATETIME NULL,
    creado_en           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_rec_usuario FOREIGN KEY (id_usuario)   REFERENCES usuario(id_usuario),
    CONSTRAINT fk_rec_material FOREIGN KEY (id_material) REFERENCES tipo_material(id_material),
    CONSTRAINT fk_rec_zona    FOREIGN KEY (id_zona)      REFERENCES zona(id_zona),
    CONSTRAINT fk_rec_modif   FOREIGN KEY (modificado_por) REFERENCES usuario(id_usuario),
    CONSTRAINT chk_cantidad CHECK (cantidad > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX idx_rec_fecha   ON recoleccion (fecha);
CREATE INDEX idx_rec_zona    ON recoleccion (id_zona);
CREATE INDEX idx_rec_material ON recoleccion (id_material);
CREATE INDEX idx_rec_usuario ON recoleccion (id_usuario);
CREATE INDEX idx_rec_estado  ON recoleccion (estado);

-- ---------------------------------------------------------------------
-- Tabla: auditoria  (bitácora de auditoría de acciones del sistema)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS auditoria (
    id_auditoria    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_usuario      INT UNSIGNED NULL,
    accion          VARCHAR(60)  NOT NULL,   -- LOGIN, CREAR_RECOLECCION, CORREGIR, ANULAR, etc.
    tabla_afectada  VARCHAR(60)  NULL,
    registro_id     INT UNSIGNED NULL,
    detalle         TEXT NULL,
    fecha_hora      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_aud_usuario FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX idx_aud_fecha ON auditoria (fecha_hora);
CREATE INDEX idx_aud_accion ON auditoria (accion);
