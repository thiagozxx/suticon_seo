<?php

define('DB_HOST', 'localhost');
define('DB_NAME', 'suticon_clientes');
define('DB_USER', 'suticon_thiago');
define('DB_PASS', '.Wpz&w9P4IXM');

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    die("FALHA NA CONEXÃO: " . $e->getMessage());
}

$stmt = $pdo->query("SELECT COUNT(*) FROM admin_users WHERE username = 'admin'");
if ($stmt->fetchColumn() == 0) {
    $senha = password_hash('suticon2025', PASSWORD_DEFAULT);
    $pdo->prepare("INSERT INTO admin_users (username, password) VALUES ('admin', ?)")->execute([$senha]);
}