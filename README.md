# Osumi Framework Plugins: `OEmailSMTP`

[![Tests](https://github.com/osumionline/plugin-email-smtp/actions/workflows/tests.yml/badge.svg?branch=main)](https://github.com/osumionline/plugin-email-smtp/actions/workflows/tests.yml)

Este plugin añade la clase `OEmailSMTP` al framework con la que se pueden enviar emails usando la librería `PHPMailer`. Usando esta librería se pueden realizar envíos mediante SMTP con servicios como, por ejemplo, GMail. La consiguración se realiza en el archivo `Config.json` general de la aplicación.

## Configuración

La configuración SMTP se establece en el archivo
`Config.json` de la aplicación.

```json
{
	"mailing_from": "contact@example.com",
	"plugins": {
		"email_smtp": {
			"host": "smtp.example.com",
			"port": 587,
			"secure": "tls",
			"auth": true,
			"user": "smtp-user",
			"pass": "smtp-password",
			"from": "notifications@example.com",
			"from_name": "Example application",
			"timeout": 30,
			"timelimit": 30
		}
	}
}
```

| Propiedad   | Tipo        | Descripción                                                    |
| ----------- | ----------- | -------------------------------------------------------------- |
| `host`      | string      | Servidor SMTP.                                                 |
| `port`      | int         | Puerto entre 1 y 65535.                                        |
| `secure`    | string      | `tls`, `ssl` o cadena vacía.                                   |
| `auth`      | bool        | Autenticación SMTP. Por defecto, `true`.                       |
| `user`      | string      | Usuario SMTP. Obligatorio si `auth` es `true`.                 |
| `pass`      | string      | Contraseña SMTP. Obligatoria si `auth` es `true`.              |
| `from`      | string      | Remitente específico del plugin. Opcional.                     |
| `from_name` | string/null | Nombre del remitente. Opcional.                                |
| `timeout`   | int         | Timeout de conexión y stream SMTP. Por defecto, 30 segundos.   |
| `timelimit` | int         | Tiempo de espera de respuestas SMTP. Por defecto, 30 segundos. |

Los valores de configuración deben utilizar los
tipos JSON correspondientes.

Si `auth` es `false`, no es necesario configurar
`user` ni `pass`.

El valor vacío de `secure` conserva el comportamiento
automático de negociación TLS de PHPMailer.

Se recomienda utilizar TLS en conexiones SMTP externas.

### Timeouts SMTP

El plugin admite dos parámetros opcionales para
controlar las esperas del transporte SMTP:

```json
{
	"timeout": 10,
	"timelimit": 15
}
```

Ambos parámetros se expresan en segundos y deben
ser números enteros entre 1 y 3600.

Si no se especifican, se utiliza un valor
predeterminado de 30 segundos para cada uno.

`timeout` se traslada a PHPMailer::$Timeout y
controla la apertura de la conexión y las esperas
del stream SMTP.

`timelimit` se traslada a SMTP::$Timelimit y
controla la espera de respuestas SMTP.

Estos valores no representan un límite estricto
para la duración total de send().

La duración total depende del número de destinatarios,
servidores configurados y operaciones SMTP realizadas.

PHPMailer puede aplicar límites específicos a
determinadas operaciones, como la confirmación
final del comando DATA.

El plugin no implementa temporizadores globales
ni reintentos automáticos.

Los fallos de transporte provocados por timeouts
devuelven el código ERROR_SENDING.

Los servidores SMTP lentos pueden necesitar valores
superiores a los predeterminados.

Para recuperar los valores predeterminados originales
de PHPMailer, se pueden configurar ambos parámetros
a 300 segundos.

### Remitente

La dirección del remitente se obtiene siguiendo este
orden de precedencia:

1. Dirección establecida mediante `setFrom()`.
2. Propiedad `plugins.email_smtp.from`.
3. Propiedad general `mailing_from` de Osumi Framework.

Una dirección explícita o configurada que sea inválida
no se sustituye automáticamente por otra.

El nombre del remitente puede establecerse mediante
`from_name`, `setFromName()` o el segundo parámetro
de `setFrom()`.

Si el segundo parámetro de `setFrom()` es `null`,
se conserva el nombre previamente establecido.

## Uso del plugin

```php
$email = new OEmailSMTP();

// Sobreescribe el remitente por defecto si es necesario
$email->setFrom('sender@example.com', 'Example sender');

// También se puede sobreescribir el nombre del remitente por defecto
$email->setFromName('User name');

// Añadir destinatarios uno a uno
$email->addRecipient('user@gmail.com');
$email->addRecipient('user@hotmail.com');

// Añadir destinatarios mediante un array
$email->setRecipients(['user@gmail.com', 'user@hotmail.com']);

// Añadir destinatario en copia
$email->setCC('another_user@gmail.com');

// Añadir destinatario en copia oculta
$email->setBCC('hidden@gmail.com');

// Asunto
$email->setSubject('Asunto');

// Contenido del email (con HTML)
$email->setMessage('Contenido del email<br>con HTML');

// Alternativa personalizada en texto plano para correos HTML
$email->setAltMessage('Contenido alternativo del email');

// Volver a utilizar la generación automática
$email->setAltMessage(null);

// Contenido del email (texto plano)
$email->setIsHtml(false);
$email->setMessage('Contenido del email con texto plano');

// Adjuntos (uno a uno)
$email->addAttachment('/path/to/file.pdf');

// Adjuntos mediante un array
$email->setAttachments(['/path/to/file.pdf', '/path/to/another_file.pdf']);

// Enviar email
$email->send();

// Tras realizar el envío se puede comprobar la lista de usuarios a los que se les ha enviado y aquellos que han dado error
$usuarios_correctos = $email->getResultOk();
$usuarios_error = $email->getResultError();
```

## Formato del mensaje

El plugin admite mensajes HTML y de texto plano.

Por defecto, los mensajes se envían en formato HTML.

### HTML

```php
$email->setIsHtml(true);
$email->setMessage('<p>Contenido HTML</p>');
```

PHPMailer genera automáticamente una versión
alternativa en texto plano.

Opcionalmente, la aplicación puede proporcionar
su propia alternativa:

```php
$email->setAltMessage('Contenido alternativo');
```

Para volver a utilizar la generación automática:

```php
$email->setAltMessage(null);
```

Una cadena vacía también activa la generación
automática.

### Texto plano

```php
$email->setIsHtml(false);
$email->setMessage('Contenido en texto plano');
```

El contenido se utiliza literalmente, sin convertir
etiquetas HTML ni entidades.

La alternativa personalizada se ignora en los
mensajes de texto plano, pero se conserva como
propiedad de la instancia.

### Codificación y adjuntos

Los mensajes utilizan UTF-8.

La generación de estructuras MIME, cabeceras,
codificaciones de transferencia y adjuntos se
delega completamente en PHPMailer.

Los adjuntos pueden utilizarse tanto en mensajes
HTML como en mensajes de texto plano.

Los archivos adjuntos deben existir y ser accesibles
para PHP.

La aplicación es responsable de proporcionar
contenido HTML y rutas de archivos de confianza.

## Resultados de envío

El método `send()` devuelve un array con tres campos:

- `status`: `ok` o `error`.
- `mens`: mensaje localizado o cadena vacía.
- `code`: código estable de error o `null`.

Ejemplo:

```php
$result = $email->send();

if ($result['status'] === 'error') {
    // Handle the error using $result['code'].
}
```

Códigos disponibles:

| Código                  | Descripción                             |
| ----------------------- | --------------------------------------- |
| `null`                  | Operación correcta                      |
| `NO_RECIPIENTS`         | No hay destinatarios                    |
| `ERROR_SENDING`         | Uno o más envíos han fallado            |
| `INVALID_CONFIGURATION` | Configuración SMTP ausente o incorrecta |
| `INVALID_SENDER`        | Remitente ausente o inválido            |

Los códigos de error están disponibles como constantes
públicas de `OEmailSMTP`.

Los métodos `getResultOk()` y `getResultError()` devuelven
las direcciones de los destinatarios principales asociadas
a la última operación de envío.

Los resultados se reinician al comenzar cada llamada
a `send()`.

Si la validación inicial de la configuración o del
remitente falla, no se intenta realizar ningún envío.

En estos casos, los arrays de resultados permanecen
vacíos.

Un envío correcto no garantiza la entrega final al
buzón del destinatario.

Un envío incorrecto tampoco garantiza que el servidor
SMTP no haya aceptado el mensaje.

El plugin no realiza reintentos automáticos.

## Seguridad y logging

Los resultados de `send()` no incluyen direcciones de
correo, credenciales, contenido de mensajes ni detalles
originales de las excepciones de PHPMailer.

Los arrays de destinatarios obtenidos mediante
`getResultOk()` y `getResultError()` están destinados
al uso interno de la aplicación y no deben exponerse
directamente en respuestas públicas.

El plugin utiliza OLog y respeta los niveles de logging
configurados en Osumi Framework.

Los logs incluyen exclusivamente información operativa
como códigos de resultado y cantidades de destinatarios.

Las trazas de depuración del protocolo SMTP permanecen
desactivadas.

## Internacionalización

Los mensajes de error propios de OEmailSMTP utilizan
el idioma configurado en OConfig mediante la
propiedad `lang`.

Actualmente se admiten español (`es`) e inglés (`en`).

También se reconocen variantes regionales como
`es-ES`, `es_ES`, `en-GB` y `en_US`.

Los idiomas no soportados utilizan el inglés como
idioma predeterminado.

Esta configuración no modifica el idioma global
de PHPMailer ni el contenido de los mensajes
de correo electrónico.

## Desarrollo

Requisitos para el desarrollo del plugin:

- PHP 8.5 o superior.
- Composer 2.
- PHPUnit 13.5 o superior dentro de la rama 13.x.

Instalación de dependencias:

```bash
composer update
```

Ejecutar todas las pruebas:

```bash
composer test
```

Ejecutar únicamente las pruebas unitarias:

```bash
composer test:unit
```

Ejecutar únicamente las pruebas de integración:

```bash
composer test:integration
```

Auditar las dependencias:

```bash
composer audit
```

Las pruebas de integración utilizan un servidor SMTP
simulado que escucha exclusivamente en localhost,
con un puerto dinámico y credenciales ficticias.

No se realizan envíos de correo a destinatarios reales
ni se necesitan servicios SMTP externos.

El plan de desarrollo se encuentra en
[docs/development-plan.md](docs/development-plan.md).
