# 🔧 Sistema de Asignación Automática de Mecánicos

## Descripción

El sistema ahora asigna automáticamente mecánicos a las citas con las siguientes reglas:

1. **Asignación Equitativa**: Los mecánicos se asignan de manera equitativa, priorizando a los que tienen menos citas.
2. **Separación de 1 hora**: Cada mecánico debe tener al menos 1 hora de separación entre citas. Si tiene una cita a las 7:00 AM, la siguiente puede ser a las 9:00 AM (2 horas después).
3. **Límite de 10 trabajos por día**: Cada mecánico puede tener máximo 10 citas por día.

## Instalación

### Paso 1: Ejecutar la Migración

Antes de usar el sistema, necesitas agregar el campo `mechanic_id` a la tabla `appointments`:

1. Abre en tu navegador: `http://localhost/serviteca/public/migrate-mechanic-id.php`
2. El script verificará si la columna existe y la agregará si es necesario.

**O manualmente en phpMyAdmin:**

```sql
ALTER TABLE appointments ADD COLUMN mechanic_id INT NULL;
ALTER TABLE appointments ADD INDEX idx_mechanic_id (mechanic_id);
ALTER TABLE appointments ADD FOREIGN KEY (mechanic_id) REFERENCES users(id) ON DELETE SET NULL;
```

### Paso 2: Verificar Mecánicos

Asegúrate de tener usuarios con rol "mecanico" (role_id = 2) en la base de datos. Puedes verificar esto en:

- `http://localhost/serviteca/public/index.php?page=usuarios`

## Funcionamiento

### Al Crear una Cita

Cuando se crea una nueva cita (desde el sistema web o WhatsApp), el sistema:

1. Busca todos los mecánicos disponibles (usuarios con role_id = 2)
2. Calcula la carga de trabajo de cada mecánico para el día seleccionado
3. Verifica que el mecánico:
   - No tenga más de 10 citas ese día
   - No tenga conflictos de tiempo (separación mínima de 1 hora)
4. Asigna al mecánico con menor carga que cumpla las restricciones
5. Si ningún mecánico está disponible, muestra un mensaje de error

### Al Modificar una Cita

Si se modifica la fecha u hora de una cita, el sistema reasigna automáticamente un mecánico según las nuevas restricciones.

### Visualización

En el calendario de citas, ahora puedes ver el nombre del mecánico asignado junto a cada cita.

## Ejemplo de Asignación

**Escenario:**
- Mecánico A: 3 citas el día (7:00, 10:00, 14:00)
- Mecánico B: 2 citas el día (8:00, 13:00)
- Nueva cita: 9:00 AM

**Resultado:**
- El sistema asignará al Mecánico B porque:
  - Tiene menos citas (2 vs 3)
  - No tiene conflicto de tiempo (su última cita antes de las 9:00 es a las 8:00, y necesita estar libre hasta las 10:00, pero la nueva cita es a las 9:00, así que hay 1 hora de separación)

## Archivos Modificados

- `lib/MechanicAssignment.php` - Nueva clase para asignación automática
- `app/views/citas.php` - Actualizado para usar asignación automática
- `lib/WhatsAppService.php` - Actualizado para asignar mecánicos en citas por WhatsApp
- `db/migration_add_mechanic_id.sql` - Script de migración SQL
- `public/migrate-mechanic-id.php` - Script web para ejecutar la migración

## Notas Importantes

- Las citas con estado "finalizada" o "cancelada" no se cuentan para la asignación
- El horario de trabajo considerado es de 7:00 AM a 6:00 PM
- Si no hay mecánicos disponibles, el sistema mostrará un mensaje de error y no permitirá crear la cita
- La asignación es automática y no se puede modificar manualmente desde la interfaz (esto puede agregarse en el futuro si es necesario)

