<?php

declare(strict_types=1);

function itemFormValue(array $old, string $key, string $default = ''): string
{
    return e((string) ($old[$key] ?? $default));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tambah Barang - LabStock Admin</title>
    <meta name="theme-color" content="#f2f3f3">
    <link rel="stylesheet" href="<?= e(url('css/design-system.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('css/create.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('css/enterprise.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('css/tailwind.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('css/apple-ui.css')) ?>">`r`n</head>
<body>

<div class="app-shell">
    <aside class="sidebar">
        <a class="brand" href="<?= e(url()) ?>">
            <span class="brand-mark">LS</span>
            <span><strong>LabStock</strong><small>Inventaris laboratorium</small></span>
        </a>
        <nav class="side-nav" aria-label="Navigasi">
            <span class="nav-caption">Ruang kerja</span>
            <a class="nav-link" href="<?= e(url()) ?>">Dashboard</a>
            <a class="nav-link" href="<?= e(url()) ?>#inventory">Inventaris</a>
            <span class="nav-caption nav-caption-spaced">Administrasi</span>
            <a class="nav-link active" href="<?= e(url('admin/items/create')) ?>">Tambah barang</a>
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
            <div class="breadcrumb"><span>LabStock</span><span aria-hidden="true">/</span><strong>Tambah barang</strong></div>
            <span class="topbar-user"><?= e($user->name) ?></span>
        </header>

        <div class="page-content">
            <section class="page-heading">
                <div>
                    <p class="eyebrow">ADMINISTRASI INVENTARIS</p>
                    <h1>Tambah barang</h1>
                    <p class="page-description">Catat identitas dan stok awal barang baru.</p>
                </div>
            </section>

            <section class="form-panel">
                <div class="form-heading">
                    <h2>Informasi barang</h2>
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

                <form method="POST" action="<?= e(url('admin/items/create')) ?>">
                    <?= Csrf::field() ?>

                    <div class="grid">
                        <div class="field">
                            <label for="item_code">Kode barang <span class="required">*</span></label>
                            <input id="item_code" name="item_code" maxlength="50" required value="<?= itemFormValue($old, 'item_code') ?>">
                        </div>

                        <div class="field">
                            <label for="name">Nama barang <span class="required">*</span></label>
                            <input id="name" name="name" maxlength="150" required value="<?= itemFormValue($old, 'name') ?>">
                        </div>

                        <div class="field">
                            <label for="category_id">Kategori <span class="required">*</span></label>
                            <select id="category_id" name="category_id" required>
                                <option value="">Pilih kategori</option>
                                <?php foreach ($categories as $category): ?>
                                    <option
                                        value="<?= e($category->id) ?>"
                                        <?= (string) ($old['category_id'] ?? '') === (string) $category->id ? 'selected' : '' ?>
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
                                value="<?= itemFormValue($old, 'location') ?>"
                                placeholder="Contoh: Lab Komputer A"
                            >
                        </div>

                        <div class="field">
                            <label for="initial_stock">Stok awal <span class="required">*</span></label>
                            <input type="number" id="initial_stock" name="initial_stock" min="0" required value="<?= itemFormValue($old, 'initial_stock', '0') ?>">
                        </div>

                        <div class="field">
                            <label for="minimum_stock">Minimum stok <span class="required">*</span></label>
                            <input type="number" id="minimum_stock" name="minimum_stock" min="0" required value="<?= itemFormValue($old, 'minimum_stock', '0') ?>">
                        </div>

                        <div class="field">
                            <label for="condition_status">Kondisi <span class="required">*</span></label>
                            <?php $condition = (string) ($old['condition_status'] ?? 'baik'); ?>
                            <select id="condition_status" name="condition_status" required>
                                <option value="baik" <?= $condition === 'baik' ? 'selected' : '' ?>>Baik</option>
                                <option value="rusak_ringan" <?= $condition === 'rusak_ringan' ? 'selected' : '' ?>>Rusak ringan</option>
                                <option value="rusak_berat" <?= $condition === 'rusak_berat' ? 'selected' : '' ?>>Rusak berat</option>
                            </select>
                        </div>

                        <div class="field full">
                            <label for="description">Deskripsi</label>
                            <textarea id="description" name="description" maxlength="5000" placeholder="Informasi tambahan mengenai barang..."><?= itemFormValue($old, 'description') ?></textarea>
                        </div>
                    </div>

                    <div class="actions">
                        <button type="submit" class="button button-primary">Simpan barang</button>
                        <a href="<?= e(url()) ?>" class="button button-secondary">Batal</a>
                    </div>
                </form>
            </section>
            <footer class="app-footer">
                <span>LabStock · Sistem Inventaris Laboratorium</span>
                <span><?= date('Y') ?></span>
            </footer>
        </div>
    </main>
</div>

</body>
</html>
