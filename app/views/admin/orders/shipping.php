<?php
declare(strict_types=1);

$result = $_GET['result'] ?? '';
$messages = [
    'saved' => 'Informasi pengiriman berhasil disimpan.',
    'csrf' => 'Token keamanan tidak valid.',
    'invalid' => 'Data pengiriman tidak valid.',
    'tracking' => 'Kurir dan nomor resi wajib diisi saat pesanan dikirim.',
    'date' => 'Format estimasi tanggal tidak valid.',
    'notready' => 'Pesanan belum lunas atau belum memenuhi syarat perubahan status.',
    'failed' => 'Gagal menyimpan pengiriman. Periksa log aplikasi.',
];
$labels = ['packed' => 'Dikemas', 'shipped' => 'Dalam Pengiriman', 'completed' => 'Selesai'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Manajemen Pengiriman | LabStock</title>
<link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
<style>
.ship-admin{max-width:1250px;margin:30px auto;padding:0 18px}
.ship-admin-card{background:#fff;border:1px solid #e5ece9;border-radius:14px;padding:20px;margin:18px 0}
.ship-admin-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px}
.ship-admin label{display:block;font-weight:600;font-size:13px;margin-bottom:6px}
.ship-admin input,.ship-admin select,.ship-admin textarea{width:100%;padding:10px;border:1px solid #dce5e1;border-radius:8px;box-sizing:border-box}
.ship-admin textarea{min-height:65px}
.ship-admin button{background:#08b99b;color:white;border:0;padding:11px 17px;border-radius:8px;font-weight:700;cursor:pointer}
.ship-admin .muted{color:#87918f;font-size:13px}
.ship-alert{background:#e5f8f2;padding:12px 15px;border-radius:9px;margin:15px 0}
</style>
</head>
<body>
<main class="ship-admin">
<header>
<h1>Manajemen Pengiriman</h1>
<p class="muted">Perbarui status pengiriman hanya untuk pesanan yang sudah lunas.</p>
<a href="<?= e(url('admin/orders')) ?>">Kembali ke verifikasi pesanan</a>
</header>

<?php if (isset($messages[$result])): ?>
<div class="ship-alert"><?= e($messages[$result]) ?></div>
<?php endif; ?>

<?php foreach ($orders as $order): ?>
<?php
$status = $order['shipping_status'] ?? 'packed';
$eligible = $order['order_status'] === 'paid' && $order['payment_status'] === 'paid';
?>
<section class="ship-admin-card">
<h2><?= e($order['order_number']) ?></h2>
<p><strong><?= e($order['customer_name']) ?></strong> · Rp <?= e(number_format((float)$order['total'],0,',','.')) ?></p>
<p class="muted">
Pembayaran: <?= e($order['payment_status'] ?? 'unknown') ?> |
Status order: <?= e($order['order_status']) ?>
</p>
<p>
Penerima: <?= e($order['recipient_name']) ?> · <?= e($order['recipient_phone']) ?><br>
Alamat: <?= e($order['shipping_address']) ?>
</p>

<?php if (!$eligible): ?>
<p class="muted">Pengiriman belum dapat diperbarui. Pastikan pembayaran sudah lunas.</p>
<?php else: ?>
<form method="POST" action="<?= e(url('admin/orders/shipping/update')) ?>">
<?= Csrf::field() ?>
<input type="hidden" name="order_id" value="<?= e((string)$order['id']) ?>">

<div class="ship-admin-grid">
<div>
<label>Status pengiriman</label>
<select name="status" required>
<?php foreach ($labels as $value => $label): ?>
<option value="<?= e($value) ?>" <?= $status === $value ? 'selected' : '' ?>>
<?= e($label) ?>
</option>
<?php endforeach; ?>
</select>
</div>
<div>
<label>Kurir</label>
<input name="courier" maxlength="100" value="<?= e($order['courier'] ?? '') ?>" placeholder="Contoh: JNE, J&T, SiCepat">
</div>
<div>
<label>Nomor resi</label>
<input name="tracking_number" maxlength="100" value="<?= e($order['tracking_number'] ?? '') ?>" placeholder="Nomor resi">
</div>
<div>
<label>Estimasi tiba</label>
<input type="date" name="estimated_arrival" value="<?= e($order['estimated_arrival'] ?? '') ?>">
</div>
<div>
<label>Catatan</label>
<textarea name="notes" maxlength="500"><?= e($order['shipping_notes'] ?? '') ?></textarea>
</div>
</div>
<p><button type="submit">Simpan Pengiriman</button></p>
</form>
<?php endif; ?>
</section>
<?php endforeach; ?>

<?php if (!$orders): ?>
<p>Belum ada pesanan.</p>
<?php endif; ?>
</main>
</body>
</html>