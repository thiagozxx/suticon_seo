<?php
/**
 * admin/auth.php
 * Middleware de autenticação — inclua no topo de todas as páginas admin.
 */
session_start();

if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header('Location: /admin/login.php?next=' . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

// Conexão MySQL
require_once __DIR__ . '/../includes/db.php';

// Garante que as tabelas do catálogo existam
$pdo->exec("
    CREATE TABLE IF NOT EXISTS catalogo_produtos (
        id            INT AUTO_INCREMENT PRIMARY KEY,
        nome          VARCHAR(255)  NOT NULL,
        descricao     TEXT,
        imagem        VARCHAR(500)  DEFAULT NULL,
        ativo         TINYINT(1)    DEFAULT 1,
        ordem         INT           DEFAULT 0,
        criado_em     DATETIME      DEFAULT CURRENT_TIMESTAMP,
        atualizado_em DATETIME      DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

$pdo->exec("
    CREATE TABLE IF NOT EXISTS catalogo_mensagens (
        id                INT AUTO_INCREMENT PRIMARY KEY,
        nome              VARCHAR(255) NOT NULL,
        email             VARCHAR(255) NOT NULL,
        mensagem          TEXT         NOT NULL,
        produto_interesse VARCHAR(255) DEFAULT NULL,
        lida              TINYINT(1)   DEFAULT 0,
        recebida_em       DATETIME     DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");
