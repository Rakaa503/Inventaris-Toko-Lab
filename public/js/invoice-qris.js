(() => {
    const currentScriptUrl = document.currentScript.src;

    document.addEventListener("DOMContentLoaded", () => {
        const panel = document.getElementById("invoice-qris-panel");
        const qrBox = document.getElementById("labstock-demo-qr");
        if (!panel) return;

        const params = new URLSearchParams(location.search);

        if (params.get("demo_success") === "1") {
            const success = document.createElement("div");
            success.style.cssText =
                "padding:30px;text-align:center;background:#ecfdf5;color:#047857;border:2px solid #10b981;border-radius:18px;margin:20px 0";
            success.innerHTML =
                '<div style="font-size:65px">✓</div><h1>PEMBAYARAN BERHASIL</h1><p>Demo LabStock berhasil dipindai.</p>';
            panel.prepend(success);
            if (qrBox) qrBox.innerHTML = "";
            return;
        }

        if (!qrBox) return;

        const library = document.createElement("script");
        library.src = new URL("qrcode.min.js", currentScriptUrl).href;

        library.onload = () => {
            const demoUrl = new URL(location.href);

            demoUrl.searchParams.set("demo_success", "1");

            new QRCode(qrBox, {
                text: demoUrl.href,
                width: 230,
                height: 230,
                correctLevel: QRCode.CorrectLevel.M
            });
        };

        library.onerror = () => {
            qrBox.textContent = "Library QR lokal gagal dimuat.";
        };

        document.head.appendChild(library);
    });
})();