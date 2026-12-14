<?php

declare(strict_types=1);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Masuk - LabStock</title>
    <link rel="stylesheet" href="<?= e(url('css/auth.css')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('css/typography.css')) ?>">
</head>
<body>
    <main class="login-layout">
    <section class="login-visual" aria-label="Aktivitas laboratorium">
        <div class="login-visual-content">
            <span class="visual-label">LABSTOCK / LABORATORY SYSTEM</span>
            <h1>Kelola inventaris.<br>Fokus pada penelitian.</h1>
            <p>Sistem pengelolaan inventaris laboratorium yang lebih terstruktur, efisien, dan terintegrasi.</p>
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
                <h1>Masuk ke LabStock</h1>
                <p>Selamat datang kembali. Silakan masuk untuk melanjutkan.</p>
            </header>

            <?php if (isset($error) && is_string($error) && $error !== ''): ?>
                <div class="auth-error" role="alert">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?= e(url('login')) ?>">
                <?= Csrf::field() ?>

                <div class="form-group">
                    <label for="identifier">Username atau email</label>
                    <input
                        type="text"
                        id="identifier"
                        name="identifier"
                        value="<?= e($identifier ?? '') ?>"
                        maxlength="254"
                        autocomplete="username"
                        placeholder="Masukkan username atau email"
                        required
                        autofocus
                    >
                </div>

                <div class="form-group">
                    <div class="password-label">
                        <label for="password">Password</label>
                    </div>
                    <div class="password-input-wrap">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            autocomplete="current-password"
                            placeholder="Masukkan password"
                            required
                        >
                        <svg class="password-lock-icon" viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="4" y="10" width="16" height="11" rx="2"/>
                            <path d="M8 10V7a4 4 0 0 1 8 0v3"/>
                            <path d="M12 14v3"/>
                        </svg>
                    </div>
                </div>

                <button class="submit-button" type="submit">
                    <span>Masuk ke akun</span>
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M5 12h14M13 6l6 6-6 6"/>
                    </svg>
                </button>
            </form>

            <div class="login-security-note">
                <span class="security-icon">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M12 3 4.5 6v5.5c0 4.6 3.1 7.8 7.5 9.5 4.4-1.7 7.5-4.9 7.5-9.5V6L12 3Z"/>
                        <path d="m9 12 2 2 4-4"/>
                    </svg>
                </span>
                <span>
                    <strong>Akses terlindungi</strong>
                    <small>Gunakan akun Anda untuk mengakses inventaris laboratorium.</small>
                </span>
            </div>

            <div class="auth-divider">
                <span>atau masuk dengan</span>
            </div>

            <div class="oauth-actions">
    <a class="oauth-button" href="<?= e(url('oauth/google')) ?>">
        <svg viewBox="0 0 48 48" width="20" height="20" aria-hidden="true">
            <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>
            <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.75 7.18l7.73 6C44.43 37.92 46.98 31.72 46.98 24.55z"/>
            <path fill="#FBBC05" d="M10.53 28.59A14.4 14.4 0 0 1 9.75 24c0-1.59.27-3.13.76-4.59l-7.98-6.19A23.9 23.9 0 0 0 0 24c0 3.87.93 7.52 2.56 10.78l7.97-6.19z"/>
            <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.91-5.8l-7.73-6c-2.14 1.45-4.89 2.3-8.18 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>
        </svg>
        <span>Lanjutkan dengan Google</span>
    </a>

    <a class="oauth-button" href="<?= e(url('oauth/github')) ?>">
        <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="currentColor">
            <path d="M12 .9a11.1 11.1 0 0 0-3.51 21.63c.55.1.76-.24.76-.54v-2.1c-3.09.67-3.74-1.31-3.74-1.31-.5-1.28-1.23-1.62-1.23-1.62-1.01-.69.08-.68.08-.68 1.12.08 1.71 1.15 1.71 1.15.99 1.7 2.59 1.21 3.22.93.1-.72.39-1.21.7-1.49-2.47-.28-5.07-1.23-5.07-5.48 0-1.21.43-2.2 1.15-2.98-.12-.28-.5-1.41.11-2.94 0 0 .94-.3 3.05 1.14a10.6 10.6 0 0 1 5.55 0c2.11-1.44 3.05-1.14 3.05-1.14.61 1.53.23 2.66.11 2.94.72.78 1.15 1.77 1.15 2.98 0 4.26-2.6 5.2-5.08 5.47.4.35.75 1.02.75 2.06v3.07c0 .3.2.65.76.54A11.1 11.1 0 0 0 12 .9z"/>
        </svg>
        <span>Lanjutkan dengan GitHub</span>
    </a>
</div>

            <p class="auth-footer">
                Belum punya akun?
                <a href="<?= e(url('register')) ?>">Buat akun</a>
            </p>
        </section>

        <footer class="page-footer">
            <span>Â© <?= date('Y') ?> LabStock</span>
        </footer>
        </div>
    </section>
</main>
</body>
</html>