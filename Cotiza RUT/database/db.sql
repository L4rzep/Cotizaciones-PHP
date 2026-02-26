-- db.sql
-- Script para generar la base de datos y la tabla única 'cotizaciones'
-- Se asume el uso de UTF-8 para evitar problemas con tildes y eñes

CREATE DATABASE IF NOT EXISTS cotizaciones DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cotizaciones;

CREATE TABLE IF NOT EXISTS cotizaciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero_cotizacion VARCHAR(50) NOT NULL,
    tipo_cliente VARCHAR(20) NOT NULL DEFAULT 'Persona Natural',
    rut_cliente VARCHAR(15) NOT NULL,
    nombre_cliente VARCHAR(100) NOT NULL,
    giro VARCHAR(100) NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    iva DECIMAL(10,2) NOT NULL, -- 19%
    total DECIMAL(10,2) NOT NULL,
    fecha DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cotizaciones_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cotizacion_id INT NOT NULL,
    producto VARCHAR(150) NOT NULL,
    cantidad INT NOT NULL,
    precio DECIMAL(10,2) NOT NULL,
    subtotal_item DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (cotizacion_id) REFERENCES cotizaciones(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de Usuarios para el Sistema de Autenticación
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL, -- Suficiente para albergar hashes generados por password_hash()
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insertar Usuario Administrador por Defecto
-- El hash a continuación es generado por password_hash('123456', PASSWORD_DEFAULT) en PHP
-- Nota: En Producción, NUNCA ingreses contraseñas en texto plano '123456'. Siempre usa su HASH.
INSERT IGNORE INTO usuarios (nombre, email, password) VALUES 
('Administrador', 'admin@sistema.com', '$2y$10$g0b5T.H5uYy4G8sV4iHwPe6Wtz9tUxyZ38gXg7m322R.Dk5t3qj.O');

