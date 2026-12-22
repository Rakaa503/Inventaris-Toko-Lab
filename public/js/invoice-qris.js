(() => {
    const currentScriptUrl = document.currentScript?.src;

    document.addEventListener("DOMContentLoaded", () => {
        const qrBox = document.getElementById("labstock-demo-qr");
        if (!qrBox) return;

        const trackingUrl = qrBox.dataset.trackingUrl;
        const statusUrl = qrBox.dataset.statusUrl;
        const thankYouUrl = qrBox.dataset.thankYouUrl;

        if (!trackingUrl) {
            qrBox.textContent = "URL halaman tujuan QR belum tersedia.";
            return;
        }

        if (!currentScriptUrl) {
            qrBox.textContent = "Script QR gagal dimuat.";
            return;
        }

        const library = document.createElement("script");
        library.src = new URL("qrcode.min.js", currentScriptUrl).href;

        library.onload = () => {
            if (typeof QRCode === "undefined") {
                qrBox.textContent = "Library QR tidak tersedia.";
                return;
            }

            new QRCode(qrBox, {
                text: trackingUrl,
                width: 230,
                height: 230,
                correctLevel: QRCode.CorrectLevel.M
            });
        };

        library.onerror = () => {
            qrBox.textContent = "Library QR lokal gagal dimuat.";
        };

        document.head.appendChild(library);

        // Laptop memantau scan dari HP setiap 2 detik.
        if (!statusUrl || !thankYouUrl) return;

        let redirected = false;

        const checkScan = async () => {
            if (redirected || document.hidden) return;

            try {
                const response = await fetch(statusUrl, {
                    method: "GET",
                    cache: "no-store",
                    headers: {
                        "Accept": "application/json"
                    }
                });

                if (!response.ok) return;

                const result = await response.json();

                if (result.scanned === true && !redirected) {
                    redirected = true;
                    window.location.assign(thankYouUrl);
                }
            } catch (error) {
                // Gangguan jaringan sementara tidak menghentikan polling.
            }
        };

        checkScan();
        window.setInterval(checkScan, 2000);
    });
})();