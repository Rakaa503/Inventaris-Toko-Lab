<?php
declare(strict_types=1);

$shipment = $shipment ?? [];
$shippingStatus = $shipment['status'] ?? 'pending';

$statusMap = [
    'pending' => 'Pesanan sedang menunggu proses',
    'packed' => 'Pesanan sedang dikemas',
    'shipped' => 'Paket dalam perjalanan',
    'completed' => 'Paket telah terkirim',
];

$statusLabel = $statusMap[$shippingStatus] ?? 'Status paket belum tersedia';

$steps = [
    'pending' => 1,
    'packed' => 2,
    'shipped' => 3,
    'completed' => 4,
];

$currentStep = $steps[$shippingStatus] ?? 1;

$formatDate = static function ($date): string {
    if (!$date) {
        return '-';
    }

    $timestamp = strtotime((string) $date);

    return $timestamp ? date('d M Y, H:i', $timestamp) : '-';
};
?>

<style>
.package-page {
    width: 100%;
    min-height: 100vh;
    box-sizing: border-box;
    margin: 0;
    padding: 48px 22px 80px;
    background: #FFFFFF;
    color: #152E25;
    font-family: inherit;
}
.package-page * {
    box-sizing: border-box;
}
.package-card {
    max-width: 940px;
    margin: 0 auto 24px;
    padding: 38px;
    background: #FFFFFF;
    border: 1px solid #E6EFE9;
    border-radius: 26px;
    box-shadow: 0 14px 45px rgba(24, 68, 46, .055);
}
.package-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    flex-wrap: wrap;
}
.package-label {
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 1.8px;
    color: #8A9D91;
    margin-bottom: 12px;
}
.package-code {
    font-size: 25px;
    font-weight: 850;
    letter-spacing: -.7px;
    color: #183A2B;
    overflow-wrap: anywhere;
}
.package-badge {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    background: #E7F9F0;
    color: #087C58;
    border: 1px solid #C9EEDD;
    padding: 12px 18px;
    border-radius: 50px;
    font-size: 13px;
    font-weight: 750;
}
.package-badge:before {
    content: "";
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #08B99B;
    box-shadow: 0 0 0 4px #D0F3E4;
}
.package-status-title {
    font-size: 31px;
    font-weight: 850;
    letter-spacing: -1.2px;
    margin: 38px 0 9px;
    color: #183A2B;
}
.package-muted {
    font-size: 14px;
    line-height: 1.8;
    color: #819489;
    margin: 0;
}
.package-progress {
    position: relative;
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 12px;
    margin: 42px 0 36px;
}
.package-progress:before {
    content: "";
    position: absolute;
    top: 21px;
    left: 12.5%;
    right: 12.5%;
    height: 3px;
    border-radius: 5px;
    background: #E6EFE9;
}
.package-step {
    position: relative;
    z-index: 1;
    text-align: center;
    font-size: 12px;
    font-weight: 650;
    line-height: 1.6;
    color: #9AA99F;
}
.package-dot {
    width: 44px;
    height: 44px;
    margin: 0 auto 14px;
    border-radius: 50%;
    background: #F1F5F2;
    color: #9AA99F;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    font-weight: 800;
    border: 3px solid #FFFFFF;
    box-shadow: 0 0 0 1px #E4EDE7;
}
.package-step.active {
    color: #087F5B;
    font-weight: 800;
}
.package-step.active .package-dot {
    background: #08B99B;
    color: #FFFFFF;
    box-shadow: 0 0 0 1px #08B99B, 0 6px 15px rgba(8,185,155,.2);
}
.package-info {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 15px;
    border-top: 1px solid #EAF1EC;
    padding-top: 28px;
    margin-top: 28px;
}
.package-info > div {
    padding: 18px 20px;
    background: #F8FBF9;
    border: 1px solid #EDF3EF;
    border-radius: 15px;
}
.package-info-label {
    color: #8A9D91;
    font-size: 11px;
    font-weight: 750;
    letter-spacing: .5px;
    margin-bottom: 9px;
}
.package-info-value {
    font-size: 15px;
    font-weight: 750;
    color: #234B38;
    overflow-wrap: anywhere;
}
.package-address {
    font-size: 14px;
    color: #234B38;
    line-height: 1.8;
    overflow-wrap: anywhere;
}
.package-card h2 {
    font-size: 22px;
    font-weight: 850;
    letter-spacing: -.6px;
    color: #183A2B;
    margin: 0;
}
.package-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    background: #08B99B;
    color: #FFFFFF !important;
    font-size: 14px;
    font-weight: 800;
    padding: 15px 24px;
    border-radius: 13px;
    margin-top: 28px;
    box-shadow: 0 7px 17px rgba(8,185,155,.16);
    transition: .2s ease;
}
.package-button:hover {
    background: #079C83;
    transform: translateY(-2px);
}
@media(max-width:600px) {
    .package-page {
        padding: 24px 13px 45px;
    }
    .package-card {
        padding: 23px 17px;
        border-radius: 20px;
        margin-bottom: 16px;
    }
    .package-code {
        font-size: 19px;
    }
    .package-status-title {
        font-size: 25px;
        margin-top: 28px;
    }
    .package-progress {
        gap: 3px;
        margin: 30px 0 24px;
    }
    .package-progress:before {
        top: 17px;
    }
    .package-dot {
        width: 36px;
        height: 36px;
        font-size: 12px;
        margin-bottom: 9px;
    }
    .package-step {
        font-size: 10px;
    }
    .package-info {
        grid-template-columns: 1fr 1fr;
        gap: 10px;
        padding-top: 20px;
        margin-top: 20px;
    }
    .package-info > div {
        padding: 14px 12px;
        border-radius: 12px;
    }
    .package-info-value,
    .package-address {
        font-size: 13px;
    }
    .package-card h2 {
        font-size: 19px;
    }
    .package-button {
        width: 100%;
        margin-top: 24px;
    }
}
</style>

