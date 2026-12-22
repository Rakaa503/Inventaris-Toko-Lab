(() => {
    document.addEventListener("submit", async (event) => {
        const form = event.target.closest(".product-bottom form");

        if (!form || form.classList.contains("labstock-cart-form")) return;

        const button = event.submitter;
        if (!button || !button.classList.contains("store-button-small")) return;

        if (form.dataset.flyCartBusy === "1") {
            event.preventDefault();
            return;
        }

        const card = form.closest(".product-card");
        const image = card?.querySelector(".product-image img");
        const cart = document.querySelector(".cart-brand");
        const badge = document.querySelector(".lab-cart-badge");

        if (!card || !cart) return;

        event.preventDefault();
        form.dataset.flyCartBusy = "1";

        const originalText = button.textContent;
        button.textContent = "Menambahkan...";
        button.disabled = true;

        const startElement = image || card.querySelector(".product-image");
        const start = startElement.getBoundingClientRect();
        const end = cart.getBoundingClientRect();

        const flyer = document.createElement("div");
        flyer.className = "lab-cart-flyer";

        if (image) {
            const clone = image.cloneNode(true);
            clone.removeAttribute("loading");
            flyer.appendChild(clone);
        } else {
            flyer.textContent = "🧪";
        }

        flyer.style.left = start.left + "px";
        flyer.style.top = start.top + "px";
        flyer.style.width = Math.max(45, start.width) + "px";
        flyer.style.height = Math.max(45, start.height) + "px";

        document.body.appendChild(flyer);

        const x = end.left + end.width / 2 - (start.left + start.width / 2);
        const y = end.top + end.height / 2 - (start.top + start.height / 2);

        const animation = flyer.animate([
            {
                transform: "translate(0,0) scale(1)",
                opacity: 1,
                borderRadius: "18px"
            },
            {
                transform: `translate(${x * 0.45}px,${y * 0.35}px) scale(.55)`,
                opacity: .95,
                offset: .55
            },
            {
                transform: `translate(${x}px,${y}px) scale(.08)`,
                opacity: .15,
                borderRadius: "50%"
            }
        ], {
            duration: 720,
            easing: "cubic-bezier(.22,.8,.25,1)",
            fill: "forwards"
        });

        try {
            const request = fetch(form.action, {
                method: "POST",
                body: new FormData(form),
                credentials: "same-origin",
                redirect: "follow"
            });

            await animation.finished;
            flyer.remove();

            const response = await request;

            if (!response.ok) {
                throw new Error("Gagal menambahkan produk.");
            }

            const quantity = parseInt(
                form.querySelector('input[name="quantity"]')?.value || "1",
                10
            );

            if (badge) {
                const current = parseInt(badge.textContent.trim() || "0", 10);
                badge.textContent = current + quantity;
            }

            cart.classList.remove("lab-cart-bounce");
            void cart.offsetWidth;
            cart.classList.add("lab-cart-bounce");

            button.textContent = "✓ Ditambahkan";

            setTimeout(() => {
                button.textContent = originalText;
                button.disabled = false;
                form.dataset.flyCartBusy = "0";
            }, 1300);

        } catch (error) {
            flyer.remove();
            button.textContent = "Gagal, coba lagi";
            button.disabled = false;
            form.dataset.flyCartBusy = "0";

            setTimeout(() => {
                button.textContent = originalText;
            }, 1500);

            console.error("LabStock cart:", error);
        }
    });
})();
