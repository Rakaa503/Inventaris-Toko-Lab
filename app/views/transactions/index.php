<?php
declare(strict_types=1);

$isAdmin = $user->role === 'admin';

$tableRows = array_map(static function (array $transaction): array {
    $timestamp = strtotime((string) ($transaction['created_at'] ?? ''));

    return [
        'id' => (int) ($transaction['id'] ?? 0),
        'itemName' => (string) ($transaction['item_name'] ?? 'Barang tidak diketahui'),
        'itemCode' => (string) ($transaction['item_code'] ?? '-'),
        'type' => (string) ($transaction['transaction_type'] ?? ''),
        'typeLabel' => match ($transaction['transaction_type'] ?? '') {
            'stock_in' => 'Barang masuk',
            'stock_out' => 'Barang keluar',
            'adjustment' => 'Penyesuaian',
            default => 'Lainnya',
        },
        'quantity' => (int) ($transaction['quantity'] ?? 0),
        'notes' => (string) ($transaction['notes'] ?? ''),
        'userName' => (string) ($transaction['user_name'] ?? 'Tidak diketahui'),
        'timestamp' => $timestamp ?: 0,
        'dateLabel' => $timestamp ? date('d M Y, H:i', $timestamp) : '-',
    ];
}, $transactions);

$jsonRows = json_encode(
    $tableRows,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
        | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f2f3f3">
    <title>Riwayat Transaksi â€” LabStock</title>
    <link rel="stylesheet" href="<?= e(url('css/design-system.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('css/dashboard.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('css/enterprise.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('css/transactions.css')) ?>">
    <script src="<?= e(url('js/theme.js')) ?>" defer></script>
    <script defer src="<?= e(url('js/vendor/alpine.min.js')) ?>"></script>
    <script src="<?= e(url('js/vendor/lucide.min.js')) ?>"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('css/typography.css')) ?>">
</head>
<body class="transaction-page history-page">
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
            <?php if (in_array($user->role, ['admin', 'petugas'], true)): ?>
                <a class="nav-link active" href="<?= e(url('transactions')) ?>">Transaksi</a>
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
                <a class="top-nav-link" href="<?= e(url()) ?>">Ikhtisar</a>
                <a class="top-nav-link" href="<?= e(url()) ?>#inventory">Inventaris</a>
                <?php if (in_array($user->role, ['admin', 'petugas'], true)): ?>
                    <a class="top-nav-link active" href="<?= e(url('transactions')) ?>">Transaksi</a>
                <?php endif; ?>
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
                    <h1>Riwayat transaksi</h1>
                    <p class="page-description">
                        <?= $isAdmin
                            ? 'Pantau seluruh aktivitas perubahan stok laboratorium.'
                            : 'Pantau aktivitas transaksi yang dicatat oleh akun Anda.' ?>
                    </p>
                </div>
                <?php if (in_array($user->role, ['admin', 'petugas'], true)): ?>
                    <a class="button button-primary" href="<?= e(url('transactions/create')) ?>">
                        <i data-lucide="plus"></i> Catat transaksi
                    </a>
                <?php endif; ?>
                <a class="button" href="<?= e(url('transactions/export')) ?>" target="_blank" rel="noopener">
                    Export PDF
                </a>
            </section>

    <section
        class="history-workspace"
        x-data="transactionTable()"
        x-init="init()"
    >

        <div class="history-toolbar">

            <div class="history-toolbar-title">
                <h2>Semua aktivitas</h2>
                <p>
                    <span x-text="filteredRows().length"></span>
                    transaksi ditemukan
                </p>
            </div>

            <div class="history-controls">

                <label class="history-search">
                    <i data-lucide="search"></i>

                    <input
                        type="search"
                        placeholder="Cari transaksi..."
                        x-model="search"
                        @input="page = 1"
                        aria-label="Cari transaksi"
                    >
                </label>

                <label class="history-filter">
                    <i data-lucide="list-filter"></i>

                    <select x-model="typeFilter" @change="page = 1">
                        <option value="">Semua jenis</option>
                        <option value="stock_in">Barang masuk</option>
                        <option value="stock_out">Barang keluar</option>
                        <option value="adjustment">Penyesuaian</option>
                    </select>
                </label>

            </div>
        </div>

        <div class="history-table-scroll">
            <table class="history-table interactive-table">

                <thead>
                    <tr>
                        <th>
                            <button class="sort-button" @click="sort('itemName')">
                                Barang
                                <i data-lucide="arrow-up-down"></i>
                            </button>
                        </th>

                        <th>Jenis transaksi</th>

                        <th>
                            <button class="sort-button" @click="sort('quantity')">
                                Jumlah
                                <i data-lucide="arrow-up-down"></i>
                            </button>
                        </th>

                        <?php if ($isAdmin): ?>
                            <th>Dicatat oleh</th>
                        <?php endif; ?>

                        <th>Catatan</th>

                        <th>
                            <button class="sort-button" @click="sort('timestamp')">
                                Waktu
                                <i data-lucide="arrow-up-down"></i>
                            </button>
                        </th>
                    </tr>
                </thead>

                <tbody>

                    <template x-for="transaction in pageRows()" :key="transaction.id">

                        <tr>
                            <td class="history-item-cell">
                                <strong x-text="transaction.itemName"></strong>
                                <small x-text="transaction.itemCode"></small>
                            </td>

                            <td>
                                <span
                                    class="transaction-type"
                                    :class="'type-' + transaction.type"
                                    x-text="transaction.typeLabel"
                                ></span>
                            </td>

                            <td class="quantity-cell">
                                <span
                                    x-text="transaction.type === 'stock_in'
                                        ? '+' + transaction.quantity
                                        : transaction.type === 'stock_out'
                                            ? '-' + transaction.quantity
                                            : transaction.quantity"
                                ></span>

                                <small
                                    x-text="transaction.type === 'adjustment'
                                        ? 'unit (akhir)'
                                        : 'unit'"
                                ></small>
                            </td>

                            <?php if ($isAdmin): ?>
                                <td x-text="transaction.userName"></td>
                            <?php endif; ?>

                            <td
                                class="history-notes"
                                x-text="transaction.notes || 'â€”'"
                            ></td>

                            <td
                                class="date-cell"
                                x-text="transaction.dateLabel"
                            ></td>
                        </tr>

                    </template>

                    <tr x-show="filteredRows().length === 0" x-cloak>
                        <td
                            colspan="<?= $isAdmin ? 6 : 5 ?>"
                            class="empty-state"
                        >
                            <i data-lucide="inbox"></i>
                            <strong>Tidak ada transaksi ditemukan</strong>
                            <span>Coba ubah kata kunci atau filter pencarian.</span>
                        </td>
                    </tr>

                </tbody>
            </table>
        </div>

        <footer class="table-pagination">

            <div class="pagination-info">
                Menampilkan
                <strong x-text="filteredRows().length ? pageStart() + 1 : 0"></strong>
                â€“
                <strong x-text="pageEnd()"></strong>
                dari
                <strong x-text="filteredRows().length"></strong>
                transaksi
            </div>

            <div class="pagination-actions">

                <label class="page-size-control">
                    <span>Baris</span>

                    <select x-model.number="perPage" @change="page = 1">
                        <option value="10">10</option>
                        <option value="20">20</option>
                        <option value="50">50</option>
                    </select>
                </label>

                <button
                    class="pagination-button"
                    @click="page = Math.max(1, page - 1)"
                    :disabled="page <= 1"
                    aria-label="Halaman sebelumnya"
                >
                    <i data-lucide="chevron-left"></i>
                </button>

                <span class="page-indicator">
                    <strong x-text="page"></strong>
                    /
                    <span x-text="totalPages()"></span>
                </span>

                <button
                    class="pagination-button"
                    @click="page = Math.min(totalPages(), page + 1)"
                    :disabled="page >= totalPages()"
                    aria-label="Halaman selanjutnya"
                >
                    <i data-lucide="chevron-right"></i>
                </button>

            </div>
        </footer>

    </section>

            <footer class="app-footer">
                <span>LabStock</span>
                <span>Inventory Management System</span>
            </footer>
        </div>
    </main>
