<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/database.php';
require_once __DIR__ . '/../src/payments.php';

const DEMO_CLIENT_EMAIL = 'cliente.demo@example.test';
const DEMO_CLIENT_PASSWORD = 'PetricorDemo26!';
const DEMO_ADMIN_EMAIL = 'administrador.demo@example.test';
const DEMO_ADMIN_PASSWORD = 'PetricorAdmin26!';

date_default_timezone_set('America/Mexico_City');

function ensureDemoAccount(
    PDO $pdo,
    string $name,
    string $email,
    string $password,
    string $role
): int {
    $find = $pdo->prepare(
        'SELECT u.id, r.nombre AS rol
         FROM usuarios u JOIN roles r ON r.id = u.rol_id
         WHERE u.email = ? LIMIT 1'
    );
    $find->execute([$email]);
    $user = $find->fetch();
    if ($user !== false) {
        if ($user['rol'] !== $role) {
            throw new RuntimeException(sprintf(
                'El correo reservado para demo ya pertenece al rol "%s".',
                $user['rol']
            ));
        }

        return (int) $user['id'];
    }

    $create = $pdo->prepare(
        'INSERT INTO usuarios (rol_id, nombre, email, password_hash)
         SELECT id, ?, ?, ? FROM roles WHERE nombre = ?'
    );
    $create->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
    if ($create->rowCount() !== 1) {
        throw new RuntimeException(sprintf('No se pudo crear la cuenta demo de rol "%s".', $role));
    }

    return (int) $pdo->lastInsertId();
}

function ensureDemoTable(PDO $pdo, string $number, int $capacity): int
{
    $insert = $pdo->prepare(
        "INSERT IGNORE INTO mesas (numero, capacidad, ubicacion) VALUES (?, ?, 'demo local')"
    );
    $insert->execute([$number, $capacity]);
    $find = $pdo->prepare('SELECT id FROM mesas WHERE numero = ?');
    $find->execute([$number]);
    $id = $find->fetchColumn();
    if ($id === false) {
        throw new RuntimeException(sprintf('No se pudo preparar la mesa demo "%s".', $number));
    }

    return (int) $id;
}

function ensureDemoIngredient(
    PDO $pdo,
    string $name,
    string $unit,
    string $openingStock,
    string $minimumStock,
    string $unitCost
): int {
    $insert = $pdo->prepare(
        'INSERT IGNORE INTO ingredientes (nombre, unidad, stock, stock_minimo, costo_unitario)
         VALUES (?, ?, 0, ?, ?)'
    );
    $insert->execute([$name, $unit, $minimumStock, $unitCost]);

    $find = $pdo->prepare('SELECT id FROM ingredientes WHERE nombre = ?');
    $find->execute([$name]);
    $id = $find->fetchColumn();
    if ($id === false) {
        throw new RuntimeException(sprintf('No se pudo preparar el insumo demo "%s".', $name));
    }
    $ingredientId = (int) $id;

    $openingNote = 'DEMO-LOCAL: existencia inicial v1';
    $movementExists = $pdo->prepare(
        'SELECT id FROM movimientos_inventario WHERE ingrediente_id = ? AND nota = ? LIMIT 1'
    );
    $movementExists->execute([$ingredientId, $openingNote]);
    if ($movementExists->fetchColumn() === false) {
        $updateStock = $pdo->prepare('UPDATE ingredientes SET stock = stock + ? WHERE id = ?');
        $updateStock->execute([$openingStock, $ingredientId]);
        $addMovement = $pdo->prepare(
            "INSERT INTO movimientos_inventario (ingrediente_id, tipo, cantidad, nota)
             VALUES (?, 'entrada', ?, ?)"
        );
        $addMovement->execute([$ingredientId, $openingStock, $openingNote]);
    }

    return $ingredientId;
}

function ensureDemoReservation(
    PDO $pdo,
    int $clientId,
    string $name,
    string $email,
    string $status,
    string $dayOffset,
    string $marker
): void {
    $find = $pdo->prepare(
        'SELECT id FROM reservaciones WHERE email_cliente = ? AND notas = ? LIMIT 1'
    );
    $find->execute([$email, $marker]);
    if ($find->fetchColumn() !== false) {
        return;
    }

    $when = (new DateTimeImmutable('today'))
        ->modify($dayOffset)
        ->setTime(13, 0)
        ->format('Y-m-d H:i:s');
    $insert = $pdo->prepare(
        "INSERT INTO reservaciones
            (usuario_id, nombre_cliente, email_cliente, telefono, personas, fecha_hora, estado, notas)
         VALUES (?, ?, ?, '000-000-0000', 2, ?, ?, ?)"
    );
    $insert->execute([$clientId, $name, $email, $when, $status, $marker]);
}

