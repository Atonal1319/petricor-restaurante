<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/database.php';

const DEMO_EMAIL = 'cliente.demo@example.test';
const DEMO_PASSWORD = 'PetricorDemo26!';
const DEMO_NAME = 'Cliente de demostración';

$pdo = connectDatabase();
$existingUser = $pdo->prepare(
    'SELECT r.nombre AS rol
     FROM usuarios u
     JOIN roles r ON r.id = u.rol_id
     WHERE u.email = ?
     LIMIT 1'
);
$existingUser->execute([DEMO_EMAIL]);
$existing = $existingUser->fetch();

if ($existing !== false) {
    if ($existing['rol'] !== 'cliente') {
        throw new RuntimeException('El correo reservado para demo ya pertenece a otro rol.');
    }

    fwrite(STDOUT, "La cuenta de demostración ya existe; no se modificó ni se restableció.\n");
    exit(0);
}

$clientRoleId = $pdo->query(
    "SELECT id FROM roles WHERE nombre = 'cliente' LIMIT 1"
)->fetchColumn();

if ($clientRoleId === false) {
    throw new RuntimeException('No existe el rol cliente. Importa sql/schema.sql primero.');
}

$createUser = $pdo->prepare(
    'INSERT INTO usuarios (rol_id, nombre, email, password_hash)
     VALUES (?, ?, ?, ?)'
);
$createUser->execute([
    (int) $clientRoleId,
    DEMO_NAME,
    DEMO_EMAIL,
    password_hash(DEMO_PASSWORD, PASSWORD_DEFAULT),
]);

if ($createUser->rowCount() !== 1) {
    throw new RuntimeException('No se pudo crear la cuenta de demostración.');
}

fwrite(STDOUT, "Cuenta local de demostración creada con rol cliente.\n");
