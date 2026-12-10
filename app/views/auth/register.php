<?php

declare(strict_types=1);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Buat Akun - LabStock</title>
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
                <h1>Buat akun LabStock</h1>
                <p>Daftar untuk mengakses layanan inventaris laboratorium.</p>
            </header>

            <?php if (isset($error) && is_string($error) && $error !== ''): ?>
                <div class="auth-error" role="alert">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?= e(url('register')) ?>">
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
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="<?= e($old['email'] ?? '') ?>"
                        maxlength="150"
                        autocomplete="email"
                        placeholder="nama@email.com"
                        required
                    >
                </div>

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
                    <label for="password_confirmation">Konfirmasi password</label>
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

                <button class="submit-button" type="submit">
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
    </main>
</body>
</html>