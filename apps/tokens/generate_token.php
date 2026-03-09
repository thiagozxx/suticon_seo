<?php
$software_dir = __DIR__ . '/software/';
$tokens_dir = __DIR__ . '/tokens/';

$file = $_GET['file'] ?? '';
$filepath = $software_dir . $file;

if (!file_exists($filepath)) {
    die('Arquivo não encontrado.');
}

$token = bin2hex(random_bytes(8));

file_put_contents($tokens_dir . $token . '.txt', $file);

// Redireciona para a página de agradecimento
header('Location: thankyou.php?token=' . $token);
exit;
?>
