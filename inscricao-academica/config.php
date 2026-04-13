<?php
session_start();

$DB_HOST = '127.0.0.1';
$DB_NAME = 'inscricao';
$DB_USER = 'root';
$DB_PASS = '@axf2018';

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $exception) {
    die('Erro de conexão com o banco de dados: ' . $exception->getMessage());
}
