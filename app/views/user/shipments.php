<?php
declare(strict_types=1);

function shipmentDate(?string $value): string
{
    if (!$value) return '-';
    $time = strtotime($value);
    return $time ? date('d M Y', $time) : '-';
}
?>



<main class="orders-page">
<div class="orders-wrap">
    <header class="orders-head">
        <div>
            <small>LABSTOCK • ORDER CENTER</small>
            <h1>Pesanan Saya</h1>
            <p>Pantau status pembayaran dan perjalanan paketmu dalam satu tempat.</p>
        </div>
        <button class="orders-print" type="button" onclick="window.print()">
            Cetak Paket Terkirim
        </button>
    </header>

    <?php if (empty($orders)): ?>
        <section class="orders-empty">
            <div class="orders-empty-icon">□</div>
            <h2>Belum ada pesanan</h2>
            <p>Pesanan yang kamu buat akan muncul di sini.</p>
            <a href="<?= e(url('catalog')) ?>">Jelajahi Katalog</a>
        </section>
    <?php else: ?>

                <?php
            $ordersTotalAmount = 0;
            $ordersDeliveredCount = 0;
            foreach ($orders as $summaryOrder) {
                $ordersTotalAmount += (float)($summaryOrder['total'] ?? 0);
                $summaryShipping = strtolower((string)($summaryOrder['shipping_status'] ?? ''));
                if (in_array($summaryShipping, ['completed', 'delivered'], true)) {
                    $ordersDeliveredCount++;
                }
            }
        ?>
        <section class="orders-overview">
            <div class="overview-item">
                <div class="overview-icon">▣</div>
                <div><span>Total Pesanan</span><strong><?= count($orders) ?> Pesanan</strong></div>
            </div>
            <div class="overview-item">
                <div class="overview-icon">Rp</div>
                <div><span>Total Pembayaran</span><strong>Rp <?= e(number_format($ordersTotalAmount, 0, ',', '.')) ?></strong></div>
            </div>
            <div class="overview-item">
                <div class="overview-icon">✓</div>
                <div><span>Pesanan Selesai</span><strong><?= $ordersDeliveredCount ?> Pesanan</strong></div>
            </div>
        </section>

        <div class="orders-list">
            <?php foreach ($orders as $order): ?>
                <?php
                $shipping = strtolower((string)($order['shipping_status'] ?? ''));
                $paid = ($order['payment_status'] ?? '') === 'paid';

                $progressMap = [
                    'pending' => 'Belum Dikirim',
                    'processing' => 'Sedang Diproses',
                    'packed' => 'Sedang Dikemas',
                    'shipped' => 'Dalam Pengiriman',
                    'completed' => 'Terkirim',
                    'delivered' => 'Terkirim',
                ];

                $progress = $progressMap[$shipping] ?? 'Belum Dikirim';
                $delivered = in_array($shipping, ['completed', 'delivered'], true);
                $inTransit = $shipping === 'shipped';

                $paymentText = $paid ? 'Pembayaran berhasil' : 'Menunggu Pembayaran';
                $method = $order['payment_method'] ?? $order['method'] ?? 'Order katalog';
                $orderId = (int)($order['id'] ?? 0);
                $orderNumber = $order['order_number'] ?? ('Order #' . $orderId);
                ?>
                <article class="order-card <?= $delivered ? 'delivered-row' : '' ?>">
                    <div class="order-card-top">
                        <div>
                            <div class="order-reference-label">NOMOR PESANAN</div>
                            <div class="order-reference">
                                <a href="<?= e(url('orders/detail?id=' . $orderId)) ?>">
                                    <?= e($orderNumber) ?>
                                </a>
                            </div>
                            <div class="order-date">
                                Dipesan pada <?= e(shipmentDate($order['created_at'] ?? null)) ?>
                            </div>
                        </div>
                    </div>

                    <div class="order-divider"></div>

                    <div class="order-card-data">
                        <div>
                            <div class="order-data-label">Metode pembayaran</div>
                            <div class="order-data-value"><?= e((string)$method) ?></div>
                        </div>
                        <div>
                            <div class="order-data-label">Total pesanan</div>
                            <div class="order-total">
                                Rp <?= e(number_format((float)($order['total'] ?? 0), 0, ',', '.')) ?>
                            </div>
                        </div>
                        <div>
                            <div class="order-data-label">Status pengiriman</div>
                            <div class="order-data-value"><?= e($progress) ?></div>
                        </div>
                    </div>

                    <div class="order-statuses">
                        <span class="order-badge <?= $paid ? '' : 'pending' ?>">
                            <?= e($paymentText) ?>
                        </span>
                        <span class="order-badge <?= $delivered ? 'delivered' : ($inTransit ? 'shipping' : 'pending') ?>">
                            <?= e($progress) ?>
                        </span>
                    </div>

                    <div class="order-card-footer">
                        <a class="order-detail-button" href="<?= e(url('orders/detail?id=' . $orderId)) ?>">
                            Lihat Detail Pesanan <span>→</span>
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
</main>