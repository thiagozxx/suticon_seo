function enviarOrcamento() {
    const qty = document.querySelector('input[name="quantity"]').value;
    const ram = document.getElementById('amount-memoria').innerText;
    const cpu = document.getElementById('amount-processador').innerText;
    const disk = document.getElementById('amount-armazenamento').innerText;
    const traffic = document.getElementById('amount-trafego').innerText;

    const mensagem = `Olá! Gostaria de um orçamento para um ambiente Cloud com as seguintes configurações:
- Quantidade: ${qty} ambiente(s)
- Processadores: ${cpu}
- Memória RAM: ${ram}
- Espaço em Disco: ${disk}
- Tráfego Mensal: ${traffic}

Aguardo o retorno. Obrigado!`;

    // A função abrirWhatsApp já está definida em main.js e usa o número correto.
    if (typeof abrirWhatsApp === 'function') {
        abrirWhatsApp(mensagem);
    } else {
        const WHATSAPP_NUMBER = '5519999981338'; // Fallback caso main.js não esteja carregado ou mude
        const url = `https://wa.me/${WHATSAPP_NUMBER}?text=${encodeURIComponent(mensagem)}`;
        window.open(url, '_blank');
    }
}