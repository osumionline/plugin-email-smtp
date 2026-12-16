# Osumi Framework Plugins: `OEmailSMTP`

[![Tests](https://github.com/osumionline/plugin-email-smtp/actions/workflows/tests.yml/badge.svg?branch=main)](https://github.com/osumionline/plugin-email-smtp/actions/workflows/tests.yml)

Este plugin añade la clase `OEmailSMTP` al framework con la que se pueden enviar emails usando la librería `PHPMailer`. Usando esta librería se pueden realizar envíos mediante SMTP con servicios como, por ejemplo, GMail. La consiguración se realiza en el archivo `Config.json` general de la aplicación.

## Configuración

```json
{
  ...,
  "plugins": {
      "email_smtp": {
          "host": "smtp.gmail.com",
          "port": 587,
          "secure": "tls",
          "user": "user@gmail.com",
          "pass": "password"
      }
  },
}
```

## Uso del plugin

```php
$email = new OEmailSMTP();

// Remitente
$email->setFromName('User name'); // La dirección del remitente se configura en Config.json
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

| Código          | Descripción                  |
| --------------- | ---------------------------- |
| `null`          | Operación correcta           |
| `NO_RECIPIENTS` | No hay destinatarios         |
| `ERROR_SENDING` | Uno o más envíos han fallado |

Los códigos de error están disponibles como constantes
públicas de `OEmailSMTP`.

Los métodos `getResultOk()` y `getResultError()` devuelven
las direcciones de los destinatarios principales asociadas
a la última operación de envío.

Los resultados se reinician al comenzar cada llamada
a `send()`.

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
