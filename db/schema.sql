
-- Roles Table
CREATE TABLE IF NOT EXISTS roles (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL UNIQUE,
  description TEXT,
  permissions TEXT, -- JSON string with permissions
  created_at TEXT DEFAULT CURRENT_TIMESTAMP
);

-- Insert default roles
INSERT OR IGNORE INTO roles (id, name, description, permissions) VALUES
(1, 'admin', 'Administrador del sistema', '{"all": true}'),
(2, 'mecanico', 'Mecánico - Puede ver calendario de citas', '{"view_calendar": true}'),
(3, 'cliente', 'Cliente - Puede agendar citas y ver su historial', '{"book_appointments": true, "view_own_history": true}');

-- Users & Authentication
CREATE TABLE IF NOT EXISTS users (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  username TEXT NOT NULL UNIQUE,
  password TEXT NOT NULL,
  role_id INTEGER DEFAULT 3, -- Default to cliente role
  role TEXT, -- Kept for backward compatibility, will be deprecated
  name TEXT NOT NULL,
  created_at TEXT DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (role_id) REFERENCES roles(id)
);

-- Customers & Vehicles
CREATE TABLE IF NOT EXISTS customers (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  email TEXT,
  phone TEXT,
  photo_url TEXT
);
CREATE TABLE IF NOT EXISTS vehicles (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  customer_id INTEGER NOT NULL,
  plate TEXT NOT NULL,
  brand TEXT,
  model TEXT,
  year INTEGER,
  FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
);
-- Services catalog (types of service)
CREATE TABLE IF NOT EXISTS service_types (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL
);
-- Services performed (history)
CREATE TABLE IF NOT EXISTS services (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  vehicle_id INTEGER NOT NULL,
  service_type_id INTEGER NOT NULL,
  date TEXT NOT NULL,
  technician TEXT,
  cost REAL DEFAULT 0,
  notes TEXT,
  FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE,
  FOREIGN KEY (service_type_id) REFERENCES service_types(id)
);
-- Appointments
CREATE TABLE IF NOT EXISTS appointments (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  customer_id INTEGER NOT NULL,
  vehicle_id INTEGER NOT NULL,
  service_type_id INTEGER NOT NULL,
  date TEXT NOT NULL, -- YYYY-MM-DD
  time TEXT NOT NULL, -- HH:MM
  status TEXT NOT NULL DEFAULT 'pendiente', -- pendiente | en curso | finalizada
  reminder_sent INTEGER NOT NULL DEFAULT 0,
  FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
  FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE,
  FOREIGN KEY (service_type_id) REFERENCES service_types(id)
);
CREATE INDEX IF NOT EXISTS idx_appt_date ON appointments(date);
