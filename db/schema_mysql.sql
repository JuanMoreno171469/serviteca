-- Base de datos: serviteca
-- Crear la base de datos primero: CREATE DATABASE serviteca;

USE serviteca;

-- Roles Table
CREATE TABLE IF NOT EXISTS roles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL UNIQUE,
  description TEXT,
  permissions TEXT, -- JSON string with permissions
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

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
);

-- Customers & Vehicles
CREATE TABLE IF NOT EXISTS customers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(100),
  phone VARCHAR(20),
  photo_url TEXT
);

CREATE TABLE IF NOT EXISTS vehicles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT NOT NULL,
  plate VARCHAR(20) NOT NULL,
  brand VARCHAR(50),
  model VARCHAR(50),
  year INT,
  FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
);

-- Services catalog (types of service)
CREATE TABLE IF NOT EXISTS service_types (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL
);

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
);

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
);

CREATE INDEX idx_appt_date ON appointments(date);

