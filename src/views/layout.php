<?php
$pageTitles = [
    'home' => 'Restaurante en Ciudad Serdán',
    'menu' => 'Menú',
    'story' => 'Sobre Petricor',
    'experiences' => 'Desayunos y reuniones',
    'contact' => 'Ubicación y contacto',
    'reservation' => 'Reservaciones',
    'login' => 'Iniciar sesión',
    'register' => 'Crear cuenta',
    'account' => 'Mi cuenta',
    'reservations' => 'Reservaciones',
    'orders' => 'Pedidos',
    'menu_admin' => 'Administrar menú',
    'inventory' => 'Inventario',
    'reports' => 'Reportes',
];
$pageDescriptions = [
    'home' => 'Conoce Petricor Restaurante en Ciudad Serdán, Puebla: desayunos, rollos, yakimeshi, teppanyaki y opciones para compartir.',
    'menu' => 'Consulta la oferta de Petricor Restaurante y pregunta por la carta y los precios vigentes.',
    'story' => 'Conoce la propuesta de Petricor Restaurante en Ciudad Serdán, Puebla.',
    'experiences' => 'Conoce las opciones de desayuno, paquetes y reuniones de Petricor Restaurante.',
    'contact' => 'Dirección, teléfono, correo de reservaciones y enlaces oficiales de Petricor Restaurante.',
    'reservation' => 'Registra una solicitud de reservación para Petricor Restaurante en Ciudad Serdán.',
];
$privatePages = ['account', 'reservations', 'orders', 'menu_admin', 'inventory', 'reports'];
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= h($pageDescriptions[$page] ?? 'Petricor Restaurante en Ciudad Serdán, Puebla.') ?>">
    <?php if (in_array($page, $privatePages, true)): ?><meta name="robots" content="noindex, nofollow"><?php endif; ?>
    <meta name="theme-color" content="#181113">
    <title><?= h($pageTitles[$page] ?? 'Petricor Restaurante') ?> · Petricor Restaurante</title>
    <link rel="stylesheet" href="/assets/css/styles.css">
    <link rel="stylesheet" href="/assets/css/site.css">
</head>
<body class="page-<?= h($page) ?>">
<a class="skip-link" href="#main">Saltar al contenido</a>
<div class="topline">
    <div class="container topline-inner">
        <span>Ciudad Serdán, Puebla <span aria-hidden="true">·</span> Petricor Restaurante</span>
        <a href="tel:+522454522325">245 452 2325 <span aria-hidden="true">↗</span></a>
    </div>
</div>
<header class="site-header">
    <nav class="nav container" aria-label="Navegación principal">
        <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="nav-links" aria-label="Abrir navegación">
            <span></span><span></span>
        </button>
        <a class="brand" href="/" aria-label="Petricor Restaurante, inicio">
            <img class="brand-mark" src="/assets/images/petricor-perfil.jpg" width="48" height="48" alt="">
            <span class="brand-name">Petricor <span>Restaurante</span></span>
        </a>
        <div class="nav-actions">
            <a class="nav-action" href="/?page=menu">La carta</a>
            <a class="button button-small nav-reserve" href="/?page=reservation">Reservar mesa <span aria-hidden="true">↗</span></a>
        </div>
        <div class="nav-links" id="nav-links">
            <a href="/?page=menu" <?= $page === 'menu' ? 'aria-current="page"' : '' ?>>La carta</a>
            <a href="/?page=story" <?= $page === 'story' ? 'aria-current="page"' : '' ?>>Sobre Petricor</a>
            <a href="/?page=experiences" <?= $page === 'experiences' ? 'aria-current="page"' : '' ?>>Desayunos y reuniones</a>
            <a href="/?page=contact" <?= $page === 'contact' ? 'aria-current="page"' : '' ?>>Visítanos</a>
            <?php if ($user !== null): ?>
                <a class="account-link" href="/?page=account">Hola, <?= h(explode(' ', $user['name'])[0]) ?></a>
                <?php if (in_array($user['role'], ['administrador', 'gerente', 'mesero', 'cocinero'], true)): ?>
                    <a class="staff-link" href="/?page=orders">Pedidos</a>
                <?php endif; ?>
                <?php if (in_array($user['role'], ['administrador', 'gerente', 'mesero'], true)): ?>
                    <a class="staff-link" href="/?page=reservations">Reservas</a>
                <?php endif; ?>
                <?php if (in_array($user['role'], ['administrador', 'gerente'], true)): ?>
                    <a class="staff-link" href="/?page=menu_admin">Gestión</a>
                    <a class="staff-link" href="/?page=reports">Reportes</a>
                <?php endif; ?>
                <?php if (in_array($user['role'], ['administrador', 'gerente', 'cocinero'], true)): ?>
                    <a class="staff-link" href="/?page=inventory">Inventario</a>
                <?php endif; ?>
                <form method="post" class="inline-form logout-form">
                    <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
                    <input type="hidden" name="action" value="logout">
                    <button class="nav-logout" type="submit">Salir</button>
                </form>
            <?php else: ?>
                <a class="login-link" href="/?page=login">Ingresar</a>
            <?php endif; ?>
            <a class="button button-small nav-reserve" href="/?page=reservation">Reservar mesa <span aria-hidden="true">↗</span></a>
            <div class="nav-quick-contact">
                <span>C. 5 Pte. 105 · Centro de Serdán</span>
                <a href="tel:+522454522325">245 452 2325</a>
                <a href="mailto:restaurantepetricor55@gmail.com">Correo de reservaciones</a>
                <a href="https://share.google/wEEAMPa3m1ZNdeIJH" target="_blank" rel="noopener noreferrer">Cómo llegar</a>
            </div>
            <p class="nav-overlay-note" aria-hidden="true">Petricor Restaurante<br><em>Un lugar para compartir.</em></p>
        </div>
    </nav>
