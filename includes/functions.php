<?php
function protegerPagina() {
    if (!isset($_SESSION['admin'])) {
        header('Location: login.php');
        exit;
    }
}

function gerarCSV($dados) {
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID','Data','Nome','Empresa','Telefone','E-mail','Mensagem','Origem','Status']);
    foreach ($dados as $row) {
        fputcsv($output, [
            $row['id'],
            $row['data_cadastro'],
            $row['nome'],
            $row['empresa'],
            $row['telefone'],
            $row['email'],
            $row['mensagem'],
            $row['origem'],
            $row['status']
        ]);
    }
}
?>