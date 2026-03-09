<?php
/**
 * admin/catalogo/deletar.php
 * Deleta um produto (imagem + registro no banco).
 * Aceita apenas POST autenticado.
 */
require_once __DIR__ . '/auth.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'msg' => 'Método inválido.']);
    exit;
}

$id = (int)($_POST['id'] ?? 0);
if (!$id) {
    echo json_encode(['ok' => false, 'msg' => 'ID inválido.']);
    exit;
}

try {
    // Busca a imagem antes de deletar
    $stmt = $pdo->prepare("SELECT imagem FROM catalogo_produtos WHERE id = ?");
    $stmt->execute([$id]);
    $produto = $stmt->fetch();

    if (!$produto) {
        echo json_encode(['ok' => false, 'msg' => 'Produto não encontrado.']);
        exit;
    }

    // Remove registro do banco
    $pdo->prepare("DELETE FROM catalogo_produtos WHERE id = ?")->execute([$id]);

    // Remove imagem do disco (se existir)
    if ($produto['imagem']) {
        $caminho = __DIR__ . '/../catalogo/uploads/' . basename($produto['imagem']);
        if (file_exists($caminho)) {
            @unlink($caminho);
        }
    }

    echo json_encode(['ok' => true, 'msg' => 'Produto excluído com sucesso.']);

} catch (Exception $e) {
    error_log('[Catálogo Admin] Erro ao deletar: ' . $e->getMessage());
    echo json_encode(['ok' => false, 'msg' => 'Erro interno. Tente novamente.']);
}