</header>

<?php if (is_string($errorMessage)): ?>
    <div class="container notice error" role="alert"><?= h($errorMessage) ?></div>
<?php endif; ?>
<?php if (is_array($flashMessage)): ?>
    <div class="container notice <?= h($flashMessage['type'] ?? 'success') ?>" role="status"><?= h($flashMessage['message'] ?? '') ?></div>
<?php endif; ?>

<main id="main">
    <?php
    $view = __DIR__ . '/' . $page . '.php';
    if (is_file($view)) {
        require $view;
    } else {
        require __DIR__ . '/home.php';
    }
    ?>
</main>

<footer>
    <div class="container footer-main">
        <div class="footer-brand">
            <a class="brand" href="/">
                <img class="brand-mark" src="/assets/images/petricor-perfil.jpg" width="48" height="48" alt="">
                <span class="brand-name">Petricor <span>Restaurante</span></span>
            </a>
            <p>Desayunos, comidas y sabores para compartir en Ciudad Serdán.</p>
            <span>Miguel Perez Mora · Propietario</span>
        </div>
        <div class="footer-column">
            <h2>Explora</h2>
            <a href="/?page=menu">La carta</a>
            <a href="/?page=story">Sobre Petricor</a>
            <a href="/?page=experiences">Desayunos y reuniones</a>
            <a href="/?page=reservation">Reservaciones</a>
        </div>
        <div class="footer-column">
            <h2>Horario</h2>
            <span>Lunes: 11:00 a. m.–6:00 p. m.</span>
            <span>Martes a domingo: 9:00 a. m.–9:00 p. m.</span>
            <a href="tel:+522454522325">245 452 2325</a>
        </div>
        <div class="footer-column">
            <h2>Contacto y ubicación</h2>
            <span>C. 5 Pte. 105, Centro de Serdán</span>
            <span>75520 Cdad. Serdán, Pue.</span>
            <a href="tel:+522454522325">245 452 2325</a>
            <a href="https://share.google/wEEAMPa3m1ZNdeIJH" target="_blank" rel="noopener noreferrer">Abrir en Google Maps ↗</a>
            <a href="https://www.facebook.com/profile.php?id=61566990253664&amp;sk=photos" target="_blank" rel="noopener noreferrer">Facebook ↗</a>
        </div>
    </div>
    <div class="container footer-bottom">
        <span>© <?= date('Y') ?> Petricor Restaurante</span>
        <span>Confirma precios y disponibilidad con el restaurante.</span>
        <a href="/?page=contact">Contacto</a>
    </div>
</footer>
<script src="/assets/js/app.js" defer></script>
</body>
</html>
