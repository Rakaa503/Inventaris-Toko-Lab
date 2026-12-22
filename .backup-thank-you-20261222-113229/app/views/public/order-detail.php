<?php
declare(strict_types=1);

$formatPrice = static fn ($price): string =>
    'Rp ' . number_format((float) $price, 0, ',', '.');

$message = $_SESSION['catalog_message'] ?? null;
unset($_SESSION['catalog_message']);

$paymentStatus = [
    'pending' => 'Menunggu pembayaran',
    'awaiting_verification' => 'Menunggu verifikasi admin',
    'paid' => 'Pembayaran terverifikasi',
    'failed' => 'Pembayaran gagal',
][$order['payment_status']] ?? 'Status pembayaran tidak diketahui';

$orderStatus = [
    'pending' => 'Pesanan menunggu pembayaran/verifikasi',
    'paid' => 'Pesanan sudah dibayar',
    'cancelled' => 'Pesanan dibatalkan',
][$order['status']] ?? $order['status'];
?>

<section class="store-container cart-page">
    <div class="cart-summary">
        <h1>Invoice <?= e($order['order_number']) ?></h1>

        <?php if (is_string($message) && $message !== ''): ?>
            <p class="store-notice"><?= e($message) ?></p>
        <?php endif; ?>

        <p>Jenis pesanan:
            <strong><?= e(ucfirst($order['order_type'])) ?></strong>
        </p>
        <p>Status pesanan: <strong><?= e($orderStatus) ?></strong></p>
        <p>Status pembayaran: <strong><?= e($paymentStatus) ?></strong></p>
        <p>Metode pembayaran: <strong>QRIS</strong></p>

        <h2>Informasi Pengiriman</h2>
        <p>Nama penerima:
            <strong><?= e($order['recipient_name']) ?></strong>
        </p>
        <p>Nomor telepon:
            <strong><?= e($order['recipient_phone']) ?></strong>
        </p>
        <p>Alamat pengiriman:
            <strong><?= nl2br(e($order['shipping_address'])) ?></strong>
        </p>

        <p>Total invoice:
            <strong><?= e($formatPrice($order['total'])) ?></strong>
        </p>
        <p>Batas pembayaran:
            <strong><?= e((string) $order['payment_due_at']) ?></strong>
        </p>

        <h2>Detail barang</h2>
        <?php foreach ($items as $item): ?>
            <div class="summary-row">
                <span>
                    <?= e($item['item_name']) ?>
                    (<?= e($item['item_code']) ?>)
                    Ã— <?= (int) $item['quantity'] ?>
                </span>
                <strong><?= e($formatPrice($item['line_total'])) ?></strong>
            </div>
        <?php endforeach; ?>

        <section class="invoice-qris-panel" id="invoice-qris-panel">
            <h2>Pembayaran QRIS</h2>

            <div class="invoice-qris-demo" role="img" aria-label="QR demo">
    <div class="invoice-qris-demo-mark">QRIS DEMO</div>
    <div id="labstock-demo-qr"
         style="display:flex;justify-content:center;margin:20px auto;min-height:230px">
    </div>
    <strong>SCAN UNTUK DEMO SUKSES</strong>
    <p>Scan QR menggunakan kamera HP.</p>
</div>
<p class="invoice-qris-total">
                Nominal invoice:
                <strong><?= e($formatPrice($order['total'])) ?></strong>
            </p>

            <p class="invoice-qris-note">
                QRIS resmi merchant akan ditampilkan di sini setelah tersedia.
                Jangan melakukan pembayaran ke QR yang tidak terverifikasi.
            </p>

            <div class="invoice-scan-area">
                <button type="button" class="store-button store-button-wide"
                        id="invoice-scan-start">
                    Scan QR dengan Kamera
                </button>

                <video id="invoice-scan-video" playsinline muted hidden></video>
                <p id="invoice-scan-status" class="invoice-scan-status" aria-live="polite">
                    Kamera belum diaktifkan.
                </p>
                <button type="button" id="invoice-scan-stop"
                        class="invoice-scan-stop" hidden>
                    Tutup Kamera
                </button>
            </div>

            <p class="invoice-qris-note">
                Scan QR hanya membaca kode. Pembayaran tetap menunggu verifikasi admin.
            </p>

            <p>
                Setelah membayar melalui aplikasi pembayaran dengan QRIS resmi,
                tekan tombol konfirmasi. Tombol ini hanya mengirim pemberitahuan
                dan tidak otomatis mengesahkan pembayaran.
            </p>
        </section>

        <?php if (
            $order['status'] === 'pending'
            && $order['payment_status'] === 'pending'
            && strtotime((string) $order['payment_due_at']) > time()
        ): ?>
            <form method="POST" action="<?= e(url('orders/notify-paid')) ?>">
                <?= Csrf::field() ?>
                <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                <button type="submit" class="store-button store-button-wide">
                    Saya Sudah Bayar
                </button>
            </form>
        <?php endif; ?>

        <a class="continue-shopping" href="<?= e(url('catalog')) ?>">
            Kembali ke katalog
        </a>
    </div>
</section>