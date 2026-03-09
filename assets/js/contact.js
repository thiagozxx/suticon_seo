document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('contact-form');
    const btnText = document.getElementById('btn-text');
    const loading = document.getElementById('loading');
    const modal = document.getElementById('response-modal');
    const modalContent = document.getElementById('modal-content');
    const closeModal = document.getElementById('close-modal');
    const overlay = document.getElementById('modal-overlay');

    const telefoneInput = document.querySelector('input[name="telefone"]');
    if (telefoneInput && typeof IMask !== 'undefined') {
        IMask(telefoneInput, { mask: '(00) 00000-0000' });
    } else if (typeof $ !== 'undefined') {
        $('#telefone').mask('(00) 00000-0000');
    }

    document.getElementById('form_start_time').value = Date.now();

    form.addEventListener('submit', function (e) {
        e.preventDefault();

        btnText.textContent = 'Enviando...';
        loading.classList.remove('hidden');
        form.querySelector('button[type="submit"]').disabled = true;

        const formData = new FormData(form);

        fetch(form.action, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            modalContent.innerHTML = `
                <i class="fas fa-${data.status === 'success' ? 'check-circle text-green-500' : 'exclamation-triangle text-red-500'} text-6xl mb-4"></i>
                <h3 class="text-2xl font-bold mb-3">${data.status === 'success' ? 'Sucesso!' : 'Ops...'}</h3>
                <p class="text-gray-700">${data.message}</p>
            `;
            modal.classList.remove('hidden');
            if (data.status === 'success') form.reset();
        })
        .catch(() => {
            modalContent.innerHTML = `
                <i class="fas fa-exclamation-triangle text-red-500 text-6xl mb-4"></i>
                <h3 class="text-2xl font-bold mb-3">Erro de conexão</h3>
                <p class="text-gray-700">Verifique sua internet e tente novamente.</p>
            `;
            modal.classList.remove('hidden');
        })
        .finally(() => {
            btnText.textContent = 'Enviar Mensagem';
            loading.classList.add('hidden');
            form.querySelector('button[type="submit"]').disabled = false;
        });
    });

    closeModal?.addEventListener('click', () => modal.classList.add('hidden'));
    overlay?.addEventListener('click', () => modal.classList.add('hidden'));
});