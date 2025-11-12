-- Seed data for MySQL
USE serviteca;

-- Default users
-- Password for admin: admin123
-- Password for mecanico: mecanico123
-- role_id: 1=admin, 2=mecanico, 3=cliente
INSERT INTO users (username, password, role_id, role, name) VALUES 
('admin', '$2y$12$nKtz8dQFRlgVD1ITy7/Y1ORG6J3ITl/MsO/cWXw2P/D/BTE9RJ72i', 1, 'admin', 'Administrador'),
('mecanico', '$2y$12$uDyFHKidgRu8cjkdOBEyjuOjgW1u7T/W9Yuvts0YxgXi2OYZpTA/u', 2, 'mecanico', 'Mecánico');

INSERT INTO service_types (name) VALUES 
('Cambio de aceite'),
('Revisión de frenos'),
('Alineación y balanceo'),
('Diagnóstico general'),
('Cambio de llantas');

INSERT INTO customers (name, email, phone, photo_url) VALUES
('Juan Pérez', 'juan@example.com', '+57 300 000 0001', NULL),
('María Gómez', 'maria@example.com', '+57 300 000 0002', NULL),
('Carlos Ruiz', 'carlos@example.com', '+57 300 000 0003', NULL);

INSERT INTO vehicles (customer_id, plate, brand, model, year) VALUES
(1,'ABC123','Chevrolet','Spark',2018),
(1,'XYZ789','Renault','Logan',2021),
(2,'JHG456','Mazda','3',2019),
(3,'KLM321','Toyota','Corolla',2016);

-- Past services (history)
INSERT INTO services (vehicle_id, service_type_id, date, technician, cost, notes) VALUES
(1,1,'2025-06-10','Luis Herrera',150000.00,'Aceite 10W-40'),
(1,2,'2025-07-05','Ana Torres',200000.00,'Pastillas delanteras'),
(2,4,'2025-08-12','Pedro Díaz',120000.00,'Chequeo general'),
(3,5,'2025-08-20','Luis Herrera',900000.00,'Dos llantas nuevas'),
(4,3,'2025-09-01','Ana Torres',180000.00,'Ajuste direccional');

-- Upcoming / recent appointments
INSERT INTO appointments (customer_id, vehicle_id, service_type_id, date, time, status) VALUES
(1,1,1,'2025-09-23','10:00:00','pendiente'),
(1,2,4,'2025-09-24','09:30:00','pendiente'),
(2,3,2,'2025-09-24','14:00:00','en curso'),
(3,4,3,'2025-09-25','11:15:00','pendiente'),
(2,3,1,'2025-09-26','16:00:00','finalizada');