<section class="package-page">
    <div class="package-card">
        <div class="package-top">
            <div>
                <div class="package-label">NOMOR PESANAN</div>
                <div class="package-code"><?= e($order['order_number']) ?></div>
            </div>
            <div class="package-badge"><?= e($statusLabel) ?></div>
        </div>

        <h1 class="package-status-title">Status Paket</h1>
        <p class="package-muted">
            Pantau perjalanan pesanan kamu melalui informasi pengiriman di bawah ini.
        </p>

        <div class="package-progress">
            <div class="package-step <?= $currentStep >= 1 ? 'active' : '' ?>">
                <div class="package-dot">1</div>
                Pesanan dibuat
            </div>
            <div class="package-step <?= $currentStep >= 2 ? 'active' : '' ?>">
                <div class="package-dot">2</div>
                Dikemas
            </div>
            <div class="package-step <?= $currentStep >= 3 ? 'active' : '' ?>">
                <div class="package-dot">3</div>
                Dikirim
            </div>
            <div class="package-step <?= $currentStep >= 4 ? 'active' : '' ?>">
                <div class="package-dot">4</div>
                Terkirim
            </div>
        </div>

        <div class="package-info">
            <div>
                <div class="package-info-label">Kurir</div>
                <div class="package-info-value">
                    <?= e($shipment['courier'] ?: 'Belum ditentukan') ?>
                </div>
            </div>
            <div>
                <div class="package-info-label">Nomor resi</div>
                <div class="package-info-value">
                    <?= e($shipment['tracking_number'] ?: 'Belum tersedia') ?>
                </div>
            </div>
            <div>
                <div class="package-info-label">Tanggal dikirim</div>
                <div class="package-info-value">
                    <?= e($formatDate($shipment['shipped_at'] ?? null)) ?>
                </div>
            </div>
            <div>
                <div class="package-info-label">Estimasi tiba</div>
                <div class="package-info-value">
                    <?= e($formatDate($shipment['estimated_arrival'] ?? null)) ?>
                </div>
            </div>
            <div>
                <div class="package-info-label">Tanggal diterima</div>
                <div class="package-info-value">
                    <?= e($formatDate($shipment['completed_at'] ?? null)) ?>
                </div>
            </div>
        </div>

        <?php if (!empty($shipment['notes'])): ?>
            <div class="package-info">
                <div>
                    <div class="package-info-label">Catatan pengiriman</div>
                    <div class="package-address"><?= e($shipment['notes']) ?></div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="package-card">
        <h2>Informasi Penerima</h2>
        <div class="package-info">
            <div>
                <div class="package-info-label">Nama penerima</div>
                <div class="package-info-value"><?= e($order['recipient_name']) ?></div>
            </div>
            <div>
                <div class="package-info-label">Nomor telepon</div>
                <div class="package-info-value"><?= e($order['recipient_phone']) ?></div>
            </div>
        </div>
        <div style="margin-top:20px">
            <div class="package-info-label">Alamat pengiriman</div>
            <div class="package-address"><?= nl2br(e($order['shipping_address'])) ?></div>
        </div>

        <a class="package-button" href="<?= e(url('pesanan-saya')) ?>">
            Kembali ke Pesanan Saya
        </a>
    </div>
</section>