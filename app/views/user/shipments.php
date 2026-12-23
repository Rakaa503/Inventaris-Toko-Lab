<?php
declare(strict_types=1);

function shipmentDate(?string $value): string
{
    if (!$value) return '-';
    $time = strtotime($value);
    return $time ? date('d M Y', $time) : '-';
}
?>

<style>
.shipment-page {
    background: #fff;
    color: #111;
    min-height: 75vh;
    padding: 54px 24px 80px;
    font-family: Inter, "Segoe UI", Arial, sans-serif;
}
.shipment-wrap {
    max-width: 1080px;
    margin: 0 auto;
}
.shipment-heading {
    margin-bottom: 32px;
}
.shipment-heading h1 {
    color: #111;
    font-size: clamp(30px, 4vw, 40px);
    font-weight: 800;
    letter-spacing: -1px;
    margin: 0 0 8px;
}
.shipment-heading p {
    color: #111;
    font-size: 15px;
    margin: 0;
}
.shipment-card {
    background: #fff;
    border: 1px solid #08B99B;
    border-radius: 18px;
    margin-bottom: 18px;
    overflow: hidden;
}
.shipment-card summary {
    list-style: none;
    cursor: pointer;
    padding: 25px 28px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
}
.shipment-card summary::-webkit-details-marker {
    display: none;
}
.shipment-card summary::marker {
    content: "";
}
.shipment-card summary:hover {
    background: #fff;
}
.shipment-identity {
    min-width: 0;
}
.shipment-order-id {
    font-size: 19px;
    font-weight: 800;
    overflow-wrap: anywhere;
    color: #111;
}
.shipment-meta {
    color: #111;
    font-size: 13px;
    margin-top: 8px;
}
.shipment-status {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin-top: 10px;
    padding: 7px 12px;
    background: #08B99B;
    color: #fff;
    border-radius: 30px;
    font-size: 12px;
    font-weight: 750;
}
.shipment-estimate {
    flex-shrink: 0;
    text-align: right;
}
.shipment-estimate small {
    display: block;
    color: #111;
    font-size: 12px;
    font-weight: 650;
}
.shipment-estimate strong {
    display: block;
    color: #079C83;
    font-size: 20px;
    margin-top: 5px;
}
.shipment-open {
    color: #079C83;
    font-size: 13px;
    font-weight: 800;
    margin-top: 8px;
}
.shipment-content {
    border-top: 1px solid #08B99B;
    padding: 28px;
}
.shipment-section h2 {
    color: #111;
    font-size: 19px;
    font-weight: 800;
    margin: 0 0 22px;
}
.shipment-progress {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    padding: 20px 8px;
    border: 1px solid #08B99B;
    border-radius: 14px;
}
.shipment-step {
    position: relative;
    text-align: center;
    min-width: 0;
}
.shipment-step:not(:last-child)::after {
    content: "";
    position: absolute;
    height: 3px;
    background: #08B99B;
    left: 50%;
    right: -50%;
    top: 13px;
}
.shipment-step-dot {
    position: relative;
    z-index: 1;
    width: 28px;
    height: 28px;
    margin: 0 auto 12px;
    border-radius: 50%;
    background: #fff;
    border: 2px solid #08B99B;
    display: grid;
    place-items: center;
    color: #079C83;
    font-size: 13px;
    font-weight: 800;
}
.shipment-step.done .shipment-step-dot,
.shipment-step.active .shipment-step-dot {
    background: #08B99B;
    border-color: #08B99B;
    color: #fff;
}
.shipment-step strong {
    display: block;
    font-size: 13px;
    color: #111;
}
.shipment-step small {
    display: block;
    margin-top: 5px;
    color: #111;
    font-size: 11px;
}
.shipment-details {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 24px;
    margin-top: 28px;
}
.shipment-detail small {
    display: block;
    color: #111;
    font-size: 12px;
    margin-bottom: 7px;
}
.shipment-detail strong {
    display: block;
    color: #111;
    font-size: 14px;
    overflow-wrap: anywhere;
}
.shipment-summary {
    margin-top: 28px;
    padding: 20px;
    border: 1px solid #08B99B;
    border-radius: 14px;
}
.shipment-summary h3 {
    color: #111;
    font-size: 16px;
    margin: 0 0 15px;
}
.shipment-summary-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    color: #111;
    font-size: 14px;
}
.shipment-summary-row strong {
    color: #079C83;
    font-size: 21px;
}
.shipment-empty {
    text-align: center;
    background: #fff;
    border: 1px solid #08B99B;
    border-radius: 18px;
    padding: 55px 20px;
}
.shipment-empty h2 {
    color: #111;
    margin: 0 0 8px;
}
.shipment-empty p {
    color: #111;
}
.shipment-empty a {
    display: inline-block;
    margin-top: 12px;
    padding: 12px 22px;
    background: #08B99B;
    color: #fff;
    text-decoration: none;
    border-radius: 10px;
    font-weight: 750;
}
@media(max-width: 700px) {
    .shipment-page {
        padding: 32px 15px 55px;
    }
    .shipment-card summary {
        padding: 20px 16px;
        align-items: flex-start;
    }
    .shipment-order-id {
        font-size: 16px;
    }
    .shipment-estimate strong {
        font-size: 17px;
    }
    .shipment-content {
        padding: 20px 15px;
    }
    .shipment-progress {
        padding: 18px 3px;
    }
    .shipment-step strong {
        font-size: 10px;
    }
    .shipment-step small {
        font-size: 10px;
    }
    .shipment-details {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px 12px;
    }
}
@media(max-width: 420px) {
    .shipment-card summary {
        flex-wrap: wrap;
    }
    .shipment-estimate {
        text-align: left;
        width: 100%;
    }
}
</style>

