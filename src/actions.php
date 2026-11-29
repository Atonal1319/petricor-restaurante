<?php

declare(strict_types=1);

function handlePost(PDO $pdo): void
{
    verifyCsrf();
    $action = $_POST['action'] ?? '';
    if (!is_string($action)) {
        throw new InvalidArgumentException('Acción no válida.');
    }

    switch ($action) {
        case 'register':
            $name = postString('nombre', 120);
            $email = strtolower(postString('email', 254));
            $phone = postString('telefono', 25);
            $password = $_POST['password'] ?? '';
            if ($name === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false
                || !is_string($password) || strlen($password) < 12 || strlen($password) > 72
            ) {
                throw new InvalidArgumentException('Revisa tus datos. La contraseña debe tener entre 12 y 72 caracteres.');
            }

            $statement = $pdo->prepare(
                "INSERT INTO usuarios (rol_id, nombre, email, telefono, password_hash)
                 SELECT id, ?, ?, ?, ? FROM roles WHERE nombre = 'cliente'"
            );
            try {
                $statement->execute([$name, $email, $phone, password_hash($password, PASSWORD_DEFAULT)]);
            } catch (PDOException $error) {
                if ((string) $error->getCode() === '23000') {
                    throw new InvalidArgumentException('Ya existe una cuenta con ese correo.');
                }
                throw $error;
            }
            loginUser($pdo, $email);
            flash('Tu cuenta quedó creada.');
            redirect('/?page=account');

        case 'login':
            $email = strtolower(postString('email', 254));
            $password = $_POST['password'] ?? '';
            if (!is_string($password)) {
                throw new InvalidArgumentException('Credenciales no válidas.');
            }

            $statement = $pdo->prepare(
                'SELECT u.id, u.nombre, u.email, r.nombre AS role, u.password_hash
                 FROM usuarios u JOIN roles r ON r.id = u.rol_id
                 WHERE u.email = ? AND u.activo = 1'
            );
            $statement->execute([$email]);
            $user = $statement->fetch();
            if ($user === false || !password_verify($password, $user['password_hash'])) {
                throw new InvalidArgumentException('Correo o contraseña incorrectos.');
            }

            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => (int) $user['id'],
                'name' => $user['nombre'],
                'email' => $user['email'],
                'role' => $user['role'],
            ];
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            flash('Bienvenido, ' . $user['nombre'] . '.');
            redirect('/?page=account');

        case 'logout':
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
            }
            session_destroy();
            redirect('/');

        case 'reservation':
            $name = postString('nombre', 120);
            $email = strtolower(postString('email', 254));
            $phone = postString('telefono', 25);
            $date = postString('fecha', 10);
            $time = postString('hora', 5);
            $guests = positiveInt($_POST['personas'] ?? null, 20);
            $notes = postString('notas', 300);
            $moment = DateTimeImmutable::createFromFormat('!Y-m-d H:i', "{$date} {$time}");
            $errors = DateTimeImmutable::getLastErrors();
            if ($name === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false || $phone === ''
                || $guests === null || !$moment || ($errors !== false && ($errors['warning_count'] || $errors['error_count']))
                || $moment < new DateTimeImmutable('now')
            ) {
                throw new InvalidArgumentException('Revisa tus datos e indica una fecha y hora futuras válidas.');
            }

            $user = currentUser();
            $statement = $pdo->prepare(
                'INSERT INTO reservaciones (usuario_id, nombre_cliente, email_cliente, telefono, personas, fecha_hora, notas)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $statement->execute([
                $user['id'] ?? null, $name, $email, $phone, $guests,
                $moment->format('Y-m-d H:i:s'), $notes,
            ]);
            flash('La solicitud quedó registrada. Contacta al restaurante para confirmar disponibilidad; este formulario no envía correo.');
            redirect('/?page=reservation');

        case 'place_order':
            $user = requireRoles(['cliente', 'administrador', 'gerente', 'mesero']);
            $type = $_POST['tipo'] ?? '';
            $allowedTypes = ['salon', 'recoger', 'domicilio'];
            $items = $_POST['items'] ?? [];
            if (!is_string($type) || !in_array($type, $allowedTypes, true) || !is_array($items)) {
                throw new InvalidArgumentException('Pedido no válido.');
            }

            $quantities = [];
            foreach ($items as $dishId => $quantity) {
                $dishId = positiveInt((string) $dishId);
                $quantity = positiveInt($quantity, 20);
                if ($dishId !== null && $quantity !== null) {
                    $quantities[$dishId] = $quantity;
                }
            }
            if ($quantities === [] || count($quantities) > 20) {
                throw new InvalidArgumentException('Selecciona al menos un platillo.');
            }

            $pdo->beginTransaction();
            try {
                $findDish = $pdo->prepare('SELECT nombre, precio FROM platillos WHERE id = ? AND disponible = 1');
                $findRecipe = $pdo->prepare(
                    'SELECT r.ingrediente_id, r.cantidad, i.nombre, i.stock
                     FROM recetas r JOIN ingredientes i ON i.id = r.ingrediente_id
                     WHERE r.platillo_id = ? ORDER BY r.ingrediente_id FOR UPDATE'
                );
                $consumeIngredient = $pdo->prepare(
                    'UPDATE ingredientes SET stock = stock - ? WHERE id = ? AND stock >= ?'
                );
                $recordConsumption = $pdo->prepare(
                    "INSERT INTO movimientos_inventario (ingrediente_id, usuario_id, tipo, cantidad, nota)
                     VALUES (?, ?, 'consumo', ?, ?)"
                );
                $createOrder = $pdo->prepare(
                    'INSERT INTO pedidos (usuario_id, tipo, subtotal, total) VALUES (?, ?, 0, 0)'
                );
                $createOrder->execute([$user['id'], $type]);
                $orderId = (int) $pdo->lastInsertId();
                $insertItem = $pdo->prepare(
                    'INSERT INTO pedido_detalles (pedido_id, platillo_id, cantidad, precio_unitario)
                     VALUES (?, ?, ?, ?)'
                );
                $subtotal = 0.0;
                foreach ($quantities as $dishId => $quantity) {
                    $findDish->execute([$dishId]);
                    $dish = $findDish->fetch();
                    if ($dish === false) {
                        throw new InvalidArgumentException('Uno de los platillos ya no está disponible.');
                    }
                    $findRecipe->execute([$dishId]);
                    foreach ($findRecipe->fetchAll() as $ingredient) {
                        $needed = (float) $ingredient['cantidad'] * $quantity;
                        if ((float) $ingredient['stock'] < $needed) {
                            throw new InvalidArgumentException(
                                'No hay inventario suficiente para preparar ' . $dish['nombre'] . '.'
                            );
                        }
                        $consumeIngredient->execute([$needed, $ingredient['ingrediente_id'], $needed]);
                        if ($consumeIngredient->rowCount() !== 1) {
                            throw new InvalidArgumentException('El inventario cambió; vuelve a intentar el pedido.');
                        }
                        $recordConsumption->execute([
                            $ingredient['ingrediente_id'],
                            $user['id'],
                            number_format($needed, 3, '.', ''),
                            'Consumo del pedido #' . $orderId,
                        ]);
                    }
                    $subtotal += (float) $dish['precio'] * $quantity;
                    $insertItem->execute([$orderId, $dishId, $quantity, $dish['precio']]);
                }

                $updateTotal = $pdo->prepare('UPDATE pedidos SET subtotal = ?, total = ? WHERE id = ?');
                $updateTotal->execute([number_format($subtotal, 2, '.', ''), number_format($subtotal, 2, '.', ''), $orderId]);
                $pdo->commit();
            } catch (Throwable $error) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $error;
            }

            flash("Pedido #{$orderId} recibido.");
            redirect('/?page=orders');

        case 'reservation_status':
            requireRoles(['administrador', 'gerente', 'mesero']);
            $id = positiveInt($_POST['id'] ?? null);
            $status = $_POST['estado'] ?? '';
            if ($id === null || !is_string($status)
                || !in_array($status, ['confirmada', 'cancelada', 'completada'], true)
            ) {
                throw new InvalidArgumentException('Cambio de reservación no válido.');
            }
            $pdo->beginTransaction();
            try {
                $current = $pdo->prepare('SELECT estado FROM reservaciones WHERE id = ? FOR UPDATE');
                $current->execute([$id]);
                $reservation = $current->fetch();
                $allowed = [
                    'solicitada' => ['confirmada', 'cancelada'],
                    'confirmada' => ['cancelada', 'completada'],
                ];
                if ($reservation === false
                    || !in_array($status, $allowed[$reservation['estado']] ?? [], true)
                ) {
                    throw new InvalidArgumentException('La transición de reservación no está permitida.');
                }
                $statement = $pdo->prepare('UPDATE reservaciones SET estado = ? WHERE id = ?');
                $statement->execute([$status, $id]);
                $pdo->commit();
            } catch (Throwable $error) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $error;
            }
            flash('Estado de reservación actualizado.');
            redirect('/?page=reservations');

        case 'order_status':
            $user = requireRoles(['administrador', 'gerente', 'mesero', 'cocinero']);
            $id = positiveInt($_POST['id'] ?? null);
            $status = $_POST['estado'] ?? '';
            if ($id === null || !is_string($status)
                || !in_array($status, ['preparacion', 'listo', 'entregado', 'cancelado'], true)
            ) {
                throw new InvalidArgumentException('Cambio de pedido no válido.');
            }
            $pdo->beginTransaction();
            try {
                $current = $pdo->prepare('SELECT estado FROM pedidos WHERE id = ? FOR UPDATE');
                $current->execute([$id]);
                $order = $current->fetch();
                $allowed = [
                    'nuevo' => ['preparacion', 'cancelado'],
                    'preparacion' => ['listo', 'cancelado'],
                    'listo' => ['entregado', 'cancelado'],
                ];
                if ($order === false || !in_array($status, $allowed[$order['estado']] ?? [], true)) {
                    throw new InvalidArgumentException('La transición de pedido no está permitida.');
                }

                if ($status === 'cancelado') {
                    $recipe = $pdo->prepare(
                        'SELECT d.cantidad AS cantidad_platillos, r.ingrediente_id,
                                r.cantidad AS cantidad_receta
                         FROM pedido_detalles d JOIN recetas r ON r.platillo_id = d.platillo_id
                         WHERE d.pedido_id = ? ORDER BY r.ingrediente_id FOR UPDATE'
                    );
                    $recipe->execute([$id]);
                    $restore = $pdo->prepare('UPDATE ingredientes SET stock = stock + ? WHERE id = ?');
                    $movement = $pdo->prepare(
                        "INSERT INTO movimientos_inventario (ingrediente_id, usuario_id, tipo, cantidad, nota)
                         VALUES (?, ?, 'entrada', ?, ?)"
                    );
                    foreach ($recipe->fetchAll() as $line) {
                        $quantity = (float) $line['cantidad_platillos'] * (float) $line['cantidad_receta'];
                        $restore->execute([$quantity, $line['ingrediente_id']]);
                        $movement->execute([
                            $line['ingrediente_id'],
                            $user['id'],
                            number_format($quantity, 3, '.', ''),
                            'Reintegro por cancelación del pedido #' . $id,
                        ]);
                    }
                }

                $statement = $pdo->prepare('UPDATE pedidos SET estado = ? WHERE id = ?');
                $statement->execute([$status, $id]);
                $pdo->commit();
            } catch (Throwable $error) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $error;
            }
            flash('Estado del pedido actualizado.');
            redirect('/?page=orders');

        case 'save_dish':
            requireRoles(['administrador', 'gerente']);
            $id = positiveInt($_POST['id'] ?? null);
            $name = postString('nombre', 120);
            $description = postString('descripcion', 300);
            $categoryId = positiveInt($_POST['categoria_id'] ?? null);
            $price = filter_var($_POST['precio'] ?? null, FILTER_VALIDATE_FLOAT);
            $cost = filter_var($_POST['costo'] ?? null, FILTER_VALIDATE_FLOAT);
            if ($name === '' || $description === '' || $categoryId === null
                || $price === false || $price < 0 || $price > 99999999.99
                || $cost === false || $cost < 0 || $cost > 99999999.99
            ) {
                throw new InvalidArgumentException('Completa los datos del platillo correctamente.');
            }
            $categoryCheck = $pdo->prepare('SELECT id FROM categorias_menu WHERE id = ? AND activa = 1');
            $categoryCheck->execute([$categoryId]);
            if ($categoryCheck->fetch() === false) {
                throw new InvalidArgumentException('La categoría seleccionada no está disponible.');
            }

            if ($id === null) {
                $statement = $pdo->prepare(
                    'INSERT INTO platillos (categoria_id, nombre, descripcion, precio, costo_estimado)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $statement->execute([$categoryId, $name, $description, $price, $cost]);
            } else {
                $statement = $pdo->prepare(
                    'UPDATE platillos SET categoria_id = ?, nombre = ?, descripcion = ?, precio = ?, costo_estimado = ?
                     WHERE id = ?'
                );
                $statement->execute([$categoryId, $name, $description, $price, $cost, $id]);
            }
            flash('Platillo guardado.');
            redirect('/?page=menu_admin');

        case 'toggle_dish':
            requireRoles(['administrador', 'gerente']);
            $id = positiveInt($_POST['id'] ?? null);
            if ($id === null) {
                throw new InvalidArgumentException('Platillo no válido.');
            }
            $statement = $pdo->prepare('UPDATE platillos SET disponible = NOT disponible WHERE id = ?');
            $statement->execute([$id]);
            flash('Disponibilidad actualizada.');
            redirect('/?page=menu_admin');

        case 'adjust_stock':
            $user = requireRoles(['administrador', 'gerente', 'cocinero']);
            $id = positiveInt($_POST['id'] ?? null);
            $quantity = filter_var($_POST['cantidad'] ?? null, FILTER_VALIDATE_FLOAT);
            $type = $_POST['tipo'] ?? '';
            $note = postString('nota', 255);
            if ($id === null || $quantity === false || $quantity <= 0
                || !is_string($type) || !in_array($type, ['entrada', 'ajuste'], true)
            ) {
                throw new InvalidArgumentException('Movimiento de inventario no válido.');
            }

            $pdo->beginTransaction();
            try {
                $lock = $pdo->prepare('SELECT stock FROM ingredientes WHERE id = ? FOR UPDATE');
                $lock->execute([$id]);
                $ingredient = $lock->fetch();
                if ($ingredient === false) {
                    throw new InvalidArgumentException('Ingrediente no encontrado.');
                }
                $newStock = $type === 'entrada'
                    ? (float) $ingredient['stock'] + $quantity
                    : $quantity;
                $update = $pdo->prepare('UPDATE ingredientes SET stock = ? WHERE id = ?');
                $update->execute([number_format($newStock, 3, '.', ''), $id]);
                $movement = $pdo->prepare(
                    'INSERT INTO movimientos_inventario (ingrediente_id, usuario_id, tipo, cantidad, nota)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $movement->execute([$id, $user['id'], $type, $quantity, $note]);
                $pdo->commit();
            } catch (Throwable $error) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $error;
            }
            flash('Inventario actualizado y movimiento registrado.');
            redirect('/?page=inventory');

        case 'record_payment':
            requireRoles(['administrador', 'gerente', 'mesero']);
            $orderId = positiveInt($_POST['pedido_id'] ?? null);
            $method = $_POST['metodo'] ?? '';
            if ($orderId === null || !is_string($method)
                || !in_array($method, ['efectivo', 'tarjeta', 'transferencia'], true)
            ) {
                throw new InvalidArgumentException('Pago no válido.');
            }
            $pdo->beginTransaction();
            try {
                $statement = $pdo->prepare('SELECT total FROM pedidos WHERE id = ? FOR UPDATE');
                $statement->execute([$orderId]);
                $order = $statement->fetch();
                if ($order === false || $order['estado'] === 'cancelado') {
                    throw new InvalidArgumentException('Pedido no encontrado.');
                }
                $existingPayment = $pdo->prepare('SELECT id FROM pagos WHERE pedido_id = ?');
                $existingPayment->execute([$orderId]);
                if ($existingPayment->fetch() !== false) {
                    throw new InvalidArgumentException('Este pedido ya tiene un pago registrado.');
                }
                $payment = $pdo->prepare(
                    'INSERT INTO pagos (pedido_id, metodo, importe) VALUES (?, ?, ?)'
                );
                $payment->execute([$orderId, $method, $order['total']]);
                $pdo->commit();
            } catch (Throwable $error) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $error;
            }
            flash('Pago registrado.');
            redirect('/?page=reports');

        default:
            throw new InvalidArgumentException('Acción desconocida.');
    }
}

function loginUser(PDO $pdo, string $email): void
{
    $statement = $pdo->prepare(
        'SELECT u.id, u.nombre, u.email, r.nombre AS role
         FROM usuarios u JOIN roles r ON r.id = u.rol_id
         WHERE u.email = ? AND u.activo = 1'
    );
    $statement->execute([$email]);
    $user = $statement->fetch();
    if ($user === false) {
        throw new RuntimeException('No se pudo cargar la cuenta recién creada.');
    }

    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'name' => $user['nombre'],
        'email' => $user['email'],
        'role' => $user['role'],
    ];
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
