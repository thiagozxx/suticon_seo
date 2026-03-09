<?php
$software_dir = __DIR__ . '/software/';
$tokens_dir = __DIR__ . '/tokens/';

$file = $_GET['file'] ?? '';

// Sanitização básica: permite apenas letras, números, hífen, underline, ponto e espaço.
// Remove qualquer tentativa de usar ../ ou caminhos absolutos.
$file = preg_replace('/[^a-zA-Z0-9\._\-\ ]/', '', $file);

// Garante que o arquivo solicitado existe e está dentro do diretório permitido
$filepath = realpath($software_dir . $file);

if (!$filepath || strpos($filepath, realpath($software_dir)) !== 0 || !file_exists($filepath)) {
    die('Arquivo não encontrado ou acesso negado.');
}

$token = bin2hex(random_bytes(16)); // Token mais forte

file_put_contents($tokens_dir . $token . '.txt', $file);

// Redireciona para a página de agradecimento
header('Location: thankyou.php?token=' . $token);
exit;
