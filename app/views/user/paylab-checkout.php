<?php
declare(strict_types=1);

$money = static fn ($value): string =>
    'Rp ' . number_format((float) $value, 0, ',', '.');

$amount = (float) $order['amount'];
$balance = (float) $paylabBalance;
$remaining = $balance - $amount;
$error = isset($_GET['error']) ? (string) $_GET['error'] : '';
$canPay = $order['payment_status'] === 'pending'
    && $order['status'] === 'pending'
    && $remaining >= 0;
?>

<link rel="stylesheet" href="<?= e(url('css/paylab-checkout.css?v=20261223')) ?>">

<main class="plc-page">
    <section class="plc-wrap">
        <a class="plc-back" href="<?= e(url('paylab')) ?>">← Kembali ke PayLab</a>

        <header class="plc-heading">
            <span class="plc-eyebrow">PEMBAYARAN AMAN</span>
            <h1>PayLab Checkout</h1>
            <p>Selesaikan pembayaran pesanan LabStock menggunakan saldo PayLab.</p>
        </header>

        <?php if ($error !== ''): ?>
            <div class="plc-alert"><?= e($error) ?></div>
        <?php endif; ?>

        <section class="plc-balance">
            <span>Saldo PayLab kamu</span>
            <strong><?= e($money($balance)) ?></strong>
            <small>Saldo akan dipotong setelah kamu menekan Bayar Sekarang.</small>
        </section>

        <section class="plc-card">
            <h2>Ringkasan pesanan</h2>
            <div class="plc-line">
                <span>Nomor invoice</span>
                <strong><?= e((string) $order['order_number']) ?></strong>
            </div>
            <div class="plc-line">
                <span>Penerima</span>
                <strong><?= e((string) $order['recipient_name']) ?></strong>
            </div>
            <div class="plc-line">
                <span>Alamat pengiriman</span>
                <strong><?= e((string) $order['shipping_address']) ?></strong>
            </div>
            <div class="plc-line plc-total">
                <span>Total pembayaran</span>
                <strong><?= e($money($amount)) ?></strong>
            </div>
            <div class="plc-line plc-remaining">
                <span>Sisa saldo setelah pembayaran</span>
                <strong><?= e($money(max(0, $remaining))) ?></strong>
            </div>

            <?php if ($order['payment_status'] === 'paid'): ?>
                <div class="plc-alert">Pesanan ini sudah dibayar.</div>
            <?php elseif (!$canPay): ?>
                <div class="plc-alert">
                    <?= $remaining < 0
                        ? 'Saldo PayLab tidak mencukupi untuk pembayaran ini.'
                        : 'Pesanan ini tidak dapat dibayar.' ?>
                </div>
            <?php else: ?>
                <form method="post" action="<?= e(url('paylab/pay')) ?>">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                    <button class="plc-pay" type="submit">
                        Bayar Sekarang · <?= e($money($amount)) ?>
                    </button>
                </form>
            <?php endif; ?>
            <p class="plc-secure">Pembayaran diproses secara aman dan saldo hanya dipotong satu kali.</p>
        </section>
    </section>
</main>