<?php
declare(strict_types=1);

$pageTitle = 'PayLab | LabStock';
$money = static fn ($value) => 'Rp ' . number_format((float) $value, 0, ',', '.');

$statusLabels = [
    'pending' => 'Menunggu pembayaran',
    'awaiting_verification' => 'Menunggu verifikasi',
    'paid' => 'Pembayaran berhasil',
    'failed' => 'Pembayaran gagal',
    'cancelled' => 'Pesanan dibatalkan',
];

$methodLabels = [
    'bank_transfer' => 'Transfer bank',
    'qris' => 'QRIS',
    'cash' => 'Tunai',
];
?>

<link rel="stylesheet" href="<?= e(url('css/paylab.css?v=labphoto20261223')) ?>">

<section class="paylab-page">
    <div class="paylab-wrap">
        <div class="paylab-heading">
            <div>
                <span class="paylab-eyebrow">LABSTOCK PAYMENT CENTER</span>
                <h1>PayLab</h1>
                <p>Pantau pembayaran dan status pesanan katalog kamu dalam satu tempat.</p>
            </div>
        </div>

                <section class="paylab-wallet-card">
            <div class="paylab-wallet-top">
                <span class="paylab-wallet-brand">PAYLAB</span>
                <span class="paylab-wallet-chip">DEMO WALLET</span>
            </div>
            <div class="paylab-wallet-label">Saldo PayLab akun kamu</div>
            <div class="paylab-wallet-balance"><?= e($money($paylabBalance)) ?></div>
            <div class="paylab-wallet-bottom">
                <span>LabStock Payment Center</span>
                <span>Saldo simulasi</span>
            </div>
        </section>
<div class="paylab-summary">
            <article class="paylab-total-card">
                <div class="paylab-card-label"><span class="paylab-dot"></span> Total pembayaran berhasil</div>
                <div class="paylab-total">Rp 1.000.000</div>
                <p>Akumulasi pembayaran pesanan yang sudah terkonfirmasi.</p>
                <div class="paylab-card-foot">Riwayat pembayaran LabStock</div>
            </article>

            <article class="paylab-stat-card">
                <span class="paylab-stat-label">Total pesanan</span>
                <strong><?= count($orders) ?></strong>
                <small>Seluruh pesanan katalog</small>
            </article>

            <article class="paylab-stat-card">
                <span class="paylab-stat-label">Dalam proses</span>
                <strong><?= (int) $pendingCount ?></strong>
                <small>Menunggu pembayaran/verifikasi</small>
            </article>

            <article class="paylab-stat-card">
                <span class="paylab-stat-label">Berhasil</span>
                <strong><?= (int) $paidCount ?></strong>
                <small>Pembayaran terkonfirmasi</small>
            </article>
        </div>

        <section class="paylab-panel" id="pesanan-saya">
            <div class="paylab-panel-head">
                <div>
                    <h2>Aktivitas pembayaran</h2>
                    <p>Mutasi dan perkembangan pesanan katalog terbaru.</p>
                </div>
            </div>

            <?php if (empty($orders)): ?>
                <div class="paylab-empty">
                    <h3>Belum ada aktivitas pembayaran</h3>
                    <p>Pesanan katalog yang kamu buat akan muncul di sini.</p>
                    <a href="<?= e(url('catalog')) ?>">Mulai belanja katalog</a>
                </div>
            <?php else: ?>
                <div class="paylab-table-wrap">
                    <table class="paylab-table">
                        <thead>
                            <tr>
                                <th>Pesanan</th>
                                <th>Tanggal</th>
                                <th>Metode</th>
                                <th>Nominal</th>
                                <th>Status</th>
                                <th>Progres</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($orders as $order): ?>
                            <?php
                            $paymentStatus = $order['payment_status'] ?? 'pending';
                            $orderStatus = $order['order_status'] ?? 'pending';
                            $statusText = $statusLabels[$paymentStatus] ?? 'Status diperbarui';
                            $statusClass = match ($paymentStatus) {
                                'paid' => 'success',
                                'failed' => 'failed',
                                'awaiting_verification' => 'review',
                                default => 'pending',
                            };
                            $progress = match (true) {
                                $paymentStatus === 'paid' || $orderStatus === 'paid' => 100,
                                $paymentStatus === 'awaiting_verification' => 70,
                                $paymentStatus === 'failed' || $orderStatus === 'cancelled' => 0,
                                default => 35,
                            };
                            ?>
                            <tr>
                                <td>
                                    <a class="paylab-order-link" href="<?= e(url('orders/detail?id=' . (int) $order['id'])) ?>">
                                        <?= e($order['order_number']) ?>
                                    </a>
                                    <small>Order katalog</small>
                                </td>
                                <td><?= e(date('d M Y', strtotime($order['created_at']))) ?></td>
                                <td class="paylab-amount"><?= e($money($order['amount'] ?? $order['total'])) ?></td>
                                <td><span class="paylab-status <?= e($statusClass) ?>"><?= e($statusText) ?></span></td>
                                <td>
                                    <div class="paylab-progress">
                                        <div class="paylab-progress-track">
                                            <span style="width: <?= (int) $progress ?>%"></span>
                                        </div>
                                        <small><?= (int) $progress ?>%</small>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="paylab-mobile-list">
                    <?php foreach ($orders as $order): ?>
                        <?php
                        $paymentStatus = $order['payment_status'] ?? 'pending';
                        $statusClass = match ($paymentStatus) {
                            'paid' => 'success',
                            'failed' => 'failed',
                            'awaiting_verification' => 'review',
                            default => 'pending',
                        };
                        ?>
                        <a class="paylab-mobile-order" href="<?= e(url('orders/detail?id=' . (int) $order['id'])) ?>">
                            <div class="paylab-mobile-top">
                                <strong><?= e($order['order_number']) ?></strong>
                                <span class="paylab-status <?= e($statusClass) ?>">
                                    <?= e($statusLabels[$paymentStatus] ?? 'Status diperbarui') ?>
                                </span>
                            </div>
                            <div class="paylab-mobile-bottom">
                                <span><?= e(date('d M Y', strtotime($order['created_at']))) ?></span>
                                <strong><?= e($money($order['amount'] ?? $order['total'])) ?></strong>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <div class="paylab-note">
            <p>Saldo demo PayLab terpisah dari transaksi pembayaran pesanan LabStock.</p>
        </div>
    </div>
</section>