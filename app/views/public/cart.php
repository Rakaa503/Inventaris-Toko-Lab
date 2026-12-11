<?php
declare(strict_types=1);

$formatPrice = static fn ($price): string =>
    'Rp ' . number_format((float) $price, 0, ',', '.');

$message = $_SESSION['catalog_message'] ?? null;
unset($_SESSION['catalog_message']);
?>
<section class="store-container cart-page">
    <span class="store-eyebrow">LABSTOCK STORE</span>
    <h1>Keranjang belanja</h1>
    <p class="cart-intro">Periksa kembali barang dan jumlah pesananmu.</p>

    <?php if (is_string($message) && $message !== ''): ?>
        <p class="store-notice"><?= e($message) ?></p>
    <?php endif; ?>

    <?php if ($products === []): ?>
        <div class="store-empty">
            <h2>Keranjang masih kosong</h2>
            <p>Temukan perlengkapan laboratorium yang kamu butuhkan.</p>
            <a class="store-button" href="<?= e(url('catalog')) ?>">Jelajahi katalog</a>
        </div>
    <?php else: ?>
        <div class="cart-layout">
            <div class="cart-items">
                <?php foreach ($products as $product): ?>
                    <article class="cart-item">
                        <div class="cart-item-image">
                            <?php if (!empty($product['image_path'])): ?>
                                <img src="<?= e(url($product['image_path'])) ?>"
                                     alt="<?= e($product['name']) ?>">
                            <?php else: ?>
                                <div class="product-placeholder">LABSTOCK</div>
                            <?php endif; ?>
                        </div>

                        <div class="cart-item-details">
                            <h3><?= e($product['name']) ?></h3>
                            <span><?= e($product['item_code']) ?></span>
                            <strong><?= e($formatPrice($product['price'])) ?></strong>

                            <?php if ($product['unavailable']): ?>
                                <p class="unavailable-label">Stok tidak tersedia</p>
                            <?php else: ?>
                                <form method="POST" action="<?= e(url('cart/update')) ?>"
                                      class="cart-quantity">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="item_id"
                                           value="<?= (int) $product['id'] ?>">
                                    <label>
                                        Jumlah
                                        <input type="number" name="quantity" min="1"
                                               max="<?= (int) $product['quantity'] ?>"
                                               value="<?= (int) $product['cart_quantity'] ?>">
                                    </label>
                                    <button type="submit" class="text-button">Perbarui</button>
                                </form>
                            <?php endif; ?>
                        </div>

                        <div class="cart-line-total">
                            <strong><?= e($formatPrice($product['line_total'])) ?></strong>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <aside class="cart-summary">
                <h2>Ringkasan pesanan</h2>
                <div class="summary-row">
                    <span>Subtotal</span>
                    <strong><?= e($formatPrice($total)) ?></strong>
                </div>
                <div class="summary-row summary-total">
                    <span>Total</span>
                    <strong><?= e($formatPrice($total)) ?></strong>
                </div>
                <p class="summary-note">Biaya akhir mengikuti ringkasan checkout.</p>
                <a class="store-button store-button-wide"
                   href="<?= e(url('checkout')) ?>">Lanjut ke checkout</a>
                <a class="continue-shopping" href="<?= e(url('catalog')) ?>">
                    Lanjut belanja
                </a>
            </aside>
        </div>
    <?php endif; ?>
</section>