</div>

<script id="transaction-data" type="application/json"><?= $jsonRows ?></script>

<script>
window.transactionTable = function () {
    return {
        rows: [],
        search: '',
        typeFilter: '',
        sortBy: 'timestamp',
        sortDirection: 'desc',
        page: 1,
        perPage: 10,

        init() {
            const source = document.getElementById('transaction-data');
            this.rows = JSON.parse(source.textContent || '[]');
        },

        filteredRows() {
            const keyword = this.search.trim().toLocaleLowerCase('id');

            let result = this.rows.filter((row) => {
                const matchesType =
                    !this.typeFilter || row.type === this.typeFilter;

                const searchable = [
                    row.itemName,
                    row.itemCode,
                    row.notes,
                    row.userName,
                    row.typeLabel
                ].join(' ').toLocaleLowerCase('id');

                return matchesType &&
                    (!keyword || searchable.includes(keyword));
            });

            result.sort((a, b) => {
                const first = a[this.sortBy];
                const second = b[this.sortBy];

                if (typeof first === 'string') {
                    const comparison = first.localeCompare(second, 'id', {
                        sensitivity: 'base'
                    });

                    return this.sortDirection === 'asc'
                        ? comparison
                        : -comparison;
                }

                return this.sortDirection === 'asc'
                    ? first - second
                    : second - first;
            });

            return result;
        },

        sort(column) {
            if (this.sortBy === column) {
                this.sortDirection =
                    this.sortDirection === 'asc' ? 'desc' : 'asc';
            } else {
                this.sortBy = column;
                this.sortDirection =
                    column === 'timestamp' ? 'desc' : 'asc';
            }

            this.page = 1;
        },

        pageRows() {
            const start = this.pageStart();

            return this.filteredRows().slice(
                start,
                start + this.perPage
            );
        },

        pageStart() {
            return (this.page - 1) * this.perPage;
        },

        pageEnd() {
            return Math.min(
                this.pageStart() + this.perPage,
                this.filteredRows().length
            );
        },

        totalPages() {
            return Math.max(
                1,
                Math.ceil(this.filteredRows().length / this.perPage)
            );
        }
    };
};
</script>

<script>
if (window.lucide) {
    window.lucide.createIcons();
}
</script>

</body>
</html>
