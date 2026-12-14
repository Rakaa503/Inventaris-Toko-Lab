<?php

declare(strict_types=1);

/** @var list<User> $users */
$activeUsers = count(array_filter(
    $users,
    static fn (User $managedUser): bool => $managedUser->isActive
));
$roles = [
    'admin' => 'Admin',
    'petugas' => 'Petugas',
    'viewer' => 'Viewer',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f2f3f3">
    <title>Manajemen User â€” LabStock</title>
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
<body class="transaction-page user-management-page">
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
            <a class="nav-link" href="<?= e(url('transactions')) ?>">Transaksi</a>
            <span class="nav-caption nav-caption-spaced">Administrasi</span>
            <a class="nav-link active" href="<?= e(url('admin/users')) ?>">Manajemen user</a>
            <a class="nav-link" href="<?= e(url('admin/items/create')) ?>">Tambah barang</a>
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
                <a class="top-nav-link" href="<?= e(url('transactions')) ?>">Transaksi</a>
                <a class="top-nav-link active" href="<?= e(url('admin/users')) ?>">Manajemen user</a>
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
                    <p class="eyebrow">ADMINISTRATION / ACCESS CONTROL</p>
                    <h1>Manajemen user</h1>
                    <p class="page-description">Kelola akses, peran, dan status akun laboratorium.</p>
                </div>
            </section>

            <?php if ($errors !== []): ?>
                <div class="transaction-alert" role="alert">
                    <strong>Perubahan belum dapat disimpan</strong>
                    <?php foreach ($errors as $error): ?>
                        <p><?= e($error) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <section class="user-stats" aria-label="Ringkasan pengguna">
                <article class="summary-card">
                    <span class="summary-label">Total akun</span>
                    <strong><?= number_format(count($users)) ?></strong>
                    <small>Terdaftar di sistem</small>
                </article>
                <article class="summary-card">
                    <span class="summary-label">Akun aktif</span>
                    <strong><?= number_format($activeUsers) ?></strong>
                    <small>Dapat mengakses sistem</small>
                </article>
            </section>

            <div class="user-management-grid">
                <section class="user-panel">
                    <div class="user-panel-heading">
                        <div>
                            <h2>Daftar pengguna</h2>
                            <p>Akun dan peran yang terdaftar di LabStock.</p>
                        </div>
                        <span class="user-count"><?= number_format(count($users)) ?> akun</span>
                    </div>
                    <div class="user-table-scroll">
                        <table class="user-table">
                            <thead>
                                <tr>
                                    <th>Nama</th>
                                    <th>Username / Email</th>
                                    <th>Peran</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $managedUser): ?>
                                    <tr>
                                        <td><strong><?= e($managedUser->name) ?></strong></td>
                                        <td>
                                            <strong><?= e($managedUser->username) ?></strong>
                                            <small><?= e($managedUser->email) ?></small>
                                        </td>
                                        <td><span class="role-badge"><?= e($roles[$managedUser->role] ?? ucfirst($managedUser->role)) ?></span></td>
                                        <td>
                                            <span class="account-status <?= $managedUser->isActive ? 'is-active' : 'is-inactive' ?>">
                                                <?= $managedUser->isActive ? 'Aktif' : 'Nonaktif' ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($managedUser->id === $user->id): ?>
                                                <span class="current-account">Akun Anda</span>
                                            <?php else: ?>
                                                <form method="POST" action="<?= e(url('admin/users/status')) ?>">
                                                    <?= Csrf::field() ?>
                                                    <input type="hidden" name="id" value="<?= $managedUser->id ?>">
                                                    <input type="hidden" name="is_active" value="<?= $managedUser->isActive ? '0' : '1' ?>">
                                                    <button class="user-action-button" type="submit">
                                                        <?= $managedUser->isActive ? 'Nonaktifkan' : 'Aktifkan' ?>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="user-panel create-user-panel">
                    <div class="user-panel-heading">
                        <div>
                            <h2>Tambah pengguna</h2>
                            <p>Buat akun baru dengan akses sesuai peran.</p>
                        </div>
                    </div>
                    <form class="create-user-form" method="POST" action="<?= e(url('admin/users/create')) ?>">
                        <?= Csrf::field() ?>
                        <label for="name">Nama lengkap</label>
                        <input id="name" name="name" type="text" maxlength="120" autocomplete="name" required>

                        <label for="username">Username</label>
                        <input id="username" name="username" type="text" maxlength="60" autocomplete="username" required>

                        <label for="email">Email</label>
                        <input id="email" name="email" type="email" maxlength="190" autocomplete="email" required>

                        <label for="password">Password sementara</label>
                        <input id="password" name="password" type="password" minlength="8" autocomplete="new-password" required>
                        <small class="user-form-help">Minimal 8 karakter.</small>

                        <label for="role">Peran</label>
                        <select id="role" name="role" required>
                            <option value="petugas">Petugas</option>
                            <option value="viewer">Viewer</option>
                            <option value="admin">Admin</option>
                        </select>

                        <button class="button button-primary" type="submit">Buat akun</button>
                    </form>
                </section>
            </div>

            <footer class="app-footer">
                <span>LabStock</span>
                <span>Access Control Â· Inventory Management System</span>
            </footer>
        </div>
    </main>
</div>
</body>
</html>
