# 📱 Guía de Configuración de WhatsApp para Agendamiento de Citas

Esta guía te ayudará a configurar la automatización de WhatsApp para que tus clientes puedan agendar citas directamente desde WhatsApp.

## 🎯 Funcionalidades

- ✅ Agendamiento automático de citas desde WhatsApp
- ✅ Creación automática de clientes y vehículos
- ✅ Respuestas inteligentes a mensajes
- ✅ Soporte para múltiples formatos de mensajes
- ✅ Integración con tu base de datos existente

## 📋 Opciones de Integración

Tienes dos opciones principales:

### Opción 1: Twilio WhatsApp API (Recomendado para empezar)
- ✅ Fácil de configurar
- ✅ Número sandbox gratuito para pruebas
- ✅ Requiere cuenta de Twilio

### Opción 2: WhatsApp Business Cloud API
- ✅ Oficial de Meta/Facebook
- ✅ Requiere verificación de negocio
- ✅ Más complejo de configurar

---

## 🚀 Configuración con Twilio (Recomendado)

### Paso 1: Crear cuenta en Twilio

1. Ve a [https://www.twilio.com](https://www.twilio.com)
2. Crea una cuenta gratuita
3. Obtén tu Account SID y Auth Token desde el dashboard

### Paso 2: Configurar WhatsApp Sandbox

1. En el dashboard de Twilio, ve a **Messaging > Try it out > Send a WhatsApp message**
2. Sigue las instrucciones para unirte al sandbox
3. Envía el código de unión a tu número de WhatsApp
4. Anota el número de WhatsApp de Twilio (formato: `whatsapp:+14155238886`)

### Paso 3: Configurar variables de entorno

Crea un archivo `.env` en la raíz del proyecto o configura las variables directamente en `config.php`:

```php
// En config/config.php, actualiza:
'whatsapp' => [
    'enabled' => true,
    'provider' => 'twilio',
    'twilio' => [
        'account_sid' => 'TU_ACCOUNT_SID',
        'auth_token' => 'TU_AUTH_TOKEN',
        'from_number' => 'whatsapp:+14155238886', // Tu número de Twilio
        'webhook_url' => 'https://tudominio.com/serviteca/public/whatsapp-webhook.php',
    ],
],
```

### Paso 4: Configurar Webhook en Twilio

1. En el dashboard de Twilio, ve a **Messaging > Settings > WhatsApp Sandbox Settings**
2. En "When a message comes in", pega la URL de tu webhook:
   ```
   https://tudominio.com/serviteca/public/whatsapp-webhook.php
   ```
3. Guarda los cambios

### Paso 5: Activar en la aplicación

En `config/config.php`, cambia:
```php
'enabled' => true,
```

---

## 🔧 Configuración con WhatsApp Business Cloud API

### Paso 1: Crear App de Facebook

1. Ve a [Facebook Developers](https://developers.facebook.com)
2. Crea una nueva app
3. Agrega el producto "WhatsApp"

### Paso 2: Configurar Webhook

1. En la configuración de WhatsApp, ve a "Configuration"
2. Configura el webhook URL:
   ```
   https://tudominio.com/serviteca/public/whatsapp-webhook.php
   ```
3. Configura el verify token (debe coincidir con el de tu config)
4. Suscríbete a los eventos de mensajes

### Paso 3: Obtener tokens

1. Obtén el Access Token desde la página de WhatsApp
2. Obtén el Phone Number ID
3. Configura en `config/config.php`:

```php
'whatsapp' => [
    'enabled' => true,
    'provider' => 'cloud_api',
    'cloud_api' => [
        'access_token' => 'TU_ACCESS_TOKEN',
        'phone_number_id' => 'TU_PHONE_NUMBER_ID',
        'verify_token' => 'mi_token_secreto_123',
        'webhook_url' => 'https://tudominio.com/serviteca/public/whatsapp-webhook.php',
    ],
],
```

---

## 💬 Cómo Funciona

### Comandos Disponibles

Los usuarios pueden escribir:

1. **"Hola"** - Recibe mensaje de bienvenida
2. **"Agendar cita"** - Inicia el proceso de agendamiento
3. **"Ayuda"** - Muestra ayuda

### Formato de Agendamiento

Los usuarios pueden escribir la información completa en un mensaje:

```
Agendar cita para el 25/12/2024 a las 10:00, placa ABC123, cambio de aceite
```

O pueden escribir paso a paso cuando el sistema lo solicite.

### Ejemplos de Mensajes

✅ **Ejemplo 1:**
```
Agendar cita para el 25/12/2024 a las 2:00 PM, placa XYZ789, revisión de frenos
```

✅ **Ejemplo 2:**
```
Agendar cita
[El sistema pregunta la información]
Placa: ABC123
Fecha: 30/12/2024
Hora: 10:00
Servicio: cambio de aceite
```

---

## 🧪 Pruebas

### Prueba Local con ngrok

Si estás probando localmente, usa [ngrok](https://ngrok.com) para exponer tu servidor:

```bash
ngrok http 80
```

Luego usa la URL de ngrok en la configuración del webhook.

### Verificar que funciona

1. Envía un mensaje a tu número de WhatsApp configurado
2. Escribe "Hola"
3. Deberías recibir un mensaje de bienvenida
4. Prueba agendar una cita

---

## 🔍 Troubleshooting

### El webhook no recibe mensajes

1. Verifica que la URL del webhook sea accesible públicamente
2. Verifica que `enabled` esté en `true` en config.php
3. Revisa los logs del servidor para errores

### Los mensajes no se procesan correctamente

1. Verifica que las credenciales estén correctas
2. Verifica que la base de datos tenga las tablas necesarias
3. Revisa los logs de error de PHP

### Error al crear citas

1. Verifica que existan tipos de servicio en la base de datos
2. Verifica que la fecha sea válida (no en el pasado)
3. Verifica que el formato de placa sea válido

---

## 📝 Notas Importantes

- ⚠️ El número sandbox de Twilio solo funciona con números verificados durante las pruebas
- ⚠️ Para producción, necesitarás un número de WhatsApp Business verificado
- ⚠️ Los mensajes deben cumplir con las políticas de WhatsApp
- ⚠️ Guarda tus tokens de forma segura (no los subas a repositorios públicos)

---

## 🔐 Seguridad

1. **Nunca subas** archivos `.env` o `config.php` con credenciales a repositorios públicos
2. Usa variables de entorno cuando sea posible
3. Implementa validación adicional si es necesario
4. Considera agregar autenticación al webhook si es necesario

---

## 📚 Recursos Adicionales

- [Documentación de Twilio WhatsApp](https://www.twilio.com/docs/whatsapp)
- [Documentación de WhatsApp Business API](https://developers.facebook.com/docs/whatsapp)
- [Guía de ngrok](https://ngrok.com/docs)

---

## 🆘 Soporte

Si tienes problemas:
1. Revisa los logs de error de PHP
2. Verifica la configuración del webhook
3. Prueba con mensajes simples primero
4. Verifica que la base de datos esté funcionando correctamente



