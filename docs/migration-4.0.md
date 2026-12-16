# Migración de OEmailSMTP 3.1.0 a 4.0.0

Esta guía describe los cambios que deben tener
en cuenta las aplicaciones que actualicen el
plugin desde la versión 3.1.0.

## 1. Requisitos

La versión 4.0.0 requiere:

- PHP 8.5 o superior.
- PHPMailer 7.5 o superior dentro de la rama 7.x.

La versión anterior requería PHP 8.2 y PHPMailer 6.

Comprueba las restricciones de otras dependencias
de Composer antes de realizar la actualización.

## 2. Configuración SMTP

Las propiedades existentes siguen disponibles:

- host
- port
- secure
- user
- pass

La configuración se valida antes de intentar
establecer una conexión SMTP.

El puerto debe ser un número entero entre
1 y 65535.

Por ejemplo, sustituye:

```json
{
	"port": "587"
}
```

Por:

```json
{
	"port": 587
}
```

Las propiedades con tipos incorrectos ya no
se convierten implícitamente.

## 3. Remitente predeterminado

El remitente se resuelve siguiendo este orden:

1. Dirección establecida mediante setFrom().
2. Propiedad plugins.email_smtp.from.
3. Propiedad mailing_from de Osumi Framework.

La propiedad opcional from_name permite configurar
el nombre del remitente.

Las llamadas existentes a setFrom() siguen siendo
válidas.

## 4. Autenticación SMTP

La autenticación permanece activada por defecto.

Para un relay SMTP que no requiera autenticación:

```json
{
	"host": "127.0.0.1",
	"port": 25,
	"secure": "",
	"auth": false
}
```

En este caso no es necesario proporcionar usuario
ni contraseña.

Utiliza esta configuración únicamente con relays
SMTP controlados y de confianza.

## 5. Timeouts

La versión 4.0.0 introduce dos parámetros opcionales:

- timeout
- timelimit

Ambos tienen un valor predeterminado de 30 segundos.

Para conservar los valores originales de PHPMailer:

```json
{
	"timeout": 300,
	"timelimit": 300
}
```

Los timeouts no representan un límite global
para la duración completa de send().

## 6. Resultados

Anteriormente, send() devolvía:

```php
[
    'status' => 'ok',
    'mens' => ''
]
```

Ahora devuelve:

```php
[
    'status' => 'ok',
    'mens' => '',
    'code' => null
]
```

Las aplicaciones que comparen el array completo
deberán actualizar sus comprobaciones.

Los campos status y mens siguen disponibles.

Para identificar errores, utiliza el campo code
y las constantes públicas de OEmailSMTP.

```php
if ($result['code'] === OEmailSMTP::INVALID_CONFIGURATION) {
    // Handle invalid SMTP configuration.
}
```

## 7. Mensajes de error

Los mensajes de error ya no incluyen:

- Direcciones de correo electrónico.
- Mensajes originales de PHPMailer.
- Información del servidor SMTP.
- Rutas de archivos adjuntos.

No utilices el texto de mens para identificar
la causa de un error.

El idioma se obtiene de OConfig.

Se admite español e inglés, utilizando inglés
como alternativa para idiomas no soportados.

## 8. Estado entre envíos

Los resultados obtenidos mediante getResultOk()
y getResultError() se reinician al comenzar
cada llamada a send().

Si una aplicación necesita acumular resultados
de varias operaciones, deberá hacerlo
explícitamente.

El resto de la configuración del mensaje
se conserva entre operaciones.

## 9. HTML y texto plano

Los mensajes siguen utilizando HTML por defecto.

La llamada setIsHtml(false) funciona ahora
correctamente.

Revisa las aplicaciones que enviaban HTML
mientras utilizaban setIsHtml(false).

Para configurar una alternativa personalizada
en texto plano:

```php
$email->setAltMessage('Plain text alternative.');
```

Para volver a utilizar la generación automática:

```php
$email->setAltMessage(null);
```

## 10. Destinatarios y copias

Se mantiene un mensaje independiente por cada
entrada de la colección de destinatarios principales.

CC y BCC se aplican a cada mensaje.

Las colisiones dentro de un mensaje se resuelven
con la siguiente precedencia:

1. To.
2. CC.
3. BCC.

Las direcciones principales repetidas siguen
generando envíos independientes.

Ahora es posible eliminar copias previamente
configuradas:

```php
$email->setCC(null);
$email->setBCC(null);
```

Un error de envío no garantiza que el mensaje
no haya sido aceptado por el servidor SMTP.

No se realizan reintentos automáticos.

## 11. Logging

OEmailSMTP utiliza OLog y respeta los niveles
de logging configurados en Osumi Framework.

Los logs contienen códigos y contadores
operativos, sin información privada del mensaje.

Las trazas completas del protocolo SMTP
permanecen desactivadas.

## 12. Subclases de OEmailSMTP

Si una aplicación extiende OEmailSMTP, debe
revisar las firmas de los métodos sobrescritos.

Las nuevas firmas son:

```php
public function send(): array
public function setCC(?string $cc): void
public function setBCC(?string $bcc): void
```

También se han incorporado:

```php
public function setAltMessage(?string $message): void
public function getAltMessage(): ?string
protected function createMailer(): PHPMailer
```

Comprueba que no existen métodos incompatibles
con estos nombres en tus subclases.

## 13. Comprobaciones recomendadas

Antes de utilizar la nueva versión en producción:

- Verificar la versión de PHP.
- Revisar las restricciones de Composer.
- Validar los tipos de la configuración SMTP.
- Revisar los timeouts.
- Comprobar el remitente predeterminado.
- Adaptar las comprobaciones de resultados.
- Probar mensajes HTML y de texto plano.
- Revisar el tratamiento de errores y reintentos.
- Comprobar las firmas de las subclases.
- Ejecutar las pruebas de la aplicación.

Consulta el README para conocer la configuración
completa y las características disponibles.
