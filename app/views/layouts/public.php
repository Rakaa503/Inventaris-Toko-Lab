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
        <a class="brand cart-brand" href="<?= e(url('cart')) ?>" aria-label="Keranjang belanja" title="Keranjang belanja">
    <svg viewBox="0 0 48 48" role="img" aria-hidden="true">
        <path d="M5 8h5l5.2 23.2a4 4 0 0 0 3.9 3.1h17.2a4 4 0 0 0 3.8-2.9L44 15H13"
              fill="none" stroke="currentColor" stroke-width="3.2"
              stroke-linecap="round" stroke-linejoin="round"/>
        <circle cx="20" cy="41" r="2.8" fill="currentColor"/>
        <circle cx="36" cy="41" r="2.8" fill="currentColor"/>
    </svg>
</a>

        <form class="header-search" method="GET" action="<?= e(url('catalog')) ?>">
            <input id="header-product-search" type="search"
                name="q"
                placeholder="Cari produk laboratorium..."
                aria-label="Cari produk laboratorium"
            >
        </form>
<nav class="main-nav" aria-label="Navigasi utama">

            <details class="nav-dropdown">
                <summary>
                    Katalog
                    <span class="nav-chevron" aria-hidden="true"></span>
                </summary>

                <div class="nav-dropdown-menu">
                    <a href="<?= e(url('catalog')) ?>">Semua Produk</a>

                    <?php if (isset($categories) && is_array($categories)): ?>
                        <?php foreach ($categories as $category): ?>
                            <a href="<?= e(url('catalog?category=' . (int) $category['id'])) ?>">
                                <?= e($category['name']) ?>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </details>

            <details class="nav-dropdown">
                <summary>
                    Tentang Kami
                    <span class="nav-chevron" aria-hidden="true"></span>
                </summary>

                <div class="nav-dropdown-menu">
                    <a href="<?= e(url('')) ?>#tentang">Tentang LabStock</a>
                </div>
            </details>

            <details class="nav-dropdown">
                <summary>
                    Cara Order
                    <span class="nav-chevron" aria-hidden="true"></span>
                </summary>

                <div class="nav-dropdown-menu">
                    <a href="<?= e(url('')) ?>#penggunaan">Panduan Pemesanan</a>
                    <a href="<?= e(url('')) ?>#pembayaran">Simulasi Pembayaran</a>
                </div>
            </details>

        </nav>
    </div>
</header>

    <main>
        <?= $content ?>
    </main>

    <footer class="site-footer">
        <div class="footer-inner">
            <span>Ã‚Â© <?= date('Y') ?> LabStock</span>
            <span>Sistem Inventaris Laboratorium</span>
        </div>
    </footer>

<script src="<?= e(url('js/dynamic-search.js?v=1')) ?>" defer></script>
</body>
</html>
