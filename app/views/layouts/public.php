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
    <meta name="theme-color" content="#F7FAF8">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="<?= e(url('css/public.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('css/typography.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('css/invoice-qris.css')) ?>">
<link rel="stylesheet" href="<?= e(url('css/shipments.css')) ?>">
<link rel="stylesheet" href="<?= e(url('css/order-detail.css')) ?>">
</head>
<body>
    <header class="site-header">
    <div class="header-inner">
        <a class="brand cart-brand" href="<?= e(url('cart')) ?>" aria-label="Keranjang belanja" title="Keranjang belanja">
    <svg class="lab-cart-svg" viewBox="0 0 48 48" role="img" aria-hidden="true">
    <path class="cart-handle" d="M4 7h6l5.5 24a4 4 0 0 0 4 3h16a4 4 0 0 0 4-3l4-16H13"
          fill="none" stroke="currentColor" stroke-width="3.4"
          stroke-linecap="round" stroke-linejoin="round"/>
    <path class="cart-shine" d="M17 19h18" fill="none" stroke="#16c6a3"
          stroke-width="2.4" stroke-linecap="round"/>
    <circle class="cart-wheel" cx="20" cy="41" r="3" fill="currentColor"/>
    <circle class="cart-wheel" cx="36" cy="41" r="3" fill="currentColor"/>
    <circle class="cart-plus-bg" cx="39" cy="9" r="8" fill="#10b99a"/>
    <path class="cart-plus" d="M39 5v8M35 9h8" stroke="#fff" stroke-width="2"
          stroke-linecap="round"/>
</svg>
<span class="lab-cart-badge"><?= (int) array_sum($_SESSION['cart'] ?? []) ?></span>
</a>

        <?php
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$catalogPath = parse_url(url('catalog'), PHP_URL_PATH) ?: '/';
$isCatalogPage = rtrim($currentPath, '/') === rtrim($catalogPath, '/');
?>

<?php if ($isCatalogPage): ?>
<form class="header-search" method="GET" action="<?= e(url('catalog')) ?>">
    <input
        id="header-product-search"
        type="search"
        name="q"
        placeholder="Cari produk laboratorium..."
        aria-label="Cari produk laboratorium"
    >
    <button type="submit" class="header-search-button" aria-label="Cari produk">
        <svg viewBox="0 0 24 24" aria-hidden="true">
            <circle cx="10.8" cy="10.8" r="6.8"
                fill="none" stroke="currentColor" stroke-width="2"/>
            <path d="m16 16 5 5"
                fill="none" stroke="currentColor" stroke-width="2"
                stroke-linecap="round"/>
        </svg>
        <span>Cari Produk</span>
    </button>
</form>
<?php endif; ?>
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
                    <a href="<?= e(url('tentang')) ?>#tentang">Tentang LabStock</a>
                </div>
            </details>

            <details class="nav-dropdown">
                <summary>
                    Cara Order
                    <span class="nav-chevron" aria-hidden="true"></span>
                </summary>

                <div class="nav-dropdown-menu">
                    <a href="<?= e(url('cara-order')) ?>#penggunaan">Panduan Pemesanan</a>
                    <a href="<?= e(url('cara-order')) ?>#pembayaran">Simulasi Pembayaran</a>
                </div>
            </details>
            <a class="nav-link" href="<?= e(url('paylab')) ?>">PayLab</a>
<?php if (($pageTitle ?? '') === 'PayLab | LabStock'): ?>
    <a class="nav-link" href="<?= e(url('pesanan-saya')) ?>">
        Pesanan Saya
    </a>
<?php endif; ?>

        </nav>
    </div>
</header>

    <main>
        <?= $content ?>
    </main>



<script src="<?= e(url('js/dynamic-search.js?v=2')) ?>" defer></script>
<script src="<?= e(url('js/invoice-qris.js')) ?>" defer></script>
</body>
</html>


