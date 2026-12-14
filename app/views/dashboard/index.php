<?php

declare(strict_types=1);

$conditionLabels = [
    'baik' => 'Baik',
    'rusak_ringan' => 'Rusak ringan',
    'rusak_berat' => 'Rusak berat',
];

$transactionLabels = [
    'stock_in' => 'Barang masuk',
    'stock_out' => 'Barang keluar',
    'adjustment' => 'Penyesuaian',
];

$queryParameters = array_filter(
    [
        'q' => $search,
        'category' => $categoryId,
        'condition' => $condition,
    ],
    static fn ($value): bool => $value !== null && $value !== ''
);

$attentionItems = array_values(array_filter(
    $items,
    static fn (array $item): bool =>
        (int) $item['quantity'] <= (int) $item['minimum_stock']
        || in_array($item['condition_status'], ['rusak_ringan', 'rusak_berat'], true)
));

$goodItems = max(0, $totalItems - $damagedItems);
$goodPercent = $totalItems > 0
    ? (int) round(($goodItems / $totalItems) * 100)
    : 0;
$damagedPercent = $totalItems > 0
    ? (int) round(($damagedItems / $totalItems) * 100)
    : 0;

$selectedLow = $selectedItem !== null
    && (int) $selectedItem['quantity'] <= (int) $selectedItem['minimum_stock'];
$selectedQuantity = (int) ($selectedItem['quantity'] ?? 0);
$selectedMinimum = (int) ($selectedItem['minimum_stock'] ?? 0);
$stockPercent = $selectedMinimum > 0
    ? min(100, (int) round(($selectedQuantity / $selectedMinimum) * 100))
    : ($selectedQuantity > 0 ? 100 : 0);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f2f3f3">
    <title>Ikhtisar Inventaris â€” LabStock</title>
    <link rel="stylesheet" href="<?= e(url('css/design-system.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('css/dashboard.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('css/enterprise.css')) ?>">
    <script src="<?= e(url('js/theme.js')) ?>" defer></script>
    <link rel="stylesheet" href="<?= e(url('css/tailwind.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('css/apple-ui.css')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('css/typography.css')) ?>">
</head>
<body>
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
            <a class="nav-link" href="<?= e(url('/')) ?>">Home</a>
            <a class="nav-link active" href="<?= e(url('dashboard')) ?>">Ikhtisar</a>
            <a class="nav-link" href="#inventory">Inventaris</a>
            <a class="nav-link" href="#categories">Kategori</a>
            <?php if (in_array($user->role, ['admin', 'petugas'], true)): ?>
<a class="nav-link" href="<?= e(url('transactions')) ?>">Transaksi</a>
<?php endif; ?>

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
                <a class="top-nav-link" href="<?= e(url('/')) ?>">Home</a>
                <a class="top-nav-link active" href="<?= e(url('dashboard')) ?>">Ikhtisar</a>
                <a class="top-nav-link" href="#inventory">Inventaris</a>
                <?php if (in_array($user->role, ['admin', 'petugas'], true)): ?>
