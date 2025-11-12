# Serviteca (PHP + SQLite)

Aplicación sencilla para gestionar un taller/mecánica automotriz:
- **Agenda y gestión de citas** con calendario mensual, colores por estado y modales con acciones.
- **Historial de vehículo/cliente** con perfil, vehículos asociados y servicios realizados.
- **Dashboard** con KPIs, gráfico de barras y gráfico circular (TinyCharts local).

## Requisitos
- PHP 8+ con extensión PDO y SQLite habilitado.
- No requiere MySQL. La base de datos SQLite se crea automáticamente en `db/serviteca.sqlite` al primer inicio.

## Cómo ejecutar
1. Descomprime este zip en tu servidor local (XAMPP, WAMP, MAMP) o ejecuta PHP incorporado.
2. Si usas PHP incorporado:
   ```bash
   php -S localhost:8080 -t public
   ```
3. Abre `http://localhost:8080` en tu navegador.
4. La zona horaria por defecto es `America/Bogota` (ajústala en `config/config.php` si lo deseas).

## Estructura
```
serviteca/
  public/            # Punto de entrada (index.php)
  views/             # Vistas (dashboard, citas, cliente, clientes, accion)
  lib/               # Database.php (inicializa schema + seed)
  config/            # config.php
  db/                # schema.sql, seed.sql, serviteca.sqlite (se crea automáticamente)
  assets/            # CSS, JS, imágenes
```

## Notas
- Botón "Enviar recordatorio" es simulado (marca `reminder_sent=1`).
- Cambiar estado de la cita actualiza la base y vuelve a la vista.
- TinyCharts incluido localmente evita dependencias de CDN.
