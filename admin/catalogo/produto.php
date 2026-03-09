<?php
/**
 * admin/catalogo/produto.php
 * Formulário de adicionar/editar produto — com categoria, specs e upload de múltiplas imagens.
 */
require_once __DIR__ . '/auth.php';

$id      = (int)($_GET['id'] ?? 0);
$produto = null;
$erro    = '';
$sucesso = '';

// ── Carrega categorias ────────────────────────────────────────────────────
$categorias = $pdo->query("SELECT id, nome FROM catalogo_categorias ORDER BY ordem ASC")->fetchAll();

// ── Carrega produto para edição ───────────────────────────────────────────
if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM catalogo_produtos WHERE id = ?");
    $stmt->execute([$id]);
    $produto = $stmt->fetch();
    if (!$produto) { header('Location: index.php'); exit; }
}

// ── Processa formulário ───────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome            = trim($_POST['nome'] ?? '');
    $descricao       = trim($_POST['descricao'] ?? '');
    $descricao_longa = trim($_POST['descricao_longa'] ?? '');
    $ordem           = (int)($_POST['ordem'] ?? 0);
    $ativo           = isset($_POST['ativo']) ? 1 : 0;
    $categoria_id    = (int)($_POST['categoria_id'] ?? 0) ?: null;

    // Imagens atuais da galeria
    $galeria_atual = [];
    if (!empty($produto['imagens_json'])) {
        $galeria_atual = json_decode($produto['imagens_json'], true) ?: [];
    }

    // Processa remoção de imagens da galeria
    if (isset($_POST['remover_imagens']) && is_array($_POST['remover_imagens'])) {
        foreach ($_POST['remover_imagens'] as $img_rem) {
            $key = array_search($img_rem, $galeria_atual);
            if ($key !== false) {
                // Remove do array
                array_splice($galeria_atual, $key, 1);
            }
        }
    }

    $nova_img_principal = $produto['imagem'] ?? null;

    // Specs: converte o textarea "Chave: Valor" em JSON
    $specs_raw  = trim($_POST['specs_raw'] ?? '');
    $specs_arr  = [];
    foreach (explode("\n", $specs_raw) as $line) {
        $line = trim($line);
        if (!$line || !str_contains($line, ':')) continue;
        [$k, $v] = array_map('trim', explode(':', $line, 2));
        if ($k) $specs_arr[$k] = $v;
    }
    $specs_json = $specs_arr ? json_encode($specs_arr, JSON_UNESCAPED_UNICODE) : null;

    if (!$nome) {
        $erro = 'O nome do produto é obrigatório.';
    }

    // ── Upload de Imagens ──────────────────────────────────────────────────
    $dir = __DIR__ . '/../../catalogo/uploads/';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    
    $tipos_permitidos = ['image/jpeg','image/png','image/webp','image/gif'];
    $maxSz = 5 * 1024 * 1024;

    // 1. Imagem Principal
    if (!$erro && !empty($_FILES['imagem_principal']['name'])) {
        $file = $_FILES['imagem_principal'];
        if (!in_array($file['type'], $tipos_permitidos)) {
            $erro = 'Formato de imagem principal inválido.';
        } elseif ($file['size'] > $maxSz) {
            $erro = 'Imagem principal muito grande (máx. 5 MB).';
        } else {
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $fn  = 'main_' . uniqid('', true) . '.' . $ext;
            if (move_uploaded_file($file['tmp_name'], $dir . $fn)) {
                // Se já tinha imagem principal, remove a antiga
                if ($nova_img_principal && file_exists($dir . basename($nova_img_principal))) {
                    @unlink($dir . basename($nova_img_principal));
                }
                $nova_img_principal = $fn;
                
                // Adiciona a principal na galeria se não estiver lá
                if (!in_array($fn, $galeria_atual)) {
                    array_unshift($galeria_atual, $fn);
                }
            }
        }
    }

    // 2. Múltiplas Imagens para Galeria
    if (!$erro && !empty($_FILES['galeria']['name'][0])) {
        foreach ($_FILES['galeria']['tmp_name'] as $i => $tmp_name) {
            if (!$tmp_name) continue;
            
            $file_type = $_FILES['galeria']['type'][$i];
            $file_size = $_FILES['galeria']['size'][$i];
            $file_name = $_FILES['galeria']['name'][$i];
            
            if (in_array($file_type, $tipos_permitidos) && $file_size <= $maxSz) {
                $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                $fn  = 'gal_' . uniqid('', true) . '.' . $ext;
                if (move_uploaded_file($tmp_name, $dir . $fn)) {
                    $galeria_atual[] = $fn;
                }
            }
        }
    }

    $imagens_json = $galeria_atual ? json_encode(array_values(array_unique($galeria_atual)), JSON_UNESCAPED_UNICODE) : null;

    // ── Salva no banco ────────────────────────────────────────────────────
    if (!$erro) {
        try {
            if ($id) {
                $pdo->prepare("
                    UPDATE catalogo_produtos
                    SET nome=?, descricao=?, descricao_longa=?, specs=?,
                        imagem=?, imagens_json=?, ativo=?, ordem=?, categoria_id=?
                    WHERE id=?
                ")->execute([$nome, $descricao, $descricao_longa, $specs_json,
                             $nova_img_principal, $imagens_json, $ativo, $ordem, $categoria_id, $id]);
                $sucesso = 'Produto atualizado com sucesso!';
                
                // Recarrega produto
                $stmt = $pdo->prepare("SELECT * FROM catalogo_produtos WHERE id=?");
                $stmt->execute([$id]);
                $produto = $stmt->fetch();
            } else {
                $pdo->prepare("
                    INSERT INTO catalogo_produtos
                      (nome, descricao, descricao_longa, specs, imagem, imagens_json, ativo, ordem, categoria_id)
                    VALUES (?,?,?,?,?,?,?,?,?)
                ")->execute([$nome, $descricao, $descricao_longa, $specs_json,
                             $nova_img_principal, $imagens_json, $ativo, $ordem, $categoria_id]);
                $novo_id = $pdo->lastInsertId();
                header("Location: produto.php?id={$novo_id}&ok=1");
                exit;
            }
        } catch (Exception $e) {
            $erro = 'Erro ao salvar: ' . $e->getMessage();
        }
    }
}

