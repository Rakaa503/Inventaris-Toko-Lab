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

        <form class="store-search" method="GET" action="<?= e(url('catalog')) ?>">
            <input type="search" name="q" value="<?= e($search) ?>"
                   placeholder="Cari nama barang atau kode produk...">
            <button class="store-button" type="submit">Cari produk</button>
        </form>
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
        <span class="store-result"><?= count($products) ?> produk ditemukan</span>
    </div>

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
                        <span class="stock-label">Stok <?= (int) $product['quantity'] ?></span>
                    </div>

                    <div class="product-info">
                        <span class="product-category">
                            <?= e($product['category_name'] ?? 'Laboratorium') ?>
                        </span>
                        <h3><?= e($product['name']) ?></h3>
                        <p class="product-code"><?= e($product['item_code']) ?></p>
                        <p class="product-description">
                            <?= e(mb_strimwidth((string) $product['description'], 0, 105, '...')) ?>
                        </p>

                        <div class="product-bottom">
                            <strong><?= e($formatPrice($product['price'])) ?></strong>
                            <form method="POST" action="<?= e(url('cart/add')) ?>">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="item_id" value="<?= (int) $product['id'] ?>">
                                <input type="hidden" name="quantity" value="1">
                                <button class="store-button store-button-small" type="submit">
                                    Tambah
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>