function ensureDemoOrder(
    PDO $pdo,
    int $clientId,
    ?int $tableId,
    string $type,
    string $status,
    string $marker,
    array $items
): int {
    $findExisting = $pdo->prepare(
        'SELECT p.id FROM pedidos p
         JOIN pedido_detalles d ON d.pedido_id = p.id
         WHERE p.usuario_id = ? AND d.observaciones = ? LIMIT 1'
    );
    $findExisting->execute([$clientId, $marker]);
    $existingId = $findExisting->fetchColumn();
    if ($existingId !== false) {
        return (int) $existingId;
    }

    $findDish = $pdo->prepare(
        'SELECT p.id, p.precio FROM platillos p
         JOIN categorias_menu c ON c.id = p.categoria_id
         WHERE c.nombre = ? AND p.nombre = ? AND p.disponible = 1 LIMIT 1'
    );
    $preparedItems = [];
    $totalCents = 0;
    foreach ($items as [$category, $name, $quantity]) {
        $findDish->execute([$category, $name]);
        $dish = $findDish->fetch();
        if ($dish === false) {
            throw new RuntimeException(sprintf(
                'No se encontró el platillo demo "%s" en "%s"; ejecuta primero scripts/seed.php.',
                $name,
                $category
            ));
        }

        [$whole, $fraction] = array_pad(explode('.', (string) $dish['precio'], 2), 2, '0');
        $priceCents = ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
        $totalCents += $priceCents * $quantity;
        $preparedItems[] = [
            'id' => (int) $dish['id'],
            'quantity' => $quantity,
            'price' => (string) $dish['precio'],
        ];
    }

    if ($preparedItems === [] || $totalCents <= 0) {
        throw new RuntimeException('El pedido demo debe incluir platillos con precio mayor que cero.');
    }
    $total = sprintf('%d.%02d', intdiv($totalCents, 100), $totalCents % 100);
    $createOrder = $pdo->prepare(
        'INSERT INTO pedidos (usuario_id, mesa_id, tipo, estado, subtotal, descuento, total)
         VALUES (?, ?, ?, ?, ?, 0, ?)'
    );
    $createOrder->execute([$clientId, $tableId, $type, $status, $total, $total]);
    $orderId = (int) $pdo->lastInsertId();

    $insertItem = $pdo->prepare(
        'INSERT INTO pedido_detalles (pedido_id, platillo_id, cantidad, precio_unitario, observaciones)
         VALUES (?, ?, ?, ?, ?)'
    );
    $findRecipes = $pdo->prepare(
        "SELECT r.ingrediente_id, r.cantidad, i.stock
         FROM recetas r JOIN ingredientes i ON i.id = r.ingrediente_id
         WHERE r.platillo_id = ? AND i.nombre LIKE '[DEMO] %'
         ORDER BY r.ingrediente_id FOR UPDATE"
    );
    $consumeStock = $pdo->prepare(
        'UPDATE ingredientes SET stock = stock - ? WHERE id = ? AND stock >= ?'
    );
    $recordConsumption = $pdo->prepare(
        "INSERT INTO movimientos_inventario (ingrediente_id, usuario_id, tipo, cantidad, nota)
         VALUES (?, ?, 'consumo', ?, ?)"
    );

    foreach ($preparedItems as $item) {
        $insertItem->execute([
            $orderId,
            $item['id'],
            $item['quantity'],
            $item['price'],
            $marker,
        ]);
        $findRecipes->execute([$item['id']]);
        foreach ($findRecipes->fetchAll() as $recipe) {
            $quantityNeeded = round((float) $recipe['cantidad'] * $item['quantity'], 3);
            $quantity = number_format($quantityNeeded, 3, '.', '');
            if ((float) $recipe['stock'] < $quantityNeeded) {
                throw new RuntimeException(sprintf(
                    'No hay suficiente existencia demo para completar el platillo del pedido #%d.',
                    $orderId
                ));
            }
            $consumeStock->execute([$quantity, $recipe['ingrediente_id'], $quantity]);
            if ($consumeStock->rowCount() !== 1) {
                throw new RuntimeException('La existencia demo cambió durante la carga de pedidos.');
            }
            $recordConsumption->execute([
                $recipe['ingrediente_id'],
                $clientId,
                $quantity,
                sprintf('DEMO-LOCAL: consumo %s, pedido #%d', $marker, $orderId),
            ]);
        }
    }

    return $orderId;
}

