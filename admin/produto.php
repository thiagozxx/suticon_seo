<?php
/**
 * admin/catalogo/produto.php
 * Formulário de adicionar/editar produto — com upload de imagem.
 */
require_once __DIR__ . '/auth.php';

$id = (int)($_GET['id'] ?? 0);
$produto = null;
$erro = '';
$sucesso = '';

// ── Carregar produto para edição ──────────────────────────────────────────
if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM catalogo_produtos WHERE id = ?");
    $stmt->execute([$id]);
    $produto = $stmt->fetch();
    if (!$produto) { header('Location: index.php'); exit; }
}

// ── Processar formulário ──────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome     = trim($_POST['nome'] ?? '');
    $descricao= trim($_POST['descricao'] ?? '');
    $ordem    = (int)($_POST['ordem'] ?? 0);
    $ativo    = isset($_POST['ativo']) ? 1 : 0;
    $imagem_atual = $produto['imagem'] ?? null;
    $nova_imagem  = $imagem_atual;    // Mantém a imagem atual por padrão

    // Validação básica
    if (!$nome) {
        $erro = 'O nome do produto é obrigatório.';
    }

    // ── Upload de imagem ──────────────────────────────────────────────────
    if (!$erro && !empty($_FILES['imagem']['name'])) {
        $file  = $_FILES['imagem'];
        $tipos = ['image/jpeg','image/png','image/webp','image/gif'];
        $max   = 5 * 1024 * 1024; // 5 MB

        if (!in_array($file['type'], $tipos)) {
            $erro = 'Formato inválido. Use JPG, PNG, WEBP ou GIF.';
        } elseif ($file['size'] > $max) {
            $erro = 'Imagem muito grande. Máximo: 5 MB.';
        } else {
            $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = uniqid('prod_', true) . '.' . strtolower($ext);
            $dir      = __DIR__ . '/../catalogo/uploads/';

            // Garante que a pasta existe
            if (!is_dir($dir)) mkdir($dir, 0755, true);

            if (move_uploaded_file($file['tmp_name'], $dir . $filename)) {
                // Remove imagem antiga se existir
                if ($imagem_atual && file_exists($dir . basename($imagem_atual))) {
                    @unlink($dir . basename($imagem_atual));
                }
                $nova_imagem = $filename;
            } else {
                $erro = 'Falha ao salvar imagem. Verifique as permissões da pasta.';
            }
        }
    }

    // ── Salvar no banco ───────────────────────────────────────────────────
    if (!$erro) {
        try {
            if ($id) {
                // Atualizar
                $pdo->prepare("
                    UPDATE catalogo_produtos
                    SET nome=?, descricao=?, imagem=?, ativo=?, ordem=?
                    WHERE id=?
                ")->execute([$nome, $descricao, $nova_imagem, $ativo, $ordem, $id]);
                $sucesso = 'Produto atualizado com sucesso!';
                // Recarrega dados atualizados
                $stmt = $pdo->prepare("SELECT * FROM catalogo_produtos WHERE id = ?");
                $stmt->execute([$id]);
                $produto = $stmt->fetch();
            } else {
                // Inserir
                $pdo->prepare("
                    INSERT INTO catalogo_produtos (nome, descricao, imagem, ativo, ordem)
                    VALUES (?, ?, ?, ?, ?)
                ")->execute([$nome, $descricao, $nova_imagem, $ativo, $ordem]);
                $novo_id = $pdo->lastInsertId();
                $sucesso = 'Produto adicionado com sucesso!';
                header("Location: produto.php?id=$novo_id&ok=1");
                exit;
            }
        } catch (Exception $e) {
            $erro = 'Erro ao salvar: ' . $e->getMessage();
        }
    }
}

$admin_nome = $_SESSION['nome_admin'] ?? 'Administrador';
?>
<!doctype html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= $id ? 'Editar' : 'Novo' ?> Produto — Admin SUTICON</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <style>
    body { font-family: 'Inter', 'Segoe UI', sans-serif; }
    .input { @apply w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm
             focus:outline-none focus:ring-2 focus:ring-cyan-500 transition; }
    #preview-img { display:none; max-height:220px; object-fit:contain; border-radius:.75rem; }
  </style>
</head>
<body class="bg-gray-100 min-h-screen">

<!-- Header -->
<header class="bg-gradient-to-r from-cyan-700 to-cyan-600 text-white shadow-lg">
  <div class="mx-auto max-w-4xl px-6 py-4 flex items-center justify-between">
    <div class="flex items-center gap-3">
      <img src="/assets/images/logo_suticon.png" alt="SUTICON" class="h-9">
      <span class="text-sm font-semibold opacity-80">
        <?= $id ? 'Editar Produto' : 'Novo Produto' ?>
      </span>
    </div>
    <div class="flex gap-4 text-sm">
      <a href="index.php" class="hover:underline opacity-80">
        <i class="fas fa-arrow-left mr-1"></i>Voltar
      </a>
      <a href="/admin/logout.php" class="hover:underline opacity-80">
        <i class="fas fa-sign-out-alt mr-1"></i>Sair
      </a>
    </div>
  </div>
</header>

<main class="mx-auto max-w-4xl px-6 py-10">
  <div class="rounded-2xl bg-white shadow-lg overflow-hidden">

    <!-- Cabeçalho do card -->
    <div class="bg-gradient-to-r from-cyan-600 to-cyan-500 px-8 py-6 text-white">
      <h1 class="text-xl font-bold">
        <i class="fas <?= $id ? 'fa-pencil' : 'fa-plus-circle' ?> mr-2"></i>
        <?= $id ? 'Editar Produto' : 'Adicionar Produto' ?>
      </h1>
    </div>

    <div class="px-8 py-8">

      <!-- Alertas -->
      <?php if ($erro): ?>
        <div class="mb-6 flex items-start gap-3 rounded-xl bg-red-50 px-5 py-4
                    border border-red-200 text-red-700 text-sm font-medium">
          <i class="fas fa-circle-xmark text-lg mt-0.5"></i>
          <?= htmlspecialchars($erro) ?>
        </div>
      <?php endif; ?>

      <?php if ($sucesso || isset($_GET['ok'])): ?>
        <div class="mb-6 flex items-start gap-3 rounded-xl bg-green-50 px-5 py-4
                    border border-green-200 text-green-700 text-sm font-medium">
          <i class="fas fa-circle-check text-lg mt-0.5"></i>
          <?= $sucesso ?: 'Produto salvo com sucesso!' ?>
        </div>
      <?php endif; ?>

      <form method="POST" enctype="multipart/form-data" class="space-y-6">

        <!-- Nome -->
        <div>
          <label class="block text-sm font-semibold text-gray-700 mb-1.5">
            Nome do produto <span class="text-red-500">*</span>
          </label>
          <input type="text" name="nome" required
                 class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm
                        focus:outline-none focus:ring-2 focus:ring-cyan-500"
                 value="<?= htmlspecialchars($produto['nome'] ?? '') ?>"
                 placeholder="Ex: Firewall Fortinet">
        </div>

        <!-- Descrição -->
        <div>
          <label class="block text-sm font-semibold text-gray-700 mb-1.5">Descrição</label>
          <textarea name="descricao" rows="5"
                    class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm
                           focus:outline-none focus:ring-2 focus:ring-cyan-500 resize-y"
                    placeholder="Descreva o produto…"><?= htmlspecialchars($produto['descricao'] ?? '') ?></textarea>
          <p class="mt-1 text-xs text-gray-400">
            Máximo 3 linhas são exibidas no catálogo público.
          </p>
        </div>

        <!-- Upload de imagem -->
        <div>
          <label class="block text-sm font-semibold text-gray-700 mb-2">Imagem do produto</label>

          <!-- Preview da imagem atual -->
          <?php if (!empty($produto['imagem'])): ?>
            <div class="mb-3">
              <p class="text-xs text-gray-500 mb-1">Imagem atual:</p>
              <img src="/catalogo/uploads/<?= htmlspecialchars(basename($produto['imagem'])) ?>"
                   alt="" class="h-40 rounded-xl object-contain border border-gray-200 p-1">
            </div>
          <?php endif; ?>

          <!-- Preview da nova imagem (via JS) -->
          <img id="preview-img" alt="Pré-visualização" class="mb-3">

          <!-- Área de upload estilizada -->
          <label for="imagem"
                 class="flex flex-col items-center gap-3 cursor-pointer rounded-xl border-2
                        border-dashed border-gray-300 p-8 text-center hover:border-cyan-500
                        hover:bg-cyan-50 transition">
            <i class="fas fa-cloud-upload-alt text-3xl text-gray-400"></i>
            <div>
              <p class="text-sm font-semibold text-gray-700">Clique para selecionar</p>
              <p class="text-xs text-gray-400 mt-0.5">JPG, PNG, WEBP ou GIF — máx. 5 MB</p>
            </div>
            <input type="file" id="imagem" name="imagem" accept="image/*" class="hidden">
          </label>
        </div>

        <!-- Linha: Ordem + Ativo -->
        <div class="grid gap-5 sm:grid-cols-2">
          <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1.5">
              Ordem de exibição
            </label>
            <input type="number" name="ordem" min="0"
                   class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm
                          focus:outline-none focus:ring-2 focus:ring-cyan-500"
                   value="<?= (int)($produto['ordem'] ?? 0) ?>">
            <p class="mt-1 text-xs text-gray-400">0 = primeiro. Menor número aparece antes.</p>
          </div>
          <div class="flex items-center gap-3 mt-6">
            <label class="relative inline-flex cursor-pointer items-center gap-3">
              <input type="checkbox" name="ativo" id="ativo-toggle" class="sr-only"
                     <?= (!isset($produto) || $produto['ativo']) ? 'checked' : '' ?>>
              <div class="toggle-bg h-6 w-11 rounded-full border-2 border-gray-300
                          bg-gray-300 transition-all peer-checked:border-cyan-600
                          peer-checked:bg-cyan-600" id="toggle-visual"></div>
              <span class="text-sm font-semibold text-gray-700" id="toggle-label">
                <?= (!isset($produto) || $produto['ativo']) ? 'Ativo (visível no catálogo)' : 'Inativo (oculto)' ?>
              </span>
            </label>
          </div>
        </div>

        <!-- Botões -->
        <div class="flex gap-3 pt-2">
          <button type="submit"
                  class="inline-flex items-center gap-2 rounded-xl bg-cyan-600 px-7 py-3
                         font-bold text-white hover:bg-cyan-700 transition shadow">
            <i class="fas fa-save"></i>
            <?= $id ? 'Salvar Alterações' : 'Adicionar Produto' ?>
          </button>
          <a href="index.php"
             class="inline-flex items-center gap-2 rounded-xl border border-gray-300 px-6 py-3
                    text-sm font-semibold text-gray-600 hover:bg-gray-50 transition">
            Cancelar
          </a>
        </div>
      </form>
    </div>
  </div>
</main>

<script>
  // Preview de imagem antes do upload
  document.getElementById('imagem').addEventListener('change', function() {
    const file = this.files[0];
    if (!file) return;
    const reader = new FileReader();
    const preview = document.getElementById('preview-img');
    reader.onload = e => {
      preview.src = e.target.result;
      preview.style.display = 'block';
    };
    reader.readAsDataURL(file);
  });

  // Toggle visual do checkbox ativo
  const chk   = document.getElementById('ativo-toggle');
  const vis   = document.getElementById('toggle-visual');
  const lbl   = document.getElementById('toggle-label');
  function updateToggle() {
    vis.style.background = chk.checked ? '#0891b2' : '#d1d5db';
    vis.style.borderColor = chk.checked ? '#0891b2' : '#d1d5db';
    lbl.textContent = chk.checked ? 'Ativo (visível no catálogo)' : 'Inativo (oculto)';
  }
  updateToggle();
  chk.addEventListener('change', updateToggle);
</script>
</body>
</html>
