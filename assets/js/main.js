const WHATSAPP_NUMBER = '5519999981338';

async function loadComponent(id, url, callback) {
  const container = document.getElementById(id);
  if (!container) {
    console.warn(`⚠️ Elemento com ID "${id}" não encontrado.`);
    return;
  }

  try {
    const response = await fetch(url);
    if (!response.ok) throw new Error(`Erro ${response.status} em ${url}`);
    const html = await response.text();
    container.innerHTML = html;
    if (typeof callback === 'function') callback();
  } catch (error) {
    console.error(`❌ Falha ao carregar ${id}:`, error);
  }
}

function updateYear() {
  const el = document.getElementById('year');
  if (el) el.textContent = new Date().getFullYear();
}

function adjustContentPadding() {
  const navbar = document.getElementById('main-nav');
  const body = document.getElementById('page-body');
  if (!navbar || !body) return;
  const height = navbar.getBoundingClientRect().height;
  body.style.setProperty('--navbar-height', `${height}px`);
}

function initWhatsAppWidget() {
  const btn             = document.getElementById('wpp-btn');
  const options         = document.getElementById('wpp-options');
  const nameSection     = document.getElementById('name-section');
  const servicesSection = document.getElementById('services-section');
  const nameInput       = document.getElementById('wpp-name-input');
  const saveNameBtn     = document.getElementById('save-name-btn');
  const saudacao        = document.getElementById('saudacao-personalizada');
  const directLink      = document.getElementById('wpp-direct');
  const nameError       = document.getElementById('wpp-name-error');

  if (!btn || !options) return;

  let userName = localStorage.getItem('chatUserName') || '';

  function openPanel() {
    options.style.display = 'block';
    setTimeout(() => {
      options.style.opacity = '1';
      options.style.transform = 'translateY(0)';
    }, 10);

    if (userName) {
      nameSection.style.display = 'none';
      servicesSection.style.display = 'block';
      if (saudacao) saudacao.textContent = `Olá, ${userName}! Como posso ajudar hoje?`;
    } else {
      nameSection.style.display = 'block';
      servicesSection.style.display = 'none';
      nameInput?.focus();
    }
  }

  btn.addEventListener('click', e => {
    e.stopPropagation();
    openPanel();
  });

  saveNameBtn?.addEventListener('click', () => {
    const name = nameInput?.value.trim();
    if (!name) {
      if (nameError) {
        nameError.style.display = 'block';
        nameError.textContent = 'Por favor, digite seu nome.';
      }
      nameInput?.focus();
      return;
    }
    if (nameError) nameError.style.display = 'none';
    userName = name;
    localStorage.setItem('chatUserName', userName);
    nameSection.style.display = 'none';
    servicesSection.style.display = 'block';
    if (saudacao) saudacao.textContent = `Olá, ${userName}! Como posso ajudar hoje?`;
  });

  nameInput?.addEventListener('keypress', e => {
    if (e.key === 'Enter') saveNameBtn?.click();
  });

  document.addEventListener('click', e => {
    if (!options.contains(e.target) && !btn.contains(e.target)) {
      options.style.opacity = '0';
      options.style.transform = 'translateY(10px)';
      setTimeout(() => { options.style.display = 'none'; }, 300);
    }
  });

  document.querySelectorAll('.service-btn').forEach(b => {
    b.addEventListener('click', () => {
      const service = b.dataset.service || 'serviço não especificado';
      const nome = localStorage.getItem('chatUserName') || 'Visitante';
      const texto = `Olá! Meu nome é ${nome}. Vim pelo site e preciso de ajuda com ${service}.`;
      window.open(`https://api.whatsapp.com/send?phone=${WHATSAPP_NUMBER}&text=${encodeURIComponent(texto)}`, '_blank');
    });
  });

  directLink?.addEventListener('click', e => {
    e.preventDefault();
    const nome = localStorage.getItem('chatUserName') || 'Visitante';
    const texto = `Olá! Meu nome é ${nome}. Vim pelo site e preciso de suporte técnico.`;
    window.open(`https://api.whatsapp.com/send?phone=${WHATSAPP_NUMBER}&text=${encodeURIComponent(texto)}`, '_blank');
  });
}

