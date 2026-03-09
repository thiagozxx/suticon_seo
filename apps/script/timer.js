document.addEventListener("DOMContentLoaded", function() {
    let timeLeft = 5;
    const counter = document.getElementById('counter');
    const downloadUrl = document.body.dataset.downloadUrl;
    const statusText = document.getElementById('status-text');
    const loader = document.getElementById('loader');
    const manualBtn = document.getElementById('manual-download');

    function startDownload() {
        // Atualiza status
        statusText.innerHTML = 'O download começou automaticamente!';
        loader.style.display = 'none';

        // Mostra botão manual por precaução
        manualBtn.href = downloadUrl;
        manualBtn.classList.remove('hidden');

        // Tenta iniciar download automaticamente
        const link = document.createElement('a');
        link.href = downloadUrl;
        link.download = '';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }

    function countdown() {
        counter.innerText = timeLeft;
        if (timeLeft <= 0) {
            startDownload();
        } else {
            timeLeft--;
            setTimeout(countdown, 1000);
        }
    }

    countdown();
});
