class SuticonPreloader {
  constructor() {
    this.preloader = document.getElementById('preloader');
    
    // Se não existir o elemento #preloader na página, sai imediatamente (sem erro)
    if (!this.preloader) return;

    this.startTime = performance.now();
    this.minTime = 1200; // tempo mínimo visível (pode ser 800~1500ms, 1200 é perfeito)
    this.hasShown = false; // evita flash em navegação rápida

    this.init();
  }

  init() {
    // Se a página já carregou completamente ANTES do JS rodar (cache, bfcache, etc.)
    if (document.readyState === 'complete') {
      this.skipPreloader();
      return;
    }

    // Marca que vamos mostrar o preloader
    this.hasShown = true;
    this.preloader.classList.remove('hidden', 'opacity-0'); // garante visibilidade

    // Inicia a animação (pode ser spinner, barra, pontos, etc.)
    this.startAnimation();

    // Escuta o evento real de carregamento completo
    window.addEventListener('load', () => this.onLoad(), { once: true });
  }

  startAnimation() {
    // Aqui você coloca a animação que quiser
    // Exemplos compatíveis com os loaders que te passei:

    const progressText = this.preloader.querySelector('#progress-text');
    const progressBar = this.preloader.querySelector('#progress-bar');
    const circular = this.preloader.querySelector('#circular-progress');

    if (progressBar || circular || progressText) {
      this.animateProgress(progressText, progressBar, circular);
    }
    // Se não tiver nada disso, só deixa o spinner girando (já é bonito)
  }

  animateProgress(textEl, barEl, circleEl) {
    let progress = 0;

    const update = () => {
      progress += (100 - progress) * 0.08 + 0.8; // crescimento natural + suave

      if (textEl) textEl.textContent = `${Math.min(99, Math.round(progress))}%`;

      if (barEl) barEl.style.width = `${progress}%`;

      if (circleEl) {
        const offset = circleEl.getAttribute('stroke-dasharray') * (1 - progress / 100);
        circleEl.style.strokeDashoffset = offset;
      }

      if (progress < 99) {
        requestAnimationFrame(update);
      }
    };

    requestAnimationFrame(update);
  }

  onLoad() {
    const elapsed = performance.now() - this.startTime;
    const delay = Math.max(0, this.minTime - elapsed);

    setTimeout(() => {
      this.hide();
    }, delay);
  }

  hide() {
    // Animação de saída suave
    this.preloader.classList.add('opacity-0', 'transition-opacity', 'duration-700');

    setTimeout(() => {
      this.preloader.remove(); // remove do DOM (melhor performance)
    }, 800);
  }

  skipPreloader() {
    // Página já carregada → remove instantaneamente, sem flash
    this.preloader.remove();
  }
}

// Inicia apenas se necessário — nunca causa flash
if (document.getElementById('preloader')) {
  // Pequeno delay para garantir que o DOM está pronto e evitar FOUC
  requestAnimationFrame(() => {
    new SuticonPreloader();
  });
}