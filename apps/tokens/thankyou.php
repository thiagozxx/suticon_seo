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

// Remove o token (opcional, para expirar)
unlink($token_file);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Obrigado pelo Download - SUTICON</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 flex flex-col items-center min-h-screen" data-download-url="download.php?file=<?= urlencode($file) ?>">

<header class="w-full bg-gray-200 py-4 flex justify-center shadow">
    <img src="logo/logo_suticon.png" alt="SUTICON" class="h-12">
</header>

<main class="flex flex-col items-center justify-center flex-1 px-4 text-center">
    <h1 class="text-3xl font-bold text-gray-900 mb-4">Quase lá!</h1>
    <p class="text-lg text-gray-700 mb-6">
        O download do instalador <span class="font-semibold text-gray-900"><?= htmlspecialchars($file) ?></span> começará em 
        <span id="counter" class="font-bold text-cyan-700">5</span> segundos.
    </p>
    <div class="loader border-4 border-cyan-300 border-t-cyan-700 rounded-full w-12 h-12 animate-spin mb-6"></div>
    <a href="index.html" class="mt-8 bg-cyan-700 text-white px-6 py-3 rounded hover:bg-cyan-800 transition">Voltar para Softwares</a>
</main>

<footer class="w-full bg-gray-100 text-gray-600 py-6 text-center">
    © 2025 SUTICON. Todos os direitos reservados.
</footer>

<script src="script/timer.js"></script>
</body>
</html>
