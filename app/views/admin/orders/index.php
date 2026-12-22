<?php
declare(strict_types=1);

$result = $_GET['result'] ?? '';
$messages = [
    'verified' => 'Pembayaran berhasil diverifikasi dan order ditandai lunas.',
    'csrf' => 'Token keamanan tidak valid. Coba ulangi.',
    'invalid' => 'ID order tidak valid.',
    'failed' => 'Verifikasi gagal. Periksa status invoice lalu coba kembali.',
];

function adminOrderStatusLabel(string $status): string
{
    return match ($status) {
        'pending' => 'Menunggu pembayaran',
        'paid' => 'Lunas',
        'cancelled' => 'Dibatalkan',
        'awaiting_verification' => 'Menunggu verifikasi',
        'failed' => 'Gagal',
        default => $status,
    };
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi Pesanan | LabStock</title>
    <?php if ($result === ''): ?>
        <meta http-equiv="refresh" content="8">
    <?php endif; ?>
    <link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
</head>
<body>
<main class="page-container">
    <header class="page-header">
        <div>
            <h1>Pesanan Customer</h1>
            <p>Daftar invoice dan verifikasi pembayaran QRIS.</p>
        </div>
        <nav class="top-nav">
            <a class="top-nav-link" href="<?= e(url('dashboard')) ?>">Dashboard</a>
            <a class="top-nav-link" href="<?= e(url('admin/users')) ?>">Manajemen User</a>
            <a class="top-nav-link" href="<?= e(url('admin/items/create')) ?>">Manajemen Barang</a>
        </nav>
    </header>

    <?php if (isset($messages[$result])): ?>
        <div class="alert alert-info" role="status">
            <?= e($messages[$result]) ?>
        </div>
    <?php endif; ?>

    <section class="card">
        <div class="card-header">
            <h2>Daftar Invoice</h2>
            <p>Menampilkan maksimal 200 pesanan terbaru.</p>
        </div>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                <tr>
                    <th>Invoice</th>
                    <th>Customer</th>
                    <th>Pengiriman</th>
                    <th>Jenis</th>
                    <th>Item</th>
                    <th>Total</th>
                    <th>Pembayaran</th>
                    <th>Jatuh Tempo</th>
                    <th>QR Scan</th>
                    <th>Aksi</th>
                </tr>
                </thead>
                <tbody>
                <?php if (empty($orders)): ?>
                    <tr>
                        <td colspan="10">Belum ada pesanan customer.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td>
                                <strong><?= e($order['order_number']) ?></strong>
                                <small><?= e($order['created_at']) ?></small>
                            </td>
                            <td>
                                <?= e($order['customer_name']) ?>
                                <small><?= e($order['customer_email']) ?></small>
                            </td>
                            <td>
                                <strong><?= e($order['recipient_name']) ?></strong>
                                <small><?= e($order['recipient_phone']) ?></small>
                                <small><?= nl2br(e($order['shipping_address'])) ?></small>
                            </td>
                            <td><?= e(ucfirst($order['order_type'])) ?></td>
                            <td><?= e((string) $order['item_count']) ?> jenis</td>
                            <td>Rp <?= e(number_format((float) $order['total'], 0, ',', '.')) ?></td>
                            <td>
                                <?= e(adminOrderStatusLabel($order['payment_status'] ?? 'unknown')) ?>
                                <small><?= e(adminOrderStatusLabel($order['order_status'])) ?></small>
                            </td>
                            <td><?= e($order['payment_due_at'] ?? '-') ?></td>
                            <td>
                                <?php if (!empty($order['qr_scanned_at'])): ?>
                                    <strong>Sudah dipindai</strong>
                                    <small><?= e($order['qr_scanned_at']) ?></small>
                                <?php else: ?>
                                    <span>Belum dipindai</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (
                                    $order['order_status'] === 'pending'
                                    && $order['payment_status'] === 'awaiting_verification'
                                    && !empty($order['payment_due_at'])
                                    && strtotime($order['payment_due_at']) > time()
                                ): ?>
                                    <form method="POST" action="<?= e(url('admin/orders/verify')) ?>">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="order_id" value="<?= e((string) $order['id']) ?>">
                                        <button class="button button-primary" type="submit">
                                            Verifikasi Lunas
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span>-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
</body>
</html>