<a class="top-nav-link" href="<?= e(url('transactions')) ?>">Transaksi</a>
<?php endif; ?>
                <?php if ($user->role === 'admin'): ?>
                    <a class="top-nav-link" href="<?= e(url('admin/users')) ?>">Manajemen user</a>
                <?php endif; ?>
            </nav>
            <form class="top-search" method="GET" action="<?= e(url()) ?>#inventory">
                <?php if ($categoryId !== null): ?>
                    <input type="hidden" name="category" value="<?= (int) $categoryId ?>">
                <?php endif; ?>
                <?php if ($condition !== ''): ?>
                    <input type="hidden" name="condition" value="<?= e($condition) ?>">
                <?php endif; ?>
                <label class="visually-hidden" for="top-search">Cari barang inventaris</label>
                <input id="top-search" type="search" name="q" value="<?= e($search) ?>" placeholder="Cari nama atau kode barang">
                <button type="submit">Cari</button>
            </form>
            <div class="topbar-actions">
                <span class="today-label"><?= e(date('d M Y')) ?></span>
                <button
                    class="theme-toggle"
                    id="theme-toggle"
                    type="button"
                    aria-label="Aktifkan dark mode"
                    aria-pressed="false"
                >
                    <span class="theme-toggle-icon" aria-hidden="true">â—</span>
                    <span class="theme-toggle-label">Tampilan</span>
                </button>
            </div>
        </header>

        <div class="page-content">
            <section class="page-heading">
                <div>
                    <p class="eyebrow">OVERVIEW / LABSTOCK</p>
                    <h1>Ikhtisar sistem</h1>
                    <p class="page-description">Status inventaris dan aktivitas laboratorium.</p>
                </div>
                <?php if ($user->role === 'admin'): ?>
                    <a class="button button-primary" href="<?= e(url('admin/items/create')) ?>">Tambah barang</a>
                <?php endif; ?>
            </section>

            <?php if ($flashSuccess ?? null): ?>
                <div class="flash-success" role="status"><?= e($flashSuccess) ?></div>
            <?php endif; ?>

            <section class="summary-grid" aria-label="Statistik inventaris">
                <article class="summary-card">
                    <span class="summary-label">Total barang</span>
                    <strong><?= number_format($totalItems) ?></strong>
                    <small>Terdaftar di inventaris</small>
                </article>
                <article class="summary-card summary-warning">
                    <span class="summary-label">Stok minimum</span>
                    <strong><?= number_format($lowStock) ?></strong>
                    <small>Perlu pemeriksaan stok</small>
                </article>
                <article class="summary-card summary-danger">
                    <span class="summary-label">Kondisi rusak</span>
                    <strong><?= number_format($damagedItems) ?></strong>
                    <small>Rusak ringan atau berat</small>
                </article>
                <article class="summary-card">
                    <span class="summary-label">Total transaksi</span>
                    <strong><?= number_format($totalTransactions) ?></strong>
                    <small>Catatan pergerakan barang</small>
                </article>
            </section>

            <section class="overview-grid">
                <article class="panel health-panel">
                    <div class="panel-heading">
                        <div>
                            <p class="eyebrow">KONDISI BARANG</p>
                            <h2>Kondisi inventaris</h2>
                        </div>
                        <span class="muted-caption"><?= number_format($totalItems) ?> barang</span>
                    </div>

                    <div class="health-row">
                        <div class="health-label">
                            <span>Baik</span>
                            <strong><?= number_format($goodItems) ?></strong>
                        </div>
                        <progress class="meter meter-good" value="<?= $goodPercent ?>" max="100"><?= $goodPercent ?>%</progress>
                        <small><?= $goodPercent ?>% dari total barang</small>
                    </div>
                    <div class="health-row health-damaged">
                        <div class="health-label">
                            <span>Rusak ringan / berat</span>
                            <strong><?= number_format($damagedItems) ?></strong>
                        </div>
                        <progress class="meter meter-damaged" value="<?= $damagedPercent ?>" max="100"><?= $damagedPercent ?>%</progress>
                        <small><?= $damagedPercent ?>% dari total barang</small>
                    </div>
                    <div class="health-foot">
                        <span>Stok pada atau di bawah minimum</span>
                        <strong><?= number_format($lowStock) ?> barang</strong>
                    </div>
                </article>

                <article class="panel activity-panel" id="activity">
                    <div class="panel-heading">
                        <div>
                            <p class="eyebrow">PERGERAKAN TERAKHIR</p>
                            <h2>Transaksi terbaru</h2>
                        </div>
                        <span class="muted-caption">5 terakhir</span>
                    </div>

                    <?php if ($transactions === []): ?>
                        <p class="empty-note">Belum ada transaksi yang tercatat.</p>
                    <?php else: ?>
                        <div class="table-scroll">
                            <table class="activity-table">
                                <thead>
                                    <tr>
                                        <th>Jenis</th>
                                        <th>Barang</th>
                                        <th>Jumlah</th>
                                        <th>Waktu</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($transactions as $transaction): ?>
                                    <tr>
                                        <td>
                                            <span class="transaction-type transaction-<?= e($transaction['transaction_type']) ?>">
                                                <?= e($transactionLabels[$transaction['transaction_type']] ?? $transaction['transaction_type']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <strong><?= e($transaction['item_name'] ?? 'Barang tidak tersedia') ?></strong>
                                            <small><?= e($transaction['item_code'] ?? 'â€”') ?></small>
                                        </td>
                                        <td><?= number_format((int) $transaction['quantity']) ?></td>
                                        <td>
                                            <time datetime="<?= e(date(DATE_ATOM, strtotime($transaction['created_at']))) ?>">
                                                <?= e(date('d/m H:i', strtotime($transaction['created_at']))) ?>
                                            </time>
                                            <small><?= e($transaction['user_name'] ?? 'Pengguna tidak tersedia') ?></small>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </article>
            </section>

            <section class="lower-grid">
                <article class="panel attention-panel" id="attention">
                    <div class="panel-heading">
                        <div>
                            <p class="eyebrow">TINDAK LANJUT</p>
                            <h2>Barang perlu diperiksa</h2>
                            <p class="section-note">
                                <?= number_format(count($attentionItems)) ?> barang pada halaman ini memiliki stok minimum atau kondisi rusak.
                            </p>
                        </div>
                        <a class="quiet-link" href="#inventory">Daftar barang</a>
                    </div>

                    <?php if ($attentionItems === []): ?>
                        <p class="empty-note">
                            <?= $items === []
                                ? 'Belum ada data barang untuk ditinjau.'
                                : 'Tidak ada barang yang perlu diperiksa pada halaman ini.' ?>
                        </p>
                    <?php else: ?>
                        <div class="table-scroll">
                            <table class="attention-table">
                                <thead>
                                    <tr>
                                        <th>Barang</th>
                                        <th>Stok</th>
                                        <th>Catatan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach (array_slice($attentionItems, 0, 5) as $item): ?>
                                    <?php
                                    $isLow = (int) $item['quantity'] <= (int) $item['minimum_stock'];
                                    $itemUrl = url() . '?' . http_build_query(
                                        array_merge($queryParameters, [
                                            'item' => (int) $item['id'],
                                            'page' => $page,
                                        ])
                                    ) . '#inventory';
                                    ?>
                                    <tr>
                                        <td>
                                            <a class="item-link" href="<?= e($itemUrl) ?>">
                                                <strong><?= e($item['name']) ?></strong>
                                                <small><?= e($item['item_code']) ?></small>
                                            </a>
                                        </td>
                                        <td>
                                            <strong class="<?= $isLow ? 'stock-low' : '' ?>">
                                                <?= number_format((int) $item['quantity']) ?>
                                            </strong>
                                            <small class="table-subtext">Minimum <?= number_format((int) $item['minimum_stock']) ?></small>
                                        </td>
                                        <td>
                                            <?php if ($isLow): ?>
                                                <span class="status status-warning">Stok minimum</span>
                                            <?php endif; ?>
                                            <?php if (in_array($item['condition_status'], ['rusak_ringan', 'rusak_berat'], true)): ?>
                                                <span class="status status-danger"><?= e($conditionLabels[$item['condition_status']]) ?></span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </article>

                <article class="panel categories-panel" id="categories">
                    <div class="panel-heading">
                        <div>
                            <p class="eyebrow">KLASIFIKASI</p>
                            <h2>Kategori inventaris</h2>
                        </div>
                        <span class="muted-caption"><?= number_format($totalCategories) ?> kategori</span>
                    </div>
                    <?php if ($categories === []): ?>
                        <p class="empty-note">Belum ada kategori yang terdaftar.</p>
                    <?php else: ?>
                        <ul class="category-list">
                            <?php foreach ($categories as $categoryOption): ?>
                                <?php
                                $categoryUrl = url() . '?' . http_build_query(
                                    array_merge($queryParameters, [
                                        'category' => (int) $categoryOption['id'],
                                        'page' => 1,
                                    ])
                                ) . '#inventory';
                                ?>
                                <li>
                                    <a href="<?= e($categoryUrl) ?>">
                                        <span><?= e($categoryOption['name']) ?></span>
                                        <span aria-hidden="true">â€º</span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </article>
            </section>

            <section class="panel inventory-panel" id="inventory">
                <div class="panel-heading inventory-heading">
                    <div>
                        <p class="eyebrow">DATA BARANG</p>
                        <h2>Daftar inventaris</h2>
                    </div>
                    <span class="muted-caption"><?= number_format($filteredItems) ?> hasil</span>
                </div>

                <form class="filter-bar" method="GET" action="<?= e(url()) ?>#inventory">
                    <label class="search-control">
                        <span class="visually-hidden">Cari nama atau kode barang</span>
                        <input type="search" name="q" value="<?= e($search) ?>" placeholder="Cari nama atau kode barang">
                    </label>
                    <label>
                        <span class="visually-hidden">Filter kategori</span>
                        <select name="category">
                            <option value="">Semua kategori</option>
                            <?php foreach ($categories as $categoryOption): ?>
                                <option
                                    value="<?= (int) $categoryOption['id'] ?>"
                                    <?= $categoryId === (int) $categoryOption['id'] ? 'selected' : '' ?>
                                >
                                    <?= e($categoryOption['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>
                        <span class="visually-hidden">Filter kondisi</span>
                        <select name="condition">
                            <option value="">Semua kondisi</option>
                            <?php foreach ($conditionLabels as $key => $label): ?>
                                <option value="<?= e($key) ?>" <?= $condition === $key ? 'selected' : '' ?>>
                                    <?= e($label) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <button class="button button-primary" type="submit">Terapkan</button>
                    <?php if ($queryParameters !== []): ?>
                        <a class="reset-link" href="<?= e(url()) ?>#inventory">Reset</a>
                    <?php endif; ?>
                </form>

                <div class="table-scroll">
                    <table class="inventory-table">
                        <thead>
                            <tr>
                                <th class="number-column">No.</th>
                                <th>Nama barang</th>
                                <th>Kategori</th>
                                <th>Lokasi</th>
                                <th>Stok</th>
                                <th>Kondisi</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($items === []): ?>
                            <tr>
                                <td colspan="<?= $user->role === 'admin' ? 8 : 7 ?>">
                                    <div class="empty-note table-empty">
                                        <?= $filteredItems === 0 && $search === '' && $categoryId === null && $condition === ''
                                            ? 'Belum ada barang terdaftar.'
                                            : 'Barang tidak ditemukan. Ubah pencarian atau filter.' ?>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($items as $index => $item): ?>
                                <?php
                                $isLow = (int) $item['quantity'] <= (int) $item['minimum_stock'];
                                $isSelected = $selectedItem !== null
                                    && (int) $selectedItem['id'] === (int) $item['id'];
                                $itemUrl = url() . '?' . http_build_query(
                                    array_merge($queryParameters, [
                                        'item' => (int) $item['id'],
                                        'page' => $page,
                                    ])
                                ) . '#inventory';
                                ?>
                                <tr class="<?= $isSelected ? 'selected-row' : '' ?>">
                                    <td class="number-column"><?= $offset + $index + 1 ?></td>
                                    <td>
                                        <a class="item-link" href="<?= e($itemUrl) ?>">
                                            <strong><?= e($item['name']) ?></strong>
                                            <small><?= e($item['item_code']) ?></small>
                                        </a>
                                    </td>
                                    <td><?= e($item['category_name'] ?? 'Tanpa kategori') ?></td>
                                    <td><?= e($item['location'] ?: 'â€”') ?></td>
                                    <td>
                                        <strong class="<?= $isLow ? 'stock-low' : '' ?>">
                                            <?= number_format((int) $item['quantity']) ?>
                                        </strong>
                                        <small class="table-subtext">Minimum <?= number_format((int) $item['minimum_stock']) ?></small>
                                    </td>
                                    <td>
                                        <span class="status status-<?= e($item['condition_status']) ?>">
                                            <?= e($conditionLabels[$item['condition_status']] ?? $item['condition_status']) ?>
                                        </span>
                                    </td>
                                    <td class="inventory-actions">
                                        <a class="row-link" href="<?= e($itemUrl) ?>">Detail</a>
                                        <?php if ($user->role === 'admin'): ?>
                                            <a class="row-link" href="<?= e(url('admin/items/edit') . '?id=' . (int) $item['id']) ?>">Edit</a>
                                            <form method="POST" action="<?= e(url('admin/items/delete')) ?>" onsubmit="return confirm('Yakin ingin menghapus barang ini? Barang dengan riwayat transaksi tidak dapat dihapus.');">
                                                <?= Csrf::field() ?>
                                                <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                                <button class="row-link inventory-delete-link" type="submit">Hapus</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="table-footer">
                    <span>Menampilkan <?= count($items) ?> dari <?= number_format($filteredItems) ?> data</span>
                    <nav class="pagination" aria-label="Pagination">
                        <?php if ($page > 1): ?>
                            <a href="<?= e(url() . '?' . http_build_query(array_merge($queryParameters, ['page' => $page - 1])) . '#inventory') ?>">Sebelumnya</a>
                        <?php else: ?>
                            <span class="page-disabled">Sebelumnya</span>
                        <?php endif; ?>
                        <strong><?= $page ?> / <?= $totalPages ?></strong>
                        <?php if ($page < $totalPages): ?>
                            <a href="<?= e(url() . '?' . http_build_query(array_merge($queryParameters, ['page' => $page + 1])) . '#inventory') ?>">Berikutnya</a>
                        <?php else: ?>
                            <span class="page-disabled">Berikutnya</span>
                        <?php endif; ?>
                    </nav>
                </div>
            </section>

            <?php if ($selectedItem !== null): ?>
                <section class="panel selected-item-panel" aria-label="Detail barang terpilih">
                    <div class="panel-heading">
                        <div>
                            <p class="eyebrow">DETAIL BARANG</p>
                            <h2><?= e($selectedItem['name']) ?></h2>
                        </div>
                        <a class="quiet-link" href="<?= e(url() . '?' . http_build_query($queryParameters)) ?>#inventory">Tutup detail</a>
                    </div>
                    <div class="selected-item-grid">
                        <span>Kode<strong><?= e($selectedItem['item_code']) ?></strong></span>
                        <span>Kategori<strong><?= e($selectedItem['category_name'] ?? 'Tanpa kategori') ?></strong></span>
                        <span>Lokasi<strong><?= e($selectedItem['location'] ?: 'â€”') ?></strong></span>
                        <span>Stok<strong><?= number_format($selectedQuantity) ?> / minimum <?= number_format($selectedMinimum) ?></strong></span>
                        <span>Kondisi<strong><?= e($conditionLabels[$selectedItem['condition_status']] ?? $selectedItem['condition_status']) ?></strong></span>
                    </div>
                    <?php if (!empty($selectedItem['description'])): ?>
                        <p class="item-description"><?= nl2br(e($selectedItem['description'])) ?></p>
                    <?php endif; ?>
                    <progress
                        class="stock-meter <?= $selectedLow ? 'meter-low' : '' ?>"
                        value="<?= $stockPercent ?>"
                        max="100"
                        aria-label="Perbandingan stok terhadap batas minimum"
                    ><?= $stockPercent ?>%</progress>
                    <p class="meter-caption">
                        <?= $selectedLow
                            ? 'Stok berada pada atau di bawah batas minimum.'
                            : 'Stok berada di atas batas minimum.' ?>
                    </p>
                </section>
            <?php endif; ?>

            <footer class="app-footer">
                <span>LabStock Â· Sistem Inventaris Laboratorium</span>
                <span><?= date('Y') ?></span>
            </footer>
        </div>
    </main>
</div>
</body>
</html>
