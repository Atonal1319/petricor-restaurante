<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/database.php';

$name = trim((string) getenv('STAFF_NAME'));
$email = strtolower(trim((string) getenv('STAFF_EMAIL')));
$password = (string) getenv('STAFF_PASSWORD');
$role = trim((string) (getenv('STAFF_ROLE') ?: 'administrador'));
$interactive = function_exists('stream_isatty') && stream_isatty(STDIN);

if ($interactive) {
    if ($name === '') {
        fwrite(STDOUT, 'Nombre del personal: ');
        $name = trim((string) fgets(STDIN));
    }
    if ($email === '') {
        fwrite(STDOUT, 'Correo: ');
        $email = strtolower(trim((string) fgets(STDIN)));
    }
    if (getenv('STAFF_ROLE') === false) {
        fwrite(STDOUT, 'Rol (administrador/gerente/mesero/cocinero) [administrador]: ');
        $roleInput = trim((string) fgets(STDIN));
        if ($roleInput !== '') {
            $role = $roleInput;
        }
    }
    if ($password === '') {
        fwrite(STDOUT, 'Contraseña nueva (12-72 caracteres): ');
        exec('/bin/stty -echo < /dev/tty', $output, $status);
        $password = rtrim((string) fgets(STDIN), "\r\n");
        exec('/bin/stty echo < /dev/tty');
        fwrite(STDOUT, PHP_EOL);
        if ($status !== 0) {
            fwrite(STDERR, "No fue posible ocultar la contraseña en esta terminal.\n");
            exit(2);
        }
    }
}

if ($name === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false
    || strlen($password) < 12 || strlen($password) > 72
) {
    fwrite(STDERR, "Define STAFF_NAME, STAFF_EMAIL y STAFF_PASSWORD (12-72 caracteres).\n");
    exit(2);
}

$pdo = connectDatabase();
try {
    $statement = $pdo->prepare(
        'INSERT INTO usuarios (rol_id, nombre, email, password_hash)
         SELECT r.id, ?, ?, ? FROM roles r WHERE r.nombre = ?'
    );
    $statement->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
} catch (PDOException $error) {
    if ((string) $error->getCode() === '23000') {
        fwrite(STDERR, "Ese correo ya tiene cuenta o el rol no existe.\n");
        exit(1);
    }
    throw $error;
}

if ($statement->rowCount() !== 1) {
    fwrite(STDERR, "No se creó la cuenta. Verifica el rol o si el correo ya existe.\n");
    exit(1);
}

fwrite(STDOUT, "Cuenta de {$role} creada.\n");
