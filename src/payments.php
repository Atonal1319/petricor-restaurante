<?php

declare(strict_types=1);

function recordPayment(
    PDO $pdo,
    int $orderId,
    string $method,
    string $reference = '',
    ?string $expectedAmount = null,
    bool $allowExactDuplicate = false
): string {
    if ($orderId < 1
        || !in_array($method, ['efectivo', 'tarjeta', 'transferencia'], true)
        || strlen($reference) > 100
        || ($reference !== '' && preg_match('/\A[A-Za-z0-9][A-Za-z0-9._:-]*\z/', $reference) !== 1)
        || ($expectedAmount !== null
            && preg_match('/\A(?:0|[1-9][0-9]{0,9})\.[0-9]{2}\z/', $expectedAmount) !== 1)
    ) {
        throw new InvalidArgumentException('Los datos del pago no son válidos.');
    }

    $pdo->beginTransaction();
    try {
        $findOrder = $pdo->prepare(
            'SELECT id, total, estado FROM pedidos WHERE id = ? FOR UPDATE'
        );
        $findOrder->execute([$orderId]);
        $order = $findOrder->fetch();
        if ($order === false || $order['estado'] === 'cancelado') {
            throw new InvalidArgumentException('Pedido no encontrado o cancelado.');
        }

        $amount = (string) $order['total'];
        if ($amount === '0.00') {
            throw new InvalidArgumentException('El total del pedido debe ser mayor que cero.');
        }
        if ($expectedAmount !== null && !hash_equals($amount, $expectedAmount)) {
            throw new InvalidArgumentException('El importe no coincide con el total del pedido.');
        }

        $findPayment = $pdo->prepare(
            'SELECT metodo, importe, referencia FROM pagos WHERE pedido_id = ? FOR UPDATE'
        );
        $findPayment->execute([$orderId]);
        $existingPayment = $findPayment->fetch();
        if ($existingPayment !== false) {
            $isExactDuplicate = $allowExactDuplicate
                && $reference !== ''
                && $existingPayment['metodo'] === $method
                && hash_equals((string) $existingPayment['importe'], $amount)
                && hash_equals((string) $existingPayment['referencia'], $reference);
            if ($isExactDuplicate) {
                $pdo->commit();
                return 'duplicado';
            }

            throw new InvalidArgumentException('Este pedido ya tiene un pago registrado.');
        }

        $insertPayment = $pdo->prepare(
            'INSERT INTO pagos (pedido_id, metodo, importe, referencia) VALUES (?, ?, ?, ?)'
        );
        $insertPayment->execute([$orderId, $method, $amount, $reference]);
        $pdo->commit();

        return 'procesado';
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}
