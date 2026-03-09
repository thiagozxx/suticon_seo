<?php
header('Content-Type: application/json; charset=utf-8');


define('EMAIL_DESTINO', 'contato@suticon.com.br');
define('EMAIL_REMETENTE', 'no-reply@suticon.com.br');

require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Método não permitido.']);
    exit;
}

function clean(string $v): string {
    return trim(strip_tags($v));
}

$nome     = clean($_POST['nome']     ?? '');
$email    = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
$mensagem = clean($_POST['mensagem'] ?? '');
$produto  = clean($_POST['produto_interesse'] ?? '');

if (!$nome || !$email || !$mensagem) {
    echo json_encode(['status' => 'error', 'message' => 'Preencha todos os campos obrigatórios.']);
    exit;
}

try {
    $pdo->prepare("
        INSERT INTO catalogo_mensagens (nome, email, mensagem, produto_interesse)
        VALUES (?, ?, ?, ?)
    ")->execute([$nome, $email, $mensagem, $produto ?: null]);
} catch (Exception $e) {
    error_log('[Catálogo] Erro ao salvar mensagem: ' . $e->getMessage());
}

$assunto = 'Novo contato via Catálogo SUTICON' . ($produto ? " — $produto" : '');

$corpo = '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;background:#f4f7fa;font-family:Arial,sans-serif;">
<table align="center" border="0" cellpadding="0" cellspacing="0" width="100%"
       style="max-width:600px;margin:30px auto;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 10px 30px rgba(0,0,0,.08);">
  <tr><td bgcolor="#0891b2" style="padding:28px 40px;text-align:center;">
    <img src="https://suticon.com.br/assets/images/logo_suticon.png" alt="SUTICON" width="160"
         style="display:block;margin:0 auto;">
    <h1 style="color:#fff;margin:16px 0 0;font-size:22px;">Novo contato via Catálogo</h1>
  </td></tr>
  <tr><td style="padding:36px 40px;">
    <table width="100%" cellpadding="10" cellspacing="0"
           style="background:#f8fafc;border-radius:8px;font-size:15px;">
      <tr><td width="35%" style="color:#4a5568;"><strong>Nome:</strong></td>
          <td style="color:#1a202c;">' . htmlspecialchars($nome) . '</td></tr>
      <tr bgcolor="#fff"><td style="color:#4a5568;"><strong>E-mail:</strong></td>
          <td><a href="mailto:' . htmlspecialchars($email) . '"
                 style="color:#0891b2;">' . htmlspecialchars($email) . '</a></td></tr>
      <tr><td style="color:#4a5568;"><strong>Produto de interesse:</strong></td>
          <td style="color:#1a202c;">' . ($produto ? htmlspecialchars($produto) : '—') . '</td></tr>
    </table>
    <div style="background:#f8fafc;padding:18px;border-radius:8px;margin:24px 0;">
      <p style="margin:0 0 8px;color:#4a5568;font-weight:bold;">Mensagem:</p>
      <p style="margin:0;color:#2d3748;line-height:1.7;">' . nl2br(htmlspecialchars($mensagem)) . '</p>
    </div>
    <p style="color:#718096;font-size:13px;">
      <strong>Enviado em:</strong> ' . date('d/m/Y \à\s H\hi') . '
    </p>
  </td></tr>
  <tr><td bgcolor="#f1f5f9" style="padding:22px;text-align:center;color:#718096;font-size:13px;">
    Enviado automaticamente pelo catálogo de produtos — <strong>suticon.com.br</strong>
  </td></tr>
</table>
</body></html>';

$headers  = "MIME-Version: 1.0\r\n";
$headers .= "Content-Type: text/html; charset=UTF-8\r\n";
$headers .= "From: Catálogo SUTICON <" . EMAIL_REMETENTE . ">\r\n";
$headers .= "Reply-To: $email\r\n";

if (mail(EMAIL_DESTINO, $assunto, $corpo, $headers)) {
    echo json_encode(['status' => 'success',
        'message' => 'Mensagem enviada! Entraremos em contato em breve. 😊']);
} else {
    echo json_encode(['status' => 'error',
        'message' => 'Erro ao enviar. Tente novamente ou ligue para (19) 3365-3071.']);
}
