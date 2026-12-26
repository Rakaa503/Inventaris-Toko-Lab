(() => {
    const initCheckoutModal = () => {
        const modal = document.getElementById('checkoutModal');
        const openButton = document.getElementById('openCheckout');
        const closeButton = document.getElementById('closeCheckout');

        if (!modal || !openButton || !closeButton) return;

        const checkoutForm = modal.querySelector('.checkout-form');

        const getCheckedProducts = () => Array.from(
            document.querySelectorAll(
                'input[name="selected_ids[]"][form="cart-selection-form"]:checked'
            )
        ).filter(input => !input.disabled);

        const showToast = message => {
            let toast = document.getElementById('labstock-checkout-toast');

            if (!toast) {
                toast = document.createElement('div');
                toast.id = 'labstock-checkout-toast';
                toast.className = 'labstock-checkout-toast';
                toast.setAttribute('role', 'alert');
                toast.setAttribute('aria-live', 'assertive');

                toast.innerHTML = `
                    <div class="labstock-toast-icon">!</div>
                    <div class="labstock-toast-content">
                        <strong>Checkout belum bisa dilanjutkan</strong>
                        <span class="labstock-toast-message"></span>
                    </div>
                    <button type="button" class="labstock-toast-close" aria-label="Tutup">×</button>
                `;

                document.body.appendChild(toast);

                toast.querySelector('.labstock-toast-close')
                    .addEventListener('click', () => {
                        toast.classList.remove('is-visible');
                    });
            }

            toast.querySelector('.labstock-toast-message').textContent = message;
            toast.classList.add('is-visible');

            clearTimeout(toast.hideTimer);
            toast.hideTimer = setTimeout(() => {
                toast.classList.remove('is-visible');
            }, 4000);
        };

        const close = () => {
            modal.classList.remove('is-open');
            modal.hidden = true;
            modal.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('checkout-modal-open');
            openButton.focus();
        };

        openButton.addEventListener('click', (event) => {
            const checkedProducts = getCheckedProducts();

            if (checkedProducts.length === 0) {
                event.preventDefault();
                event.stopImmediatePropagation();

                modal.hidden = true;
                modal.classList.remove('is-open');
                modal.setAttribute('aria-hidden', 'true');
                document.body.classList.remove('checkout-modal-open');

                showToast('Silakan pilih minimal 1 barang sebelum checkout.');
                return;
            }

            modal.hidden = false;
            modal.classList.add('is-open');
            modal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('checkout-modal-open');
            document.getElementById('recipient-name')?.focus();
        }, true);

        closeButton.addEventListener('click', close);

        modal.querySelectorAll('[data-close-checkout]').forEach(element => {
            element.addEventListener('click', close);
        });

        checkoutForm?.addEventListener('submit', event => {
            const checkedProducts = getCheckedProducts();

            if (checkedProducts.length === 0) {
                event.preventDefault();
                showToast('Silakan pilih minimal 1 barang sebelum checkout.');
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