// ── Preparação para Exibição ──────────────────────────────────────────────
$specs_textarea = '';
if (!empty($produto['specs'])) {
    $s = json_decode($produto['specs'], true);
    if (is_array($s)) {
        $specs_textarea = implode("\n", array_map(fn($k,$v) => "$k: $v", array_keys($s), $s));
    }
}

$galeria_lista = [];
if (!empty($produto['imagens_json'])) {
    $galeria_lista = json_decode($produto['imagens_json'], true) ?: [];
}
?>
<!doctype html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= $id ? 'Editar' : 'Novo' ?> Produto — Admin SUTICON</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet" />
  <style>
    body { font-family: 'Inter', sans-serif; }
    .img-card { transition: all 0.2s; }
    .img-card:hover .img-overlay { opacity: 1; }
    .custom-scrollbar::-webkit-scrollbar { width: 6px; }
    .custom-scrollbar::-webkit-scrollbar-track { background: #f1f1f1; }
    .custom-scrollbar::-webkit-scrollbar-thumb { background: #888; border-radius: 10px; }
    .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #555; }
  </style>
</head>
<body class="bg-slate-50 min-h-screen text-slate-900">

<header class="bg-white border-b border-slate-200 sticky top-0 z-50">
  <div class="mx-auto max-w-5xl px-6 py-4 flex items-center justify-between">
    <div class="flex items-center gap-4">
      <a href="index.php" class="h-10 w-10 flex items-center justify-center rounded-full hover:bg-slate-100 transition text-slate-500">
        <i class="fas fa-arrow-left"></i>
      </a>
      <div>
        <h1 class="text-lg font-bold text-slate-800 leading-tight"><?= $id ? 'Editar Produto' : 'Novo Produto' ?></h1>
        <p class="text-xs text-slate-500 font-medium uppercase tracking-wider">Painel Administrativo SUTICON</p>
      </div>
    </div>
    <div class="flex items-center gap-3">
        <span class="text-xs font-semibold px-3 py-1 bg-cyan-50 text-cyan-700 rounded-full border border-cyan-100">
            <i class="fas fa-cube mr-1"></i> Catálogo
        </span>
    </div>
  </div>
</header>

<main class="mx-auto max-w-5xl px-6 py-10">
  <form method="POST" enctype="multipart/form-data" class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    
    <!-- Lado Esquerdo: Informações Principais -->
    <div class="lg:col-span-2 space-y-6">
      
      <!-- Card: Básico -->
      <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="border-b border-slate-100 bg-slate-50/50 px-6 py-4">
          <h2 class="font-bold text-slate-700 flex items-center gap-2">
            <i class="fas fa-info-circle text-cyan-600"></i> Informações Básicas
          </h2>
        </div>
        <div class="p-6 space-y-5">
            <?php if ($erro): ?>
                <div class="flex items-center gap-3 rounded-xl bg-red-50 border border-red-100 text-red-700 px-4 py-3 text-sm">
                    <i class="fas fa-exclamation-circle text-base"></i> <?= htmlspecialchars($erro) ?>
                </div>
            <?php endif; ?>
            <?php if ($sucesso || isset($_GET['ok'])): ?>
                <div class="flex items-center gap-3 rounded-xl bg-emerald-50 border border-emerald-100 text-emerald-700 px-4 py-3 text-sm">
                    <i class="fas fa-check-circle text-base"></i> <?= $sucesso ?: 'Produto salvo com sucesso!' ?>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Nome do Produto <span class="text-red-500">*</span></label>
                    <input type="text" name="nome" required value="<?= htmlspecialchars($produto['nome'] ?? '') ?>"
                           class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm focus:bg-white focus:ring-2 focus:ring-cyan-500/20 focus:border-cyan-500 outline-none transition"
                           placeholder="Ex: Servidor Dell PowerEdge R750">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Categoria</label>
                    <select name="categoria_id" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm focus:bg-white focus:ring-2 focus:ring-cyan-500/20 focus:border-cyan-500 outline-none transition cursor-pointer">
                        <option value="">Sem categoria</option>
                        <?php foreach ($categorias as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= ($produto['categoria_id'] ?? '') == $c['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Ordem de Exibição</label>
                    <input type="number" name="ordem" min="0" value="<?= (int)($produto['ordem'] ?? 0) ?>"
                           class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm focus:bg-white focus:ring-2 focus:ring-cyan-500/20 focus:border-cyan-500 outline-none transition">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Descrição Curta (Resumo)</label>
                <textarea name="descricao" rows="2" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm focus:bg-white focus:ring-2 focus:ring-cyan-500/20 focus:border-cyan-500 outline-none transition"
                          placeholder="Breve resumo que aparece na listagem..."><?= htmlspecialchars($produto['descricao'] ?? '') ?></textarea>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Descrição Detalhada</label>
                <textarea name="descricao_longa" rows="5" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm focus:bg-white focus:ring-2 focus:ring-cyan-500/20 focus:border-cyan-500 outline-none transition"
                          placeholder="Texto completo para o modal de detalhes..."><?= htmlspecialchars($produto['descricao_longa'] ?? '') ?></textarea>
            </div>
        </div>
      </div>

      <!-- Card: Especificações -->
      <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="border-b border-slate-100 bg-slate-50/50 px-6 py-4">
          <h2 class="font-bold text-slate-700 flex items-center gap-2">
            <i class="fas fa-list-ul text-cyan-600"></i> Especificações Técnicas
          </h2>
        </div>
        <div class="p-6">
            <textarea name="specs_raw" rows="6" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-mono focus:bg-white focus:ring-2 focus:ring-cyan-500/20 focus:border-cyan-500 outline-none transition"
                      placeholder="Exemplo:&#10;Processador: Intel Xeon Gold&#10;Memória: 64 GB DDR4&#10;Armazenamento: 1TB SSD NVMe"><?= htmlspecialchars($specs_textarea) ?></textarea>
            <p class="mt-2 text-[11px] text-slate-400 font-medium uppercase tracking-tight">Formato <b>Chave: Valor</b> (uma por linha)</p>
        </div>
      </div>

      <!-- Card: Galeria de Imagens -->
      <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="border-b border-slate-100 bg-slate-50/50 px-6 py-4 flex items-center justify-between">
          <h2 class="font-bold text-slate-700 flex items-center gap-2">
            <i class="fas fa-images text-cyan-600"></i> Galeria de Fotos
          </h2>
          <span class="text-xs font-bold text-slate-400 uppercase"><?= count($galeria_lista) ?> Imagens</span>
        </div>
        <div class="p-6">
            
            <?php if (!empty($galeria_lista)): ?>
            <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-5 gap-3 mb-6">
                <?php foreach ($galeria_lista as $img_path): ?>
                <div class="relative aspect-square group rounded-lg overflow-hidden border border-slate-200 bg-slate-100 img-card">
                    <img src="/catalogo/uploads/<?= htmlspecialchars(basename($img_path)) ?>" class="w-full h-full object-cover">
                    <div class="absolute inset-0 bg-black/60 opacity-0 img-overlay flex items-center justify-center transition-all">
                        <label class="cursor-pointer p-2 text-white hover:text-red-400 transition" title="Remover da galeria">
                            <input type="checkbox" name="remover_imagens[]" value="<?= htmlspecialchars($img_path) ?>" class="hidden peer">
                            <i class="fas fa-trash-alt text-lg peer-checked:text-red-500"></i>
                            <span class="hidden peer-checked:block absolute inset-0 border-4 border-red-500 rounded-lg"></span>
                        </label>
                    </div>
                    <?php if ($produto['imagem'] === $img_path): ?>
                        <div class="absolute top-1 left-1 bg-cyan-600 text-white text-[9px] font-black px-1.5 py-0.5 rounded shadow-sm uppercase tracking-tighter">Principal</div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
                <div class="text-center py-8 bg-slate-50 rounded-xl border border-dashed border-slate-200 mb-6">
                    <i class="fas fa-photo-video text-3xl text-slate-300 mb-2"></i>
                    <p class="text-xs text-slate-400 font-medium">Nenhuma imagem na galeria ainda</p>
                </div>
            <?php endif; ?>

            <div class="space-y-4">
                <div class="p-4 border-2 border-dashed border-slate-200 rounded-xl hover:border-cyan-400 hover:bg-cyan-50/30 transition cursor-pointer group relative">
                    <input type="file" name="galeria[]" multiple accept="image/*" class="absolute inset-0 opacity-0 cursor-pointer">
                    <div class="flex flex-col items-center text-center">
                        <i class="fas fa-cloud-upload-alt text-2xl text-slate-400 group-hover:text-cyan-500 transition mb-2"></i>
                        <span class="text-sm font-bold text-slate-600 group-hover:text-cyan-600 transition">Adicionar fotos à galeria</span>
                        <span class="text-[10px] text-slate-400 uppercase font-bold tracking-wider mt-1">Selecione uma ou mais imagens</span>
                    </div>
                </div>
            </div>
        </div>
      </div>
    </div>

    <!-- Lado Direito: Status e Ações -->
    <div class="space-y-6">
        
        <!-- Card: Publicação -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden sticky top-24">
            <div class="p-6 space-y-6">
                <div>
                    <label class="flex items-center gap-3 cursor-pointer group">
                        <div class="relative">
                            <input type="checkbox" name="ativo" id="ativo" class="sr-only peer" <?= (!isset($produto) || $produto['ativo']) ? 'checked' : '' ?>>
                            <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-cyan-600"></div>
                        </div>
                        <span class="text-sm font-bold text-slate-700 group-hover:text-cyan-700 transition">Visível no Catálogo</span>
                    </label>
                </div>

                <div class="space-y-3">
                    <button type="submit" class="w-full bg-cyan-600 hover:bg-cyan-700 text-white font-bold py-3 px-6 rounded-xl shadow-lg shadow-cyan-600/20 transition-all active:scale-[0.98] flex items-center justify-center gap-2">
                        <i class="fas fa-save"></i> <?= $id ? 'Salvar Alterações' : 'Criar Produto' ?>
                    </button>
                    <a href="index.php" class="w-full bg-white hover:bg-slate-50 text-slate-500 border border-slate-200 font-bold py-3 px-6 rounded-xl transition-all flex items-center justify-center gap-2">
                        Cancelar
                    </a>
                </div>

                <?php if ($id): ?>
                <div class="pt-6 border-t border-slate-100 flex flex-col gap-2">
                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest text-center">Informações Relevantes</p>
                    <div class="bg-slate-50 rounded-lg p-3 text-[11px] text-slate-500 space-y-1">
                        <p><i class="fas fa-calendar-alt w-4"></i> Criado em: <b><?= date('d/m/Y H:i', strtotime($produto['criado_em'])) ?></b></p>
                        <p><i class="fas fa-sync-alt w-4"></i> Atualizado: <b><?= date('d/m/Y H:i', strtotime($produto['atualizado_em'])) ?></b></p>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Imagem Principal (Destaque) -->
            <div class="border-t border-slate-100 bg-slate-50/50 p-6">
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-3 text-center">Foto Principal (Capa)</label>
                <div class="relative aspect-video rounded-xl border-2 border-dashed border-slate-300 bg-white overflow-hidden group">
                    <?php if (!empty($produto['imagem'])): ?>
                        <img src="/catalogo/uploads/<?= htmlspecialchars(basename($produto['imagem'])) ?>" id="main-preview" class="w-full h-full object-contain">
                    <?php else: ?>
                        <img id="main-preview" class="w-full h-full object-contain hidden">
                        <div id="main-placeholder" class="absolute inset-0 flex flex-col items-center justify-center text-slate-300">
                            <i class="fas fa-camera text-3xl mb-1"></i>
                            <span class="text-[10px] font-bold">Sem imagem</span>
                        </div>
                    <?php endif; ?>
                    <input type="file" id="imagem_principal" name="imagem_principal" accept="image/*" class="absolute inset-0 opacity-0 cursor-pointer z-10">
                    <div class="absolute inset-0 bg-cyan-600/80 opacity-0 group-hover:opacity-100 transition flex items-center justify-center text-white pointer-events-none">
                        <i class="fas fa-edit text-xl"></i>
                    </div>
                </div>
            </div>
        </div>

    </div>
  </form>
</main>

<script>
  // Preview da imagem principal
  document.getElementById('imagem_principal').addEventListener('change', function() {
    const file = this.files[0];
    if (!file) return;
    const prev = document.getElementById('main-preview');
    const placeholder = document.getElementById('main-placeholder');
    const reader = new FileReader();
    reader.onload = e => { 
        prev.src = e.target.result; 
        prev.classList.remove('hidden'); 
        if(placeholder) placeholder.classList.add('hidden');
    };
    reader.readAsDataURL(file);
  });
</script>
</body>
</html>
