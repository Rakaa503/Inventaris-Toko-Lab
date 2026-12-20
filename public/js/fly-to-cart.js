(() => {
    document.addEventListener("submit", (event) => {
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
        if (!card || !cart) return;

        event.preventDefault();
        form.dataset.flyCartBusy = "1";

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

        button.dataset.originalText = button.textContent;
        button.textContent = "Menambahkan...";
        button.disabled = true;

        const x = end.left + end.width / 2 - (start.left + start.width / 2);
        const y = end.top + end.height / 2 - (start.top + start.height / 2);

        flyer.animate([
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
        }).onfinish = () => {
            flyer.remove();

            cart.classList.remove("lab-cart-bounce");
            void cart.offsetWidth;
            cart.classList.add("lab-cart-bounce");

            form.dataset.flyCartBusy = "done";
            form.submit();
        };
    });
})();
