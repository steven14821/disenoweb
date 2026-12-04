# Nodo Store — todo en un solo `index.html`

Sitio de venta de accesorios tecnológicos (mouse, teclado y audífonos). **Toda la parte visual está en un único archivo `index.html`**: las dos plantillas obligatorias de Bootstrap 4.0, el CSS y el JS van embebidos.

- [Cover template](https://getbootstrap.com/docs/4.0/examples/cover/) → sección `#inicio` y bloque de contacto.
- [Product template](https://getbootstrap.com/docs/4.0/examples/product/) → sección `#productos` y footer.

La página principal es un único `index.html` con CSS y JS embebidos. PHP se usa únicamente en dos lugares: `enviar_correo.php` (PHPMailer) y `pasarela/` (checkout y pedidos).

## Estructura

```
pagina-web/
├─ index.html            # Cover + Product + carrito + formulario + CSS + JS
├─ enviar_correo.php     # PHP solo para enviar el correo con PHPMailer
├─ config/
│  └─ correo.php         # Configuración SMTP (EDITAR)
├─ pasarela/
│  ├─ index.php          # Resumen del pedido y checkout
│  ├─ api/               # Crear pedido, confirmar demo y verificar Wompi
│  ├─ config/database.php# Llaves Wompi, catálogo y base de datos
│  ├─ datos/             # SQLite generado automáticamente (no publicar)
│  └─ database.sql       # Esquema MySQL opcional
├─ img/                  # Coloca aquí tus imágenes
├─ vendor/               # PHPMailer instalado con Composer
└─ composer.json
```

## 1. Configurar el correo

Edita **`config/correo.php`** con los cinco datos pedidos:

| # | Dato | Constante | Ejemplo |
|---|------|-----------|---------|
| 1 | Puertos | `SMTP_PORT` | `587` (TLS) o `465` (SSL) |
| 2 | Dominio del servidor de correo | `SMTP_HOST` | `smtp.gmail.com` |
| 3 | Cuenta de correo de envío | `SMTP_USER` / `SMTP_FROM_EMAIL` | `hola@tudominio.com` |
| 4 | Key | `SMTP_KEY` | clave de API o clave de aplicación |
| 5 | Credenciales del correo de envío | `SMTP_PASSWORD` | contraseña de aplicación |

También ajusta `SMTP_ENCRYPTION` (`tls` con 587, `ssl` con 465) y `CORREO_DESTINO` (quien recibe el mensaje).

- **Gmail:** host `smtp.gmail.com`, puerto `587`, usuario = tu Gmail, key/contraseña = contraseña de aplicación de 16 caracteres.
- **SendGrid:** host `smtp.sendgrid.net`, puerto `587`, usuario `apikey`, key/contraseña = tu API key `SG.xxx`.
- **Hosting propio:** host `smtp.tudominio.com`, puerto `465`, cifrado `ssl`.

Mientras queden `REEMPLAZAR...` o `tudominio.com`, el formulario avisará que falta configurar SMTP. No subas credenciales reales a un repositorio público.

## 2. Ejecutar

Necesitas un servidor con PHP para el correo y el checkout:

```powershell
php -S localhost:8000
```

Abre <http://localhost:8000/index.html>. Si usas XAMPP Apache, pon esta carpeta en `htdocs` y abre `http://localhost/pagina-web/index.html`.

Prueba rápida del endpoint:

```powershell
curl -X POST http://localhost:8000/enviar_correo.php -H "Content-Type: application/json" -d '{"nombre":"Ana","correo":"ana@example.com","asunto":"Consulta","mensaje":"Hola, quiero información del teclado USB."}'
```

## 3. Imágenes

Dentro de `index.html` busca los comentarios `<!-- Imagen: ... -->` y los bloques `data-img="img/..."`. Reemplaza cada bloque por un `<img>`. Las rutas sugeridas están en `img/LEEME.txt`.

Para la foto de fondo, descomenta la regla `.seccion-cover { background-image: url("img/portada.jpg"); ... }` que está al inicio del `<style>`.

## 4. Carrito y pasarela

- Los botones **Agregar al carrito** guardan los productos en `localStorage` (`nodo_carrito_v1`).
- El botón **Carrito** abre el modal: permite aumentar, disminuir, eliminar y vaciar.
- **Pagar** envía el carrito por POST a `pasarela/index.php`.
- La pasarela valida los productos y **recalcula el total en el servidor**; el navegador no define el precio.
- Si las llaves de Wompi siguen con `REEMPLAZAR`, se activa el **modo demostración**: el pago se aprueba localmente y no se cobra dinero.
- Si configuras las llaves Sandbox, se abre el widget de Wompi y la transacción se verifica desde PHP.
- La base de datos SQLite se crea sola en `pasarela/datos/pedidos.sqlite`. MySQL es opcional.

Detalles y configuración avanzada en `pasarela/leeme.md`. El enlace antiguo `pasarela/index.php?producto=mouse` sigue funcionando por compatibilidad.

## 5. Dependencias

PHPMailer ya está instalado con Composer. Para actualizarlo:

```powershell
composer update phpmailer/phpmailer
```
