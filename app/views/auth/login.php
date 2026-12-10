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
</head>
<body>
    <main class="auth-container">
        <a class="brand" href="<?= e(url('/')) ?>" aria-label="LabStock">
            <span class="brand-mark">L</span>
            <span>LabStock</span>
        </a>

        <section class="auth-card">
            <header class="auth-heading">
                <h1>Masuk ke LabStock</h1>
                <p>Gunakan akun Anda untuk melanjutkan.</p>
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
                    <input
                        type="password"
                        id="password"
                        name="password"
                        autocomplete="current-password"
                        placeholder="Masukkan password"
                        required
                    >
                </div>

                <button class="submit-button" type="submit">
                    Masuk
                </button>
            </form>

            <div class="auth-divider">
                <span>LabStock</span>
            </div>

            <p class="auth-footer">
                Belum punya akun?
                <a href="<?= e(url('register')) ?>">Buat akun</a>
            </p>
        </section>

        <footer class="page-footer">
            <a href="<?= e(url('/')) ?>">Kembali ke halaman utama</a>
            <span>© <?= date('Y') ?> LabStock</span>
        </footer>
    </main>
</body>
</html>