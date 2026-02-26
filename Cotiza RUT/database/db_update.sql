-- db_update.sql
-- Script de actualización para convertir el sistema de cotizaciones en un mini-ERP

USE cotizaciones;

-- 1. Tabla de Configuración de la Empresa
CREATE TABLE IF NOT EXISTS empresa (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    rut VARCHAR(20) NOT NULL,
    giro VARCHAR(150) NOT NULL,
    direccion VARCHAR(255) NOT NULL,
    email VARCHAR(100) NOT NULL,
    sitio_web VARCHAR(255) NULL,
    telefono VARCHAR(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insertar empresa por defecto (Ataria Technology) si no existe
INSERT INTO empresa (nombre, rut, giro, direccion, email, sitio_web, telefono)
SELECT * FROM (SELECT 'ATARIA TECHNOLOGY' as nombre, '77.593.723-8' as rut, 'Desarrollo de Software y Asesorías' as giro, 'La Concepción #81 Of 214, Providencia, RM' as direccion, 'ventas@atariatechnology.com' as email, 'www.atariatechnology.com' as sitio_web, '+56 9 1234 5678' as telefono) AS tmp
WHERE NOT EXISTS (
    SELECT nombre FROM empresa WHERE rut = '77.593.723-8'
) LIMIT 1;

-- 2. Tabla de Clientes Frecuentes
CREATE TABLE IF NOT EXISTS clientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    rut VARCHAR(20) NOT NULL UNIQUE,
    nombre VARCHAR(150) NOT NULL,
    giro VARCHAR(150) NULL,
    direccion VARCHAR(255) NULL,
    email VARCHAR(100) NULL,
    telefono VARCHAR(50) NULL,
    contacto_nombre VARCHAR(100) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabla de Productos (Inventario)
CREATE TABLE IF NOT EXISTS productos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(50) NULL UNIQUE,
    nombre VARCHAR(150) NOT NULL,
    precio DECIMAL(10,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Actualizar tabla cotizaciones para almacenar fotos estáticas del cliente
-- Añadimos columnas si no existen (MariaDB / MySQL >= 5.0)
-- Nota: En un entorno real puro sin scripts avanzados, se ejecutan directo. 
-- Aquí las ponemos en sentencias alter.
ALTER TABLE cotizaciones 
ADD COLUMN IF NOT EXISTS direccion VARCHAR(255) NULL AFTER giro,
ADD COLUMN IF NOT EXISTS email VARCHAR(100) NULL AFTER direccion,
ADD COLUMN IF NOT EXISTS telefono VARCHAR(50) NULL AFTER email,
ADD COLUMN IF NOT EXISTS contacto VARCHAR(100) NULL AFTER telefono,
ADD COLUMN IF NOT EXISTS estado ENUM('Pendiente', 'Aceptada', 'Rechazada') NOT NULL DEFAULT 'Pendiente' AFTER contacto;
