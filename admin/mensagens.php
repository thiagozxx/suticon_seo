<?php
require_once __DIR__ . '/auth.php';

if (isset($_GET['lida'])) {
    $pdo->prepare("UPDATE catalogo_mensagens SET lida = 1 WHERE id = ?")
        ->execute([(int)$_GET['lida']]);
    header('Location: mensagens.php');
    exit;
}

if (isset($_POST['deletar_id'])) {
    $pdo->prepare("DELETE FROM catalogo_mensagens WHERE id = ?")
        ->execute([(int)$_POST['deletar_id']]);
    header('Location: mensagens.php');
    exit;
}

$filtro   = $_GET['filtro'] ?? 'todas';
$where    = $filtro === 'nao_lidas' ? 'WHERE lida = 0' : '';
$mensagens = $pdo->query("
    SELECT * FROM catalogo_mensagens $where ORDER BY recebida_em DESC
")->fetchAll();

$total_nao_lidas = (int)$pdo->query("SELECT COUNT(*) FROM catalogo_mensagens WHERE lida = 0")->fetchColumn();
$admin_nome = $_SESSION['nome_admin'] ?? 'Administrador';
?>
<!doctype html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Mensagens do Catálogo — Admin SUTICON</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <style>body { font-family: 'Inter', 'Segoe UI', sans-serif; }</style>
</head>
<body class="bg-gray-100 min-h-screen">

<!-- Header -->
<header class="bg-gradient-to-r from-cyan-700 to-cyan-600 text-white shadow-lg">
  <div class="mx-auto max-w-7xl px-6 py-4 flex items-center justify-between">
    <div class="flex items-center gap-3">
      <img src="/assets/images/logo_suticon.png" alt="SUTICON" class="h-9">
      <span class="text-sm font-semibold opacity-80">Mensagens — Catálogo</span>
    </div>
    <div class="flex gap-4 text-sm">
      <a href="index.php" class="hover:underline opacity-80">
        <i class="fas fa-arrow-left mr-1"></i>Produtos
      </a>
      <a href="/admin/index.php" class="hover:underline opacity-80">
        <i class="fas fa-th-large mr-1"></i>Dashboard
      </a>
      <a href="/admin/logout.php" class="hover:underline opacity-80">
        <i class="fas fa-sign-out-alt mr-1"></i>Sair
      </a>
    </div>
  </div>
</header>

<main class="mx-auto max-w-7xl px-6 py-10">

  <!-- Topo -->
  <div class="mb-8 flex flex-wrap items-center justify-between gap-4">
    <div>
      <h1 class="text-2xl font-bold text-gray-800">Mensagens Recebidas</h1>
      <p class="text-sm text-gray-500 mt-1">
        <?= count($mensagens) ?> mensagem(ns) — 
        <span class="text-<?= $total_nao_lidas > 0 ? 'red' : 'gray' ?>-600 font-semibold">
          <?= $total_nao_lidas ?> não lida(s)
        </span>
      </p>
    </div>
    <!-- Filtro -->
    <div class="flex gap-2 rounded-xl bg-white p-1 shadow-sm border border-gray-200">
      <a href="?filtro=todas"
         class="rounded-lg px-4 py-2 text-sm font-semibold transition
                <?= $filtro !== 'nao_lidas' ? 'bg-cyan-600 text-white' : 'text-gray-600 hover:bg-gray-100' ?>">
        Todas
      </a>
      <a href="?filtro=nao_lidas"
         class="rounded-lg px-4 py-2 text-sm font-semibold transition flex items-center gap-2
                <?= $filtro === 'nao_lidas' ? 'bg-cyan-600 text-white' : 'text-gray-600 hover:bg-gray-100' ?>">
        Não lidas
        <?php if ($total_nao_lidas > 0): ?>
          <span class="rounded-full bg-red-500 text-white text-xs px-2 py-0.5">
            <?= $total_nao_lidas ?>
          </span>
        <?php endif; ?>
      </a>
    </div>
  </div>

  <!-- Lista de mensagens -->
  <?php if (empty($mensagens)): ?>
    <div class="rounded-2xl bg-white shadow py-20 text-center text-gray-400">
      <i class="fas fa-inbox text-5xl mb-4 block text-gray-300"></i>
      <p class="text-lg font-semibold">Nenhuma mensagem encontrada</p>
    </div>
  <?php else: ?>
    <div class="space-y-4">
      <?php foreach ($mensagens as $m): ?>
        <div class="rounded-2xl bg-white shadow-sm border
                    <?= !$m['lida'] ? 'border-cyan-300 ring-1 ring-cyan-200' : 'border-gray-100' ?>
                    overflow-hidden transition hover:shadow-md">

          <!-- Cabeçalho da mensagem -->
          <div class="flex flex-wrap items-start justify-between gap-4 px-6 py-4
                      <?= !$m['lida'] ? 'bg-cyan-50' : 'bg-gray-50' ?>">
            <div class="flex items-center gap-3">
              <div class="flex h-10 w-10 flex-shrink-0 items-center justify-center
                          rounded-full bg-cyan-100 text-cyan-600 font-bold">
                <?= mb_strtoupper(mb_substr($m['nome'], 0, 1)) ?>
              </div>
              <div>
                <p class="font-bold text-gray-800"><?= htmlspecialchars($m['nome']) ?></p>
                <a href="mailto:<?= htmlspecialchars($m['email']) ?>"
                   class="text-sm text-cyan-600 hover:underline">
                  <?= htmlspecialchars($m['email']) ?>
                </a>
              </div>
              <?php if (!$m['lida']): ?>
                <span class="rounded-full bg-cyan-100 px-2.5 py-0.5 text-xs font-bold text-cyan-700">
                  NOVA
                </span>
              <?php endif; ?>
            </div>
            <div class="flex items-center gap-3 text-sm">
              <time class="text-gray-400" datetime="<?= $m['recebida_em'] ?>">
                <i class="fas fa-clock mr-1"></i>
                <?= date('d/m/Y \à\s H\hi', strtotime($m['recebida_em'])) ?>
              </time>
              <?php if (!$m['lida']): ?>
                <a href="?lida=<?= $m['id'] ?>&filtro=<?= $filtro ?>"
                   class="rounded-lg bg-green-100 px-3 py-1 text-xs font-semibold text-green-700
                          hover:bg-green-200 transition">
                  <i class="fas fa-check mr-1"></i>Marcar lida
                </a>
              <?php endif; ?>
              <form method="POST" onsubmit="return confirm('Excluir esta mensagem?')">
                <input type="hidden" name="deletar_id" value="<?= $m['id'] ?>">
                <button type="submit"
                        class="rounded-lg bg-red-50 px-3 py-1 text-xs font-semibold text-red-600
                               hover:bg-red-100 transition">
                  <i class="fas fa-trash"></i>
                </button>
              </form>
            </div>
          </div>

          <!-- Corpo da mensagem -->
          <div class="px-6 py-5">
            <?php if ($m['produto_interesse']): ?>
              <div class="mb-3 inline-flex items-center gap-2 rounded-full bg-cyan-50 px-3 py-1
                          text-xs font-semibold text-cyan-700">
                <i class="fas fa-box"></i>
                Produto de interesse: <strong><?= htmlspecialchars($m['produto_interesse']) ?></strong>
              </div>
            <?php endif; ?>
            <p class="text-gray-700 text-sm leading-relaxed whitespace-pre-wrap">
              <?= htmlspecialchars($m['mensagem']) ?>
            </p>
          </div>

          <!-- Ações de resposta -->
          <div class="border-t border-gray-100 px-6 py-3 flex gap-4">
            <a href="mailto:<?= htmlspecialchars($m['email']) ?>?subject=Resposta: Catálogo SUTICON"
               class="text-sm text-cyan-600 hover:underline font-medium">
              <i class="fas fa-reply mr-1"></i>Responder por e-mail
            </a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</main>
</body>
</html>
