-- Script para vaciar la base de datos y dejar solo el usuario admin
-- Ejecutar este script para resetear completamente la base de datos

-- Eliminar todos los datos de las tablas (en orden para respetar foreign keys)
DELETE FROM appointments;
DELETE FROM services;
DELETE FROM vehicles;
DELETE FROM customers;
DELETE FROM users;

-- Insertar solo el usuario administrador
-- Username: admin
-- Password: admin123
-- role_id: 1 (admin)
INSERT INTO users (username, password, role_id, role, name) VALUES 
('admin', '$2y$12$nKtz8dQFRlgVD1ITy7/Y1ORG6J3ITl/MsO/cWXw2P/D/BTE9RJ72i', 1, 'admin', 'Administrador');

-- Verificar que se insertó correctamente
SELECT id, username, role, name FROM users;

