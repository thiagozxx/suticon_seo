document.addEventListener('DOMContentLoaded', () => {
  // Alterado a chave para forçar o banner a aparecer para todos os usuários uma vez após a atualização
  const CONSENT_KEY = 'suticon_consent_v2';
  let consent = null;

  console.log('[Suticon Cookies] Script inicializado.');

  try {
    const stored = localStorage.getItem(CONSENT_KEY);
    if (stored) {
      consent = JSON.parse(stored);
      console.log('[Suticon Cookies] Consentimento recuperado:', consent);
    }
  } catch (e) {
    console.warn('[Suticon Cookies] Falha ao ler localStorage:', e);
  }

  // Permite forçar o banner via URL: ?debug_cookies=1
  const forceShow = window.location.search.includes('debug_cookies=1');

  function ensureTailwind() {
    if (window.tailwind) return Promise.resolve();
    console.log('[Suticon Cookies] Carregando Tailwind CDN...');
    return new Promise((resolve) => {
      const script = document.createElement('script');
      script.src = 'https://cdn.tailwindcss.com';
      script.onload = () => {
        console.log('[Suticon Cookies] Tailwind carregado.');
        resolve();
      };
      document.head.appendChild(script);
    });
  }

  function loadCookieBanner() {
    if (document.getElementById('cookie-banner')) return Promise.resolve();

    // Determina o caminho base
    let bannerPath = 'components/cookies-banner.html';
    const pathname = window.location.pathname;

    // Verifica se está em subpastas conhecidas
    if (pathname.includes('/pages/') || pathname.includes('/catalogo/')) {
      bannerPath = '../components/cookies-banner.html';
    }

    console.log('[Suticon Cookies] Buscando banner em:', bannerPath);

    return ensureTailwind().then(() => {
      return fetch(bannerPath)
        .then(response => {
          if (!response.ok) throw new Error(`HTTP ${response.status}`);
          return response.text();
        })
        .then(html => {
          console.log('[Suticon Cookies] Injetando banner no DOM.');
          document.body.insertAdjacentHTML('beforeend', html);
          initializeCookieEvents();
        })
        .catch(err => {
          console.warn('[Suticon Cookies] Erro no caminho principal, tentando fallback...', err);
          // Tenta o inverso como fallback
          const fallbackPath = bannerPath.startsWith('../') ? 'components/cookies-banner.html' : '../components/cookies-banner.html';
          return fetch(fallbackPath)
            .then(res => res.ok ? res.text() : Promise.reject())
            .then(html => {
              document.body.insertAdjacentHTML('beforeend', html);
              initializeCookieEvents();
            })
            .catch(() => console.error('[Suticon Cookies] Banner não pôde ser carregado de nenhum local.'));
        });
    });
  }

  function initializeCookieEvents() {
    const banner = document.getElementById('cookie-banner');
    const modal = document.getElementById('cookie-modal');

    if (!banner) return;

    document.getElementById('cookie-accept')?.addEventListener('click', () => setConsent({ essentials: true, analytics: true }));
    document.getElementById('cookie-reject')?.addEventListener('click', () => setConsent({ essentials: true, analytics: false }));
    document.getElementById('cookie-config')?.addEventListener('click', () => {
      modal?.classList.remove('hidden');
      const toggle = document.getElementById('analytics-toggle');
      if (toggle) toggle.checked = !!consent?.analytics;
    });
    document.getElementById('cookie-save')?.addEventListener('click', () => {
      const analytics = document.getElementById('analytics-toggle')?.checked || false;
      setConsent({ essentials: true, analytics });
    });
    document.getElementById('cookie-close')?.addEventListener('click', () => modal?.classList.add('hidden'));

    // Força a exibição
    setTimeout(() => {
      console.log('[Suticon Cookies] Tornando banner visível.');
      banner.style.display = 'block';
      banner.classList.remove('hidden');
      banner.classList.add('visible');
    }, 800);
  }

  function setConsent(newConsent) {
    localStorage.setItem(CONSENT_KEY, JSON.stringify(newConsent));
    document.getElementById('cookie-banner')?.classList.add('hidden');
    document.getElementById('cookie-modal')?.classList.add('hidden');

    // Pequeno delay para garantir gravação antes do reload
    setTimeout(() => location.reload(), 100);
  }

  function loadGTM() {
    if (window.dataLayer && window.dataLayer.some(e => e['gtm.start'])) return;
    (function (w, d, s, l, i) {
      w[l] = w[l] || [];
      w[l].push({ 'gtm.start': new Date().getTime(), event: 'gtm.js' });
      var f = d.getElementsByTagName(s)[0],
        j = d.createElement(s),
        dl = l != 'dataLayer' ? '&l=' + l : '';
      j.async = true;
      j.src = 'https://www.googletagmanager.com/gtm.js?id=' + i + dl;
      f.parentNode.insertBefore(j, f);
    })(window, document, 'script', 'dataLayer', 'GTM-5H8HJGCW');
  }

  function startCustomTracking() {
    if (!navigator.sendBeacon) return;
    const sessaoId = 'sess_' + Math.random().toString(36).substr(2, 9);
    const pagina = location.pathname;
    const inicio = Date.now();

    window.addEventListener('beforeunload', () => {
      const tempo = Math.round((Date.now() - inicio) / 1000);
      navigator.sendBeacon('rastrear.php', JSON.stringify({ sessao_id: sessaoId, pagina, tempo_gasto: tempo, aceitou_cookies: 1 }));
    });
  }

  // Lógica principal de decisão
  if (forceShow || !consent || !consent.essentials) {
    loadCookieBanner();
  }

  // Rastreamento separado para não bloquear o banner
  if (consent && consent.analytics) {
    loadGTM();
    startCustomTracking();
  }
});