<main class="shipment-page">
<div class="shipment-wrap">

    <header class="shipment-heading">
        <h1>Pesanan Saya</h1>
        <p>Pantau status dan estimasi kedatangan pesananmu.</p>
    </header>

    <?php if (empty($orders)): ?>
        <section class="shipment-empty">
            <h2>Belum ada pesanan</h2>
            <p>Pesanan yang kamu buat akan muncul di sini.</p>
            <a href="<?= e(url('catalog')) ?>">Jelajahi Katalog</a>
        </section>
    <?php else: ?>

        <?php foreach ($orders as $order): ?>
            <?php
            $status = $order['shipping_status'] ?? '';
            $paid = ($order['payment_status'] ?? '') === 'paid';

            if (!$paid) {
                $stage = -1;
                $statusText = 'Menunggu Pembayaran';
            } elseif ($status === 'packed') {
                $stage = 1;
                $statusText = 'Pesanan Dikemas';
            } elseif ($status === 'shipped') {
                $stage = 2;
                $statusText = 'Dalam Pengiriman';
            } elseif ($status === 'completed') {
                $stage = 3;
                $statusText = 'Pesanan Selesai';
            } else {
                $stage = 0;
                $statusText = 'Menunggu Diproses';
            }

            $estimated = shipmentDate($order['estimated_arrival'] ?? null);
            $stepNames = ['Pesanan Diterima', 'Dikemas', 'Dikirim', 'Selesai'];
            ?>

            <details class="shipment-card">
                <summary>
                    <div class="shipment-identity">
                        <div class="shipment-order-id">
                            Order <?= e($order['order_number']) ?>
                        </div>
                        <span class="shipment-status"><?= e($statusText) ?></span>
                        <div class="shipment-meta">
                            Tanggal pesanan: <?= e(shipmentDate($order['created_at'])) ?>
                        </div>
                    </div>

                    <div class="shipment-estimate">
                        <small>Estimasi Sampai</small>
                        <strong><?= e($estimated) ?></strong>
                        <div class="shipment-open">Lihat Detail ↓</div>
                    </div>
                </summary>

                <div class="shipment-content">
                    <section class="shipment-section">
                        <h2>Order Tracking</h2>

                        <div class="shipment-progress">
                            <?php foreach ($stepNames as $index => $stepName): ?>
                                <?php
                                $done = $stage >= $index && $stage >= 0;
                                $active = $stage === $index;
                                ?>
                                <div class="shipment-step <?= $done ? 'done' : '' ?> <?= $active ? 'active' : '' ?>">
                                    <div class="shipment-step-dot">
                                        <?= $done ? '✓' : '' ?>
                                    </div>
                                    <strong><?= e($stepName) ?></strong>
                                    <small>
                                        <?php if ($done && $index === 3): ?>
                                            Pesanan diterima
                                        <?php elseif ($done): ?>
                                            Selesai
                                        <?php else: ?>
                                            Menunggu
                                        <?php endif; ?>
                                    </small>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </section>

                    <div class="shipment-details">
                        <div class="shipment-detail">
                            <small>Tanggal Pesanan</small>
                            <strong><?= e(shipmentDate($order['created_at'])) ?></strong>
                        </div>
                        <div class="shipment-detail">
                            <small>Estimasi Pengiriman</small>
                            <strong><?= e($estimated) ?></strong>
                        </div>
                        <div class="shipment-detail">
                            <small>Kurir</small>
                            <strong><?= e($order['courier'] ?: 'Belum ditentukan') ?></strong>
                        </div>
                        <div class="shipment-detail">
                            <small>Nomor Resi</small>
                            <strong><?= e($order['tracking_number'] ?: 'Belum tersedia') ?></strong>
                        </div>
                        <div class="shipment-detail">
                            <small>Penerima</small>
                            <strong><?= e($order['recipient_name'] ?: '-') ?></strong>
                        </div>
                        <div class="shipment-detail">
                            <small>Alamat Pengiriman</small>
                            <strong><?= e($order['shipping_address'] ?: 'Belum tersedia') ?></strong>
                        </div>
                    </div>

                    <div class="shipment-summary">
                        <h3>Ringkasan Pesanan</h3>
                        <div class="shipment-summary-row">
                            <span>Total Pembayaran</span>
                            <strong>Rp <?= e(number_format((float)$order['total'], 0, ',', '.')) ?></strong>
                        </div>
                    </div>
                </div>
            </details>

        <?php endforeach; ?>

    <?php endif; ?>

</div>
</main>