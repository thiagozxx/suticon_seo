/**
 * catalogo/assets/js/catalogo.js
 * Catálogo Interativo SUTICON — Premium Edition
 * @version 2026-03
 */

(function () {
    'use strict';

    // ── Config ────────────────────────────────────────────────────────────────
    const API = '/catalogo/api/produtos.php';
    const WA_NUMBER = '5519999981338';
    const SCROLL_OPT = { behavior: 'smooth', block: 'start' };

    // ── Estado ────────────────────────────────────────────────────────────────
    let allProducts = [];
    let allCategories = [];
    let activeCategory = 'all';
    let carouselIndex = 0;
    let carouselSlides = 0;

    // ── DOM ───────────────────────────────────────────────────────────────────
    const $ = id => document.getElementById(id);
    const grid = $('catalogo-grid');
    const emptyState = $('catalogo-empty');
    const catTabs = $('category-tabs');
    const pCount = $('products-count');
    const modal = $('produto-modal');
    const modalOverlay = $('modal-overlay');
    const modalClose = $('modal-close');
    const contactForm = $('contato-form');
    const feedbackEl = $('form-feedback');
    const productSel = $('produto_interesse');

    // Carousel DOM
    const track = document.querySelector('.modal-carousel__track');
    const dotsWrap = document.querySelector('.modal-carousel__dots');
    const btnPrev = document.querySelector('.modal-carousel__btn--prev');
    const btnNext = document.querySelector('.modal-carousel__btn--next');

    // ── Utilitários ───────────────────────────────────────────────────────────
    const esc = (s = '') =>
        String(s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;')
            .replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');

    const showFeedback = (msg, type = 'info') => {
        if (!feedbackEl) return;
        feedbackEl.textContent = msg;
        feedbackEl.className = `feedback feedback--${type}`;
        feedbackEl.style.display = 'flex';
        feedbackEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
    };

    const clearFeedback = () => {
        if (!feedbackEl) return;
        feedbackEl.style.display = 'none';
    };

    // ── Skeleton ──────────────────────────────────────────────────────────────
    const renderSkeletons = (n = 8) => {
        if (!grid) return;
        grid.innerHTML = Array(n).fill(`
      <article class="produto-card">
        <div class="skeleton skeleton--image"></div>
        <div class="produto-card__body">
          <div class="skeleton skeleton--title"></div>
          <div class="skeleton skeleton--text"></div>
          <div class="skeleton skeleton--text" style="width:60%"></div>
          <div class="produto-card__footer" style="gap:0.75rem">
            <div class="skeleton skeleton--button" style="flex:1"></div>
            <div class="skeleton skeleton--button" style="width:3.25rem"></div>
          </div>
        </div>
      </article>`).join('');
        if (emptyState) emptyState.style.display = 'none';
    };

    // ── Abas de categoria ─────────────────────────────────────────────────────
    const buildCategoryTabs = () => {
        if (!catTabs) return;
        const allBtn = `
      <button class="cat-btn active" data-cat="all">
        <i class="fas fa-grid-2"></i> Todos
      </button>`;
        const catBtns = allCategories.map(c => `
      <button class="cat-btn" data-cat="${esc(c.slug)}">
        <i class="fas ${esc(c.icone)}"></i> ${esc(c.nome)}
      </button>`).join('');
        catTabs.innerHTML = allBtn + catBtns;

        catTabs.addEventListener('click', e => {
            const btn = e.target.closest('.cat-btn');
            if (!btn) return;
            catTabs.querySelectorAll('.cat-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            activeCategory = btn.dataset.cat;
            renderProducts();
        });
    };

    // ── Renderiza cards ───────────────────────────────────────────────────────
    const createCard = p => {
        const mainImg = p.imagens && p.imagens.length ? p.imagens[0] : null;
        const imgHtml = mainImg
            ? `<div class="produto-card__image">
           <img src="${esc(mainImg)}" alt="${esc(p.nome)}" loading="lazy" decoding="async">
           ${p.imagens.length > 1 ? `<span class="produto-card__badge"><i class="fas fa-images"></i> ${p.imagens.length} fotos</span>` : ''}
         </div>`
            : `<div class="produto-card__image produto-card__image--placeholder"><i class="fas fa-cube fa-3x"></i></div>`;

        return `
      <article class="produto-card" data-id="${p.id}" tabindex="0" role="button" aria-label="Ver detalhes de ${esc(p.nome)}">
        ${imgHtml}
        <div class="produto-card__body">
          <h3 class="produto-card__title">${esc(p.nome)}</h3>
          <p class="produto-card__desc">${esc(p.descricao || 'Solução tecnológica corporativa de alto desempenho.')}</p>
          <div class="produto-card__footer">
            <button type="button" class="btn-card-detail" data-id="${p.id}">
              Detalhes
            </button>
            <button type="button" class="btn-card-contact solicitar-btn" data-product-name="${esc(p.nome)}">
              <i class="fas fa-envelope"></i>
            </button>
          </div>
        </div>
      </article>`;
    };

    const renderProducts = () => {
        if (!grid) return;
        const filtered = activeCategory === 'all'
            ? allProducts
            : allProducts.filter(p => p.categoria_slug === activeCategory);

        if (filtered.length === 0) {
            grid.innerHTML = '';
            if (emptyState) emptyState.style.display = 'flex';
            if (pCount) pCount.textContent = '0 PRODUTOS';
            return;
        }

        if (emptyState) emptyState.style.display = 'none';
        grid.innerHTML = filtered.map(createCard).join('');
        if (pCount) pCount.textContent = `${filtered.length} PRODUTO${filtered.length > 1 ? 'S' : ''}`;

        // Refresh AOS if present
        if (window.AOS) window.AOS.refresh();
    };

    // ── Carrossel do modal ────────────────────────────────────────────────────
    const showSlide = idx => {
        if (!track) return;
        carouselIndex = (idx + carouselSlides) % carouselSlides;
        track.style.transform = `translateX(-${carouselIndex * 100}%)`;

        if (dotsWrap) {
            dotsWrap.querySelectorAll('.modal-carousel__dot').forEach((d, i) => {
                d.classList.toggle('active', i === carouselIndex);
            });
        }
    };

    const initCarousel = (images) => {
        if (!track) return;

        carouselIndex = 0;
        carouselSlides = images.length;

        if (carouselSlides === 0) {
            track.innerHTML = `<div class="modal-carousel__slide"><i class="fas fa-cube text-slate-200 fa-5x"></i></div>`;
            if (dotsWrap) dotsWrap.innerHTML = '';
            if (btnPrev) btnPrev.style.display = 'none';
            if (btnNext) btnNext.style.display = 'none';
            return;
        }

        track.innerHTML = images.map(src =>
            `<div class="modal-carousel__slide"><img src="${esc(src)}" alt="Produto SUTICON" loading="lazy"></div>`
        ).join('');

        if (dotsWrap) {
            dotsWrap.innerHTML = images.length > 1 ? images.map((_, i) =>
                `<button class="modal-carousel__dot${i === 0 ? ' active' : ''}" data-idx="${i}" aria-label="Foto ${i + 1}"></button>`
            ).join('') : '';
        }

        const showControls = images.length > 1;
        if (btnPrev) btnPrev.style.display = showControls ? 'flex' : 'none';
        if (btnNext) btnNext.style.display = showControls ? 'flex' : 'none';

        // Reset track position
        track.style.transform = `translateX(0)`;
    };

    // ── Abre modal com produto ────────────────────────────────────────────────
    const openModal = (product) => {
        if (!modalOverlay) return;

        // Carrossel
        initCarousel(product.imagens || []);

        // Badge categoria
        const badge = product.categoria_nome
            ? `<span class="modal-category-badge"><i class="fas ${esc(product.categoria_icone || 'fa-cube')}"></i> ${esc(product.categoria_nome)}</span>`
            : '';

        // Specs
        let specsHtml = '';
        if (product.specs && Object.keys(product.specs).length) {
            const rows = Object.entries(product.specs).map(([k, v]) =>
                `<tr><td>${esc(k)}</td><td>${esc(v)}</td></tr>`).join('');
            specsHtml = `
        <p class="modal-specs-title">Especificações Técnicas</p>
        <table class="modal-specs"><tbody>${rows}</tbody></table>`;
        }

        // Texto do WhatsApp
        const waText = encodeURIComponent(`Olá! Tenho interesse no produto: *${product.nome}*. Gostaria de solicitar um orçamento.`);
        const waLink = `https://wa.me/${WA_NUMBER}?text=${waText}`;

        ($('modal-badge') || {}).innerHTML = badge;
        ($('modal-title') || {}).textContent = product.nome;
        ($('modal-desc') || {}).textContent = product.descricao_longa || product.descricao || '';
        ($('modal-specs-wrap') || {}).innerHTML = specsHtml;
        ($('modal-wa-btn') || {}).href = waLink;

        modalOverlay.classList.add('active');
        document.body.style.overflow = 'hidden';

        // Focus close button for accessibility
        setTimeout(() => modalClose?.focus(), 100);
    };

    const closeModal = () => {
        if (!modalOverlay) return;
        modalOverlay.classList.remove('active');
        document.body.style.overflow = '';
    };

    // ── Eventos ─────────────────────────────────────────────────────────────
    const attachEvents = () => {
        // Clique em card (delegação)
        grid?.addEventListener('click', e => {
            const card = e.target.closest('.produto-card');
            if (!card) return;

            const solicitBtn = e.target.closest('.solicitar-btn');
            if (solicitBtn) {
                e.stopPropagation();
                if (productSel) productSel.value = solicitBtn.dataset.productName;
                $('contato-section')?.scrollIntoView(SCROLL_OPT);
                return;
            }

            const id = +card.dataset.id;
            const product = allProducts.find(p => p.id === id);
            if (product) openModal(product);
        });

        // Carousel buttons
        btnPrev?.addEventListener('click', () => showSlide(carouselIndex - 1));
        btnNext?.addEventListener('click', () => showSlide(carouselIndex + 1));

        // Dot clicks
        dotsWrap?.addEventListener('click', e => {
            const dot = e.target.closest('.modal-carousel__dot');
            if (dot) showSlide(+dot.dataset.idx);
        });

        // Close buttons and overlay
        modalClose?.addEventListener('click', closeModal);
        modalOverlay?.addEventListener('click', e => {
            if (e.target === modalOverlay) closeModal();
        });

        // Keyboard (Esc to close, arrows for carousel)
        document.addEventListener('keydown', e => {
            if (modalOverlay?.classList.contains('active')) {
                if (e.key === 'Escape') closeModal();
                if (e.key === 'ArrowLeft') showSlide(carouselIndex - 1);
                if (e.key === 'ArrowRight') showSlide(carouselIndex + 1);
            }
        });

        // Modal CTA (solicitar orçamento)
        $('modal-cta-btn')?.addEventListener('click', () => {
            const pName = $('modal-title')?.textContent;
            if (productSel && pName) productSel.value = pName;
            closeModal();
            $('contato-section')?.scrollIntoView(SCROLL_OPT);
        });

        // Formulário
        contactForm?.addEventListener('submit', handleFormSubmit);
        contactForm?.querySelectorAll('input, textarea, select').forEach(el => {
            el.addEventListener('focus', clearFeedback);
        });
    };

    // ── Formulário de Contato ─────────────────────────────────────────────────
    const handleFormSubmit = async e => {
        e.preventDefault();
        clearFeedback();
        const btn = e.target.querySelector('button[type="submit"]');
        if (!btn) return;

        btn.disabled = true;
        const originalHtml = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Processando...';

        try {
            const fd = new FormData(e.target);
            const res = await fetch('/catalogo/api/contato.php', { method: 'POST', body: fd });
            const json = await res.json();

            if (json.status === 'success') {
                showFeedback(json.message || 'Solicitação enviada! Entraremos em contato em breve.', 'success');
                e.target.reset();
            } else {
                throw new Error(json.message || 'Ocorreu um erro ao enviar.');
            }
        } catch (err) {
            showFeedback(err.message || 'Erro de conexão. Tente novamente.', 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = originalHtml;
        }
    };

    // ── Popula select do formulário ───────────────────────────────────────────
    const populateSelect = products => {
        if (!productSel) return;
        productSel.querySelectorAll('[data-dynamic]').forEach(o => o.remove());
        const frag = document.createDocumentFragment();
        products.forEach(p => {
            const opt = document.createElement('option');
            opt.value = p.nome;
            opt.textContent = p.nome;
            opt.dataset.dynamic = '1';
            frag.appendChild(opt);
        });
        const otherOpt = [...productSel.options].find(o => o.textContent.includes('Outros'));
        if (otherOpt) productSel.insertBefore(frag, otherOpt);
        else productSel.appendChild(frag);
    };

    // ── Carregamento ──────────────────────────────────────────────────────────
    const loadData = async () => {
        renderSkeletons();
        try {
            const res = await fetch(API, { cache: 'no-cache' });
            const json = await res.json();

            allCategories = json.categorias || [];
            allProducts = json.data || [];

            buildCategoryTabs();
            renderProducts();
            populateSelect(allProducts);

        } catch (err) {
            console.error('[Catálogo]', err);
            if (grid) grid.innerHTML = `<div class="col-span-full py-10 text-center text-red-500 font-bold">Erro ao carregar catálogo. Por favor, recarregue a página.</div>`;
        }
    };

    // ── Init ──────────────────────────────────────────────────────────────────
    const init = () => {
        attachEvents();
        loadData();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

})();
