document.addEventListener('DOMContentLoaded', () => {
  AOS.init({ duration: 800, once: true });

  const solucoes = [
    { icon: 'linux', title: 'Windows & Linux' },
    { icon: 'bkp-oracle', title: 'Oracle, SQL, MySQL, PostgreSQL' },
    { icon: 'bkp-virtual', title: 'Hyper-V & VMware' },
    { icon: 'polit-avanc', title: 'Retenção & Versionamento' },
    { icon: 'portal-gerenc', title: 'Portal Centralizado' },
    { icon: 'relator-consolidado', title: 'Relatórios de Auditoria' },
    { icon: 'supr-monitoram', title: 'Suporte 24/7' },
    { icon: 'bloco', title: 'Bloco a Bloco' },
  ];


  renderCards(solucoes, document.querySelector('.grid-cols-2'), 'card-template');

  function renderCards(items, container, templateId) {
    const template = document.getElementById(templateId);
    items.forEach((item, i) => {
      const clone = template.content.cloneNode(true);
      clone.querySelector('img').src = `/assets/images/icons/${item.icon}.webp`;
      clone.querySelector('img').alt = item.title;
      clone.querySelector('h3').textContent = item.title;
      clone.querySelector('article').setAttribute('data-aos', 'fade-up');
      clone.querySelector('article').setAttribute('data-aos-delay', i * 100);
      container.appendChild(clone);
    });
  }

});
