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
    <meta name="theme-color" content="#f5f5f7">

    <title>Riwayat Transaksi — LabStock</title>

    <link rel="stylesheet" href="<?= e(url('css/design-system.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('css/transactions.css')) ?>">

    <script defer src="<?= e(url('js/vendor/alpine.min.js')) ?>"></script>
    <script src="<?= e(url('js/vendor/lucide.min.js')) ?>"></script>
    <link rel="stylesheet" href="<?= e(url('css/apple-ui.css')) ?>">`r`n</head>

<body class="transaction-page history-page">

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

    <nav class="breadcrumbs history-breadcrumb">
        <a href="<?= e(url()) ?>">Ikhtisar</a>
        <span>/</span>
        <span class="breadcrumb-current">Riwayat transaksi</span>
    </nav>

    <section class="page-intro history-intro">
        <div>
            <span class="section-kicker">INVENTORY ACTIVITY</span>

            <h1>Riwayat transaksi<span>.</span></h1>

            <p>
                <?= $isAdmin
                    ? 'Pantau seluruh aktivitas perubahan stok laboratorium.'
                    : 'Pantau aktivitas transaksi yang dicatat oleh akun Anda.' ?>
            </p>
        </div>

        <?php if (in_array($user->role, ['admin', 'petugas'], true)): ?>
            <a class="submit-button history-create-button"
               href="<?= e(url('transactions/create')) ?>">
                <i data-lucide="plus"></i>
                Catat transaksi
            </a>
        <?php endif; ?>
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
                                x-text="transaction.notes || '—'"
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
                –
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

</main>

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
