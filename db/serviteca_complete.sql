-- ============================================
-- Base de datos completa para Serviteca
-- MySQL/MariaDB
-- ============================================
-- Instrucciones:
-- 1. Abre phpMyAdmin en http://localhost/phpmyadmin
-- 2. Crea una nueva base de datos llamada "serviteca"
-- 3. Selecciona la base de datos "serviteca"
-- 4. Ve a la pestaña "Importar"
-- 5. Selecciona este archivo y haz clic en "Continuar"
-- ============================================

-- Crear base de datos si no existe
CREATE DATABASE IF NOT EXISTS serviteca CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE serviteca;

-- Roles Table
CREATE TABLE IF NOT EXISTS roles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL UNIQUE,
  description TEXT,
  permissions TEXT, -- JSON string with permissions
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default roles
INSERT IGNORE INTO roles (id, name, description, permissions) VALUES
(1, 'admin', 'Administrador del sistema', '{"all": true}'),
(2, 'mecanico', 'Mecánico - Puede ver calendario de citas', '{"view_calendar": true}'),
(3, 'cliente', 'Cliente - Puede agendar citas y ver su historial', '{"book_appointments": true, "view_own_history": true}');

-- Users & Authentication
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role_id INT DEFAULT 3, -- Default to cliente role
  role VARCHAR(50), -- Kept for backward compatibility, will be deprecated
  name VARCHAR(100) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (role_id) REFERENCES roles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Customers & Vehicles
CREATE TABLE IF NOT EXISTS customers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(100),
  phone VARCHAR(20),
  photo_url TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS vehicles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT NOT NULL,
  plate VARCHAR(20) NOT NULL,
  brand VARCHAR(50),
  model VARCHAR(50),
  year INT,
  FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Services catalog (types of service)
CREATE TABLE IF NOT EXISTS service_types (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Services performed (history)
CREATE TABLE IF NOT EXISTS services (
  id INT AUTO_INCREMENT PRIMARY KEY,
  vehicle_id INT NOT NULL,
  service_type_id INT NOT NULL,
  date DATE NOT NULL,
  technician VARCHAR(100),
  cost DECIMAL(10,2) DEFAULT 0,
  notes TEXT,
  FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE,
  FOREIGN KEY (service_type_id) REFERENCES service_types(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Appointments
CREATE TABLE IF NOT EXISTS appointments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT NOT NULL,
  vehicle_id INT NOT NULL,
  service_type_id INT NOT NULL,
  date DATE NOT NULL, -- YYYY-MM-DD
  time TIME NOT NULL, -- HH:MM
  status VARCHAR(20) NOT NULL DEFAULT 'pendiente', -- pendiente | en curso | finalizada
  reminder_sent TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
  FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE,
  FOREIGN KEY (service_type_id) REFERENCES service_types(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX idx_appt_date ON appointments(date);

-- ============================================
-- DATOS INICIALES (SEED)
-- ============================================

-- Default users
-- Password for admin: admin123
-- Password for mecanico: mecanico123
-- role_id: 1=admin, 2=mecanico, 3=cliente
INSERT IGNORE INTO users (username, password, role_id, role, name) VALUES 
('admin', '$2y$12$nKtz8dQFRlgVD1ITy7/Y1ORG6J3ITl/MsO/cWXw2P/D/BTE9RJ72i', 1, 'admin', 'Administrador'),
('mecanico', '$2y$12$uDyFHKidgRu8cjkdOBEyjuOjgW1u7T/W9Yuvts0YxgXi2OYZpTA/u', 2, 'mecanico', 'Mecánico');

INSERT IGNORE INTO service_types (name) VALUES 
('Cambio de aceite'),
('Revisión de frenos'),
('Alineación y balanceo'),
('Diagnóstico general'),
('Cambio de llantas');

INSERT IGNORE INTO customers (name, email, phone, photo_url) VALUES
('Juan Pérez', 'juan@example.com', '+57 300 000 0001', NULL),
('María Gómez', 'maria@example.com', '+57 300 000 0002', NULL),
('Carlos Ruiz', 'carlos@example.com', '+57 300 000 0003', NULL);

INSERT IGNORE INTO vehicles (customer_id, plate, brand, model, year) VALUES
(1,'ABC123','Chevrolet','Spark',2018),
(1,'XYZ789','Renault','Logan',2021),
(2,'JHG456','Mazda','3',2019),
(3,'KLM321','Toyota','Corolla',2016);

-- Past services (history)
INSERT IGNORE INTO services (vehicle_id, service_type_id, date, technician, cost, notes) VALUES
(1,1,'2025-06-10','Luis Herrera',150000.00,'Aceite 10W-40'),
(1,2,'2025-07-05','Ana Torres',200000.00,'Pastillas delanteras'),
(2,4,'2025-08-12','Pedro Díaz',120000.00,'Chequeo general'),
(3,5,'2025-08-20','Luis Herrera',900000.00,'Dos llantas nuevas'),
(4,3,'2025-09-01','Ana Torres',180000.00,'Ajuste direccional');

-- Upcoming / recent appointments
INSERT IGNORE INTO appointments (customer_id, vehicle_id, service_type_id, date, time, status) VALUES
(1,1,1,'2025-09-23','10:00:00','pendiente'),
(1,2,4,'2025-09-24','09:30:00','pendiente'),
(2,3,2,'2025-09-24','14:00:00','en curso'),
(3,4,3,'2025-09-25','11:15:00','pendiente'),
(2,3,1,'2025-09-26','16:00:00','finalizada');

