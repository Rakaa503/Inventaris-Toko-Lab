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
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            background: #f3f5f7;
            color: #20242a;
        }
        .sidebar {
            position: fixed;
            inset: 0 auto 0 0;
            width: 240px;
            background: #20242a;
            color: white;
            padding: 28px 20px;
        }
        .brand { font-size: 22px; font-weight: 700; }
        .subtitle { color: #9ca3af; font-size: 11px; margin-top: 5px; }
        .nav-title {
            margin-top: 40px;
            color: #9ca3af;
            font-size: 11px;
            letter-spacing: 1px;
        }
        .nav-link {
            display: block;
            margin-top: 12px;
            padding: 12px;
            border-radius: 8px;
            color: #d1d5db;
            text-decoration: none;
        }
        .nav-link.active { background: #343a40; color: white; }
        .main { margin-left: 240px; padding: 36px; }
        .top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 30px;
        }
        .top small { color: #737b84; }
        .card {
            background: white;
            border: 1px solid #e1e5e9;
            border-radius: 12px;
            padding: 28px;
            max-width: 1000px;
        }
        h1 { font-size: 28px; margin: 8px 0; }
        .muted { color: #7b838c; font-size: 14px; }
        .grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 22px;
        }
        .field { margin-bottom: 20px; }
        label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 8px;
        }
        input, select, textarea {
            width: 100%;
            border: 1px solid #d8dde3;
            padding: 12px;
            border-radius: 7px;
            font: inherit;
            background: white;
        }
        textarea { min-height: 110px; resize: vertical; }
        .full { grid-column: 1 / -1; }
        .actions {
            display: flex;
            gap: 12px;
            margin-top: 10px;
        }
        .button {
            display: inline-block;
            border: 0;
            border-radius: 7px;
            padding: 12px 18px;
            text-decoration: none;
            cursor: pointer;
            font: inherit;
        }
        .primary { background: #252a30; color: white; }
        .secondary { background: #eef0f2; color: #252a30; }
        .error {
            background: #fff1f2;
            color: #9f1239;
            border: 1px solid #fecdd3;
            padding: 14px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .error ul { margin-bottom: 0; }
        .required { color: #dc2626; }
        @media(max-width: 800px) {
            .sidebar { position: static; width: 100%; }
            .main { margin: 0; padding: 20px; }
            .grid { grid-template-columns: 1fr; }
            .full { grid-column: auto; }
        }
    </style>
</head>
<body>

<aside class="sidebar">
    <div class="brand">LabStock</div>
    <div class="subtitle">ADMINISTRATOR</div>

    <div class="nav-title">MANAJEMEN</div>

    <a class="nav-link" href="<?= e(url()) ?>">
        Dashboard lama
    </a>

    <a class="nav-link active" href="<?= e(url('admin/items/create')) ?>">
        Tambah barang
    </a>
</aside>

<main class="main">
    <header class="top">
        <div>
            <small>ADMIN / INVENTARIS / TAMBAH</small>
            <h1>Tambah Barang</h1>
            <p class="muted">Daftarkan barang baru ke inventaris laboratorium.</p>
        </div>
        <div>
            <?= e($user->name) ?>
        </div>
    </header>

    <section class="card">
        <?php if ($errors !== []): ?>
            <div class="error">
                <strong>Gagal menyimpan barang</strong>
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
                    <label for="item_code">
                        Kode barang <span class="required">*</span>
                    </label>
                    <input
                        id="item_code"
                        name="item_code"
                        maxlength="50"
                        required
                        value="<?= itemFormValue($old, 'item_code') ?>"
                    >
                </div>

                <div class="field">
                    <label for="name">
                        Nama barang <span class="required">*</span>
                    </label>
                    <input
                        id="name"
                        name="name"
                        maxlength="150"
                        required
                        value="<?= itemFormValue($old, 'name') ?>"
                    >
                </div>

                <div class="field">
                    <label for="category_id">
                        Kategori <span class="required">*</span>
                    </label>
                    <select id="category_id" name="category_id" required>
                        <option value="">Pilih kategori</option>
                        <?php foreach ($categories as $category): ?>
                            <option
                                value="<?= e($category->id) ?>"
                                <?= (string)($old['category_id'] ?? '') === (string)$category->id ? 'selected' : '' ?>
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
                    <label for="initial_stock">
                        Stok awal <span class="required">*</span>
                    </label>
                    <input
                        type="number"
                        id="initial_stock"
                        name="initial_stock"
                        min="0"
                        required
                        value="<?= itemFormValue($old, 'initial_stock', '0') ?>"
                    >
                </div>

                <div class="field">
                    <label for="minimum_stock">
                        Minimum stok <span class="required">*</span>
                    </label>
                    <input
                        type="number"
                        id="minimum_stock"
                        name="minimum_stock"
                        min="0"
                        required
                        value="<?= itemFormValue($old, 'minimum_stock', '0') ?>"
                    >
                </div>

                <div class="field">
                    <label for="condition_status">
                        Kondisi <span class="required">*</span>
                    </label>
                    <select id="condition_status" name="condition_status" required>
                        <?php
                        $condition = (string)($old['condition_status'] ?? 'baik');
                        ?>
                        <option value="baik" <?= $condition === 'baik' ? 'selected' : '' ?>>Baik</option>
                        <option value="rusak_ringan" <?= $condition === 'rusak_ringan' ? 'selected' : '' ?>>Rusak ringan</option>
                        <option value="rusak_berat" <?= $condition === 'rusak_berat' ? 'selected' : '' ?>>Rusak berat</option>
                    </select>
                </div>

                <div class="field full">
                    <label for="description">Deskripsi</label>
                    <textarea
                        id="description"
                        name="description"
                        maxlength="5000"
                        placeholder="Informasi tambahan mengenai barang..."
                    ><?= itemFormValue($old, 'description') ?></textarea>
                </div>
            </div>

            <div class="actions">
                <button type="submit" class="button primary">
                    Simpan barang
                </button>

                <a href="<?= e(url()) ?>" class="button secondary">
                    Kembali
                </a>
            </div>
        </form>
    </section>
</main>

</body>
</html>
