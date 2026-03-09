<?php
$token = $_GET['token'] ?? '';
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Obrigado pelo Download - SUTICON</title>
  
  <link rel="stylesheet" href="/src/output.css">
  <link rel="stylesheet" href="/assets/css/preloader.css">
  <link rel="stylesheet" href="/assets/icons/fontawesome/css/all.css">
  
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  
  <link rel="icon" type="image/png" href="/assets/images/favicon/favicon-96x96.png" sizes="96x96" />
  <link rel="shortcut icon" href="/assets/images/favicon/favicon.ico" />

  <style>
    .glass-card {
      background: rgba(255, 255, 255, 0.8);
      backdrop-filter: blur(12px);
      border: 1px solid rgba(255, 255, 255, 0.3);
      box-shadow: 0 20px 50px rgba(0, 0, 0, 0.05);
    }
    .progress-bar {
      transition: width 1s linear;
    }
  </style>
</head>

<body class="bg-gray-50 flex flex-col min-h-screen font-['Poppins']" data-download-url="download.php?token=<?= urlencode($token) ?>">

  <!-- Navbar placeholder -->
  <div id="navbar"></div>

  <main id="page-body" class="flex-grow flex items-center justify-center pt-28 pb-10 px-4">
    <div class="glass-card rounded-[32px] p-8 md:p-12 max-w-lg w-full text-center" data-aos="zoom-in">
      
      <!-- Icon & Success -->
      <div class="mb-8 relative inline-flex">
        <div class="w-24 h-24 bg-cyan-50 rounded-full flex items-center justify-center text-cyan-600">
          <i class="fas fa-check-circle text-5xl"></i>
        </div>
        <div class="absolute -right-2 -top-2 w-8 h-8 bg-green-500 rounded-full border-4 border-white flex items-center justify-center text-white text-xs">
          <i class="fas fa-arrow-down"></i>
        </div>
      </div>

      <h1 class="text-3xl md:text-4xl font-extrabold text-gray-900 mb-4">Quase lá!</h1>
      <p class="text-gray-600 mb-8 px-4" id="status-text">
        Seu download foi preparado com segurança e começará em instantes.
      </p>

      <!-- Countdown UI -->
      <div class="mb-10" id="loader-section">
        <div class="relative w-full h-2 bg-gray-100 rounded-full overflow-hidden mb-4">
          <div id="progress" class="progress-bar absolute left-0 top-0 h-full bg-gradient-to-r from-cyan-500 to-blue-600 w-full" style="width: 100%"></div>
        </div>
        <div class="text-sm font-semibold text-cyan-700">
          Iniciando em <span id="counter" class="text-xl">5</span> segundos...
        </div>
      </div>

      <!-- Manual Link -->
      <a href="#" id="manual-download" class="hidden mb-6 w-full bg-cyan-600 hover:bg-cyan-700 text-white font-bold py-4 px-8 rounded-2xl shadow-lg shadow-cyan-600/30 transition-all flex items-center justify-center gap-3">
        <i class="fas fa-rocket"></i> Baixar Manualmente
      </a>

      <div class="flex flex-col gap-4">
        <a href="index.html" class="inline-flex items-center justify-center gap-2 text-gray-400 hover:text-cyan-600 font-medium transition group">
          <i class="fas fa-arrow-left text-xs transition-transform group-hover:-translate-x-1"></i>
          Voltar para a lista
        </a>
      </div>
    </div>
  </main>

  <!-- Footer placeholder -->
  <div id="footer"></div>

  <!-- Scripts -->
  <script src="/assets/js/main.js"></script>
  <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
  <script>
    document.addEventListener('DOMContentLoaded', () => {
      AOS.init({ duration: 800 });

      const counterEl = document.getElementById('counter');
      const progressEl = document.getElementById('progress');
      const manualBtn = document.getElementById('manual-download');
      const loaderSec = document.getElementById('loader-section');
      const downloadUrl = document.body.dataset.downloadUrl;
      
      let timeLeft = 5;
      const totalTime = 5;

      const timer = setInterval(() => {
        timeLeft--;
        counterEl.textContent = timeLeft;
        progressEl.style.width = ((timeLeft / totalTime) * 100) + '%';

        if (timeLeft <= 0) {
          clearInterval(timer);
          window.location.href = downloadUrl;
          
          setTimeout(() => {
            loaderSec.classList.add('hidden');
            manualBtn.classList.remove('hidden');
            manualBtn.href = downloadUrl;
            document.getElementById('status-text').textContent = "Se o download não começou automaticamente, clique no botão abaixo.";
          }, 1000);
        }
      }, 1000);
    });
  </script>
</body>
</html>
