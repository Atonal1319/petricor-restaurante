<?php

declare(strict_types=1);

function connectDatabase(): PDO
{
    $config = require __DIR__ . '/config.php';
    $database = $config['database'];

    if ($database['user'] === '') {
        throw new RuntimeException(
            'Configura DB_USER antes de iniciar la aplicación.'
        );
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $database['host'],
        $database['port'],
        $database['name'],
        $database['charset']
    );

    return new PDO($dsn, $database['user'], $database['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}
