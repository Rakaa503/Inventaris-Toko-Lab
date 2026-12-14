<?php

declare(strict_types=1);

function itemFormValue(array $old, string $key, string $default = ''): string
{
    return e((string) ($old[$key] ?? $default));
}

$isEditing = is_array($item ?? null);
$currentItem = $item ?? [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $isEditing ? 'Edit Barang' : 'Tambah Barang' ?> - LabStock</title>
    <meta name="theme-color" content="#f2f3f3">
    <link rel="stylesheet" href="<?= e(url('css/design-system.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('css/dashboard.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('css/create.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('css/enterprise.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('css/tailwind.css')) ?>">
    <script src="<?= e(url('js/theme.js')) ?>" defer></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('css/typography.css')) ?>">
</head>
<body>

<div class="app-shell">
    <aside class="sidebar">
        <a class="brand" href="<?= e(url()) ?>">
            <span class="brand-mark">LS</span>
            <span><strong>LabStock</strong><small>Inventaris laboratorium</small></span>
        </a>
        <nav class="side-nav" aria-label="Navigasi">
            <span class="nav-caption">Ruang kerja</span>
            <a class="nav-link" href="<?= e(url()) ?>">Ikhtisar</a>
            <a class="nav-link" href="<?= e(url()) ?>#inventory">Inventaris</a>
            <a class="nav-link" href="<?= e(url()) ?>#categories">Kategori</a>
            <?php if (in_array($user->role, ['admin', 'petugas'], true)): ?>
                <a class="nav-link" href="<?= e(url('transactions')) ?>">Transaksi</a>
            <?php endif; ?>
            <span class="nav-caption nav-caption-spaced">Administrasi</span>
            <?php if ($user->role === 'admin'): ?>
                <a class="nav-link" href="<?= e(url('admin/users')) ?>">Manajemen user</a>
                <a class="nav-link active" href="<?= e(url('admin/items/create')) ?>"><?= $isEditing ? 'Edit barang' : 'Tambah barang' ?></a>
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
                <button class="logout-button" type="submit">Keluar</button>
            </form>
        </div>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <nav class="top-nav" aria-label="Navigasi halaman">
                <a class="top-nav-link" href="<?= e(url()) ?>">Ikhtisar</a>
                <a class="top-nav-link" href="<?= e(url()) ?>#inventory">Inventaris</a>
                <?php if (in_array($user->role, ['admin', 'petugas'], true)): ?>
                    <a class="top-nav-link" href="<?= e(url('transactions')) ?>">Transaksi</a>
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

        <div class="page-content">
            <section class="page-heading">
                <div>
                    <p class="eyebrow">ADMINISTRASI INVENTARIS</p>
                    <h1><?= $isEditing ? 'Edit barang' : 'Tambah barang' ?></h1>
                    <p class="page-description"><?= $isEditing ? 'Perbarui informasi barang. Perubahan stok dilakukan melalui transaksi.' : 'Catat identitas dan stok awal barang baru.' ?></p>
                </div>
            </section>

            <section class="form-panel">
                <div class="form-heading">
                    <h2><?= $isEditing ? 'Perbarui informasi barang' : 'Informasi barang' ?></h2>
                    <p>Kolom bertanda <span class="required">*</span> wajib diisi.</p>
                </div>

                <?php if ($errors !== []): ?>
                    <div class="error" role="alert">
                        <strong>Barang tidak dapat disimpan</strong>
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?= e(url($isEditing ? 'admin/items/update' : 'admin/items/create')) ?>">
                    <?= Csrf::field() ?>
                    <?php if ($isEditing): ?>
                        <input type="hidden" name="id" value="<?= (int) $currentItem['id'] ?>">
                    <?php endif; ?>

                    <div class="grid">
                        <div class="field">
                            <label for="item_code">Kode barang <span class="required">*</span></label>
                            <input id="item_code" name="item_code" maxlength="50" required value="<?= itemFormValue($old, 'item_code', $currentItem['item_code'] ?? '') ?>">
                        </div>

                        <div class="field">
                            <label for="name">Nama barang <span class="required">*</span></label>
                            <input id="name" name="name" maxlength="150" required value="<?= itemFormValue($old, 'name', $currentItem['name'] ?? '') ?>">
                        </div>

                        <div class="field">
                            <label for="category_id">Kategori <span class="required">*</span></label>
                            <select id="category_id" name="category_id" required>
                                <option value="">Pilih kategori</option>
                                <?php foreach ($categories as $category): ?>
                                    <option
                                        value="<?= e($category->id) ?>"
                                        <?= (string) ($old['category_id'] ?? $currentItem['category_id'] ?? '') === (string) $category->id ? 'selected' : '' ?>
                                    >
                                        <?= e($category->name) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="field">
                            <label for="location">Lokasi</label>
                            <input
                                id="location"
                                name="location"
                                maxlength="150"
                                value="<?= itemFormValue($old, 'location', $currentItem['location'] ?? '') ?>"
                                placeholder="Contoh: Lab Komputer A"
                            >
                        </div>

                        <?php if ($isEditing): ?>
                            <div class="field">
                                <label for="current_stock">Stok saat ini</label>
                                <input id="current_stock" type="number" value="<?= (int) $currentItem['quantity'] ?>" readonly>
                            </div>
                        <?php else: ?>
                        <div class="field">
                            <label for="initial_stock">Stok awal <span class="required">*</span></label>
                            <input type="number" id="initial_stock" name="initial_stock" min="0" required value="<?= itemFormValue($old, 'initial_stock', '0') ?>">
                        </div>
                        <?php endif; ?>

                        <div class="field">
                            <label for="minimum_stock">Minimum stok <span class="required">*</span></label>
                            <input type="number" id="minimum_stock" name="minimum_stock" min="0" required value="<?= itemFormValue($old, 'minimum_stock', $currentItem['minimum_stock'] ?? '0') ?>">
                        </div>

                        <div class="field">
                            <label for="condition_status">Kondisi <span class="required">*</span></label>
                            <?php $condition = (string) ($old['condition_status'] ?? $currentItem['condition_status'] ?? 'baik'); ?>
                            <select id="condition_status" name="condition_status" required>
                                <option value="baik" <?= $condition === 'baik' ? 'selected' : '' ?>>Baik</option>
                                <option value="rusak_ringan" <?= $condition === 'rusak_ringan' ? 'selected' : '' ?>>Rusak ringan</option>
                                <option value="rusak_berat" <?= $condition === 'rusak_berat' ? 'selected' : '' ?>>Rusak berat</option>
                            </select>
                        </div>

                                                <div class="field">
                            <label for="price">Harga barang (Rp) *</label>
                            <input
                                id="price"
                                name="price"
                                type="number"
                                min="0"
                                step="0.01"
                                required
                                value="<?= itemFormValue($old, 'price', $currentItem['price'] ?? '0.00') ?>"
                            >
                        </div>

                        <div class="field">
                            <label for="is_available">Ketersediaan katalog</label>
                            <?php $availability = (string) ($old['is_available'] ?? $currentItem['is_available'] ?? '1'); ?>
                            <select id="is_available" name="is_available" required>
                                <option value="1" <?= $availability === '1' ? 'selected' : '' ?>>Tersedia</option>
                                <option value="0" <?= $availability === '0' ? 'selected' : '' ?>>Tidak tersedia</option>
                            </select>
                        </div>

                        <div class="field full">
                            <label for="image">Foto produk</label>
                            <input
                                id="image"
                                name="image"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                            >
                            <small>JPG, PNG, WebP. Maksimal 3 MB.</small>

                            <?php if (!empty($currentItem['image_path'])): ?>
                                <p>Foto saat ini:</p>
                                <img
                                    src="<?= e(url((string) $currentItem['image_path'])) ?>"
                                    alt="<?= e($currentItem['name']) ?>"
                                    style="width:160px;height:120px;object-fit:cover;border-radius:8px;"
                                >
                            <?php endif; ?>
                        </div>
