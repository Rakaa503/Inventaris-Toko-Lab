(() => {
    const initCheckoutModal = () => {
        const modal = document.getElementById('checkoutModal');
        const openButton = document.getElementById('openCheckout');
        const closeButton = document.getElementById('closeCheckout');

        if (!modal || !openButton || !closeButton) return;

        const checkoutForm = modal.querySelector('.checkout-form');

        const close = () => {
            modal.classList.remove('is-open');
            modal.hidden = true;
            modal.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('checkout-modal-open');
            openButton.focus();
        };

        openButton.addEventListener('click', () => {
            modal.hidden = false;
            modal.classList.add('is-open');
            modal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('checkout-modal-open');
            document.getElementById('recipient-name')?.focus();
        });

        closeButton.addEventListener('click', close);

        modal.querySelectorAll('[data-close-checkout]').forEach(element => {
            element.addEventListener('click', close);
        });

        checkoutForm?.addEventListener('submit', event => {
            const checkedProducts = document.querySelectorAll(
                'input[name="selected_ids[]"][form="cart-selection-form"]:checked'
            );

            if (checkedProducts.length === 0) {
                event.preventDefault();
                alert('Pilih minimal satu produk sebelum checkout.');
                return;
            }

            checkoutForm.querySelectorAll(
                'input[data-checkout-selected-id]'
            ).forEach(input => input.remove());

            checkedProducts.forEach(checkbox => {
                const hiddenInput = document.createElement('input');
                hiddenInput.type = 'hidden';
                hiddenInput.name = 'selected_ids[]';
                hiddenInput.value = checkbox.value;
                hiddenInput.dataset.checkoutSelectedId = 'true';
                checkoutForm.appendChild(hiddenInput);
            });
        });

        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && !modal.hidden) {
                close();
            }
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initCheckoutModal);
    } else {
        initCheckoutModal();
    }
})();