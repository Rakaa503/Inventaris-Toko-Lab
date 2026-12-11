<?php

declare(strict_types=1);

$pageTitle = $pageTitle ?? 'LabStock';
$description = $description ?? 'Sistem inventaris laboratorium.';
$isLoggedIn = isset($_SESSION['user_id']) && (int) $_SESSION['user_id'] > 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= e($description) ?>">
    <meta name="theme-color" content="#0d1117">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="<?= e(url('css/public.css')) ?>">
</head>
<body>
    <header class="site-header">
        <div class="header-inner">
            <a class="brand" href="<?= e(url('/')) ?>">
                <span class="brand-mark">L</span>
                <span>LabStock</span>
            </a>

            <nav class="main-nav" aria-label="Navigasi utama">
    <a href="<?= e(url('/')) ?>">Home</a>
    <a href="<?= e(url('catalog')) ?>">Katalog</a>
    <a href="<?= e(url('#penggunaan')) ?>">Cara Penggunaan</a>
    <a href="<?= e(url('#tentang')) ?>">Tentang</a>
</nav>

            <div class="header-actions">
    <?php if ($isLoggedIn): ?>
        <a class="login-link" href="<?= e(url('cart')) ?>">
            Keranjang
        </a>
        <a class="button button-small dashboard-nav-link"
           href="<?= e(url('dashboard')) ?>">
            Dashboard
        </a>
    <?php else: ?>
        <a class="login-link" href="<?= e(url('cart')) ?>">
            Keranjang
        </a>
        <a class="login-link" href="<?= e(url('login')) ?>">
            Masuk
        </a>
        <a class="button button-small" href="<?= e(url('register')) ?>">
            Daftar
        </a>
    <?php endif; ?>
</div>
        </div>
    </header>

    <main>
        <?= $content ?>
    </main>

    <footer class="site-footer">
        <div class="footer-inner">
            <span>© <?= date('Y') ?> LabStock</span>
            <span>Sistem Inventaris Laboratorium</span>
        </div>
    </footer>
</body>
</html>