<?php
declare(strict_types=1);

$checkoutUser = $user ?? null;

$formatPrice = static fn ($price): string =>
    'Rp ' . number_format((float) $price, 0, ',', '.');

$message = $_SESSION['catalog_message'] ?? null;
unset($_SESSION['catalog_message']);
?>
<section class="store-container cart-page">
    <div class="cart-search-wrap">
    <form class="cart-search-bar" method="GET"
          action="<?= e(url('catalog')) ?>" role="search">
        <svg viewBox="0 0 24 24" aria-hidden="true">
            <circle cx="11" cy="11" r="7"
                    fill="none" stroke="currentColor" stroke-width="2"/>
            <path d="m16 16 5 5" fill="none"
                  stroke="currentColor" stroke-width="2"
                  stroke-linecap="round"/>
        </svg>

        <input
            type="search"
            name="q"
            placeholder="Cari alat laboratorium, bahan kimia, perlengkapan..."
            aria-label="Cari produk laboratorium"
            autocomplete="off"
        >

        <button type="submit">Cari Produk</button>
    </form>
    <p class="cart-search-caption">
        <span></span> Temukan perlengkapan laboratorium yang kamu butuhkan
    </p>
</div>

    <?php if (is_string($message) && $message !== ''): ?>
        <p class="store-notice"><?= e($message) ?></p>
    <?php endif; ?>

    <?php if ($products === []): ?>
        <div class="store-empty cart-empty-state">
    <div class="cart-empty-art" aria-hidden="true">
        <span class="cart-art-orbit cart-orbit-one"></span>
        <span class="cart-art-orbit cart-orbit-two"></span>
        <div class="cart-art-icon">
            <svg viewBox="0 0 120 120" fill="none">
                <path d="M13 19H25L36 76C37 82 42 86 48 86H88C94 86 99 82 101 76L110 40H31"
                      stroke="currentColor" stroke-width="6"
                      stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M43 48H96M48 63H92"
                      stroke="#13B99B" stroke-width="5" stroke-linecap="round"/>
                <circle cx="49" cy="101" r="7" fill="currentColor"/>
                <circle cx="88" cy="101" r="7" fill="currentColor"/>
                <path d="M88 17V37M78 27H98"
                      stroke="#13B99B" stroke-width="5" stroke-linecap="round"/>
            </svg>
        </div>
        <span class="cart-art-spark spark-one">✦</span>
        <span class="cart-art-spark spark-two">✧</span>
    </div>

    <span class="cart-empty-tag">YOUR CART, YOUR CHOICE</span>
    <h2>Keranjang masih kosong</h2>
    <p>Sepertinya kamu belum memilih perlengkapan laboratorium.</p>
    <p class="cart-empty-subtext">
        Temukan alat dan kebutuhan laboratorium favoritmu di katalog LabStock.
    </p>

    <a class="store-button cart-explore-button"
       href="<?= e(url('catalog')) ?>">
        <span>Jelajahi katalog</span>
        <span class="cart-button-arrow" aria-hidden="true">→</span>
    </a>

    <div class="cart-empty-footer">
        <span><i></i> Pilihan perlengkapan laboratorium</span>
        <span><i></i> Mudah dan praktis</span>
    </div>
</div>
    <?php else: ?>
        <div class="cart-layout">
            <div class="cart-items">
                <?php foreach ($products as $product): ?>
                    <article class="cart-item"
         data-cart-price="<?= (float) $product['price'] ?>"
         data-cart-quantity="<?= (int) $product['cart_quantity'] ?>">
                                                <?php if (!$product['unavailable']): ?>
                            <label class="cart-select-product">
                                <input
                                    type="checkbox"
                                    name="selected_ids[]"
                                    value="<?= (int) $product['id'] ?>"
                                    form="cart-selection-form"
                                    <?= !empty($product['selected']) ? 'checked' : '' ?>
                                >
                                <span>Pilih</span>
                            </label>
                        <?php endif; ?>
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
                <form method="POST"
                      action="<?= e(url('cart/select')) ?>"
                      id="cart-selection-form">
                    <?= Csrf::field() ?>

                    <h2>Ringkasan pilihan</h2>

                    <div class="summary-row">
                        <span>Produk dipilih</span>
                        <strong id="cart-selected-count"><?= (int) $selectedCount ?> produk</strong>
                    </div>

                    <div class="summary-row summary-total">
                        <span>Total pilihan</span>
                        <strong id="cart-selected-total" data-total="<?= (float) $total ?>"><?= e($formatPrice($total)) ?></strong>
                    </div>

                    <button type="button" class="store-button store-button-wide" id="openCheckout">Checkout</button>
                </form>

                

