<?php

declare(strict_types=1);

require_once __DIR__ . '/database.php';

date_default_timezone_set('America/Mexico_City');

if (session_status() !== PHP_SESSION_ACTIVE) {
    foreach (['session.use_strict_mode', 'session.use_only_cookies'] as $setting) {
        if (ini_set($setting, '1') === false) {
            throw new RuntimeException('No fue posible asegurar la configuración de sesión.');
        }
    }

    $https = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    if (!session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]) || !session_start()) {
        throw new RuntimeException('No fue posible iniciar una sesión segura.');
    }
}

function h(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrfToken(): string
{
    if (!isset($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf'];
}

function verifyCsrf(): void
{
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals(csrfToken(), $token)) {
        http_response_code(403);
        exit('Solicitud no válida. Recarga la página e inténtalo de nuevo.');
    }
}

function currentUser(): ?array
{
    return isset($_SESSION['user']) && is_array($_SESSION['user'])
        ? $_SESSION['user']
        : null;
}

function requireLogin(): array
{
    $user = currentUser();
    if ($user === null) {
        header('Location: /?page=login');
        exit;
    }

    return $user;
}

function requireRoles(array $roles): array
{
    $user = requireLogin();
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        exit('No tienes permiso para acceder a esta sección.');
    }

    return $user;
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function redirect(string $location = '/'): never
{
    header('Location: ' . $location);
    exit;
}

function postString(string $key, int $maxLength): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value)) {
        throw new InvalidArgumentException('Datos del formulario no válidos.');
    }

    $value = trim($value);
    if (mb_strlen($value) > $maxLength) {
        throw new InvalidArgumentException('Uno de los campos supera la longitud permitida.');
    }

    return $value;
}

function positiveInt(mixed $value, int $max = 1000000): ?int
{
    if (!is_string($value) && !is_int($value)) {
        return null;
    }
    if (preg_match('/\A[1-9][0-9]*\z/', (string) $value) !== 1) {
        return null;
    }

    $number = filter_var($value, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => $max],
    ]);

    return $number === false ? null : $number;
}

function requireDatabase(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = connectDatabase();
    }

    return $pdo;
}
