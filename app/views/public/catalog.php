<?php
declare(strict_types=1);

$message = $_SESSION['catalog_message'] ?? null;
unset($_SESSION['catalog_message']);

$formatPrice = static fn ($price): string =>
    'Rp ' . number_format((float) $price, 0, ',', '.');
?>
<section class="store-hero">
    <div class="store-container">
        <span class="store-eyebrow">LABSTOCK STORE</span>
        <h1>Perlengkapan laboratorium,<br>lebih mudah ditemukan.</h1>
        <p>Jelajahi katalog, periksa ketersediaan, dan pesan kebutuhan laboratorium.</p>
    </div>
</section>

<section class="store-container store-content">
    <?php if (is_string($message) && $message !== ''): ?>
        <p class="store-notice"><?= e($message) ?></p>
    <?php endif; ?>

    <div class="store-heading">
        <div>
            <span class="store-eyebrow">KOLEKSI PRODUK</span>
            <h2>Katalog laboratorium</h2>
        </div>
        <span class="store-result"><?= $totalProducts ?> produk ditemukan</span>
    </div>

    <script>
(() => {
    const form = document.querySelector(".store-search");
    if (!form) return;

    const storageKey = "labmart_catalog_scroll";

    // Pulihkan posisi setelah hasil pencarian dimuat.
    const savedPosition = sessionStorage.getItem(storageKey);

    if (savedPosition !== null) {
        sessionStorage.removeItem(storageKey);

        const position = Number(savedPosition);

        if (Number.isFinite(position) && position >= 0) {
            requestAnimationFrame(() => {
                window.scrollTo({
                    top: position,
                    behavior: "instant"
                });
            });
        }
    }

    // Simpan posisi sebelum pencarian dikirim.
    form.addEventListener("submit", () => {
        sessionStorage.setItem(
            storageKey,
            String(window.scrollY)
        );
    });

    // Simpan posisi juga saat link Reset digunakan.
    const resetLink = form.querySelector("a");

    if (resetLink) {
        resetLink.addEventListener("click", () => {
            sessionStorage.setItem(
                storageKey,
                String(window.scrollY)
            );
        });
    }
})();
</script>
<form class="store-search" method="GET" action="<?= e(url('catalog')) ?>">
        <?php if ($selectedCategory > 0): ?>
            <input type="hidden" name="category" value="<?= (int) $selectedCategory ?>">
        <?php endif; ?>

        <input
            type="search"
            name="q"
            value="<?= e($search ?? '') ?>"
            placeholder="Cari nama produk, kode, atau deskripsi..."
            aria-label="Cari produk laboratorium"
        >

        <?php if (!empty($search)): ?>
            <a href="<?= e(url('catalog' . ($selectedCategory > 0 ? '?category=' . (int) $selectedCategory : ''))) ?>">
                Reset
            </a>
        <?php endif; ?>
    </form>
    <nav class="store-categories" aria-label="Filter kategori">
        <a class="<?= $selectedCategory === 0 ? 'active' : '' ?>"
           href="<?= e(url('catalog')) ?>">Semua produk</a>
        <?php foreach ($categories as $category): ?>
            <a class="<?= $selectedCategory === (int) $category['id'] ? 'active' : '' ?>"
               href="<?= e(url('catalog?category=' . (int) $category['id'])) ?>">
                <?= e($category['name']) ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <?php if ($products === []): ?>
        <div class="store-empty">
            <h3>Produk belum tersedia</h3>
            <p>Belum ada produk yang cocok dengan pencarian ini.</p>
        </div>
    <?php else: ?>
        <div class="product-grid">
            <?php foreach ($products as $product): ?>
                <article class="product-card">
                    <div class="product-image">
                        <?php if (!empty($product['image_path'])): ?>
                            <img src="<?= e(url($product['image_path'])) ?>"
                                 alt="<?= e($product['name']) ?>" loading="lazy">
                        <?php else: ?>
                            <div class="product-placeholder">LABSTOCK</div>
                        <?php endif; ?>

                    </div>

                    <div class="product-info">
                        <span class="product-category">
                            <?= e($product['category_name'] ?? 'Laboratorium') ?>
                        </span>
                        <h3><?= e($product['name']) ?></h3>
                        <p class="product-description">
                            <?= e(mb_strimwidth((string) $product['description'], 0, 105, '...')) ?>
                        </p>

                        <div class="product-bottom">
                            <strong><?= e($formatPrice($product['price'])) ?></strong>
                            <form method="POST" action="<?= e(url('cart/add')) ?>">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="item_id" value="<?= (int) $product['id'] ?>">
                                <input type="hidden" name="quantity" value="1">
                                <button class="store-button store-button-small" type="submit">Tambah ke Keranjang</button>
                                <button class="store-button store-buy-now" type="submit">Beli Sekarang</button>
                            </form>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <?php if ($totalPages > 1): ?>
        <nav class="store-pagination" aria-label="Navigasi halaman katalog">
            <?php if ($currentPage > 1): ?>
                <?php
                $previousQuery = [
                    'page' => $currentPage - 1,
                    'q' => $search,
                    'category' => $selectedCategory,
                ];
                ?>
                <a class="pagination-arrow"
                   href="<?= e(url('catalog?' . http_build_query(array_filter($previousQuery, static fn ($value) => $value !== '' && $value !== 0)))) ?>">
                    &laquo; Sebelumnya
                </a>
            <?php endif; ?>

            <?php
            $startPage = max(1, $currentPage - 2);
            $endPage = min($totalPages, $currentPage + 2);
            ?>

            <?php for ($pageNumber = $startPage; $pageNumber <= $endPage; $pageNumber++): ?>
                <?php
                $pageQuery = [
                    'page' => $pageNumber,
                    'q' => $search,
                    'category' => $selectedCategory,
                ];
                ?>
                <a class="pagination-number <?= $pageNumber === $currentPage ? 'active' : '' ?>"
                   href="<?= e(url('catalog?' . http_build_query(array_filter($pageQuery, static fn ($value) => $value !== '' && $value !== 0)))) ?>"
                   <?= $pageNumber === $currentPage ? 'aria-current="page"' : '' ?>>
                    <?= $pageNumber ?>
                </a>
            <?php endfor; ?>

            <?php if ($currentPage < $totalPages): ?>
                <?php
                $nextQuery = [
                    'page' => $currentPage + 1,
                    'q' => $search,
                    'category' => $selectedCategory,
                ];
                ?>
                <a class="pagination-arrow"
                   href="<?= e(url('catalog?' . http_build_query(array_filter($nextQuery, static fn ($value) => $value !== '' && $value !== 0)))) ?>">
                    Berikutnya &raquo;
                </a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</section>
