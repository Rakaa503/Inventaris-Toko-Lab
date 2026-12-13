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
        <a class="brand" href="<?= e(url('')) ?>" aria-label="LabStock">
            <span>LabStock</span>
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
<script>
/* LABSTOCK_DYNAMIC_SEARCH_V1 */
(() => {
    const input = document.querySelector("#header-product-search");
    if (!input) return;

    const recommendations = [
        "Stetoskop",
        "Mikroskop",
        "Tensimeter",
        "Termometer Digital",
        "Tabung Reaksi",
        "Sarung Tangan Medis",
        "Pipet Laboratorium",
        "Centrifuge"
    ];

    let index = 0;
    let interval = null;
    let focused = false;

    const changePlaceholder = () => {
        if (focused || input.value.trim() !== "") return;

        input.classList.add("placeholder-changing");

        setTimeout(() => {
            index = (index + 1) % recommendations.length;
            input.placeholder = "Cari " + recommendations[index] + "...";
            input.classList.remove("placeholder-changing");
        }, 250);
    };

    const startRotation = () => {
        if (interval || focused) return;
        interval = setInterval(changePlaceholder, 2400);
    };

    const stopRotation = () => {
        clearInterval(interval);
        interval = null;
    };

    input.placeholder = "Cari " + recommendations[0] + "...";

    input.addEventListener("focus", () => {
        focused = true;
        stopRotation();
    });

    input.addEventListener("blur", () => {
        focused = false;

        if (input.value.trim() === "") {
            startRotation();
        }
    });

    input.addEventListener("input", () => {
        if (input.value.trim() !== "") {
            stopRotation();
        } else if (!focused) {
            startRotation();
        }
    });

    startRotation();
})();
</script>
</body>
</html>
