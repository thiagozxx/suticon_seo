<?php
$software_dir = __DIR__ . '/software/';
$tokens_dir = __DIR__ . '/tokens/';

$token = $_GET['token'] ?? '';
$token_file = $tokens_dir . $token . '.txt';

if (!file_exists($token_file)) {
    die('Token inválido ou expirado.');
}

// Lê o nome do arquivo
$file = trim(file_get_contents($token_file));
$file_path = $software_dir . $file;

// Remove o token **apenas aqui**
unlink($token_file);

// Inicia download
header('Content-Description: File Transfer');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . basename($file_path) . '"');
header('Content-Length: ' . filesize($file_path));
flush();
readfile($file_path);
exit;
