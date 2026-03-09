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

// Sanitização redundante para segurança
$file = preg_replace('/[^a-zA-Z0-9\._\-\ ]/', '', $file);
$file_path = realpath($software_dir . $file);

// Validação final do caminho
if (!$file_path || strpos($file_path, realpath($software_dir)) !== 0 || !file_exists($file_path)) {
    unlink($token_file);
    die('Erro de segurança: Arquivo inválido.');
}

// Remove o token para que não seja reutilizado
unlink($token_file);

// Limpa qualquer saída anterior (prevenindo que espaços ou erros quebrem o download)
if (ob_get_level()) ob_end_clean();

// Inicia download com headers robustos
header('Content-Description: File Transfer');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $file . '"');
header('Content-Transfer-Encoding: binary');
header('Expires: 0');
header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
header('Pragma: public');
header('Content-Length: ' . filesize($file_path));

// Lê o arquivo e encerra
readfile($file_path);
exit;
