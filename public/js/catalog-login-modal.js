(() => {
    const modal = document.getElementById('catalogLoginModal');
    const close = document.getElementById('catalogLoginClose');
    const cancel = document.getElementById('catalogLoginCancel');
    const pending = document.getElementById('catalogPendingItem');
    const google = document.getElementById('catalogGoogleLogin');

    if (!modal || !pending || !google) return;

    const openModal = (itemId) => {
        if (itemId) pending.value = itemId;
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('labstock-login-active');

        const id = encodeURIComponent(pending.value || '0');
        google.href = modal.dataset.googleUrlPrefix + id;

        document.getElementById('catalogLoginIdentifier')?.focus();
    };

    const closeModal = () => {
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('labstock-login-active');
    };

    document.addEventListener('submit', (event) => {
        const form = event.target.closest('.labstock-cart-form');
        if (!form) return;

        const item = form.querySelector('input[name="item_id"]');
        if (!item) return;

        event.preventDefault();
        openModal(item.value);
    }, true);

    close?.addEventListener('click', closeModal);
    cancel?.addEventListener('click', closeModal);

    modal.addEventListener('click', (event) => {
        if (event.target === modal) closeModal();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && modal.classList.contains('is-open')) closeModal();
    });

    if (modal.classList.contains('is-open')) {
        document.body.classList.add('labstock-login-active');
        setTimeout(() => document.getElementById('catalogLoginIdentifier')?.focus(), 100);
    }
})();
