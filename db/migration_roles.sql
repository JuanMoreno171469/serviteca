-- Migration: Create roles table and update users table
-- Run this script to migrate from role TEXT to role_id INTEGER

-- Step 1: Create roles table
CREATE TABLE IF NOT EXISTS roles (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL UNIQUE,
  description TEXT,
  permissions TEXT, -- JSON string with permissions
  created_at TEXT DEFAULT CURRENT_TIMESTAMP
);

-- Step 2: Insert default roles
INSERT OR IGNORE INTO roles (id, name, description, permissions) VALUES
(1, 'admin', 'Administrador del sistema', '{"all": true}'),
(2, 'mecanico', 'Mecánico - Puede ver calendario de citas', '{"view_calendar": true}'),
(3, 'cliente', 'Cliente - Puede agendar citas y ver su historial', '{"book_appointments": true, "view_own_history": true}');

-- Step 3: Add role_id column to users table (if it doesn't exist)
-- Note: SQLite doesn't support ALTER TABLE ADD COLUMN IF NOT EXISTS, so we'll check in PHP

-- Step 4: Migrate existing role data to role_id
-- This will be done in PHP migration script

-- Step 5: After migration, the old 'role' column can be removed (optional)
-- ALTER TABLE users DROP COLUMN role;

