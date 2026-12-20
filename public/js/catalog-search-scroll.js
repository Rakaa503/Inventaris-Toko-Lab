(() => {
    const form = document.querySelector(".store-search");
    if (!form) return;

    const storageKey = "labmart_catalog_scroll";

    // Pulihkan posisi setelah hasil pencarian dimuat.
    const savedPosition = sessionStorage.getItem(storageKey);

    if (savedPosition !== null) {
        sessionStorage.removeItem(storageKey);

        const position = Number(savedPosition);

        if (Number.isFinite(position) && position >= 0) {
            requestAnimationFrame(() => {
                window.scrollTo({
                    top: position,
                    behavior: "instant"
                });
            });
        }
    }

    // Simpan posisi sebelum pencarian dikirim.
    form.addEventListener("submit", () => {
        sessionStorage.setItem(
            storageKey,
            String(window.scrollY)
        );
    });

    // Simpan posisi juga saat link Reset digunakan.
    const resetLink = form.querySelector("a");

    if (resetLink) {
        resetLink.addEventListener("click", () => {
            sessionStorage.setItem(
                storageKey,
                String(window.scrollY)
            );
        });
    }
})();
