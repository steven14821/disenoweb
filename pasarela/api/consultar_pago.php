<?php
require __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

try {
    $id = (string)($_GET['id'] ?? '');
    $referencia = (string)($_GET['referencia'] ?? '');

    if (!preg_match('/^[A-Za-z0-9_-]{1,120}$/', $id)
        || !preg_match('/^NODO-[A-F0-9]{20}$/', $referencia)) {
        responderError(422, 'Parámetros no válidos.');
    }

    $pdo = db();
    $sentencia = $pdo->prepare('SELECT * FROM pedidos WHERE referencia = ?');
    $sentencia->execute([$referencia]);
    $pedido = $sentencia->fetch();
    if (!$pedido) {
        responderError(404, 'Pedido no encontrado.');
    }

    if (modoPago() === 'demo') {
        echo json_encode([
            'referencia' => $referencia,
            'estado' => $pedido['estado'],
            'transaccion_id' => $pedido['transaccion_id'],
            'total_centavos' => (int)$pedido['total_centavos'],
            'modo' => 'demo',
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        exit;
    }

    $url = WOMPI_API_BASE . '/transactions/' . rawurlencode($id);
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $respuesta = curl_exec($curl);
    $codigoHttp = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    if ($respuesta === false || $codigoHttp !== 200) {
        responderError(502, 'No fue posible consultar la transacción en Wompi.');
    }

    $transaccion = json_decode($respuesta, true)['data'] ?? [];
    if (($transaccion['reference'] ?? '') !== $referencia
        || (int)($transaccion['amount_in_cents'] ?? -1) !== (int)$pedido['total_centavos']
        || ($transaccion['currency'] ?? '') !== 'COP') {
        responderError(422, 'La transacción no corresponde al pedido.');
    }

    $estado = $transaccion['status'] ?? 'PENDING';
    $permitidos = ['APPROVED', 'DECLINED', 'VOIDED', 'ERROR', 'PENDING'];
    if (!in_array($estado, $permitidos, true)) {
        $estado = 'PENDING';
    }
    if ($pedido['estado'] === 'APPROVED' && $estado !== 'APPROVED') {
        $estado = 'APPROVED';
    }

    $sentencia = $pdo->prepare(
        'UPDATE pedidos SET estado = ?, transaccion_id = ? WHERE referencia = ?'
    );
    $sentencia->execute([$estado, $id, $referencia]);

    echo json_encode([
        'referencia' => $referencia,
        'estado' => $estado,
        'transaccion_id' => $id,
        'modo' => 'real',
    ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    error_log('consultar_pago: ' . $error->getMessage());
    if (http_response_code() === 200) {
        http_response_code(500);
    }
    echo json_encode(
        ['error' => 'No se pudo verificar el pago.'],
        JSON_UNESCAPED_UNICODE
    );
}