document.addEventListener('DOMContentLoaded', () => {
  AOS.init({
    duration: 800,
    easing: 'ease-out',
    once: true,
    offset: 100,
  });

  loadComponent('footer', 'components/footer.html', updateYear);
  loadComponent('navbar', 'components/navbar.html', adjustContentPadding);
  loadComponent('wpp-widget', 'components/whatsapp-widget.html', initWhatsAppWidget);

  window.addEventListener('resize', adjustContentPadding);

  const navbar = document.getElementById('main-nav');
  if (navbar) {
    new MutationObserver(adjustContentPadding).observe(navbar, {
      attributes: true,
      childList: true,
      subtree: true,
    });
  }
});

const contratarBtn = document.getElementById('contratar-btn');
if (contratarBtn) {
  contratarBtn.addEventListener('click', () => {
    const nome = localStorage.getItem('chatUserName') || 'Visitante';
    const texto = `Olá! Meu nome é ${nome}. Vim pelo site e gostaria de contratar um plano.`;
    window.open(`https://wa.me/${WHATSAPP_NUMBER}?text=${encodeURIComponent(texto)}`, '_blank');
  });
}

function abrirWhatsApp(mensagem) {
  const url = `https://wa.me/${WHATSAPP_NUMBER}?text=${encodeURIComponent(mensagem)}`;
  window.open(url, '_blank');
}

  AOS.init({ once: true, duration: 700, easing: 'ease-out-cubic' });

        // FAQ Accordion
        document.querySelectorAll('.faq-toggle').forEach(btn => {
            btn.addEventListener('click', () => {
                const answer = btn.nextElementSibling;
                const icon = btn.querySelector('i');
                const isOpen = answer.classList.contains('open');

                // Fecha todos
                document.querySelectorAll('.faq-answer').forEach(a => a.classList.remove('open'));
                document.querySelectorAll('.faq-toggle i').forEach(i => {
                    i.classList.remove('fa-minus', 'rotate-180');
                    i.classList.add('fa-plus');
                });

                if (!isOpen) {
                    answer.classList.add('open');
                    icon.classList.remove('fa-plus');
                    icon.classList.add('fa-minus');
                }
            });
        });

        // Cloud Configurator Logic
        $(function () {
            if (!$('input[name="quantity"]').length) return;
            
            function updateConfig() {
                const qty = parseInt($('input[name="quantity"]').val());
                const ram = $('#amount-memoria').text();
                const disk = $('#amount-armazenamento').text();
                const cpu = $('#amount-processador').text();
                const traffic = $('#amount-trafego').text();

                $('#config-summary').html(`Configuração selecionada: <strong>${qty} ambiente(s)</strong> com <strong>${cpu}</strong>, <strong>${ram} de RAM</strong>, <strong>${disk} de espaço</strong> e <strong>${traffic} de tráfego</strong>.`);
            }

            $('.item[data-list]').each(function () {
                const $item = $(this);
                const list = $item.data('list').split(',');
                const $slider = $item.find('[id^="slider-"]');
                const $amount = $item.find('[id^="amount-"]');

                $slider.slider({
                    range: "min",
                    min: 0,
                    max: list.length - 1,
                    value: Math.floor(list.length / 4), // Valor inicial padrão
                    slide: function (event, ui) {
                        $amount.text(list[ui.value]);
                        updateConfig();
                    },
                    create: function (event, ui) {
                        $amount.text(list[$(this).slider('value')]);
                    }
                });
            });

            // Quantity buttons
            $('.boxQuant .prev').on('click', function () {
                const $input = $('input[name="quantity"]');
                let val = parseInt($input.val());
                if (val > 1) {
                    $input.val(val - 1);
                    updateConfig();
                }
            });

            $('.boxQuant .next').on('click', function () {
                const $input = $('input[name="quantity"]');
                let val = parseInt($input.val());
                $input.val(val + 1);
                updateConfig();
            });

            updateConfig();
        });