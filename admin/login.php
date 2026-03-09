<?php
/**
 * admin/login.php
 * Página de login do painel administrativo SUTICON.
 */
session_start();

// Se já está logado, redireciona para o painel
if (isset($_SESSION['admin']) && $_SESSION['admin'] === true) {
    header('Location: /admin/index.php');
    exit;
}

require_once __DIR__ . '/../includes/db.php';

$erro = '';
$next = htmlspecialchars($_GET['next'] ?? '/admin/index.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim($_POST['usuario'] ?? '');
    $senha   = $_POST['senha'] ?? '';

    if (!$usuario || !$senha) {
        $erro = 'Preencha usuário e senha.';
    } else {
        $stmt = $pdo->prepare("SELECT id, password FROM admin_users WHERE username = ? LIMIT 1");
        $stmt->execute([$usuario]);
        $user = $stmt->fetch();

        if ($user && password_verify($senha, $user['password'])) {
            $_SESSION['admin']    = true;
            $_SESSION['username'] = $usuario;
            $redir = filter_var($_POST['next'] ?? '/admin/index.php', FILTER_SANITIZE_URL);
            // Segurança: só redireciona para caminhos internos
            if (!str_starts_with($redir, '/')) $redir = '/admin/index.php';
            header("Location: $redir");
            exit;
        } else {
            $erro = 'Usuário ou senha incorretos.';
        }
    }
}
?>
<!doctype html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Login — Admin SUTICON</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <style>
    body { font-family: 'Inter', 'Segoe UI', sans-serif; }
    input:-webkit-autofill { -webkit-box-shadow: 0 0 0 50px white inset; }
  </style>
</head>
<body class="min-h-screen bg-gradient-to-br from-cyan-700 via-cyan-600 to-teal-600 flex items-center justify-center p-4">

  <div class="w-full max-w-md">
    <!-- Card -->
    <div class="rounded-2xl bg-white shadow-2xl overflow-hidden">

      <!-- Header -->
      <div class="bg-gradient-to-r from-cyan-700 to-cyan-600 px-8 py-8 text-center text-white">
        <img src="/assets/images/logo_suticon.png" alt="SUTICON" class="mx-auto h-12 mb-4">
        <h1 class="text-xl font-bold">Painel Administrativo</h1>
        <p class="text-sm text-cyan-100 mt-1">Acesso restrito — colaboradores SUTICON</p>
      </div>

      <!-- Form -->
      <div class="px-8 py-8">
        <?php if ($erro): ?>
          <div class="mb-5 flex items-center gap-3 rounded-xl bg-red-50 border border-red-200
                      px-4 py-3 text-sm font-medium text-red-700">
            <i class="fas fa-circle-xmark text-lg flex-shrink-0"></i>
            <?= htmlspecialchars($erro) ?>
          </div>
        <?php endif; ?>

        <form method="POST" novalidate class="space-y-5">
          <input type="hidden" name="next" value="<?= $next ?>">

          <div>
            <label for="usuario" class="block text-sm font-semibold text-gray-700 mb-1.5">
              <i class="fas fa-user mr-1.5 text-cyan-500"></i>Usuário
            </label>
            <input type="text" id="usuario" name="usuario" required autofocus
                   autocomplete="username"
                   class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm
                          focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:border-cyan-500
                          transition"
                   placeholder="seu usuário"
                   value="<?= htmlspecialchars($_POST['usuario'] ?? '') ?>">
          </div>

          <div>
            <label for="senha" class="block text-sm font-semibold text-gray-700 mb-1.5">
              <i class="fas fa-lock mr-1.5 text-cyan-500"></i>Senha
            </label>
            <div class="relative">
              <input type="password" id="senha" name="senha" required
                     autocomplete="current-password"
                     class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm pr-12
                            focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:border-cyan-500
                            transition"
                     placeholder="••••••••">
              <button type="button" onclick="toggleSenha()"
                      class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                <i id="olho" class="fas fa-eye"></i>
              </button>
            </div>
          </div>

          <button type="submit"
                  class="w-full rounded-xl bg-cyan-600 py-3.5 text-sm font-bold text-white
                         shadow-lg hover:bg-cyan-700 transition-colors duration-200
                         focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:ring-offset-2">
            <i class="fas fa-sign-in-alt mr-2"></i>Entrar
          </button>
        </form>
      </div>
    </div>

    <p class="mt-5 text-center text-xs text-white/60">
      © <?= date('Y') ?> SUTICON — Todos os direitos reservados
    </p>
  </div>

<script>
  function toggleSenha() {
    const input = document.getElementById('senha');
    const olho  = document.getElementById('olho');
    if (input.type === 'password') {
      input.type = 'text';
      olho.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
      input.type = 'password';
      olho.classList.replace('fa-eye-slash', 'fa-eye');
    }
  }
</script>
</body>
</html>