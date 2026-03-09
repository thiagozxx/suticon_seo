<?php
/**
 * admin/catalogo/auth.php
 * Middleware de autenticação do catálogo.
 * Usa a mesma variável de sessão do admin principal: $_SESSION['admin'] === true
 */
session_start();

// Verifica autenticação — mesma sessão do /admin
if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header('Location: /admin/login.php?next=' . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

// Conexão + criação/migração de todas as tabelas do catálogo (categorias, produtos, mensagens)
// O db.php do catálogo já centraliza toda a lógica de schema e seed.
require_once __DIR__ . '/../../catalogo/api/db.php';
