<?php
require __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        responderError(405, 'Método no permitido.');
    }

    $cuerpo = json_decode(file_get_contents('php://input'), true);
    if (!is_array($cuerpo)) {
        responderError(422, 'El cuerpo de la petición no es válido.');
    }

    $items = normalizarItems($cuerpo['items'] ?? []);
    if (!$items) {
        responderError(422, 'El carrito está vacío o contiene productos no válidos.');
    }

    $totalCentavos = totalPedido($items) * 100;
    $referencia = 'NODO-' . strtoupper(bin2hex(random_bytes(10)));
    $itemsJson = json_encode($items, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

    $pdo = db();
    $columnas = columnasPedido($pdo, driverDb());
    $campos = ['referencia', 'items_json', 'total_centavos', 'estado'];
    $valores = [$referencia, $itemsJson, $totalCentavos, 'PENDING'];

    // Compatibilidad con la tabla anterior, que tenía producto y cantidad.
    if (in_array('producto', $columnas, true)) {
        $campos[] = 'producto';
        $valores[] = $items[0]['nombre'];
    }
    if (in_array('cantidad', $columnas, true)) {
        $campos[] = 'cantidad';
        $valores[] = array_sum(array_column($items, 'cantidad'));
    }

    $sql = 'INSERT INTO pedidos (' . implode(', ', $campos) . ')
            VALUES (' . implode(', ', array_fill(0, count($campos), '?')) . ')';
    $sentencia = $pdo->prepare($sql);
    $sentencia->execute($valores);

    $respuesta = [
        'ok' => true,
        'referencia' => $referencia,
        'total_centavos' => $totalCentavos,
        'moneda' => 'COP',
        'items' => $items,
        'modo' => modoPago(),
    ];

    if (wompiConfigurado()) {
        $respuesta['llave_publica'] = llavePublicaWompi();
        $respuesta['firma'] = hash(
            'sha256',
            $referencia . $totalCentavos . 'COP' . llaveIntegridadWompi()
        );
    } else {
        $respuesta['mensaje'] = 'Modo demostración: no se realizará ningún cobro.';
    }

    echo json_encode($respuesta, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    error_log('crear_pedido: ' . $error->getMessage());
    if (http_response_code() === 200) {
        http_response_code(500);
    }
    echo json_encode(
        ['error' => 'No se pudo crear el pedido. Intenta de nuevo.'],
        JSON_UNESCAPED_UNICODE
    );
}
