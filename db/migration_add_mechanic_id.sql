-- Migración: Agregar campo mechanic_id a la tabla appointments
-- Compatible con MySQL y SQLite

-- Para MySQL
ALTER TABLE appointments 
ADD COLUMN mechanic_id INT NULL,
ADD INDEX idx_mechanic_id (mechanic_id),
ADD FOREIGN KEY (mechanic_id) REFERENCES users(id) ON DELETE SET NULL;

-- Para SQLite (ejecutar solo si usas SQLite)
-- Nota: SQLite no soporta ALTER TABLE ADD COLUMN con FOREIGN KEY directamente
-- Si usas SQLite, ejecuta esto:
-- ALTER TABLE appointments ADD COLUMN mechanic_id INTEGER;

