<?php
require __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        responderError(405, 'Método no permitido.');
    }
    if (modoPago() !== 'demo') {
        responderError(403, 'El modo demostración está desactivado porque Wompi está configurado.');
    }

    $cuerpo = json_decode(file_get_contents('php://input'), true);
    $referencia = (string)($cuerpo['referencia'] ?? '');
    if (!preg_match('/^NODO-[A-F0-9]{20}$/', $referencia)) {
        responderError(422, 'Referencia de pedido no válida.');
    }

    $pdo = db();
    $sentencia = $pdo->prepare(
        'SELECT referencia, total_centavos, estado, transaccion_id FROM pedidos WHERE referencia = ?'
    );
    $sentencia->execute([$referencia]);
    $pedido = $sentencia->fetch();

    if (!$pedido) {
        responderError(404, 'Pedido no encontrado.');
    }

    $transaccionId = $pedido['transaccion_id'] ?: 'DEMO-' . strtoupper(bin2hex(random_bytes(8)));
    $sentencia = $pdo->prepare(
        "UPDATE pedidos SET estado = 'APPROVED', transaccion_id = ? WHERE referencia = ?"
    );
    $sentencia->execute([$transaccionId, $referencia]);

    echo json_encode([
        'ok' => true,
        'referencia' => $referencia,
        'estado' => 'APPROVED',
        'transaccion_id' => $transaccionId,
        'total_centavos' => (int)$pedido['total_centavos'],
        'modo' => 'demo',
        'mensaje' => 'Pago aprobado en modo demostración. No se realizó ningún cobro.',
    ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    error_log('confirmar_demo: ' . $error->getMessage());
    if (http_response_code() === 200) {
        http_response_code(500);
    }
    echo json_encode(
        ['error' => 'No se pudo confirmar el pago de prueba.'],
        JSON_UNESCAPED_UNICODE
    );
}
