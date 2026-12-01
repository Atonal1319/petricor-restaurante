<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../src/database.php';
require_once __DIR__ . '/../src/payments.php';

if ($argc !== 5) {
    fwrite(STDERR, "Uso: php scripts/simular_pago.php <pedido_id> <referencia> <importe> <metodo>\n");
    fwrite(STDERR, "Métodos: efectivo, tarjeta, transferencia. Solo registra un pago local.\n");
    exit(2);
}

$orderId = filter_var($argv[1], FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 2147483647],
]);
if ($orderId === false) {
    fwrite(STDERR, "El identificador del pedido debe ser un entero positivo.\n");
    exit(2);
}

try {
    $result = recordPayment(
        connectDatabase(),
        $orderId,
        $argv[4],
        $argv[2],
        $argv[3],
        true
    );
    fwrite(STDOUT, $result === 'duplicado'
        ? "Pago ya registrado; no se aplicaron cambios.\n"
        : "Pago simulado y registrado localmente.\n");
} catch (InvalidArgumentException $error) {
    fwrite(STDERR, "Pago rechazado: {$error->getMessage()}\n");
    exit(1);
} catch (PDOException $error) {
    error_log($error->getMessage());
    fwrite(STDERR, "No fue posible registrar el pago; revisa la conexión y permisos de MariaDB.\n");
    exit(1);
} catch (RuntimeException $error) {
    error_log($error->getMessage());
    fwrite(STDERR, "No fue posible procesar el pago; revisa el registro local.\n");
    exit(1);
}
