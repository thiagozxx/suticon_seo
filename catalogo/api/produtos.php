<?php
/**
 * catalogo/api/produtos.php
 * API pública — retorna categorias + produtos em JSON.
 * GET /catalogo/api/produtos.php               → todos os produtos com categorias
 * GET /catalogo/api/produtos.php?categoria=slug → filtra por categoria
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache');

require_once __DIR__ . '/db.php';

try {
    // Retorna todas as categorias
    $categorias = $pdo->query("
        SELECT id, slug, nome, icone
        FROM   catalogo_categorias
        ORDER  BY ordem ASC
    ")->fetchAll();

    // Monta a query de produtos
    $catFiltro = $_GET['categoria'] ?? '';
    if ($catFiltro) {
        $stmt = $pdo->prepare("
            SELECT p.id, p.nome, p.descricao, p.descricao_longa, p.specs,
                   p.imagem, p.imagens_json,
                   c.id AS categoria_id, c.slug AS categoria_slug,
                   c.nome AS categoria_nome, c.icone AS categoria_icone
            FROM   catalogo_produtos p
            LEFT JOIN catalogo_categorias c ON c.id = p.categoria_id
            WHERE  p.ativo = 1
              AND  c.slug = :slug
            ORDER  BY p.ordem ASC, p.criado_em DESC
        ");
        $stmt->execute([':slug' => $catFiltro]);
    } else {
        $stmt = $pdo->query("
            SELECT p.id, p.nome, p.descricao, p.descricao_longa, p.specs,
                   p.imagem, p.imagens_json,
                   c.id AS categoria_id, c.slug AS categoria_slug,
                   c.nome AS categoria_nome, c.icone AS categoria_icone
            FROM   catalogo_produtos p
            LEFT JOIN catalogo_categorias c ON c.id = p.categoria_id
            WHERE  p.ativo = 1
            ORDER  BY c.ordem ASC, p.ordem ASC, p.criado_em DESC
        ");
    }

    $produtos = $stmt->fetchAll();
    $base = '/catalogo/uploads/';

    foreach ($produtos as &$p) {
        // Imagem principal
        $p['imagem_url'] = $p['imagem'] ? $base . basename($p['imagem']) : null;

        // Imagens adicionais (carrossel)
        $imgs = [];
        if ($p['imagens_json']) {
            $decoded = json_decode($p['imagens_json'], true);
            if (is_array($decoded)) {
                $imgs = array_map(fn($img) => $base . basename($img), $decoded);
            }
        }
        // Garante que a imagem principal esteja no carrossel
        if ($p['imagem_url'] && !in_array($p['imagem_url'], $imgs)) {
            array_unshift($imgs, $p['imagem_url']);
        }
        $p['imagens'] = $imgs;

        // Specs como array associativo
        if ($p['specs']) {
            $p['specs'] = json_decode($p['specs'], true);
        } else {
            $p['specs'] = [];
        }

        unset($p['imagem'], $p['imagens_json']);
    }
    unset($p);

    echo json_encode([
        'status'     => 'ok',
        'categorias' => $categorias,
        'data'       => $produtos,
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Erro interno.']);
}
