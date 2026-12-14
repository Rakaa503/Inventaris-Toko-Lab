<?php

declare(strict_types=1);

$verifiedEmail = is_string($verifiedEmail ?? null)
    ? $verifiedEmail
    : '';

$old = is_array($old ?? null) ? $old : [];

$emailValue = is_string($old['email'] ?? null)
    && $old['email'] !== ''
        ? $old['email']
        : $verifiedEmail;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Buat Akun - LabStock</title>
    <link rel="stylesheet" href="<?= e(url('css/auth.css')) ?>">
    <script src="<?= e(url('js/register.js')) ?>" defer></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('css/typography.css')) ?>">
</head>
<body>
    <main class="login-layout register-layout">
    <section class="login-visual register-visual" aria-label="Aktivitas laboratorium">
        <div class="login-visual-content">
            <span class="visual-label">LABSTOCK / LABORATORY SYSTEM</span>
            <h1>Kelola inventaris.<br>Mulai bersama kami.</h1>
            <p>Daftarkan akun untuk mengakses sistem inventaris laboratorium yang lebih terstruktur.</p>
            <div class="visual-footer">Precision Â· Organization Â· Innovation</div>
        </div>
    </section>

    <section class="login-panel">
        <div class="login-panel-inner">
        <a class="brand" href="<?= e(url('/')) ?>" aria-label="LabStock">
            <span>LabStock</span>
        </a>

        <section class="auth-card">
            <header class="auth-heading">
                <h1>Buat akun LabStock</h1>
                <p>Daftar untuk mengakses layanan inventaris laboratorium.</p>
            </header>

            <?php if (isset($error) && is_string($error) && $error !== ''): ?>
                <div class="auth-error" role="alert">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <form
                id="register-form"
                method="POST"
                action="<?= e(url('register')) ?>"
                data-verified-email="<?= e($verifiedEmail) ?>"
            >
                <?= Csrf::field() ?>

                <div class="form-group">
                    <label for="name">Nama lengkap</label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="<?= e($old['name'] ?? '') ?>"
                        maxlength="100"
                        autocomplete="name"
                        placeholder="Nama lengkap"
                        required
                        autofocus
                    >
                </div>

                <div class="form-group">
                    <label for="username">Username</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        value="<?= e($old['username'] ?? '') ?>"
                        minlength="3"
                        maxlength="50"
                        pattern="[A-Za-z0-9._-]+"
                        autocomplete="username"
                        placeholder="Buat username"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="email">Email</label>
                    <div class="otp-email-row">
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="<?= e($emailValue) ?>"
                            maxlength="150"
                            autocomplete="email"
                            placeholder="nama@email.com"
                            required
                        >
                        <button
                            class="otp-action-button"
                            id="send-otp-button"
                            type="button"
                        >
                            Kirim OTP
                        </button>
                    </div>
                    <p class="otp-help">
                        Kode verifikasi akan dikirim ke alamat email ini.
                    </p>
                </div>

                <section
                    class="otp-panel"
                    id="otp-panel"
                    aria-labelledby="otp-title"
                    hidden
                >
                    <div class="form-group">
                        <label for="otp-code" id="otp-title">
                            Kode verifikasi
                        </label>
                        <div class="otp-email-row">
                            <input
                                type="text"
                                id="otp-code"
                                inputmode="numeric"
                                autocomplete="one-time-code"
                                pattern="[0-9]{6}"
                                minlength="6"
                                maxlength="6"
                                placeholder="Masukkan 6 digit kode"
                            >
                            <button
                                class="otp-action-button"
                                id="verify-otp-button"
                                type="button"
                            >
                                Verifikasi
                            </button>
                        </div>
                    </div>
                </section>

                <p
                    class="otp-status"
                    id="otp-status"
                    role="status"
                    aria-live="polite"
                ></p>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        minlength="8"
                        maxlength="4096"
                        autocomplete="new-password"
                        placeholder="Minimal 8 karakter"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="password_confirmation">
                        Konfirmasi password
                    </label>
                    <input
                        type="password"
                        id="password_confirmation"
                        name="password_confirmation"
                        minlength="8"
                        maxlength="4096"
                        autocomplete="new-password"
                        placeholder="Ulangi password"
                        required
                    >
                </div>

                <button
                    class="submit-button"
                    id="register-submit"
                    type="submit"
                    disabled
                >
                    Buat akun
                </button>
            </form>

            <div class="auth-divider">
                <span>Sudah punya akun?</span>
            </div>

            <p class="auth-footer">
                <a href="<?= e(url('login')) ?>">Masuk ke akun</a>
            </p>
        </section>
            </div>
    </section>
</main>
</body>
</html>