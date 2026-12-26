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