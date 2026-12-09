<?php
declare(strict_types=1);

$oldItemId = (string) ($old['item_id'] ?? '');
$oldType = (string) ($old['type'] ?? 'stock_in');
$oldQuantity = (string) ($old['quantity'] ?? '');
$oldNotes = (string) ($old['notes'] ?? '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f5f7">
    <title>Catat Transaksi — LabStock</title>
    <link rel="stylesheet" href="<?= e(url('css/design-system.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('css/transactions.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('css/apple-ui.css')) ?>">`r`n</head>
<body class="transaction-page">

<main class="workspace">

    <header class="app-header">
        <a class="brand" href="<?= e(url()) ?>">
            <span class="brand-mark">L</span>
            <span>LabStock</span>
        </a>

        <div class="header-right">
            <span class="header-context">Administrasi laboratorium</span>
            <div class="user-profile">
                <span class="user-avatar">
                    <?= e(strtoupper(substr($user->name, 0, 1))) ?>
                </span>
                <span class="user-details">
                    <strong><?= e($user->name) ?></strong>
                    <small><?= e(ucfirst($user->role)) ?></small>
                </span>
            </div>
        </div>
    </header>

    <div class="page-navigation">
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="<?= e(url()) ?>">Ikhtisar</a>
            <span class="breadcrumb-separator">/</span>
            <a href="<?= e(url('transactions')) ?>">Transaksi</a>
            <span class="breadcrumb-separator">/</span>
            <span class="breadcrumb-current">Catat transaksi</span>
        </nav>

        <a class="history-link" href="<?= e(url('transactions')) ?>">
            Riwayat transaksi
            <span aria-hidden="true">↗</span>
        </a>
    </div>

    <section class="page-intro">
        <div>
            <span class="section-kicker">INVENTORY MANAGEMENT</span>
            <h1>Catat transaksi<span>.</span></h1>
            <p>Kelola pergerakan stok inventaris laboratorium.</p>
        </div>
        <div class="intro-indicator">
            <span class="status-dot"></span>
            Sistem inventaris
        </div>
    </section>

    <?php if ($errors !== []): ?>
        <div class="transaction-alert" role="alert">
            <strong>Transaksi belum dapat disimpan</strong>
            <?php foreach ($errors as $error): ?>
                <p><?= e($error) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="transaction-layout">

        <section class="form-panel">
            <div class="panel-heading">
                <div>
                    <span class="panel-index">01</span>
                    <h2>Detail transaksi</h2>
                    <p>Lengkapi informasi pergerakan barang.</p>
                </div>
                <span class="required-note">* Wajib diisi</span>
            </div>

            <form class="transaction-form" method="POST" action="<?= e(url('transactions/create')) ?>">
                <?= Csrf::field() ?>

                <div class="form-section">
                    <label for="type">Jenis transaksi <span>*</span></label>
                    <select id="type" name="type" required>
                        <option value="stock_in" <?= $oldType === 'stock_in' ? 'selected' : '' ?>>
                            Barang masuk
                        </option>
                        <option value="stock_out" <?= $oldType === 'stock_out' ? 'selected' : '' ?>>
                            Barang keluar
                        </option>
                        <?php if ($user->role === 'admin'): ?>
                            <option value="adjustment" <?= $oldType === 'adjustment' ? 'selected' : '' ?>>
                                Penyesuaian stok
                            </option>
                        <?php endif; ?>
                    </select>
                    <p class="field-help" id="quantity-help">
                        Masukkan jumlah barang yang masuk atau keluar.
                    </p>
                </div>

                <div class="form-section">
                    <label for="item_id">Barang inventaris <span>*</span></label>
                    <select id="item_id" name="item_id" required>
                        <option value="">Pilih barang inventaris</option>
                        <?php foreach ($items as $item): ?>
                            <option
                                value="<?= (int) $item['id'] ?>"
                                data-stock="<?= (int) $item['quantity'] ?>"
                                <?= $oldItemId === (string) $item['id'] ? 'selected' : '' ?>
                            >
                                <?= e($item['item_code']) ?> — <?= e($item['name']) ?>
                                (Stok: <?= (int) $item['quantity'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-section">
                    <label for="quantity" id="quantity-label">Jumlah <span>*</span></label>
                    <div class="quantity-input-wrap">
                        <input
                            id="quantity"
                            name="quantity"
                            type="number"
                            min="1"
                            step="1"
                            value="<?= e($oldQuantity) ?>"
                            placeholder="0"
                            required
                        >
                        <span class="quantity-unit">Unit</span>
                    </div>
                </div>

                <div class="form-section">
                    <div class="label-row">
                        <label for="notes">Catatan</label>
                        <span class="optional-label">Opsional</span>
                    </div>
                    <textarea
                        id="notes"
                        name="notes"
                        rows="3"
                        maxlength="500"
                        placeholder="Tambahkan keterangan transaksi..."
                    ><?= e($oldNotes) ?></textarea>
                    <p class="field-help">Maksimal 500 karakter.</p>
                </div>

                <div class="form-actions">
                    <a class="cancel-button" href="<?= e(url('transactions')) ?>">Batal</a>
                    <button class="submit-button" type="submit">
                        Simpan transaksi
                        <span aria-hidden="true">→</span>
                    </button>
                </div>
            </form>
        </section>

        <aside class="context-panel">
            <div class="context-top">
                <span class="context-icon" aria-hidden="true">↗</span>
                <span class="context-caption">RINGKASAN</span>
            </div>

            <h2>Pergerakan stok</h2>
            <p class="context-description">
                Pastikan barang dan jumlah yang dimasukkan sudah sesuai sebelum menyimpan transaksi.
            </p>

            <div class="context-divider"></div>

            <div class="summary-item">
                <span>Jenis aktivitas</span>
                <strong id="summary-type">Barang masuk</strong>
            </div>

            <div class="summary-item">
                <span>Barang dipilih</span>
                <strong id="summary-item">Belum dipilih</strong>
            </div>

            <div class="summary-item">
                <span>Stok saat ini</span>
                <strong id="summary-stock">—</strong>
            </div>

            <div class="context-note">
                <span class="note-icon">i</span>
                <p>
                    Setiap transaksi akan dicatat bersama akun petugas yang sedang masuk.
                    Perubahan stok disimpan secara bersamaan dengan riwayat transaksi.
                </p>
            </div>

            <div class="context-bottom">
                <span class="context-bottom-dot"></span>
                LabStock Inventory System
            </div>
        </aside>

    </div>

    <footer class="app-footer">
        <span>LabStock</span>
        <span>Inventory Management System</span>
    </footer>

</main>

<script>
(() => {
    const type = document.getElementById('type');
    const quantity = document.getElementById('quantity');
    const label = document.getElementById('quantity-label');
    const help = document.getElementById('quantity-help');
    const item = document.getElementById('item_id');

    const summaryType = document.getElementById('summary-type');
    const summaryItem = document.getElementById('summary-item');
    const summaryStock = document.getElementById('summary-stock');

    function updateSummary() {
        const selected = item.selectedOptions[0];
        const stock = selected?.dataset.stock;

        summaryType.textContent = type.value === 'stock_in'
            ? 'Barang masuk'
            : type.value === 'stock_out'
                ? 'Barang keluar'
                : 'Penyesuaian stok';

        summaryItem.textContent = item.value
            ? selected.textContent.trim().split(' (Stok:')[0]
            : 'Belum dipilih';

        summaryStock.textContent = stock !== undefined
            ? `${stock} Unit`
            : '—';
    }

    function updateQuantityField() {
        const adjustment = type.value === 'adjustment';

        label.innerHTML = adjustment
            ? 'Jumlah stok akhir <span>*</span>'
            : 'Jumlah <span>*</span>';

        quantity.min = adjustment ? '0' : '1';

        help.textContent = adjustment
            ? 'Masukkan jumlah stok akhir yang benar. Nilai 0 diperbolehkan.'
            : 'Masukkan jumlah barang yang masuk atau keluar.';

        if (adjustment && quantity.value === '') {
            quantity.value = item.selectedOptions[0]?.dataset.stock ?? '0';
        }

        updateSummary();
    }

    type.addEventListener('change', updateQuantityField);
    item.addEventListener('change', updateSummary);

    updateQuantityField();
})();
</script>

</body>
</html>