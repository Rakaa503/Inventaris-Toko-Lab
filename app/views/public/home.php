<?php
?>

<section class="landing-slide landing-about" id="tentang">
    <div class="landing-overlay"></div>
    <div class="landing-inner">
        <span class="landing-kicker">LABSTOCK · LABORATORY MANAGEMENT</span>
        <?php if (($currentUser ?? null) instanceof User): ?>
            <h1>Selamat datang kembali,<br><span><?= e($currentUser->name) ?>!</span></h1>
        <?php else: ?>
            <h1>Laboratorium lebih tertata.<br><span>Inventaris lebih terkendali.</span></h1>
            <p>
                Platform pengelolaan inventaris laboratorium untuk
                memantau ketersediaan barang, kondisi inventaris,
                transaksi, dan aktivitas operasional dalam satu sistem.
            </p>
        <?php endif; ?>

        <div class="landing-actions">
            <?php if (($currentUser ?? null) instanceof User): ?>
            <?php else: ?>
                <a class="landing-button" href="<?= e(url('login')) ?>">Mulai menggunakan LabStock →</a>
            <?php endif; ?>
            <a class="landing-outline" href="#penggunaan">Pelajari cara penggunaan</a>
        </div>
        <span class="landing-counter">01 / 03 · TENTANG LABSTOCK</span>
    </div>
</section>

<section class="landing-slide landing-usage" id="penggunaan">
    <div class="landing-overlay"></div>
    <div class="landing-inner">
        <span class="landing-kicker">PANDUAN PENGGUNAAN</span>
        <h2>Mulai dari kebutuhan,<br><span>hingga barang diterima.</span></h2>
        <p>
            Ikuti alur sederhana untuk menemukan barang laboratorium
            dan melakukan pemesanan melalui LabStock.
        </p>

        <div class="landing-steps">
            <article>
                <span>01</span>
                <h3>Masuk ke sistem</h3>
                <p>Gunakan akun yang telah terdaftar untuk mengakses layanan.</p>
            </article>
            <article>
                <span>02</span>
                <h3>Jelajahi katalog</h3>
                <p>Cari barang, lihat informasi produk, harga, dan stok tersedia.</p>
            </article>
            <article>
                <span>03</span>
                <h3>Masukkan keranjang</h3>
                <p>Pilih jumlah barang sesuai kebutuhan dan ketersediaan stok.</p>
            </article>
            <article>
                <span>04</span>
                <h3>Lanjutkan pesanan</h3>
                <p>Periksa kembali barang sebelum melanjutkan proses pemesanan.</p>
            </article>
        </div>

        <div class="landing-actions">
            <a class="landing-button" href="<?= e(url('catalog')) ?>">Lihat katalog barang →</a>
            <a class="landing-outline" href="#pembayaran">Lanjut ke simulasi pembayaran</a>
        </div>
        <span class="landing-counter">02 / 03 · CARA PENGGUNAAN</span>
    </div>
</section>

<section class="landing-slide landing-payment" id="pembayaran">
    <div class="landing-overlay"></div>
    <div class="landing-inner">
        <span class="landing-kicker">PAYMENT GATEWAY · DEMONSTRASI</span>
        <h2>Kenali proses pembayaran<br><span>sebelum transaksi sebenarnya.</span></h2>
        <p>
            Pelajari gambaran proses pembayaran digital melalui
            demonstrasi alur checkout, pemilihan metode pembayaran,
            dan konfirmasi status transaksi.
        </p>

        <div class="payment-demo">
            <div class="payment-demo-heading">
                <span>LABSTOCK PAYMENT FLOW</span>
                <span class="demo-badge">MODE SIMULASI</span>
            </div>
            <div class="payment-flow">
                <div><span>01</span><strong>Checkout</strong><small>Periksa pesanan</small></div>
                <span class="payment-arrow">→</span>
                <div><span>02</span><strong>Pilih metode</strong><small>QRIS / Transfer</small></div>
                <span class="payment-arrow">→</span>
                <div><span>03</span><strong>Konfirmasi</strong><small>Status pembayaran</small></div>
            </div>
            <p class="payment-disclaimer">
                Ini hanya ilustrasi edukasi. Belum terhubung dengan penyedia
                payment gateway dan tidak memproses uang sungguhan.
            </p>
        </div>

        <div class="landing-actions">
            <a class="landing-button" href="<?= e(url('login')) ?>">Masuk ke LabStock →</a>
            <a class="landing-outline" href="#tentang">Kembali ke awal</a>
        </div>
        <span class="landing-counter">03 / 03 · SIMULASI PAYMENT GATEWAY</span>
    </div>
</section>
