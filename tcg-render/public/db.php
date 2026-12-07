<?php

$host = getenv('PGHOST');
$database = getenv('PGDATABASE');
$user = getenv('PGUSER');
$password = getenv('PGPASSWORD');
$port = getenv('PGPORT') ?: '5432';

foreach ([$host, $database, $user, $password] as $value) {
    if ($value === false || $value === '') {
        throw new RuntimeException('PostgreSQL connection settings are missing.');
    }
}

$pdo = new PDO(
    "pgsql:host=$host;port=$port;dbname=$database;sslmode=require",
    $user,
    $password,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
