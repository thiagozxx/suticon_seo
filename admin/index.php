<?php
/**
 * admin/catalogo/index.php
 * Listagem de produtos do catálogo + badge de mensagens não lidas.
 */
require_once __DIR__ . '/auth.php';

// ── Dados ─────────────────────────────────────────────────────────────────
$produtos  = $pdo->query("SELECT * FROM catalogo_produtos ORDER BY ordem ASC, criado_em DESC")->fetchAll();
$nao_lidas = (int)$pdo->query("SELECT COUNT(*) FROM catalogo_mensagens WHERE lida = 0")->fetchColumn();

// ── Toggle ativo / inativo via GET ────────────────────────────────────────
if (isset($_GET['toggle'])) {
    $id_t = (int)$_GET['toggle'];
    $pdo->prepare("UPDATE catalogo_produtos SET ativo = NOT ativo WHERE id = ?")->execute([$id_t]);
    header('Location: index.php');
    exit;
}

$admin_nome = $_SESSION['nome_admin'] ?? 'Administrador';
?>
<!doctype html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Catálogo — Admin SUTICON</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <style>
    body { font-family: 'Inter', 'Segoe UI', sans-serif; }
    .thumb { width:72px; height:52px; object-fit:cover; border-radius:.5rem; }
    .thumb-placeholder { width:72px; height:52px; display:flex; align-items:center;
                         justify-content:center; background:#e0f2fe; border-radius:.5rem;
                         color:#0891b2; font-size:1.4rem; }
  </style>
</head>
<body class="bg-gray-100 min-h-screen">

<!-- Sidebar / Header -->
<header class="bg-gradient-to-r from-cyan-700 to-cyan-600 text-white shadow-lg">
  <div class="mx-auto max-w-7xl px-6 py-4 flex items-center justify-between">
    <div class="flex items-center gap-3">
      <img src="/assets/images/logo_suticon.png" alt="SUTICON" class="h-9">
      <span class="text-sm font-semibold opacity-80">Painel Admin — Catálogo</span>
    </div>
    <div class="flex items-center gap-4 text-sm">
      <span class="opacity-80"><i class="fas fa-user mr-1"></i><?= htmlspecialchars($admin_nome) ?></span>
      <a href="/admin/index.php" class="hover:underline opacity-80"><i class="fas fa-th-large mr-1"></i>Dashboard</a>
      <a href="/admin/logout.php" class="hover:underline opacity-80"><i class="fas fa-sign-out-alt mr-1"></i>Sair</a>
    </div>
  </div>
</header>

<main class="mx-auto max-w-7xl px-6 py-10">

  <!-- Ações -->
  <div class="mb-8 flex flex-wrap items-center justify-between gap-4">
    <div>
      <h1 class="text-2xl font-bold text-gray-800">Catálogo de Produtos</h1>
      <p class="text-sm text-gray-500 mt-1"><?= count($produtos) ?> produto(s) cadastrado(s)</p>
    </div>
    <div class="flex gap-3">
      <a href="mensagens.php"
         class="relative inline-flex items-center gap-2 rounded-xl bg-white px-5 py-2.5
                text-sm font-semibold text-gray-700 shadow hover:bg-gray-50 border border-gray-200">
        <i class="fas fa-inbox text-cyan-600"></i> Mensagens
        <?php if ($nao_lidas > 0): ?>
          <span class="absolute -top-2 -right-2 flex h-5 w-5 items-center justify-center
                       rounded-full bg-red-500 text-xs text-white font-bold">
            <?= $nao_lidas ?>
          </span>
        <?php endif; ?>
      </a>
      <a href="produto.php"
         class="inline-flex items-center gap-2 rounded-xl bg-cyan-600 px-5 py-2.5
                text-sm font-bold text-white shadow hover:bg-cyan-700 transition">
        <i class="fas fa-plus"></i> Novo Produto
      </a>
    </div>
  </div>

  <!-- Tabela -->
  <div class="overflow-hidden rounded-2xl bg-white shadow">
    <?php if (empty($produtos)): ?>
      <div class="py-20 text-center text-gray-400">
        <i class="fas fa-box-open text-5xl mb-4 block text-gray-300"></i>
        <p class="text-lg font-semibold">Nenhum produto cadastrado</p>
        <a href="produto.php" class="mt-4 inline-block text-cyan-600 hover:underline font-medium">
          Adicionar primeiro produto →
        </a>
      </div>
    <?php else: ?>
      <table class="w-full text-sm">
        <thead class="bg-gray-50 text-gray-500 uppercase text-xs tracking-wider">
          <tr>
            <th class="px-6 py-4 text-left">Imagem</th>
            <th class="px-6 py-4 text-left">Nome</th>
            <th class="px-6 py-4 text-left hidden md:table-cell">Descrição</th>
            <th class="px-6 py-4 text-center">Ordem</th>
            <th class="px-6 py-4 text-center">Status</th>
            <th class="px-6 py-4 text-center">Ações</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
          <?php foreach ($produtos as $p): ?>
            <tr class="hover:bg-gray-50 transition" data-id="<?= $p['id'] ?>">
              <td class="px-6 py-4">
                <?php if ($p['imagem']): ?>
                  <img src="/catalogo/uploads/<?= htmlspecialchars(basename($p['imagem'])) ?>"
                       alt="" class="thumb">
                <?php else: ?>
                  <div class="thumb-placeholder"><i class="fas fa-image"></i></div>
                <?php endif; ?>
              </td>
              <td class="px-6 py-4 font-semibold text-gray-800">
                <?= htmlspecialchars($p['nome']) ?>
              </td>
              <td class="px-6 py-4 text-gray-500 hidden md:table-cell max-w-xs truncate">
                <?= htmlspecialchars($p['descricao'] ?? '') ?>
              </td>
              <td class="px-6 py-4 text-center text-gray-600"><?= (int)$p['ordem'] ?></td>
              <td class="px-6 py-4 text-center">
                <a href="?toggle=<?= $p['id'] ?>"
                   class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold
                          <?= $p['ativo'] ? 'bg-green-100 text-green-700 hover:bg-green-200' : 'bg-gray-100 text-gray-500 hover:bg-gray-200' ?>"
                   title="Clique para <?= $p['ativo'] ? 'desativar' : 'ativar' ?>">
                  <i class="fas <?= $p['ativo'] ? 'fa-eye' : 'fa-eye-slash' ?>"></i>
                  <?= $p['ativo'] ? 'Ativo' : 'Inativo' ?>
                </a>
              </td>
              <td class="px-6 py-4 text-center">
                <div class="flex items-center justify-center gap-2">
                  <a href="produto.php?id=<?= $p['id'] ?>"
                     class="rounded-lg bg-cyan-50 px-3 py-1.5 text-xs font-semibold text-cyan-700
                            hover:bg-cyan-100 transition"
                     title="Editar">
                    <i class="fas fa-pencil"></i> Editar
                  </a>
                  <button onclick="confirmarDelete(<?= $p['id'] ?>, '<?= htmlspecialchars(addslashes($p['nome'])) ?>')"
                          class="rounded-lg bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-600
                                 hover:bg-red-100 transition"
                          title="Excluir">
                    <i class="fas fa-trash"></i> Excluir
                  </button>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>

  <!-- Link catálogo público -->
  <p class="mt-6 text-center text-sm text-gray-400">
    <a href="/catalogo/" target="_blank" class="text-cyan-600 hover:underline">
      <i class="fas fa-external-link-alt mr-1"></i> Ver catálogo público
    </a>
  </p>
</main>

<!-- Modal de confirmação de delete -->
<div id="modal-delete" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4 backdrop-blur-sm">
  <div class="w-full max-w-sm rounded-2xl bg-white p-8 shadow-2xl text-center">
    <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-red-100">
      <i class="fas fa-trash text-2xl text-red-500"></i>
    </div>
    <h3 class="text-lg font-bold text-gray-800">Excluir Produto?</h3>
    <p class="mt-2 text-gray-500" id="modal-nome-produto"></p>
    <p class="mt-1 text-xs text-red-500">Esta ação não pode ser desfeita.</p>
    <div class="mt-6 flex gap-3">
      <button onclick="fecharModal()"
              class="flex-1 rounded-xl border border-gray-300 py-2.5 text-sm font-semibold
                     text-gray-700 hover:bg-gray-50">
        Cancelar
      </button>
      <button id="btn-confirmar-delete"
              class="flex-1 rounded-xl bg-red-600 py-2.5 text-sm font-bold text-white
                     hover:bg-red-700 transition">
        <i class="fas fa-trash mr-1"></i> Excluir
      </button>
    </div>
  </div>
</div>

<script>
  let idParaDeletar = null;

  function confirmarDelete(id, nome) {
    idParaDeletar = id;
    document.getElementById('modal-nome-produto').textContent = `"${nome}"`;
    document.getElementById('modal-delete').classList.remove('hidden');
    document.getElementById('modal-delete').classList.add('flex');
  }

  function fecharModal() {
    document.getElementById('modal-delete').classList.add('hidden');
    document.getElementById('modal-delete').classList.remove('flex');
    idParaDeletar = null;
  }

  document.getElementById('btn-confirmar-delete').addEventListener('click', async () => {
    if (!idParaDeletar) return;
    const btn = document.getElementById('btn-confirmar-delete');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Excluindo…';

    const fd = new FormData();
    fd.append('id', idParaDeletar);

    const r = await fetch('deletar.php', { method: 'POST', body: fd });
    const j = await r.json();

    if (j.ok) {
      // Remove a linha da tabela sem recarregar
      document.querySelector(`[data-id="${idParaDeletar}"]`)?.remove();
      fecharModal();
    } else {
      alert(j.msg || 'Erro ao excluir.');
      btn.disabled = false;
      btn.innerHTML = '<i class="fas fa-trash mr-1"></i> Excluir';
    }
  });

  // Fecha modal ao clicar fora
  document.getElementById('modal-delete').addEventListener('click', function(e) {
    if (e.target === this) fecharModal();
  });
</script>
</body>
</html>
