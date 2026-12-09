<?php

declare(strict_types=1);

$typeLabels = [
    'stock_in' => 'Barang masuk',
    'stock_out' => 'Barang keluar',
    'adjustment' => 'Penyesuaian',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ekspor transaksi — LabStock</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; color: #252b2e; background: #f2f3f3; font: 14px "Segoe UI", Arial, sans-serif; }
        .toolbar { max-width: 1100px; margin: 24px auto 12px; display: flex; justify-content: space-between; align-items: center; gap: 12px; }
        .toolbar a, .toolbar button { padding: 9px 14px; border: 1px solid #c9d0d1; border-radius: 4px; background: #fff; color: #252b2e; font: inherit; text-decoration: none; cursor: pointer; }
        .toolbar button { border-color: #315d5a; background: #315d5a; color: #fff; }
        .report { max-width: 1100px; margin: 0 auto 32px; padding: 32px; background: #fff; }
        .report-header { display: flex; justify-content: space-between; gap: 20px; padding-bottom: 20px; border-bottom: 2px solid #315d5a; }
        .report-header h1 { margin: 0 0 6px; font-size: 24px; }
        .report-header p, .report-meta { margin: 0; color: #687278; }
        .report-meta { text-align: right; line-height: 1.7; }
        table { width: 100%; margin-top: 20px; border-collapse: collapse; text-align: left; }
        th, td { padding: 9px 8px; border-bottom: 1px solid #dce1e2; vertical-align: top; }
        th { background: #f2f5f4; color: #4a565a; font-size: 11px; text-transform: uppercase; }
        td { font-size: 12px; }
        .quantity { text-align: right; font-variant-numeric: tabular-nums; }
        .report-footer { margin-top: 18px; color: #687278; font-size: 11px; }
        @media print {
            @page { size: landscape; margin: 14mm; }
            body { background: #fff; }
            .toolbar { display: none; }
            .report { max-width: none; margin: 0; padding: 0; }
            thead { display: table-header-group; }
            tr { break-inside: avoid; }
        }
        @media (max-width: 760px) {
            .toolbar, .report { margin-right: 12px; margin-left: 12px; }
            .report { padding: 18px; overflow-x: auto; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="<?= e(url('transactions')) ?>">Kembali ke transaksi</a>
        <button type="button" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>
    <main class="report">
        <header class="report-header">
            <div>
                <h1>Riwayat transaksi inventaris</h1>
                <p>LabStock · Administrasi laboratorium</p>
            </div>
            <div class="report-meta">
                <div>Diekspor: <?= e($exportedAt) ?></div>
                <div>Dicatat oleh: <?= e($user->name) ?></div>
            </div>
        </header>
        <table>
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Kode barang</th>
                    <th>Nama barang</th>
                    <th>Jenis transaksi</th>
                    <th class="quantity">Jumlah</th>
                    <?php if ($user->role === 'admin'): ?>
                        <th>Petugas</th>
                    <?php endif; ?>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($transactions === []): ?>
                    <tr>
                        <td colspan="<?= $user->role === 'admin' ? 7 : 6 ?>">Belum ada transaksi untuk diekspor.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($transactions as $transaction): ?>
                        <tr>
                            <td><?= e(date('d M Y, H:i', strtotime($transaction['created_at']))) ?></td>
                            <td><?= e($transaction['item_code'] ?? '-') ?></td>
                            <td><?= e($transaction['item_name'] ?? 'Barang tidak tersedia') ?></td>
                            <td><?= e($typeLabels[$transaction['transaction_type']] ?? 'Lainnya') ?></td>
                            <td class="quantity"><?= number_format((int) $transaction['quantity']) ?></td>
                            <?php if ($user->role === 'admin'): ?>
                                <td><?= e($transaction['user_name'] ?? 'Tidak diketahui') ?></td>
                            <?php endif; ?>
                            <td><?= e($transaction['notes'] ?? '') ?: '—' ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        <p class="report-footer">Total <?= number_format(count($transactions)) ?> transaksi · Maksimal 200 catatan terbaru sesuai riwayat aplikasi.</p>
    </main>
    <script>
        window.addEventListener('load', () => window.print());
    </script>
</body>
</html>
