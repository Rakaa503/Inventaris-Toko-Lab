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
    <?php
$catalogSearch = $search ?? '';
?>
<header class="site-header">
    <div class="header-inner">
        <a class="brand" href="<?= e(url('catalog')) ?>" aria-label="LabStock">
            <span>LabStock</span>
        </a>

        <form class="header-search" method="GET" action="<?= e(url('catalog')) ?>">
            <button type="submit" aria-label="Cari produk">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="11" cy="11" r="7"></circle>
                    <path d="m16 16 5 5"></path>
                </svg>
            </button>
            <input
                type="search"
                name="q"
                value="<?= e($catalogSearch) ?>"
                placeholder="Ketik produk yang dicari..."
                aria-label="Cari produk laboratorium"
            >
        </form>

        <nav class="main-nav" aria-label="Navigasi utama">
            <a href="<?= e(url('catalog')) ?>">Katalog</a>
        </nav>

        <div class="header-actions">
            <?php if ($isLoggedIn): ?>
                <form method="POST" action="<?= e(url('logout')) ?>">
                    <?= Csrf::field() ?>
                    <button class="login-link" type="submit">Keluar</button>
                </form>
            <?php else: ?>
                <a class="login-link" href="<?= e(url('login')) ?>">Masuk</a>
            <?php endif; ?>
        </div>
    </div>
</header>

    <main>
        <?= $content ?>
    </main>

    <footer class="site-footer">
        <div class="footer-inner">
            <span>Â© <?= date('Y') ?> LabStock</span>
            <span>Sistem Inventaris Laboratorium</span>
        </div>
    </footer>
</body>
</html>