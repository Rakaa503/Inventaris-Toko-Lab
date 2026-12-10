(() => {
    "use strict";

    const form = document.getElementById("register-form");

    if (!form) {
        return;
    }

    const emailInput = document.getElementById("email");
    const otpPanel = document.getElementById("otp-panel");
    const otpInput = document.getElementById("otp-code");
    const sendButton = document.getElementById("send-otp-button");
    const verifyButton = document.getElementById("verify-otp-button");
    const submitButton = document.getElementById("register-submit");
    const status = document.getElementById("otp-status");
    const csrfInput = form.querySelector('input[name="_token"]');

    let verifiedEmail = form.dataset.verifiedEmail || "";
    let cooldownTimer = null;

    const normalizeEmail = (value) => value.trim().toLowerCase();

    const setStatus = (message, type = "") => {
        status.textContent = message;
        status.dataset.type = type;
    };

    const setBusy = (button, busy, busyText, normalText) => {
        button.disabled = busy;
        button.textContent = busy ? busyText : normalText;
    };

    const updateVerificationState = () => {
        const currentEmail = normalizeEmail(emailInput.value);
        const isVerified = currentEmail !== ""
            && currentEmail === normalizeEmail(verifiedEmail);

        submitButton.disabled = !isVerified;
        sendButton.disabled = isVerified;

        if (isVerified) {
            otpPanel.hidden = true;
            setStatus("Email berhasil diverifikasi.", "success");
        }

        return isVerified;
    };

    const startCooldown = (seconds) => {
        if (cooldownTimer !== null) {
            window.clearInterval(cooldownTimer);
        }

        let remaining = Math.max(0, Number(seconds) || 60);

        sendButton.disabled = true;
        sendButton.textContent = `Kirim ulang (${remaining}s)`;

        cooldownTimer = window.setInterval(() => {
            remaining -= 1;

            if (remaining <= 0) {
                window.clearInterval(cooldownTimer);
                cooldownTimer = null;

                sendButton.textContent = "Kirim OTP";
                updateVerificationState();
                return;
            }

            sendButton.textContent = `Kirim ulang (${remaining}s)`;
        }, 1000);
    };

    const postForm = async (endpoint, fields) => {
        const body = new FormData();

        body.append("_token", csrfInput ? csrfInput.value : "");

        Object.entries(fields).forEach(([key, value]) => {
            body.append(key, value);
        });

        const response = await fetch(endpoint, {
            method: "POST",
            body,
            credentials: "same-origin",
            headers: {
                "Accept": "application/json"
            }
        });

        let result;

        try {
            result = await response.json();
        } catch {
            throw new Error("Respons server tidak valid. Coba muat ulang halaman.");
        }

        if (!response.ok || result.success !== true) {
            const error = new Error(
                result.message || "Permintaan gagal diproses."
            );

            error.retryAfter = result.retry_after;
            throw error;
        }

        return result;
    };

    sendButton.addEventListener("click", async () => {
        const email = normalizeEmail(emailInput.value);

        if (!emailInput.checkValidity() || email === "") {
            emailInput.reportValidity();
            return;
        }

        setBusy(sendButton, true, "Mengirim...", "Kirim OTP");
        setStatus("");

        try {
            const result = await postForm(
                form.action.replace(/\/register\/?$/, "/register/send-otp"),
                { email }
            );

            verifiedEmail = "";
            submitButton.disabled = true;
            otpPanel.hidden = false;
            otpInput.value = "";
            otpInput.focus();

            setStatus(result.message, "success");
            startCooldown(result.retry_after || 60);
        } catch (error) {
            setStatus(error.message, "error");

            if (error.retryAfter) {
                startCooldown(error.retryAfter);
            } else {
                sendButton.disabled = false;
                sendButton.textContent = "Kirim OTP";
            }
        }
    });

    verifyButton.addEventListener("click", async () => {
        const email = normalizeEmail(emailInput.value);
        const code = otpInput.value.trim();

        if (!emailInput.checkValidity() || email === "") {
            emailInput.reportValidity();
            return;
        }

        if (!/^\d{6}$/.test(code)) {
            otpInput.setCustomValidity("Masukkan tepat 6 digit angka.");
            otpInput.reportValidity();
            otpInput.setCustomValidity("");
            return;
        }

        setBusy(verifyButton, true, "Memeriksa...", "Verifikasi");
        setStatus("");

        try {
            const result = await postForm(
                form.action.replace(/\/register\/?$/, "/register/verify-otp"),
                { email, code }
            );

            verifiedEmail = result.verified_email;
            otpPanel.hidden = true;
            updateVerificationState();
            setStatus(result.message, "success");
        } catch (error) {
            setStatus(error.message, "error");
        } finally {
            verifyButton.disabled = false;
            verifyButton.textContent = "Verifikasi";
        }
    });

    emailInput.addEventListener("input", () => {
        if (
            normalizeEmail(emailInput.value)
            !== normalizeEmail(verifiedEmail)
        ) {
            submitButton.disabled = true;
            setStatus(
                "Alamat email berubah. Verifikasi email kembali.",
                "error"
            );
            otpPanel.hidden = true;
            otpInput.value = "";
        } else {
            updateVerificationState();
        }
    });

    otpInput.addEventListener("input", () => {
        otpInput.value = otpInput.value.replace(/\D/g, "").slice(0, 6);
    });

    updateVerificationState();
})();