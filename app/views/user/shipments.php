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
.orders-page {
    background: #F7FAF8;
    color: #17352A;
    min-height: 80vh;
    padding: 48px 22px 80px;
    font-family: Inter, "Segoe UI", Arial, sans-serif;
}
.orders-page * { box-sizing: border-box; }
.orders-wrap { max-width: 1060px; margin: auto; }

.orders-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 24px;
    flex-wrap: wrap;
    margin-bottom: 32px;
}
.orders-head h1 {
    margin: 0 0 10px;
    font-size: 34px;
    font-weight: 850;
    letter-spacing: -1.2px;
    color: #183B2D;
}
.orders-head p {
    margin: 0;
    color: #81958A;
    font-size: 14px;
    line-height: 1.7;
}
.orders-head small {
    display: block;
    color: #08A17F;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 1.8px;
    margin-bottom: 12px;
}
.orders-print {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid #D7EBE1;
    background: #FFFFFF;
    color: #087F61;
    padding: 13px 19px;
    border-radius: 12px;
    font-size: 13px;
    font-weight: 750;
    cursor: pointer;
    transition: .2s ease;
}
.orders-print:hover {
    background: #EAF8F1;
    border-color: #08B99B;
}

.orders-summary {
    display: flex;
    align-items: center;
    gap: 16px;
    background: #FFFFFF;
    border: 1px solid #E4EFE8;
    border-radius: 18px;
    padding: 20px 24px;
    margin-bottom: 24px;
    box-shadow: 0 6px 22px rgba(26,75,48,.025);
}
.orders-summary-icon {
    width: 48px;
    height: 48px;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #E4F8EF;
    color: #079C79;
    border-radius: 15px;
    font-size: 23px;
}
.orders-summary-label {
    color: #81958A;
    font-size: 12px;
    margin-bottom: 5px;
}
.orders-summary-value {
    color: #173B2C;
    font-size: 20px;
    font-weight: 850;
}

