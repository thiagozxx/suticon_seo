<?php
require_once __DIR__ . '/../../includes/db.php';

header('Content-Type: application/json; charset=utf-8');

function getRealIP() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) return $_SERVER['HTTP_CLIENT_IP'];
    elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) return explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
    else return $_SERVER['REMOTE_ADDR'];
}

$ip = getRealIP();
$details = json_decode(file_get_contents("http://ipinfo.io/{$ip}/json"));
$cidade  = $details->city ?? 'Não detectado';
$estado  = $details->region ?? 'Não detectado';
$pais    = $details->country ?? 'Não detectado';
$org     = $details->org ?? 'Não detectado';
$localizacao = "$cidade, $estado - $pais";

$paises_pt = ['BR'=>'Brasil','US'=>'Estados Unidos','AR'=>'Argentina','PT'=>'Portugal','CL'=>'Chile','PY'=>'Paraguai','UY'=>'Uruguai','CO'=>'Colômbia'];
$pais_nome = $paises_pt[$details->country] ?? $pais;
$localizacao_pt = "$cidade, $estado - $pais_nome";

function clean($data) {
    return trim(htmlspecialchars($data, ENT_QUOTES, 'UTF-8'));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Método inválido']);
    exit;
}

$required = ['nome', 'company', 'telefone', 'email', 'mensagem', 'lgpd'];
foreach ($required as $field) {
    if (empty($_POST[$field])) {
        echo json_encode(['status' => 'error', 'message' => 'Preencha todos os campos obrigatórios.']);
        exit;
    }
}

if (!empty($_POST['website'])) {
    echo json_encode(['status' => 'error', 'message' => 'Erro de validação.']);
    exit;
}

$nome     = clean($_POST['nome']);
$empresa  = clean($_POST['company']);
$telefone = clean($_POST['telefone']);
$email    = filter_var($_POST['email'], FILTER_VALIDATE_EMAIL);
$mensagem = clean($_POST['mensagem']);

if (!$email) {
    echo json_encode(['status' => 'error', 'message' => 'E-mail inválido.']);
    exit;
}

try {
    $check = $pdo->prepare("SELECT id FROM clientes WHERE email = ? AND data_cadastro >= DATE_SUB(NOW(), INTERVAL 24 HOUR)");
    $check->execute([$email]);
    
    if (!$check->fetch()) {
        $sql = "INSERT INTO clientes (nome, empresa, telefone, email, mensagem, origem, data_cadastro) 
                VALUES (?, ?, ?, ?, ?, 'Site', NOW())";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$nome, $empresa, $telefone, $email, $mensagem]);
    }
} catch (Exception $e) {
    error_log("Erro ao salvar lead no banco: " . $e->getMessage());
}

$destinatario = "contato@suticon.com.br";
$assunto = "Novo contato do site - $empresa";

$corpo = '
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Novo Contato - Suticon</title>
</head>
<body style="margin:0; padding:0; background:#f4f7fa; font-family: Arial, sans-serif;">
    <table align="center" border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 640px; margin: 30px auto; background:#ffffff; border-radius:12px; overflow:hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.08);">
        <tr>
            <td bgcolor="#0891b2" style="padding: 30px 40px; text-align: center;">
                <img src="https://suticon.com.br/assets/images/logo_suticon.png" alt="Suticon" width="180" style="display:block; margin:0 auto;">
                <h1 style="color:#ffffff; margin:20px 0 0; font-size:24px;">Novo contato pelo site</h1>
            </td>
        </tr>
        <tr>
            <td style="padding: 40px;">
                <p style="margin:0 0 20px; color:#2d3748; font-size:16px;">
                    Olá equipe,<br>
                    Alguém acabou de preencher o formulário de contato no site.
                </p>

                <table width="100%" cellpadding="12" cellspacing="0" style="background:#f8fafc; border-radius:8px; margin:25px 0; font-size:15px;">
                    <tr><td width="30%" style="color:#4a5568;"><strong>Nome:</strong></td><td style="color:#1a202c;">'.$nome.'</td></tr>
                    <tr bgcolor="#ffffff"><td style="color:#4a5568;"><strong>Empresa:</strong></td><td style="color:#1a202c;">'.$empresa.'</td></tr>
                    <tr><td style="color:#4a5568;"><strong>Telefone:</strong></td><td style="color:#1a202c;">'.$telefone.'</td></tr>
                    <tr bgcolor="#ffffff"><td style="color:#4a5568;"><strong>E-mail:</strong></td><td style="color:#1a202c;"><a href="mailto:'.$email.'" style="color:#0891b2; text-decoration:none;">'.$email.'</a></td></tr>
                </table>

                <div style="background:#f8fafc; padding:20px; border-radius:8px; margin:25px 0;">
                    <p style="margin:0 0 10px; color:#4a5568; font-weight:bold;">Mensagem:</p>
                    <p style="margin:0; color:#2d3748; line-height:1.7; white-space: pre-wrap;">'.nl2br($mensagem).'</p>
                </div>

                <p style="color:#718096; font-size:14px; margin-top:30px; line-height:1.8;">
                    <strong>Enviado em:</strong> '.date('d/m/Y \à\s H\hi').'<br>
                    <strong>IP do visitante:</strong> '.$ip.'<br>
                    <strong>Provedor/ASN:</strong> '.$org.'<br>
                    <strong>Localização aproximada:</strong> '.$localizacao_pt.'
                </p>
            </td>
        </tr>
        <tr>
            <td bgcolor="#f1f5f9" style="padding:25px; text-align:center; color:#718096; font-size:13px;">
                <p style="margin:0;">
                    Este e-mail foi enviado automaticamente pelo formulário do site<br>
                    <strong>suticon.com.br</strong> — Não responda diretamente a este e-mail.
                </p>
            </td>
        </tr>
    </table>
</body>
</html>';

$headers  = "MIME-Version: 1.0\r\n";
$headers .= "Content-type: text/html; charset=UTF-8\r\n";
$headers .= "From: Site Suticon <no-reply@suticon.com.br>\r\n";
$headers .= "Reply-To: $email\r\n";

if (mail($destinatario, $assunto, $corpo, $headers)) {
    echo json_encode([
        'status' => 'success',
        'message' => 'Mensagem enviada com sucesso! Em breve entraremos em contato. Obrigado!'
    ]);
} else {
    echo json_encode([
        'status' => 'error',
        'message' => 'Erro ao enviar. Tente novamente ou ligue direto: (19) 3365-3071'
    ]);
}
?>