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

    <script src="<?= e(url('js/catalog-search-scroll.js')) ?>" defer></script>
<script src="<?= e(url('js/catalog-login-modal.js')) ?>" defer></script>
<script src="<?= e(url('js/catalog-bear.js')) ?>" defer></script>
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
                            <form method="POST" action="<?= e(url('cart/add')) ?>" class="<?= (!isset($_SESSION['user_id']) || (int) $_SESSION['user_id'] < 1) ? 'labstock-cart-form' : '' ?>">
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
<?php if (!isset($_SESSION['user_id']) || (int) $_SESSION['user_id'] < 1): ?>
<div class="labstock-login-overlay <?= !empty($catalogLoginOpen) ? 'is-open' : '' ?>"
     id="catalogLoginModal"
     data-google-url-prefix="<?= e(url('oauth/google?pending_item_id=')) ?>"
     aria-hidden="<?= !empty($catalogLoginOpen) ? 'false' : 'true' ?>">
    <div class="labstock-login-card" role="dialog" aria-modal="true" aria-labelledby="catalogLoginTitle">
<div class="labstock-bear" id="labstockBear" aria-hidden="true">
    <svg class="bear-svg" viewBox="0 0 220 180">
        <ellipse class="bear-shadow" cx="110" cy="166" rx="62" ry="9"/>

        <g class="bear-body">
            <ellipse class="bear-ear" cx="58" cy="45" rx="28" ry="29"/>
            <ellipse class="bear-ear-inner" cx="58" cy="45" rx="14" ry="16"/>

            <ellipse class="bear-ear" cx="162" cy="45" rx="28" ry="29"/>
            <ellipse class="bear-ear-inner" cx="162" cy="45" rx="14" ry="16"/>

            <ellipse class="bear-head" cx="110" cy="87" rx="69" ry="65"/>

            <ellipse class="bear-muzzle" cx="110" cy="112" rx="37" ry="27"/>
            <ellipse class="bear-nose" cx="110" cy="103" rx="11" ry="8"/>

            <g class="bear-eyes">
                <ellipse cx="83" cy="83" rx="9" ry="12" fill="#34251d"/>
                <ellipse cx="137" cy="83" rx="9" ry="12" fill="#34251d"/>

                <circle class="bear-pupil" cx="83" cy="82" r="4"
                    style="--eye-x:0px;--eye-y:0px"/>
                <circle class="bear-pupil" cx="137" cy="82" r="4"
                    style="--eye-x:0px;--eye-y:0px"/>

                <circle cx="80" cy="78" r="3" fill="white"/>
                <circle cx="134" cy="78" r="3" fill="white"/>
            </g>

            <path class="bear-mouth"
                d="M110 112 Q110 124 100 125 M110 124 Q120 125 120 125"
                fill="none" stroke="#68422f" stroke-width="3"
                stroke-linecap="round"/>

            <ellipse class="bear-blush" cx="64" cy="108" rx="12" ry="7"/>
            <ellipse class="bear-blush" cx="156" cy="108" rx="12" ry="7"/>

            <g class="bear-cover-paws">
                <ellipse cx="80" cy="91" rx="26" ry="31"/>
                <ellipse cx="140" cy="91" rx="26" ry="31"/>

                <circle cx="72" cy="83" r="5" class="bear-paw-pad"/>
                <circle cx="87" cy="83" r="5" class="bear-paw-pad"/>
                <circle cx="132" cy="83" r="5" class="bear-paw-pad"/>
                <circle cx="147" cy="83" r="5" class="bear-paw-pad"/>
            </g>
        </g>
    </svg>
    <div class="bear-caption">Hai! Selamat datang kembali ðŸ‘‹</div>
</div>
        <button type="button" class="labstock-login-close" id="catalogLoginClose" aria-label="Tutup">&times;</button>

        <div class="labstock-login-brand">LABSTOCK</div>
        <h2 id="catalogLoginTitle">Masuk untuk melanjutkan</h2>
        <p class="labstock-login-description">Login terlebih dahulu untuk menyimpan produk pilihanmu ke keranjang.</p>

        <?php if (!empty($catalogLoginError)): ?>
            <div class="labstock-login-error"><?= e($catalogLoginError) ?></div>
        <?php endif; ?>

        <form method="POST" action="<?= e(url('login')) ?>" id="catalogLoginForm">
            <?= Csrf::field() ?>
            <input type="hidden" name="_catalog_modal" value="1">
            <input type="hidden" name="_pending_item_id" id="catalogPendingItem"
                   value="<?= (int) ($catalogLoginItemId ?? 0) ?>">

            <label for="catalogLoginIdentifier">Username atau Email</label>
            <input type="text" id="catalogLoginIdentifier" name="identifier"
                   placeholder="Username / email" autocomplete="username" required>

            <label for="catalogLoginPassword">Password</label>
            <input type="password" id="catalogLoginPassword" name="password"
                   placeholder="Masukkan password" autocomplete="current-password" required>

            <button type="submit" class="labstock-login-submit">Login</button>
        </form>

        <div class="labstock-login-divider"><span>atau masuk dengan</span></div>

        <a class="labstock-google-login"
           id="catalogGoogleLogin"
           href="<?= e(url('oauth/google?pending_item_id=' . (int) ($catalogLoginItemId ?? 0))) ?>">
            <span class="labstock-google-g">G</span>
            Login dengan Google
        </a>

        <p class="labstock-login-footer">Belum ingin login? <button type="button" id="catalogLoginCancel">Kembali ke katalog</button></p>
    </div>
</div>

<script src="<?= e(url('js/catalog-search-scroll.js')) ?>" defer></script>
<script src="<?= e(url('js/catalog-login-modal.js')) ?>" defer></script>
<script src="<?= e(url('js/catalog-bear.js')) ?>" defer></script>
<?php endif; ?>

<script src="<?= e(url('js/fly-to-cart.js')) ?>" defer></script>
