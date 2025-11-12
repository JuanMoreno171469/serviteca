# Instrucciones para Importar la Base de Datos a MySQL/MariaDB

## Paso 1: Crear la Base de Datos en phpMyAdmin

1. Abre phpMyAdmin en: `http://localhost/phpmyadmin`
2. Haz clic en "Nuevo" o "New" en el menú lateral
3. En "Nombre de la base de datos", escribe: `serviteca`
4. Selecciona la intercalación: `utf8mb4_unicode_ci`
5. Haz clic en "Crear" o "Create"

## Paso 2: Importar el Archivo SQL

1. Selecciona la base de datos `serviteca` en el menú lateral
2. Ve a la pestaña "Importar" o "Import"
3. Haz clic en "Elegir archivo" o "Choose File"
4. Selecciona el archivo: `db/serviteca_complete.sql`
5. Asegúrate de que:
   - Formato: SQL
   - Intercalación: utf8mb4_unicode_ci
6. Haz clic en "Continuar" o "Go"

## Paso 3: Verificar la Importación

1. En el menú lateral, expande la base de datos `serviteca`
2. Deberías ver las siguientes tablas:
   - `roles`
   - `users`
   - `customers`
   - `vehicles`
   - `service_types`
   - `services`
   - `appointments`

## Paso 4: Verificar los Usuarios

1. Haz clic en la tabla `users`
2. Deberías ver al menos 2 usuarios:
   - **admin** (password: admin123)
   - **mecanico** (password: mecanico123)

## Credenciales por Defecto

- **Usuario Admin:**
  - Username: `admin`
  - Password: `admin123`

- **Usuario Mecánico:**
  - Username: `mecanico`
  - Password: `mecanico123`

## Configuración del Sistema

El sistema ya está configurado para usar MySQL. La configuración está en:
- `config/config.php` - Configuración de la base de datos
- `lib/Database.php` - Clase de conexión

Si necesitas cambiar las credenciales de MySQL, edita `config/config.php`:

```php
'db_host' => 'localhost',
'db_name' => 'serviteca',
'db_user' => 'root',
'db_pass' => '', // Tu contraseña de MySQL aquí
```

## Solución de Problemas

### Error: "Access denied for user 'root'@'localhost'"
- Verifica que MySQL esté corriendo en XAMPP
- Verifica las credenciales en `config/config.php`

### Error: "Unknown database 'serviteca'"
- Asegúrate de haber creado la base de datos primero
- O importa el archivo SQL que crea la base de datos automáticamente

### Error: "Table already exists"
- Elimina las tablas existentes o la base de datos completa
- Vuelve a importar el archivo SQL

