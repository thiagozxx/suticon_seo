<?php
/**
 * admin/catalogo/index.php
 * Listagem de produtos do catálogo com toggle ativo/inativo e exclusão.
 */
require_once __DIR__ . '/auth.php';

// ── Toggle ativo/inativo via AJAX ───────────────────────────────────────
if (isset($_POST['toggle_id'])) {
    header('Content-Type: application/json');
    $id = (int)$_POST['toggle_id'];
    $stmt = $pdo->prepare("UPDATE catalogo_produtos SET ativo = NOT ativo WHERE id = ?");
    $stmt->execute([$id]);
    $novo = $pdo->query("SELECT ativo FROM catalogo_produtos WHERE id = $id")->fetchColumn();
    echo json_encode(['ativo' => (bool)$novo]);
    exit;
}

// ── Listar produtos ─────────────────────────────────────────────────────
$produtos = $pdo->query("
    SELECT p.*, c.nome AS categoria_nome
    FROM catalogo_produtos p
    LEFT JOIN catalogo_categorias c ON c.id = p.categoria_id
    ORDER BY p.ordem ASC, p.id DESC
")->fetchAll();

$total_msgs_nao_lidas = (int)$pdo->query("SELECT COUNT(*) FROM catalogo_mensagens WHERE lida = 0")->fetchColumn();
$admin_nome = $_SESSION['nome_admin'] ?? $_SESSION['username'] ?? 'Administrador';
?>
<!doctype html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Catálogo — Admin SUTICON</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <style>body { font-family: 'Inter', 'Segoe UI', sans-serif; }</style>
</head>
<body class="bg-gray-100 min-h-screen">

<!-- Header -->
<header class="bg-gradient-to-r from-cyan-700 to-cyan-600 text-white shadow-lg sticky top-0 z-50">
  <div class="mx-auto max-w-7xl px-6 py-4 flex items-center justify-between">
    <div class="flex items-center gap-3">
      <img src="/assets/images/logo_suticon.png" alt="SUTICON" class="h-9">
      <div>
        <p class="text-xs font-semibold opacity-70 uppercase tracking-wider">Painel Admin</p>
        <h1 class="text-lg font-bold leading-tight">Catálogo de Produtos</h1>
      </div>
    </div>
    <div class="flex items-center gap-5 text-sm">
      <a href="mensagens.php"
         class="relative flex items-center gap-2 rounded-xl bg-white/20 px-4 py-2 font-semibold hover:bg-white/30 transition">
        <i class="fas fa-envelope"></i> Mensagens
        <?php if ($total_msgs_nao_lidas > 0): ?>
          <span class="absolute -top-1.5 -right-1.5 flex h-5 w-5 items-center justify-center rounded-full bg-red-500 text-xs font-bold">
            <?= $total_msgs_nao_lidas ?>
          </span>
        <?php endif; ?>
      </a>
      <a href="/admin/index.php" class="opacity-70 hover:opacity-100 transition">
        <i class="fas fa-th-large mr-1"></i>Dashboard
      </a>
      <a href="/admin/logout.php" class="opacity-70 hover:opacity-100 transition">
        <i class="fas fa-sign-out-alt mr-1"></i>Sair
      </a>
    </div>
  </div>
</header>

<main class="mx-auto max-w-7xl px-6 py-10">

  <!-- Topo -->
  <div class="mb-8 flex flex-wrap items-center justify-between gap-4">
    <div>
      <h2 class="text-2xl font-bold text-gray-800">Produtos Cadastrados</h2>
      <p class="text-sm text-gray-500 mt-1"><?= count($produtos) ?> produto(s) no catálogo</p>
    </div>
    <a href="produto.php"
       class="inline-flex items-center gap-2 rounded-xl bg-cyan-600 px-6 py-3 font-bold text-white
              shadow hover:bg-cyan-700 transition">
      <i class="fas fa-plus"></i> Novo Produto
    </a>
  </div>

  <!-- Tabela -->
  <?php if (empty($produtos)): ?>
    <div class="rounded-2xl bg-white shadow py-20 text-center text-gray-400">
      <i class="fas fa-box-open text-5xl mb-4 block text-gray-300"></i>
      <p class="text-lg font-semibold">Nenhum produto cadastrado ainda.</p>
      <a href="produto.php" class="mt-5 inline-flex items-center gap-2 rounded-xl bg-cyan-600 px-6 py-3
                                    font-bold text-white hover:bg-cyan-700 transition">
        <i class="fas fa-plus"></i> Adicionar primeiro produto
      </a>
    </div>
  <?php else: ?>
    <div class="rounded-2xl bg-white shadow overflow-hidden">
      <table class="w-full text-sm">
        <thead class="bg-gray-50 border-b border-gray-200 text-left text-gray-500 uppercase tracking-wider text-xs">
          <tr>
            <th class="px-6 py-4">Imagem</th>
            <th class="px-6 py-4">Nome / Descrição</th>
            <th class="px-6 py-4">Categoria</th>
            <th class="px-6 py-4 text-center">Ordem</th>
            <th class="px-6 py-4 text-center">Status</th>
            <th class="px-6 py-4 text-center">Ações</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
          <?php foreach ($produtos as $p): ?>
          <tr class="hover:bg-gray-50 transition" id="row-<?= $p['id'] ?>">

            <!-- Imagem -->
            <td class="px-6 py-4">
              <?php if ($p['imagem']): ?>
                <img src="/catalogo/uploads/<?= htmlspecialchars(basename($p['imagem'])) ?>"
                     alt="<?= htmlspecialchars($p['nome']) ?>"
                     class="h-14 w-14 rounded-lg object-cover border border-gray-200">
              <?php else: ?>
                <div class="h-14 w-14 rounded-lg bg-cyan-50 flex items-center justify-center text-cyan-400">
                  <i class="fas fa-image text-xl"></i>
                </div>
              <?php endif; ?>
            </td>

            <!-- Nome -->
            <td class="px-6 py-4 max-w-xs">
              <p class="font-bold text-gray-800"><?= htmlspecialchars($p['nome']) ?></p>
              <p class="text-gray-400 text-xs mt-0.5 line-clamp-2">
                <?= htmlspecialchars($p['descricao'] ?: '—') ?>
              </p>
            </td>

            <!-- Categoria -->
            <td class="px-6 py-4">
              <?php if ($p['categoria_nome']): ?>
                <span class="inline-block rounded-full bg-cyan-50 px-3 py-1 text-xs font-semibold text-cyan-700">
                  <?= htmlspecialchars($p['categoria_nome']) ?>
                </span>
              <?php else: ?>
                <span class="text-gray-300 text-xs">—</span>
              <?php endif; ?>
            </td>

            <!-- Ordem -->
            <td class="px-6 py-4 text-center text-gray-500 font-mono"><?= $p['ordem'] ?></td>

            <!-- Toggle ativo -->
            <td class="px-6 py-4 text-center">
              <button onclick="toggleAtivo(<?= $p['id'] ?>)"
                      id="badge-<?= $p['id'] ?>"
                      class="rounded-full px-4 py-1.5 text-xs font-bold transition
                             <?= $p['ativo'] ? 'bg-green-100 text-green-700 hover:bg-green-200' : 'bg-gray-100 text-gray-500 hover:bg-gray-200' ?>">
                <?= $p['ativo'] ? 'Ativo' : 'Inativo' ?>
              </button>
            </td>

            <!-- Ações -->
            <td class="px-6 py-4 text-center">
              <div class="flex items-center justify-center gap-2">
                <a href="produto.php?id=<?= $p['id'] ?>"
                   class="rounded-lg bg-cyan-50 px-3 py-2 text-xs font-semibold text-cyan-700
                          hover:bg-cyan-100 transition">
                  <i class="fas fa-edit mr-1"></i>Editar
                </a>
                <button onclick="confirmarDelete(<?= $p['id'] ?>, '<?= htmlspecialchars(addslashes($p['nome'])) ?>')"
                        class="rounded-lg bg-red-50 px-3 py-2 text-xs font-semibold text-red-600
                               hover:bg-red-100 transition">
                  <i class="fas fa-trash"></i>
                </button>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</main>

<!-- Modal de confirmação de exclusão -->
<div id="modal-delete" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 backdrop-blur-sm">
  <div class="mx-4 w-full max-w-md rounded-2xl bg-white p-8 shadow-2xl">
    <div class="mb-5 flex h-14 w-14 items-center justify-center rounded-full bg-red-100 text-red-600">
      <i class="fas fa-exclamation-triangle text-2xl"></i>
    </div>
    <h3 class="text-xl font-bold text-gray-800">Excluir produto?</h3>
    <p class="mt-2 text-gray-500 text-sm">
      Você está prestes a excluir <strong id="nome-produto-modal"></strong>.
      Esta ação não pode ser desfeita.
    </p>
    <div class="mt-7 flex gap-3">
      <button onclick="fecharModal()"
              class="flex-1 rounded-xl border border-gray-300 py-3 font-semibold text-gray-600
                     hover:bg-gray-50 transition">
        Cancelar
      </button>
      <button id="btn-confirmar-delete"
              class="flex-1 rounded-xl bg-red-600 py-3 font-bold text-white
                     hover:bg-red-700 transition">
        <i class="fas fa-trash mr-2"></i>Excluir
      </button>
    </div>
  </div>
</div>

<script>
  // ── Toggle ativo/inativo ──────────────────────────────────────────────
  async function toggleAtivo(id) {
    const badge = document.getElementById('badge-' + id);
    badge.disabled = true;
    try {
      const res  = await fetch('', { method:'POST', body: new URLSearchParams({ toggle_id: id }) });
      const json = await res.json();
      if (json.ativo) {
        badge.className = badge.className.replace('bg-gray-100 text-gray-500 hover:bg-gray-200',
                                                   'bg-green-100 text-green-700 hover:bg-green-200');
        badge.textContent = 'Ativo';
      } else {
        badge.className = badge.className.replace('bg-green-100 text-green-700 hover:bg-green-200',
                                                   'bg-gray-100 text-gray-500 hover:bg-gray-200');
        badge.textContent = 'Inativo';
      }
    } catch(e) { alert('Erro ao atualizar status.'); }
    finally { badge.disabled = false; }
  }

  // ── Modal de exclusão ─────────────────────────────────────────────────
  let _deleteId = null;

  function confirmarDelete(id, nome) {
    _deleteId = id;
    document.getElementById('nome-produto-modal').textContent = nome;
    document.getElementById('modal-delete').classList.replace('hidden', 'flex');
  }

  function fecharModal() {
    document.getElementById('modal-delete').classList.replace('flex', 'hidden');
    _deleteId = null;
  }

  document.getElementById('btn-confirmar-delete').addEventListener('click', async () => {
    if (!_deleteId) return;
    const btn = document.getElementById('btn-confirmar-delete');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Excluindo…';
    try {
      const res  = await fetch('deletar.php', { method:'POST', body: new URLSearchParams({ id: _deleteId }) });
      const json = await res.json();
      if (json.status === 'success') {
        document.getElementById('row-' + _deleteId)?.remove();
        fecharModal();
      } else {
        alert('Erro: ' + json.message);
      }
    } catch(e) { alert('Erro de conexão.'); }
    finally {
      btn.disabled = false;
      btn.innerHTML = '<i class="fas fa-trash mr-2"></i>Excluir';
    }
  });

  // Fecha modal clicando fora
  document.getElementById('modal-delete').addEventListener('click', function(e) {
    if (e.target === this) fecharModal();
  });
</script>
</body>
</html>