<div class="checkout-modal" id="checkoutModal" aria-hidden="true" hidden>
    <div class="checkout-backdrop" data-close-checkout></div>

    <section class="checkout-dialog"
             role="dialog"
             aria-modal="true"
             aria-labelledby="checkoutTitle">

        <button type="button"
                class="checkout-close"
                id="closeCheckout"
                aria-label="Tutup">&times;</button>

        <div class="checkout-heading">
            <span class="checkout-kicker">LABSTOCK CHECKOUT</span>
            <h2 id="checkoutTitle">Selesaikan Pesanan</h2>
            <p>Periksa identitas, lengkapi alamat pengiriman, lalu lanjutkan pembayaran.</p>
        </div>

        <div class="checkout-section-title">Akun pembeli</div>
        <div class="checkout-account-card">
            <div class="checkout-account-avatar" aria-hidden="true">
                <?= e(strtoupper(substr((string) ($checkoutUser?->name ?? $checkoutUser?->username ?? "U"), 0, 1))) ?>
            </div>
            <div class="checkout-account-info">
                <strong><?= e($checkoutUser?->name ?? "Akun pembeli") ?></strong>
                <span><?= e($checkoutUser?->email ?? "-") ?></span>
                <small>@<?= e($checkoutUser?->username ?? "-") ?></small>
            </div>
            <span class="checkout-account-badge">Aktif</span>
        </div>

        <form method="POST" action="<?= e(url('checkout')) ?>" class="checkout-form">
            <?= Csrf::field() ?>

            <div class="checkout-section-title">Informasi penerima</div>

            <div class="checkout-field">
                <label for="recipient-name">Nama penerima <span>*</span></label>
                <input type="text" name="recipient_name" id="recipient-name"
                       maxlength="120" autocomplete="name" required
                       value="<?= e($checkoutUser?->name ?? "Akun pembeli") ?>"
                       placeholder="Nama lengkap penerima">
            </div>

            <div class="checkout-field">
                <label for="recipient-phone">Nomor HP / WhatsApp <span>*</span></label>
                <input type="tel" name="recipient_phone" id="recipient-phone"
                       maxlength="25" autocomplete="tel"
                       pattern="[0-9+()\ -]{8,25}" required
                       placeholder="08xxxxxxxxxx">
            </div>

            <div class="checkout-field">
                <label for="shipping-address">Alamat lengkap <span>*</span></label>
                <textarea name="shipping_address" id="shipping-address"
                          maxlength="500" autocomplete="street-address"
                          placeholder="Jalan, nomor rumah, RT/RW, kelurahan, kecamatan, kota, kode pos"
                          required></textarea>
            </div>

            <div class="checkout-field">
                <label for="checkout-order-type">Jenis pesanan</label>
                <select name="order_type" id="checkout-order-type" required>
                    <option value="satuan">Satuan - satu jenis barang</option>
                    <option value="borongan">Borongan - minimal dua jenis barang</option>
                </select>
            </div>

            <div class="checkout-field">
                <label for="checkout-notes">Catatan <small>(opsional)</small></label>
                <textarea name="notes" id="checkout-notes"
                          maxlength="500"
                          placeholder="Catatan tambahan untuk pesanan"></textarea>
            </div>

            <div class="checkout-section-title">Metode pembayaran</div>

            <label class="checkout-payment-card">
                <input type="radio" name="payment_method" value="qris" checked required>
                <div class="checkout-qris-mark">QR</div>
                <div class="checkout-payment-info">
                    <strong>QRIS</strong>
                    <span>Pembayaran melalui kode QRIS</span>
                    <small>Status pembayaran akan diverifikasi oleh admin.</small>
                </div>
            </label>

            <label class="checkout-payment-card">
                <input type="radio" name="payment_method" value="paylab" required>
                <div class="checkout-qris-mark">PL</div>
                <div class="checkout-payment-info">
                    <strong>PayLab</strong>
                    <span>Saldo simulasi LabStock</span>
                    <small>Pembayaran demo melalui PayLab.</small>
                </div>
            </label>

            <button type="submit" class="checkout-submit">
                Konfirmasi Checkout <span aria-hidden="true">&rarr;</span>
            </button>

            <p class="checkout-secure">
                Pastikan data penerima dan alamat sudah benar sebelum mengirim pesanan.
            </p>
        </form>
    </section>
</div>
<link rel="stylesheet" href="<?= e(url('css/checkout-modal.css')) ?>?v=20261226-1905">



<script src="<?= e(url('js/checkout-modal.js')) ?>?v=20261226-1905" defer></script>

                <a class="continue-shopping" href="<?= e(url('catalog')) ?>">
                    Lanjut belanja
                </a>
            </aside>
        </div>
    <?php endif; ?>
</section>
<script src="<?= e(url('js/cart-live-total.js')) ?>" defer></script>

