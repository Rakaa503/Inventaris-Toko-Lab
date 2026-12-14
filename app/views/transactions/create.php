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
    <meta name="theme-color" content="#f2f3f3">
    <title>Catat Transaksi â€” LabStock</title>
    <link rel="stylesheet" href="<?= e(url('css/design-system.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('css/dashboard.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('css/enterprise.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('css/transactions.css')) ?>">
    <script src="<?= e(url('js/theme.js')) ?>" defer></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('css/typography.css')) ?>">
</head>
<body class="transaction-page">
<div class="app-shell" id="top">
    <aside class="sidebar">
        <a class="brand" href="<?= e(url()) ?>" aria-label="LabStock, dashboard">
            <span class="brand-mark">LS</span>
            <span class="brand-copy">
                <strong>LabStock</strong>
                <small>Administrasi laboratorium</small>
            </span>
        </a>

        <nav class="side-nav" aria-label="Navigasi utama">
            <span class="nav-caption">Workspace</span>
            <a class="nav-link" href="<?= e(url()) ?>">Ikhtisar</a>
            <a class="nav-link" href="<?= e(url()) ?>#inventory">Inventaris</a>
            <a class="nav-link" href="<?= e(url()) ?>#categories">Kategori</a>
            <a class="nav-link active" href="<?= e(url('transactions')) ?>">Transaksi</a>
            <?php if ($user->role === 'admin'): ?>
                <span class="nav-caption nav-caption-spaced">Administrasi</span>
                <a class="nav-link" href="<?= e(url('admin/users')) ?>">Manajemen user</a>
                <a class="nav-link" href="<?= e(url('admin/items/create')) ?>">Tambah barang</a>
            <?php endif; ?>
        </nav>

        <div class="sidebar-footer">
            <span class="user-initial"><?= e(strtoupper(substr($user->name, 0, 1))) ?></span>
            <span class="user-copy">
                <strong><?= e($user->name) ?></strong>
                <small><?= e(ucfirst($user->role)) ?></small>
            </span>
            <form action="<?= e(url('logout')) ?>" method="POST">
                <?= Csrf::field() ?>
                <button class="logout-button" type="submit" title="Keluar" aria-label="Keluar">Keluar</button>
            </form>
        </div>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <nav class="top-nav" aria-label="Navigasi halaman">
                <a class="top-nav-link" href="<?= e(url()) ?>">Ikhtisar</a>
                <a class="top-nav-link" href="<?= e(url()) ?>#inventory">Inventaris</a>
                <a class="top-nav-link active" href="<?= e(url('transactions')) ?>">Transaksi</a>
                <?php if ($user->role === 'admin'): ?>
                    <a class="top-nav-link" href="<?= e(url('admin/users')) ?>">Manajemen user</a>
                <?php endif; ?>
            </nav>
            <div class="topbar-actions">
                <span class="today-label"><?= e(date('d M Y')) ?></span>
                <button class="theme-toggle" id="theme-toggle" type="button" aria-label="Aktifkan dark mode" aria-pressed="false">
                    <span class="theme-toggle-icon" aria-hidden="true">â—</span>
                    <span class="theme-toggle-label">Tampilan</span>
                </button>
            </div>
        </header>

        <div class="page-content transaction-page-content">
            <section class="page-heading transaction-heading">
                <div>
                    <p class="eyebrow">ACTIVITY / LABSTOCK</p>
                    <h1>Catat transaksi</h1>
                    <p class="page-description">Kelola pergerakan stok inventaris laboratorium.</p>
                </div>
                <a class="button" href="<?= e(url('transactions')) ?>">Riwayat transaksi</a>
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
                                <?= e($item['item_code']) ?> â€” <?= e($item['name']) ?>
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
                        <span aria-hidden="true">â†’</span>
                    </button>
                </div>
            </form>
        </section>

        <aside class="context-panel">
            <div class="context-top">
                <span class="context-icon" aria-hidden="true">â†—</span>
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
                <strong id="summary-stock">â€”</strong>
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
        </div>
    </main>
</div>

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
            : 'â€”';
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