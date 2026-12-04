# Checkout de Nodo Store (Wompi + modo demostración)

## Flujo

1. En `index.html`, agrega productos con **Agregar al carrito**.
2. Abre **Carrito**, revisa cantidades y total, y pulsa **Pagar**.
3. `pasarela/index.php` recibe el carrito, valida los productos y muestra el resumen.
4. Al pulsar **Pagar** en la pasarela:
   - `api/crear_pedido.php` crea el pedido con referencia `NODO-XXXXXXXXXXXXXXXXXXXX`.
   - Sin llaves reales: `api/confirmar_demo.php` aprueba el pedido localmente.
   - Con llaves Sandbox: se abre el widget de Wompi y `api/consultar_pago.php` verifica la transacción desde PHP.

El monto siempre se calcula en el servidor con los precios de `config/database.php`.

## Sin configurar Wompi (listo para probar)

No hay que importar nada. Con las llaves aún con `REEMPLAZAR`, la pasarela muestra:

> Modo demostración. El pago se aprueba localmente y no se cobra dinero.

Se crea un pedido en SQLite y se marca como `APPROVED` con una transacción `DEMO-...`.

## Configurar Wompi Sandbox

Edita `pasarela/config/database.php`:

```php
const WOMPI_PUBLIC_KEY = 'pub_test_TU_LLAVE';
const WOMPI_INTEGRITY_SECRET = 'test_integrity_TU_SECRETO';
```

También puedes usar variables de entorno `WOMPI_PUBLIC_KEY` y `WOMPI_INTEGRITY_SECRET`.
Cuando ambas estén configuradas, el modo demostración se desactiva automáticamente y se carga `https://checkout.wompi.co/widget.js`.

## Base de datos

### SQLite (por defecto)

La tabla se crea automáticamente en:

```text
pasarela/datos/pedidos.sqlite
```

No importes `database.sql`. El directorio incluye reglas para impedir la descarga del archivo en Apache e IIS. **No lo subas a producción ni a un repositorio público.**

### MySQL (opcional)

Si prefieres MySQL, importa `database.sql` y define variables de entorno:

```powershell
$env:NODO_DB = 'mysql'
$env:NODO_DB_HOST = '127.0.0.1'
$env:NODO_DB_PORT = '3306'
$env:NODO_DB_NAME = 'tienda_pagos'
$env:NODO_DB_USER = 'root'
$env:NODO_DB_PASS = ''
```

La extensión `pdo_mysql` debe estar habilitada. Si se solicita MySQL y la extensión no existe, la pasarela avisa en lugar de fallar silenciosamente.

## Endpoints

| Endpoint | Método | Función |
|---|---|---|
| `api/crear_pedido.php` | POST | Valida items, calcula total, inserta pedido y devuelve referencia/firma |
| `api/confirmar_demo.php` | POST | Aprueba pedidos solo cuando Wompi no está configurado |
| `api/consultar_pago.php` | GET | Consulta `sandbox.wompi.co/v1/transactions/{id}` y actualiza el estado |

Ejemplo de creación de pedido:

```json
{"items":[{"id":"mouse","cantidad":2},{"id":"teclado","cantidad":1}]}
```

## Para producción

Este flujo está listo para pruebas. Antes de cobrar dinero real añade webhooks autenticados `transaction.updated`, reconciliación de pedidos pendientes, protección CSRF, control de acceso a pedidos, HTTPS y gestión segura de secretos.
