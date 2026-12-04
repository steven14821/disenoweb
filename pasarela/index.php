<?php
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');

require __DIR__ . '/config/database.php';

function h($valor): string
{
    return htmlspecialchars((string)$valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$items = [];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $items = normalizarItems($_POST['items'] ?? '');
    if (!$items) {
        $error = 'No se recibieron productos válidos desde el carrito.';
    }
} elseif (isset($_GET['producto'])) {
    $id = (string)$_GET['producto'];
    $catalogo = catalogo();
    if (isset($catalogo[$id])) {
        $items = normalizarItems([['id' => $id, 'cantidad' => 1]]);
    } else {
        $error = 'El producto solicitado no existe.';
    }
}

$modo = modoPago();
$totalPesos = totalPedido($items);
$itemsJson = json_encode(
    $items,
    JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
);
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
  <meta http-equiv="Pragma" content="no-cache">
  <meta http-equiv="Expires" content="0">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>Finalizar compra | Nodo Store</title>
  <?php if ($modo === 'real'): ?>
  <script src="https://checkout.wompi.co/widget.js"></script>
  <?php endif; ?>
  <style>
    :root {
      --acento: #0a0a0a;
      --texto: #0a0a0a;
      --muted: #6e6e73;
      --surface: #f5f5f7;
      --radio: 28px;
      --shadow: 0 22px 70px rgba(0, 0, 0, .16);
      --spring: cubic-bezier(.2, .8, .2, 1);
    }
    * { box-sizing: border-box; }
    body { font: 400 1rem/1.47 -apple-system, BlinkMacSystemFont, "SF Pro Text", "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; background: radial-gradient(900px 480px at 50% -10%, rgba(0, 0, 0, .035), transparent 70%), linear-gradient(180deg, #fff 0%, var(--surface) 100%); min-height: 100vh; color: var(--texto); margin: 0; -webkit-font-smoothing: antialiased; }
    .contenedor { max-width: 720px; margin: clamp(1rem, 5vw, 3rem) auto; padding: clamp(1.5rem, 4vw, 2.5rem); background: rgba(255, 255, 255, .9); -webkit-backdrop-filter: blur(30px) saturate(180%); backdrop-filter: blur(30px) saturate(180%); border: 1px solid rgba(0, 0, 0, .12); border-radius: var(--radio); box-shadow: var(--shadow); }
    h1 { margin: 0 0 8px; font-size: 2rem; }
    a { color: var(--acento); }
    .nota, .muted { color: var(--muted); font-size: .9rem; }
    .aviso { margin: 20px 0; padding: 12px 16px; border-radius: 8px; background: #f2f2f4; color: #1c1c1e; font-size: .92rem; }
    .aviso.real { background: #e9e9ed; color: #1c1c1e; }
    .error { margin: 20px 0; padding: 12px 16px; border-radius: 8px; background: #1c1c1e; color: #fff; }
    table { width: 100%; border-collapse: collapse; margin: 24px 0; }
    th, td { padding: 12px 8px; border-bottom: 1px solid #e5e5ea; text-align: left; }
    th:last-child, td:last-child, td.numero, th.numero { text-align: right; white-space: nowrap; }
    thead th { font-size: .78rem; text-transform: uppercase; letter-spacing: .04em; color: var(--muted); }
    tfoot td { border-bottom: 0; border-top: 2px solid #000; font-size: 1.15rem; font-weight: 700; }
    button { width: 100%; margin-top: 12px; padding: 14px 18px; border: 0; border-radius: 8px; background: #000; color: #fff; font: inherit; font-weight: 700; cursor: pointer; }
    button:hover:not(:disabled) { background: #1c1c1e; }
    button:disabled { opacity: .55; cursor: not-allowed; }
    #estado { margin-top: 18px; white-space: pre-line; font-size: .95rem; }
    #estado.aprobado { color: #0a0a0a; font-weight: 700; }
    #estado.rechazado { color: #6e6e73; font-weight: 700; }
    @media (max-width: 575px) { .contenedor { margin: 0; padding: 24px 18px; border-radius: 0; } }

    /* Mismo lenguaje visual que la tienda: tipografía óptica y material suave. */
    h1 { font-size: clamp(2rem, 5vw, 2.75rem); line-height: 1.05; letter-spacing: -.035em; font-weight: 600; }
    .nota, .muted { color: var(--muted); }
    .aviso, .error { border-radius: 18px; border: 1px solid rgba(0, 0, 0, .1); }
    .aviso { background: rgba(0, 0, 0, .04); color: #1c1c1e; }
    .aviso.real { background: rgba(0, 0, 0, .07); color: #1c1c1e; }
    .error { background: #1c1c1e; color: #fff; border-color: #1c1c1e; }
    table { margin: 28px 0; }
    th, td { padding: 14px 10px; border-color: rgba(0, 0, 0, .14); }
    thead th { font-size: .72rem; letter-spacing: .08em; }
    tfoot td { border-top: 2px solid #000; font-size: 1.15rem; color: var(--acento); }
    button {
      border-radius: 999px;
      padding: 15px 20px;
      font-size: 1rem;
      box-shadow: 0 12px 32px rgba(0, 0, 0, .24);
      transition: transform 120ms ease-out, background-color 220ms ease, box-shadow 220ms ease;
    }
    button:hover:not(:disabled) { background: #1c1c1e; box-shadow: 0 16px 40px rgba(0, 0, 0, .3); }
    button:active { transform: scale(.97); }
    button:focus-visible, a:focus-visible { outline: 3px solid rgba(0, 0, 0, .32); outline-offset: 3px; }
    #estado { padding: 14px 16px; border-radius: 16px; background: rgba(0, 0, 0, .04); }
    #estado.aprobado { background: rgba(0, 0, 0, .08); }
    #estado.rechazado { background: rgba(0, 0, 0, .06); }

    @media (prefers-reduced-motion: reduce) {
      *, *::before, *::after { transition-duration: .01ms !important; animation-duration: .01ms !important; }
      button:active { transform: none; }
    }
    @media (prefers-reduced-transparency: reduce) {
      body { background: #fff; }
      .contenedor { background: #fff !important; -webkit-backdrop-filter: none; backdrop-filter: none; }
    }
    @media (prefers-contrast: more) {
      .contenedor { background: #fff !important; border: 2px solid var(--texto); }
      .aviso, .error, #estado { border: 1px solid var(--texto); }
      button { border: 2px solid var(--texto); }
    }
  </style>
</head>
<body>
  <main class="contenedor">
    <p><a href="../index.html">&larr; Volver a Nodo Store</a></p>
    <h1>Finalizar compra</h1>
    <p class="nota">El total se calcula en el servidor con los precios del catálogo.</p>

    <?php if ($modo === 'demo'): ?>
      <div class="aviso"><strong>Modo demostración.</strong> Las llaves de Wompi aún no están configuradas, así que el pago se aprueba localmente y no se cobra dinero.</div>
    <?php else: ?>
      <div class="aviso real"><strong>Wompi Sandbox.</strong> Usa datos de prueba; no se cobra dinero real.</div>
    <?php endif; ?>

    <?php if ($error): ?>
      <div class="error" role="alert"><?= h($error) ?></div>
    <?php endif; ?>

    <?php if (!$items): ?>
      <p>Tu carrito está vacío. Agrega productos desde el catálogo para continuar.</p>
      <p><a href="../index.html#productos">Ir a los productos</a></p>
    <?php else: ?>
      <table aria-label="Resumen del pedido">
        <thead>
          <tr><th>Producto</th><th class="numero">Cant.</th><th class="numero">Subtotal</th></tr>
        </thead>
        <tbody>
          <?php foreach ($items as $item): ?>
            <tr>
              <td><?= h($item['nombre']) ?></td>
              <td class="numero"><?= (int)$item['cantidad'] ?></td>
              <td class="numero"><?= h(formatoCOP((int)$item['precio'] * (int)$item['cantidad'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr><td colspan="2">Total a pagar</td><td class="numero"><?= h(formatoCOP($totalPesos)) ?></td></tr>
        </tfoot>
      </table>

      <button type="button" id="pagar">Pagar <?= h(formatoCOP($totalPesos)) ?></button>
      <div id="estado" role="status" aria-live="polite"></div>

      <script>
        (function () {
          'use strict';

          var items = <?= $itemsJson ?>;
          var modo = <?= json_encode($modo, JSON_THROW_ON_ERROR) ?>;
          var boton = document.getElementById('pagar');
          var estado = document.getElementById('estado');
          var textoPagar = boton.textContent;
          var aprobado = false;

          function money(centavos) {
            return '$ ' + new Intl.NumberFormat('es-CO', { maximumFractionDigits: 0 }).format(centavos / 100) + ' COP';
          }

          function escribir(mensaje, clase) {
            estado.className = clase || '';
            estado.textContent = mensaje;
          }

          boton.addEventListener('click', async function () {
            boton.disabled = true;
            boton.textContent = 'Procesando...';
            escribir('Creando pedido...');

            try {
              var respuesta = await fetch('api/crear_pedido.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ items: items })
              });
              var pedido = await respuesta.json();
              if (!respuesta.ok || !pedido.ok) {
                throw new Error(pedido.error || 'No se pudo crear el pedido.');
              }

              escribir('Pedido ' + pedido.referencia + ' creado.');

              if (pedido.modo === 'demo' || modo === 'demo') {
                escribir('Confirmando pago de prueba...');
                var respuestaDemo = await fetch('api/confirmar_demo.php', {
                  method: 'POST',
                  headers: { 'Content-Type': 'application/json' },
                  body: JSON.stringify({ referencia: pedido.referencia })
                });
                var demo = await respuestaDemo.json();
                if (!respuestaDemo.ok || !demo.ok) {
                  throw new Error(demo.error || 'No se pudo confirmar el pago de prueba.');
                }

                aprobado = true;
                escribir(
                  'Pago aprobado en modo demostración.\n' +
                  'Referencia: ' + demo.referencia + '\n' +
                  'Total: ' + money(demo.total_centavos) + '\n' +
                  'No se realizó ningún cobro.',
                  'aprobado'
                );
                return;
              }

              escribir('Abriendo Wompi...');
              var checkout = new WidgetCheckout({
                currency: 'COP',
                amountInCents: pedido.total_centavos,
                reference: pedido.referencia,
                publicKey: pedido.llave_publica,
                signature: { integrity: pedido.firma }
              });

              checkout.open(async function (resultado) {
                var transaccion = resultado && resultado.transaction ? resultado.transaction : null;
                var id = transaccion ? transaccion.id : '';
                if (!id) {
                  escribir('No se recibió ID de transacción. El pedido quedó pendiente.', 'rechazado');
                  return;
                }

                escribir('Verificando transacción con Wompi...');
                try {
                  var params = new URLSearchParams({ id: id, referencia: pedido.referencia });
                  var respuestaPago = await fetch('api/consultar_pago.php?' + params.toString());
                  var pago = await respuestaPago.json();
                  if (!respuestaPago.ok) {
                    throw new Error(pago.error || 'No se pudo verificar el pago.');
                  }

                  if (pago.estado === 'APPROVED') {
                    aprobado = true;
                    escribir(
                      'Pago aprobado.\nReferencia: ' + pago.referencia + '\nTransacción: ' + pago.transaccion_id,
                      'aprobado'
                    );
                  } else {
                    escribir('El pago no fue aprobado. Estado: ' + pago.estado, 'rechazado');
                  }
                } catch (error) {
                  escribir('No se pudo confirmar el pago: ' + error.message, 'rechazado');
                }
              });
            } catch (error) {
              escribir('Error: ' + error.message, 'rechazado');
            } finally {
              boton.disabled = aprobado;
              boton.textContent = aprobado ? 'Pagado' : textoPagar;
            }
          });
        })();
      </script>
    <?php endif; ?>
  </main>
</body>
</html>
