<?php
/**
 * admin/catalogo/deletar.php
 * Deleta um produto via POST. Remove também a imagem do disco.
 */
require_once __DIR__ . '/auth.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['id'])) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Requisição inválida.']);
    exit;
}

$id = (int)$_POST['id'];

try {
    // Busca imagem antes de deletar
    $stmt = $pdo->prepare("SELECT imagem FROM catalogo_produtos WHERE id = ?");
    $stmt->execute([$id]);
    $produto = $stmt->fetch();

    if (!$produto) {
        echo json_encode(['status' => 'error', 'message' => 'Produto não encontrado.']);
        exit;
    }

    // Deleta do banco
    $pdo->prepare("DELETE FROM catalogo_produtos WHERE id = ?")->execute([$id]);

    // Remove imagem do disco se existir
    if ($produto['imagem']) {
        $caminho = __DIR__ . '/../../catalogo/uploads/' . basename($produto['imagem']);
        if (file_exists($caminho)) @unlink($caminho);
    }

    echo json_encode(['status' => 'success', 'message' => 'Produto excluído.']);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Erro: ' . $e->getMessage()]);
}
