<?php
declare(strict_types=1);

function database(): PDO {
    $host = getenv('DB_HOST') ?: '127.0.0.1';
    $name = getenv('DB_NAME') ?: 'crm';
    $user = getenv('DB_USER') ?: 'crm_user';
    $pass = getenv('DB_PASSWORD');
    if ($pass === false || $pass === '') {
        throw new RuntimeException('Set DB_PASSWORD in the environment.');
    }
    return new PDO("mysql:host={$host};dbname={$name};charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}
