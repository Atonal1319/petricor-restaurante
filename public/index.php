<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';
require_once __DIR__ . '/../src/actions.php';

$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($requestMethod, ['GET', 'HEAD', 'POST'], true)) {
    http_response_code(405);
    header('Allow: GET, HEAD, POST');
    exit('Método no permitido.');
}

$page = $_GET['page'] ?? 'home';
$allowedPages = [
    'home', 'menu', 'story', 'experiences', 'contact', 'login', 'register',
    'account', 'reservation', 'reservations', 'orders', 'menu_admin',
    'inventory', 'reports',
];
if (!is_string($page) || !in_array($page, $allowedPages, true)) {
    http_response_code(404);
    $page = 'home';
    $pageError = 'La página solicitada no existe.';
}

$errorMessage = $pageError ?? null;
$flashMessage = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$user = currentUser();
$dishes = [];
$categories = [];
$orders = [];
$reservations = [];
$reservationDate = '';
$dayReservations = [];
$reservationLog = [];
$ingredients = [];
$inventoryMovements = [];
$adminDishes = [];
$topDishes = [];
$todaySales = 0;
$monthSales = 0;
$lowStock = 0;
$pendingReservations = 0;

$recentPayments = [];
$unpaidOrders = [];

try {
    $pdo = requireDatabase();
    if ($requestMethod === 'POST') {
        try {
            handlePost($pdo);
        } catch (InvalidArgumentException $error) {
            $errorMessage = $error->getMessage();
            if (http_response_code() === 200) {
                http_response_code(400);
            }
        }
    }

    $user = currentUser();
    $dishes = $pdo->query(
        'SELECT p.id, p.nombre, p.descripcion, p.precio, p.costo_estimado, p.disponible,
                c.nombre AS categoria
         FROM platillos p JOIN categorias_menu c ON c.id = p.categoria_id
         ORDER BY c.nombre, p.nombre'
    )->fetchAll();
    $categories = $pdo->query('SELECT id, nombre FROM categorias_menu WHERE activa = 1 ORDER BY nombre')
        ->fetchAll();

    if ($page === 'account') {
        $user = requireLogin();
    } elseif ($page === 'reservations') {
        requireRoles(['administrador', 'gerente', 'mesero']);
    } elseif ($page === 'orders') {
        $user = requireLogin();
    } elseif ($page === 'menu_admin') {
        requireRoles(['administrador', 'gerente']);
    } elseif ($page === 'inventory') {
        requireRoles(['administrador', 'gerente', 'cocinero']);
    } elseif ($page === 'reports') {
        requireRoles(['administrador', 'gerente']);
    }

    if ($page === 'reservations') {
        $reservationDate = $_GET['fecha'] ?? '';
        $validDate = is_string($reservationDate)
            ? DateTimeImmutable::createFromFormat('!Y-m-d', $reservationDate)
            : false;
        if ($validDate !== false && $validDate->format('Y-m-d') === $reservationDate) {
            $statement = $pdo->prepare('CALL sp_reservaciones_por_fecha(?)');
            $statement->execute([$reservationDate]);
            $dayReservations = $statement->fetchAll();
            $statement->closeCursor();
        } else {
            $reservationDate = '';
        }
        $reservations = $pdo->query(
            'SELECT * FROM reservaciones ORDER BY fecha_hora DESC LIMIT 100'
        )->fetchAll();
        $reservationLog = $pdo->query(
            'SELECT b.reservacion_id, b.estado_anterior, b.estado_nuevo, b.cambiado_en,
                    r.nombre_cliente
             FROM bitacora_reservaciones b
             JOIN reservaciones r ON r.id = b.reservacion_id
             ORDER BY b.id DESC LIMIT 20'
        )->fetchAll();
    }

    if ($page === 'orders') {
        $user = requireLogin();
        $staffRoles = ['administrador', 'gerente', 'mesero', 'cocinero'];
        if (in_array($user['role'], $staffRoles, true)) {
            $orders = $pdo->query(
                'SELECT p.*, u.nombre AS cliente,
                        pg.metodo AS pago_metodo, pg.importe AS pago_importe,
                        pg.referencia AS pago_referencia, pg.pagado_en
                 FROM pedidos p
                 LEFT JOIN usuarios u ON u.id = p.usuario_id
                 LEFT JOIN pagos pg ON pg.pedido_id = p.id
                 ORDER BY p.creado_en DESC LIMIT 100'
            )->fetchAll();
        } else {
            $statement = $pdo->prepare(
                'SELECT p.*, u.nombre AS cliente,
                        pg.metodo AS pago_metodo, pg.importe AS pago_importe,
                        pg.referencia AS pago_referencia, pg.pagado_en
                 FROM pedidos p
                 LEFT JOIN usuarios u ON u.id = p.usuario_id
                 LEFT JOIN pagos pg ON pg.pedido_id = p.id
                 WHERE p.usuario_id = ? ORDER BY p.creado_en DESC LIMIT 100'
            );
            $statement->execute([$user['id']]);
            $orders = $statement->fetchAll();
        }
        $itemsStatement = $pdo->prepare(
            'SELECT d.cantidad, d.precio_unitario, p.nombre
             FROM pedido_detalles d JOIN platillos p ON p.id = d.platillo_id
             WHERE d.pedido_id = ?'
        );
        foreach ($orders as &$order) {
            $itemsStatement->execute([$order['id']]);
            $order['items'] = $itemsStatement->fetchAll();
        }
        unset($order);
    }

    if ($page === 'menu_admin') {
        $adminDishes = $dishes;
    }

    if ($page === 'inventory') {
        $ingredients = $pdo->query(
            'SELECT id, nombre, unidad, stock, stock_minimo, costo_unitario,
                    (stock <= stock_minimo) AS bajo_minimo
             FROM ingredientes ORDER BY nombre'
        )->fetchAll();
        $inventoryMovements = $pdo->query(
            'SELECT m.tipo, m.cantidad, m.nota, m.creado_en,
                    i.nombre AS ingrediente, i.unidad, u.nombre AS usuario
             FROM movimientos_inventario m
             JOIN ingredientes i ON i.id = m.ingrediente_id
             LEFT JOIN usuarios u ON u.id = m.usuario_id
             ORDER BY m.id DESC LIMIT 50'
        )->fetchAll();
    }

    if ($page === 'reports') {
        $todaySales = $pdo->query(
            "SELECT COALESCE(SUM(importe), 0) FROM pagos WHERE DATE(pagado_en) = CURRENT_DATE()"
        )->fetchColumn();
        $monthSales = $pdo->query(
            "SELECT COALESCE(SUM(importe), 0) FROM pagos
             WHERE YEAR(pagado_en) = YEAR(CURRENT_DATE()) AND MONTH(pagado_en) = MONTH(CURRENT_DATE())"
        )->fetchColumn();
        $topDishes = $pdo->query(
            "SELECT p.nombre, SUM(d.cantidad) AS unidades, SUM(d.cantidad * d.precio_unitario) AS venta
             FROM pedido_detalles d JOIN platillos p ON p.id = d.platillo_id
             JOIN pedidos o ON o.id = d.pedido_id
             WHERE o.estado <> 'cancelado' AND o.creado_en >= DATE_SUB(CURRENT_DATE(), INTERVAL 30 DAY)
             GROUP BY p.id, p.nombre ORDER BY unidades DESC LIMIT 5"
        )->fetchAll();
        $lowStock = (int) $pdo->query(
            'SELECT COUNT(*) FROM ingredientes WHERE stock <= stock_minimo'
        )->fetchColumn();
        $pendingReservations = (int) $pdo->query(
            "SELECT COUNT(*) FROM reservaciones WHERE estado = 'solicitada'"
        )->fetchColumn();
        $unpaidOrders = $pdo->query(
            "SELECT p.id, p.tipo, p.estado, p.total, p.creado_en, u.nombre AS cliente
             FROM pedidos p
             LEFT JOIN pagos pg ON pg.pedido_id = p.id
             LEFT JOIN usuarios u ON u.id = p.usuario_id
             WHERE pg.id IS NULL AND p.estado <> 'cancelado'
             ORDER BY p.id DESC LIMIT 25"
        )->fetchAll();
        $recentPayments = $pdo->query(
            'SELECT pg.pedido_id, pg.metodo, pg.importe, pg.referencia, pg.pagado_en,
                    u.nombre AS cliente
             FROM pagos pg
             JOIN pedidos p ON p.id = pg.pedido_id
             LEFT JOIN usuarios u ON u.id = p.usuario_id
             ORDER BY pg.id DESC LIMIT 25'
        )->fetchAll();
    }
} catch (PDOException $error) {
    error_log($error->getMessage());
    http_response_code(500);
    $errorMessage = 'No se pudo completar la operación. Comprueba que la base de datos esté preparada y revisa el registro PHP.';
} catch (RuntimeException $error) {
    error_log($error->getMessage());
    http_response_code(500);
    $errorMessage = 'No fue posible cargar el sistema. Revisa la configuración local.';
}

require __DIR__ . '/../src/views/layout.php';