<div class="field full">
                            <label for="description">Deskripsi</label>
                            <textarea id="description" name="description" maxlength="5000" placeholder="Informasi tambahan mengenai barang..."><?= itemFormValue($old, 'description', $currentItem['description'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <div class="actions">
                        <button type="submit" class="button button-primary"><?= $isEditing ? 'Simpan perubahan' : 'Simpan barang' ?></button>
                        <a href="<?= e($isEditing ? url() . '?item=' . (int) $currentItem['id'] . '#inventory' : url() . '#inventory') ?>" class="button button-secondary">Batal</a>
                    </div>
                </form>
                <?php if ($isEditing): ?>
                    <form method="POST" action="<?= e(url('admin/items/delete')) ?>" class="item-delete-form" onsubmit="return confirm('Yakin ingin menghapus barang ini? Barang dengan riwayat transaksi tidak dapat dihapus.');">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="id" value="<?= (int) $currentItem['id'] ?>">
                        <button type="submit" class="item-delete-button">Hapus barang</button>
                    </form>
                <?php endif; ?>
            </section>
            <footer class="app-footer">
                <span>LabStock Â· Sistem Inventaris Laboratorium</span>
                <span><?= date('Y') ?></span>
            </footer>
        </div>
    </main>
</div>

</body>
</html>
