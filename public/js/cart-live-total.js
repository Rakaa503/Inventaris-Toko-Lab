document.addEventListener("DOMContentLoaded", () => {
    const cards = document.querySelectorAll(".cart-item");
    const countElement = document.getElementById("cart-selected-count");
    const totalElement = document.getElementById("cart-selected-total");

    if (!countElement || !totalElement) return;

    const formatRupiah = (value) => {
        return "Rp " + Math.round(value).toLocaleString("id-ID");
    };

    const updateCartSummary = () => {
        let total = 0;
        let count = 0;

        cards.forEach((card) => {
            const checkbox = card.querySelector(
                'input[type="checkbox"][name="selected_ids[]"]'
            );

            const quantityInput = card.querySelector(
                'input[name="quantity"]'
            );

            const price = Number(card.dataset.cartPrice || 0);
            const quantity = quantityInput
                ? Math.max(1, Number(quantityInput.value || 1))
                : Math.max(1, Number(card.dataset.cartQuantity || 1));

            const lineTotal = price * quantity;
            const lineTotalElement = card.querySelector(".cart-line-total strong");

            if (lineTotalElement) {
                lineTotalElement.textContent = formatRupiah(lineTotal);
            }

            if (checkbox && checkbox.checked && !checkbox.disabled) {
                total += lineTotal;
                count++;
            }
        });

        countElement.textContent = count + " produk";
        totalElement.textContent = formatRupiah(total);
        totalElement.dataset.total = total;
    };

    document.addEventListener("change", (event) => {
        if (
            event.target.matches('input[name="selected_ids[]"]') ||
            event.target.matches('input[name="quantity"]')
        ) {
            updateCartSummary();
        }
    });

    document.addEventListener("input", (event) => {
        if (event.target.matches('input[name="quantity"]')) {
            updateCartSummary();
        }
    });

    updateCartSummary();
});
