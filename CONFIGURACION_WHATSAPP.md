# 📱 Guía de Configuración WhatsApp - Paso a Paso

## 🎯 Configuración para Pruebas con Tu Número Personal (+57 3133095601)

### Paso 1: Crear Cuenta en Twilio (GRATIS)

1. **Ve a:** https://www.twilio.com/try-twilio
2. **Crea una cuenta gratuita** (tiene $15.50 USD de crédito para pruebas)
3. **Verifica tu email** cuando te lo soliciten
4. **Confirma tu número de teléfono** (puede ser tu número +57 3133095601)

### Paso 2: Obtener Credenciales de Twilio

1. Una vez dentro del dashboard de Twilio, verás:
   - **Account SID** (ejemplo: `ACxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx`)
   - **Auth Token** (haz clic en "Show" para verlo)

2. **Guarda estos valores**, los necesitarás en el siguiente paso

### Paso 3: Configurar WhatsApp Sandbox

1. En el dashboard de Twilio, busca en el menú:
   - **Messaging** → **Try it out** → **Send a WhatsApp message**
   
   O directamente ve a:
   - https://console.twilio.com/us1/develop/sms/try-it-out/whatsapp-learn

2. **Verás un código de unión** (ejemplo: `join xxxx-yyyy`)

3. **Abre WhatsApp en tu teléfono** (+57 3133095601)

4. **Envía el código de unión** al número que aparece en Twilio (generalmente `+1 415 523 8886`)

   Ejemplo: Si el código es `join super-mono`, envía:
   ```
   join super-mono
   ```
   al número +1 415 523 8886

5. **Recibirás confirmación** de que te uniste al sandbox

6. **Anota el número de WhatsApp de Twilio** (formato: `whatsapp:+14155238886`)

### Paso 4: Configurar el Webhook (URL pública)

Para que Twilio pueda enviar mensajes a tu servidor, necesitas una URL pública.

#### Opción A: Si tienes un servidor en producción
- Usa tu dominio: `https://tudominio.com/serviteca/public/whatsapp-webhook.php`

#### Opción B: Si estás probando localmente (localhost)

**Usa ngrok para exponer tu servidor local:**

1. **Descarga ngrok:**
   - Ve a: https://ngrok.com/download
   - Descarga para Windows
   - Extrae el archivo

2. **Inicia tu servidor XAMPP** (Apache debe estar corriendo)

3. **Abre PowerShell o CMD** en la carpeta de ngrok

4. **Ejecuta:**
   ```bash
   ngrok http 80
   ```
   O si usas otro puerto:
   ```bash
   ngrok http 8080
   ```

5. **Copia la URL HTTPS** que aparece (ejemplo: `https://abc123.ngrok.io`)

6. **Tu webhook URL será:**
   ```
   https://abc123.ngrok.io/serviteca/public/whatsapp-webhook.php
   ```
   ⚠️ **IMPORTANTE:** Cada vez que reinicies ngrok, la URL cambia. Necesitarás actualizarla.

### Paso 5: Configurar en Twilio Dashboard

1. **Ve a:** https://console.twilio.com/us1/develop/sms/sandbox
2. **En "When a message comes in"**, pega tu webhook URL:
   ```
   https://tu-url.ngrok.io/serviteca/public/whatsapp-webhook.php
   ```
   O si tienes servidor en producción:
   ```
   https://tudominio.com/serviteca/public/whatsapp-webhook.php
   ```
3. **Guarda los cambios**

### Paso 6: Actualizar config.php

Abre `config/config.php` y actualiza con tus credenciales:

```php
'whatsapp' => [
    'enabled' => true,  // ← Cambia a true
    'provider' => 'twilio',
    'twilio' => [
        'account_sid' => 'ACxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx',  // ← Tu Account SID
        'auth_token' => 'tu_auth_token_aqui',  // ← Tu Auth Token
        'from_number' => 'whatsapp:+14155238886',  // ← El número de Twilio (sin cambiar)
        'webhook_url' => 'https://tu-url.ngrok.io/serviteca/public/whatsapp-webhook.php',  // ← Tu URL pública
    ],
],
```

### Paso 7: Probar la Integración

1. **Abre WhatsApp** en tu teléfono (+57 3133095601)

2. **Envía un mensaje** al número de Twilio (+1 415 523 8886):
   ```
   Hola
   ```

3. **Deberías recibir** un mensaje de bienvenida automático

4. **Prueba agendar una cita:**
   ```
   Agendar cita para el 25/12/2024 a las 10:00, placa ABC123, cambio de aceite
   ```

### Paso 8: Verificar que Funciona

1. **Revisa tu base de datos** - deberías ver:
   - Un nuevo cliente creado
   - Un nuevo vehículo (si no existía)
   - Una nueva cita en estado "pendiente"

2. **Revisa los logs** si algo no funciona:
   - En XAMPP: `C:\xampp\apache\logs\error.log`

---

## 🔧 Solución de Problemas

### No recibo mensajes de respuesta

1. ✅ Verifica que `enabled` esté en `true` en config.php
2. ✅ Verifica que las credenciales de Twilio sean correctas
3. ✅ Verifica que el webhook URL sea accesible (pruébalo en el navegador)
4. ✅ Verifica que ngrok esté corriendo (si usas localhost)
5. ✅ Revisa los logs de error de PHP

### El webhook no responde

1. **Prueba la URL directamente en el navegador:**
   ```
   https://tu-url.ngrok.io/serviteca/public/whatsapp-webhook.php
   ```
   Deberías ver un error (eso es normal), pero confirma que la URL es accesible

2. **Verifica que el archivo exista:**
   - `public/whatsapp-webhook.php`

3. **Verifica permisos del archivo**

### Error al crear cita

1. Verifica que la base de datos tenga tipos de servicio:
   ```sql
   SELECT * FROM service_types;
   ```
   Si está vacía, ejecuta el seed.sql

2. Verifica que la fecha sea válida (no en el pasado)

3. Verifica que el formato de placa sea correcto

---

## 📝 Notas Importantes

- ⚠️ **El sandbox de Twilio solo funciona con números verificados** (tu número que enviaste el código de unión)
- ⚠️ **Para producción** necesitarás un número de WhatsApp Business verificado
- ⚠️ **ngrok es gratuito** pero la URL cambia cada vez que reinicias (en el plan gratis)
- ⚠️ **No subas** tus credenciales a repositorios públicos

---

## 🎉 ¡Listo!

Una vez configurado, tus clientes podrán:
- Agendar citas escribiendo mensajes naturales
- Recibir confirmaciones automáticas
- Consultar información con comandos simples

¿Necesitas ayuda con algún paso específico?