$pdo = connectDatabase();
$pdo->beginTransaction();
try {
    $clientId = ensureDemoAccount(
        $pdo,
        'Cliente de demostración',
        DEMO_CLIENT_EMAIL,
        DEMO_CLIENT_PASSWORD,
        'cliente'
    );
    ensureDemoAccount(
        $pdo,
        'Administración de demostración',
        DEMO_ADMIN_EMAIL,
        DEMO_ADMIN_PASSWORD,
        'administrador'
    );

    $tableId = ensureDemoTable($pdo, 'DEMO-1', 4);
    $secondTableId = ensureDemoTable($pdo, 'DEMO-2', 2);

    $ingredients = [];
    $ingredients['arroz'] = ensureDemoIngredient(
        $pdo,
        '[DEMO] Arroz',
        'kg',
        '5.000',
        '2.000',
        '28.00'
    );
    $ingredients['pollo'] = ensureDemoIngredient(
        $pdo,
        '[DEMO] Pollo',
        'kg',
        '2.000',
        '0.500',
        '110.00'
    );
    $ingredients['cafe'] = ensureDemoIngredient(
        $pdo,
        '[DEMO] Café',
        'kg',
        '0.500',
        '0.500',
        '160.00'
    );
    $ingredients['leche'] = ensureDemoIngredient(
        $pdo,
        '[DEMO] Leche',
        'L',
        '3.000',
        '0.500',
        '28.00'
    );

    $findDish = $pdo->prepare(
        'SELECT p.id FROM platillos p
         JOIN categorias_menu c ON c.id = p.categoria_id
         WHERE c.nombre = ? AND p.nombre = ? LIMIT 1'
    );
    $recipeInsert = $pdo->prepare(
        'INSERT INTO recetas (platillo_id, ingrediente_id, cantidad) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE cantidad = VALUES(cantidad)'
    );
    $demoRecipes = [
        ['Yakimeshi', 'Yakimeshi de pollo', $ingredients['arroz'], '0.200'],
        ['Yakimeshi', 'Yakimeshi de pollo', $ingredients['pollo'], '0.150'],
        ['Bebidas', 'Capuchino', $ingredients['cafe'], '0.020'],
        ['Bebidas', 'Capuchino', $ingredients['leche'], '0.200'],
    ];
    foreach ($demoRecipes as [$category, $dishName, $ingredientId, $quantity]) {
        $findDish->execute([$category, $dishName]);
        $dishId = $findDish->fetchColumn();
        if ($dishId === false) {
            throw new RuntimeException(sprintf(
                'No se encontró "%s"; ejecuta primero scripts/seed.php.',
                $dishName
            ));
        }
        $recipeInsert->execute([(int) $dishId, $ingredientId, $quantity]);
    }

    ensureDemoReservation(
        $pdo,
        $clientId,
        'Demo - Solicitud pendiente',
        'reserva.pendiente@example.test',
        'solicitada',
        '+2 days',
        'DEMO-LOCAL: reservacion pendiente'
    );
    ensureDemoReservation(
        $pdo,
        $clientId,
        'Demo - Solicitud confirmada',
        'reserva.confirmada@example.test',
        'confirmada',
        '+3 days',
        'DEMO-LOCAL: reservacion confirmada'
    );
    ensureDemoReservation(
        $pdo,
        $clientId,
        'Demo - Visita completada',
        'reserva.completada@example.test',
        'completada',
        '-1 day',
        'DEMO-LOCAL: reservacion completada'
    );

    $orders = [];
    $orders['efectivo'] = ensureDemoOrder(
        $pdo,
        $clientId,
        $tableId,
        'salon',
        'entregado',
        'DEMO-LOCAL: pedido entregado v1',
        [
            ['Yakimeshi', 'Yakimeshi de pollo', 1],
            ['Bebidas', 'Capuchino', 1],
        ]
    );
    $orders['transferencia'] = ensureDemoOrder(
        $pdo,
        $clientId,
        null,
        'recoger',
        'listo',
        'DEMO-LOCAL: pedido listo v1',
        [
            ['Platos fuertes', 'Salmón a la plancha', 1],
            ['Bebidas', 'Agua de Sabor (Jarra)', 1],
        ]
    );
    $orders['pendiente'] = ensureDemoOrder(
        $pdo,
        $clientId,
        null,
        'domicilio',
        'nuevo',
        'DEMO-LOCAL: pedido pendiente v1',
        [
            ['Bebidas', 'Oreo Frappé', 2],
        ]
    );
    $orders['pendiente_cli'] = ensureDemoOrder(
        $pdo,
        $clientId,
        $secondTableId,
        'salon',
        'nuevo',
        'DEMO-LOCAL: pedido pendiente CLI v1',
        [
            ['Rollos salados', 'Philadelphia', 1],
        ]
    );
    $pdo->commit();
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $error;
}

$findTotal = $pdo->prepare('SELECT total FROM pedidos WHERE id = ?');
foreach ([
    [$orders['efectivo'], 'efectivo', 'DEMO-LOCAL-PAGO-EFECTIVO-V1'],
    [$orders['transferencia'], 'transferencia', 'DEMO-LOCAL-PAGO-TRANSFERENCIA-V1'],
] as [$orderId, $method, $reference]) {
    $findTotal->execute([$orderId]);
    $amount = $findTotal->fetchColumn();
    if ($amount === false) {
        throw new RuntimeException(sprintf('No se encontró el pedido demo #%d.', $orderId));
    }
    recordPayment($pdo, $orderId, $method, $reference, (string) $amount, true);
}

fwrite(STDOUT, "Datos locales de demostración listos (seed idempotente).\n");
fwrite(STDOUT, sprintf(
    "Pedidos demo: #%d, #%d, #%d, #%d. Los cambios de estado y pagos existentes se conservan.\n",
    $orders['efectivo'],
    $orders['transferencia'],
    $orders['pendiente'],
    $orders['pendiente_cli']
));
fwrite(STDOUT, "Cliente: " . DEMO_CLIENT_EMAIL . " / " . DEMO_CLIENT_PASSWORD . "\n");
fwrite(STDOUT, "Administrador: " . DEMO_ADMIN_EMAIL . " / " . DEMO_ADMIN_PASSWORD . "\n");