.orders-list {
    display: flex;
    flex-direction: column;
    gap: 18px;
}
.order-card {
    background: #FFFFFF;
    border: 1px solid #E3EEE7;
    border-radius: 20px;
    padding: 25px 28px;
    box-shadow: 0 8px 26px rgba(23,65,43,.035);
    transition: border-color .2s ease, box-shadow .2s ease;
}
.order-card:hover {
    border-color: #BCE8D5;
    box-shadow: 0 12px 30px rgba(23,65,43,.06);
}
.order-card-top {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 18px;
    flex-wrap: wrap;
}
.order-reference-label {
    color: #8A9C91;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.5px;
    margin-bottom: 9px;
}
.order-reference {
    color: #183B2D;
    font-size: 18px;
    font-weight: 850;
    overflow-wrap: anywhere;
}
.order-reference a {
    color: inherit;
    text-decoration: none;
}
.order-reference a:hover { color: #08A17F; }
.order-date {
    color: #8A9C91;
    font-size: 12px;
    margin-top: 8px;
}
.order-divider {
    height: 1px;
    background: #EDF3EF;
    margin: 22px 0;
}
.order-card-data {
    display: grid;
    grid-template-columns: 1fr 1fr 1.2fr;
    gap: 22px;
    align-items: center;
}
.order-data-label {
    color: #8A9C91;
    font-size: 11px;
    font-weight: 650;
    margin-bottom: 9px;
}
.order-data-value {
    color: #254B38;
    font-size: 14px;
    font-weight: 750;
    overflow-wrap: anywhere;
}
.order-total {
    color: #183B2D;
    font-size: 22px;
    font-weight: 900;
    letter-spacing: -.5px;
}
.order-statuses {
    display: flex;
    flex-wrap: wrap;
    gap: 9px;
    margin-top: 22px;
}
.order-badge {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 9px 13px;
    border-radius: 30px;
    background: #E4F8EF;
    color: #087F5B;
    font-size: 11px;
    font-weight: 800;
    border: 1px solid #D1F0E2;
}
.order-badge:before {
    content: "";
    width: 6px;
    height: 6px;
    background: currentColor;
    border-radius: 50%;
}
.order-badge.pending {
    background: #FFF8E8;
    color: #9B6B14;
    border-color: #F5E8C9;
}
.order-badge.shipping {
    background: #EAF4FF;
    color: #3675B2;
    border-color: #D8E9FA;
}
.order-badge.delivered {
    background: #E4F8EF;
    color: #087F5B;
    border-color: #D1F0E2;
}
.order-card-footer {
    display: flex;
    justify-content: flex-end;
    margin-top: 22px;
}
.order-detail-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    background: #08B99B;
    color: #FFFFFF !important;
    text-decoration: none;
    font-size: 13px;
    font-weight: 850;
    padding: 13px 20px;
    border-radius: 12px;
    box-shadow: 0 6px 15px rgba(8,185,155,.14);
    transition: .2s ease;
}
.order-detail-button:hover {
    background: #079C83;
    transform: translateY(-1px);
}
.order-detail-button span {
    font-size: 18px;
    line-height: 1;
}
.orders-empty {
    text-align: center;
    padding: 60px 25px;
    background: #FFFFFF;
    border: 1px solid #E3EEE7;
    border-radius: 22px;
}
.orders-empty-icon {
    width: 68px;
    height: 68px;
    margin: 0 auto 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 22px;
    background: #E4F8EF;
    color: #08A17F;
    font-size: 30px;
}
.orders-empty h2 {
    color: #183B2D;
    font-size: 22px;
    font-weight: 850;
    margin: 0 0 10px;
}
.orders-empty p {
    color: #81958A;
    font-size: 14px;
    margin: 0 0 23px;
}
.orders-empty a {
    display: inline-flex;
    text-decoration: none;
    color: #FFFFFF;
    background: #08B99B;
    padding: 13px 21px;
    border-radius: 12px;
    font-size: 13px;
    font-weight: 800;
}
@media(max-width:700px) {
    .orders-page { padding: 28px 14px 55px; }
    .orders-head { margin-bottom: 22px; }
    .orders-head h1 { font-size: 28px; }
    .orders-print { width: 100%; }
    .orders-summary { padding: 17px 19px; }
    .order-card { padding: 21px 18px; border-radius: 17px; }
    .order-reference { font-size: 16px; }
    .order-card-data {
        grid-template-columns: 1fr 1fr;
        gap: 20px 13px;
    }
    .order-card-data > div:last-child { grid-column: 1 / -1; }
    .order-total { font-size: 20px; }
    .order-card-footer { justify-content: stretch; }
    .order-detail-button { width: 100%; }
}
@media print {
    body * { visibility: hidden !important; }
    .orders-page, .orders-page * { visibility: visible !important; }
    .orders-page {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        padding: 0;
        background: #fff;
    }
    .orders-print, .order-card-footer { display: none !important; }
    .order-card { box-shadow: none; break-inside: avoid; }
    .order-card:not(.delivered-row) { display: none !important; }
}
/* LABSTOCK PREMIUM ORDER CENTER */
.orders-page {
    background: linear-gradient(180deg,#E9FAF5 0,#F5FBF8 330px,#F7FAF8 100%);
}
.orders-head {
    position: relative;
    overflow: hidden;
    padding: 36px 38px;
    border-radius: 24px;
    background: linear-gradient(115deg,#E0F8F1,#F4FFFB 56%,#B9F1E2);
    border: 1px solid #D2F0E5;
    box-shadow: 0 10px 35px rgba(8,137,104,.07);
}
.orders-head:after {
    content: "⚗";
    position: absolute;
    right: 42px;
    top: -22px;
    font-size: 150px;
    color: rgba(8,185,155,.13);
    pointer-events: none;
}
.orders-head h1 { font-size: clamp(32px,4vw,46px); color:#064F43; }
.orders-head p { color:#426D61; font-size:15px; }
.orders-head small { color:#07866B; }

.orders-overview {
    display:grid;
    grid-template-columns:repeat(3,minmax(0,1fr));
    background:#fff;
    border:1px solid #DDEFE7;
    border-radius:22px;
    margin:26px 0;
    padding:22px 25px;
    box-shadow:0 8px 28px rgba(19,80,54,.045);
}
.overview-item { display:flex; align-items:center; gap:16px; padding:8px 20px; min-width:0; }
.overview-item + .overview-item { border-left:1px solid #DDEAE3; }
.overview-icon {
    display:flex; align-items:center; justify-content:center;
    width:58px; height:58px; flex:0 0 58px;
    border-radius:50%; background:linear-gradient(135deg,#DDF9EF,#A9EED9);
    color:#079C79; font-size:23px; font-weight:900;
}
.overview-item span { display:block; color:#82968B; font-size:12px; margin-bottom:7px; }
.overview-item strong { display:block; color:#123F32; font-size:21px; font-weight:850; overflow-wrap:anywhere; }

.order-card { border-radius:24px; padding:28px; border-color:#DCEEE5; box-shadow:0 10px 30px rgba(15,70,47,.045); position:relative; overflow:hidden; }
.order-card:before { content:""; position:absolute; top:0; left:0; right:0; height:5px; background:linear-gradient(90deg,#08B99B,#7DE3C4,#D5F6E9); }
.order-reference-label { color:#07886D; background:#E3F8F0; display:inline-block; padding:6px 10px; border-radius:20px; }
.order-reference { font-size:20px; margin-top:8px; }
.order-card-data { grid-template-columns:1fr 1fr 1.15fr; gap:20px; background:#F8FCFA; border:1px solid #E7F2EC; border-radius:16px; padding:22px; }
.order-total { color:#07866B; font-size:25px; }
.order-detail-button { background:linear-gradient(110deg,#079C79,#08B99B); border-radius:30px; padding:15px 25px; box-shadow:0 8px 20px rgba(8,185,155,.2); }
.order-detail-button:hover { background:linear-gradient(110deg,#067F63,#079C83); }

@media(max-width:760px) {
    .orders-head { padding:27px 23px; border-radius:20px; }
    .orders-head:after { right:5px; top:10px; font-size:90px; }
    .orders-overview { grid-template-columns:1fr; padding:13px 16px; border-radius:18px; }
    .overview-item { padding:13px 5px; }
    .overview-item + .overview-item { border-left:0; border-top:1px solid #E1EEE7; }
    .overview-icon { width:48px; height:48px; flex-basis:48px; }
    .overview-item strong { font-size:18px; }
    .order-card-data { grid-template-columns:1fr 1fr; padding:17px; }
}

/* LABSTOCK PAGE THEME FIX */
body:has(.orders-page) {
    color-scheme: light;
    background: #F5FAF7 !important;
    color: #183B30 !important;
}

body:has(.orders-page) .site-header {
    background: rgba(250,255,252,.96) !important;
    border-bottom: 1px solid #DCEFE5 !important;
    box-shadow: 0 4px 18px rgba(14,70,48,.04);
}

body:has(.orders-page) .site-header a {
    color: #245A47 !important;
}

body:has(.orders-page) .orders-page {
    width: 100%;
    min-height: 70vh;
    padding: 34px 24px 70px;
    background: linear-gradient(180deg,#E9FAF5 0,#F5FBF8 330px,#F7FAF8 100%) !important;
    color: #183B30 !important;
}

body:has(.orders-page) .orders-wrap {
    width: 100%;
    max-width: 1060px;
    margin: 0 auto;
}

body:has(.orders-page) .orders-head {
    background: linear-gradient(115deg,#E0F8F1,#F4FFFB 56%,#B9F1E2) !important;
    border: 1px solid #D2F0E5 !important;
    box-shadow: 0 10px 35px rgba(8,137,104,.07) !important;
}

body:has(.orders-page) .orders-head h1 {
    color: #064F43 !important;
}

body:has(.orders-page) .orders-head p {
    color: #426D61 !important;
}

body:has(.orders-page) .orders-head small {
    color: #07866B !important;
}

body:has(.orders-page) .orders-head:after {
    content: "" !important;
    width: 180px;
    height: 180px;
    border-radius: 50%;
    background: radial-gradient(circle,#08B99B22 0,#08B99B00 70%);
}

body:has(.orders-page) .orders-overview {
    background: #FFFFFF !important;
    border: 1px solid #DDEFE7 !important;
    box-shadow: 0 8px 28px rgba(19,80,54,.045) !important;
}

body:has(.orders-page) .order-card {
    background: #FFFFFF !important;
    border: 1px solid #DCEEE5 !important;
    box-shadow: 0 10px 30px rgba(15,70,47,.045) !important;
}

body:has(.orders-page) .order-card-data {
    background: #F8FCFA !important;
    border: 1px solid #E7F2EC !important;
}

body:has(.orders-page) .order-detail-button {
    background: linear-gradient(110deg,#079C79,#08B99B) !important;
    color: #FFFFFF !important;
    border: 0 !important;
    border-radius: 30px !important;
    box-shadow: 0 8px 20px rgba(8,185,155,.2) !important;
}

body:has(.orders-page) .order-detail-button:hover {
    background: linear-gradient(110deg,#067F63,#079C83) !important;
}

body:has(.orders-page) .orders-print {
    background: #FFFFFF !important;
    color: #087F63 !important;
    border: 1px solid #BCE8D5 !important;
    border-radius: 24px !important;
    padding: 12px 20px !important;
}

body:has(.orders-page) .orders-empty {
    background: #FFFFFF !important;
    border: 1px solid #DCEEE5 !important;
    color: #183B30 !important;
}

@media(max-width:760px) {
    body:has(.orders-page) .orders-page {
        padding: 22px 14px 48px;
    }
}
</style>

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