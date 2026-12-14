<?php
declare(strict_types=1);

$statusLabels = [
    'pending' => 'Menunggu pembayaran',
    'paid' => 'Berhasil',
    'cancelled' => 'Dibatalkan',
];

$paymentLabels = [
    'qris' => 'QRIS',
    'bank_transfer' => 'Transfer bank',
    'cash' => 'Tunai',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#ffffff">
    <title>Dashboard Pengguna - LabStock</title>
    <link rel="stylesheet" href="<?= e(url('css/user-dashboard.css')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('css/typography.css')) ?>">
</head>
<body>
<div class="user-app">
    <header class="user-navbar">
    <a class="user-brand" href="<?= e(url('/')) ?>">
        <span>LabStock</span>
    </a>

    <nav class="user-nav" aria-label="Navigasi utama">
        <a class="user-nav-link" href="<?= e(url('/')) ?>">Artikel</a>
        <a class="user-nav-link" href="<?= e(url('catalog')) ?>">Katalog</a>
        <a class="user-nav-link" href="<?= e(url('dashboard')) ?>">Dashboard</a>
    </nav>

    <details class="profile-menu">
        <summary>
            <span class="avatar"><?= e(strtoupper(substr($user->name, 0, 1))) ?></span>
            <span class="profile-menu-copy">
                <strong>Profil Saya</strong>
                <small><?= e($user->name) ?></small>
            </span>
            <span class="profile-chevron">âŒ„</span>
        </summary>

        <div class="profile-dropdown">
            <div class="profile-dropdown-info">
                <strong><?= e($user->name) ?></strong>
                <small><?= e($user->email) ?></small>
            </div>
            <form method="POST" action="<?= e(url('logout')) ?>">
                <?= Csrf::field() ?>
                <button class="logout-button" type="submit">Keluar dari akun</button>
            </form>
        </div>
    </details>
</header>

    <main class="user-main">
        

        <div class="dashboard-content">
            <section class="intro-hero">
    <img class="intro-hero-photo"
         src="<?= e(url('assets/lab-login.jpg')) ?>"
         alt="Aktivitas di laboratorium">

    <div class="intro-hero-overlay"></div>

    <div class="intro-hero-content">
        <span class="intro-kicker">SELAMAT DATANG DI LABSTOCK</span>
        <h1>Kelola inventaris<br>laboratorium lebih mudah.</h1>
        <p>
            Temukan perlengkapan laboratorium, periksa ketersediaan stok,
            buat pesanan, dan pantau transaksi dalam satu sistem.
        </p>
        <a class="intro-hero-button" href="<?= e(url('catalog')) ?>">
            Mulai jelajahi inventaris <span>â†’</span>
        </a>
    </div>

    <div class="intro-hero-caption">
        <span>LABORATORY INVENTORY MANAGEMENT</span>
        <span>Sistem Inventaris Laboratorium</span>
    </div>
</section>

<section class="intro-guide">
    <div class="intro-guide-heading">
        <span class="eyebrow">PANDUAN PENGGUNA</span>
        <h2>Mulai dalam tiga langkah sederhana.</h2>
        <p>Ikuti alur berikut untuk menggunakan layanan LabStock.</p>
    </div>

    <div class="intro-guide-grid">
        <article class="intro-guide-card">
            <img src="<?= e(url('assets/lab-login.jpg')) ?>"
                 alt="Aktivitas laboratorium">
            <div class="intro-guide-copy">
                <span class="intro-step">LANGKAH 01</span>
                <h3>Jelajahi inventaris</h3>
                <p>
                    Cari perlengkapan laboratorium berdasarkan kategori,
                    lihat detail barang, harga, dan stok yang tersedia.
                </p>
                <a href="<?= e(url('catalog')) ?>">
                    Lihat katalog <span>â†’</span>
                </a>
            </div>
        </article>

        <article class="intro-guide-card">
            <img src="<?= e(url('assets/lab-register.jpg')) ?>"
                 alt="Persiapan kebutuhan laboratorium">
            <div class="intro-guide-copy">
                <span class="intro-step">LANGKAH 02</span>
                <h3>Buat pesanan</h3>
                <p>
                    Pilih barang yang dibutuhkan, masukkan ke keranjang,
                    lalu periksa kembali jumlah dan ringkasan pesanan.
                </p>
                <a href="<?= e(url('cart')) ?>">
                    Buka keranjang <span>â†’</span>
                </a>
            </div>
        </article>

        <article class="intro-guide-card intro-payment-card">
            <div class="intro-payment-visual">
                <span class="intro-payment-symbol">Rp</span>
                <span>PAYMENT SIMULATION</span>
                <strong>03</strong>
            </div>
            <div class="intro-guide-copy">
                <span class="intro-step">LANGKAH 03</span>
                <h3>Simulasikan pembayaran</h3>
                <p>
                    Pelajari alur pembayaran melalui QRIS, transfer bank,
                    atau tunai. Status pembayaran ditampilkan sebagai simulasi.
                </p>
                <span class="intro-coming-label">Fitur simulasi dikembangkan</span>
            </div>
        </article>
    </div>
</section>

            <section class="section-block">
                <div class="section-heading">
                    <div>
                        
                        
                    </div>
                    <span class="updated-label">Data aktual sistem</span>
                </div>

                <div class="stat-grid">
                    <article class="stat-card">
                        <div class="stat-icon blue">â—‡</div>
                        <span>Barang tersedia</span>
                        <strong><?= number_format($availableItems, 0, ',', '.') ?></strong>
                        <small><?= number_format($totalCategories, 0, ',', '.') ?> kategori inventaris</small>
                    </article>
                    <article class="stat-card">
                        <div class="stat-icon violet">â‡„</div>
                        <span>Total transaksi</span>
                        <strong><?= number_format($totalOrders, 0, ',', '.') ?></strong>
                        <small>Pesanan akun Anda</small>
                    </article>
                    <article class="stat-card">
                        <div class="stat-icon green">â–£</div>
                        <span>Total pembayaran</span>
                        <strong>Rp <?= number_format($totalPaid, 0, ',', '.') ?></strong>
                        <small>Akumulasi pembayaran berhasil</small>
                    </article>
                    <article class="stat-card">
                        <div class="stat-icon orange">â—·</div>
                        <span>Menunggu pembayaran</span>
                        <strong><?= number_format($pendingOrders, 0, ',', '.') ?></strong>
                        <small>Pesanan belum diselesaikan</small>
                    </article>
                </div>
            </section>

            <div class="dashboard-columns">
                <section class="content-panel recent-panel">
                    <div class="panel-heading">
                        <div>
                            <span class="eyebrow">AKTIVITAS</span>
                            <h2>Transaksi terbaru</h2>
                        </div>
                        <a href="<?= e(url('cart')) ?>">Buka keranjang â†’</a>
                    </div>

                    <?php if ($recentOrders === []): ?>
                        <div class="empty-state">
                            <span class="empty-icon">â–¤</span>
                            <strong>Belum ada transaksi</strong>
                            <p>Pesanan yang Anda buat akan muncul di sini.</p>
                            <a class="secondary-button" href="<?= e(url('catalog')) ?>">Mulai lihat katalog</a>
                        </div>
                    <?php else: ?>
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Nomor pesanan</th>
                                        <th>Tanggal</th>
                                        <th>Total</th>
                                        <th>Pembayaran</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($recentOrders as $order): ?>
                                    <tr>
                                        <td><?= e($order['order_number']) ?></td>
                                        <td><?= e(date('d M Y', strtotime($order['created_at']))) ?></td>
                                        <td>Rp <?= number_format((float) $order['total'], 0, ',', '.') ?></td>
                                        <td><?= e($paymentLabels[$order['payment_method'] ?? ''] ?? 'â€”') ?></td>
                                        <td>
                                            <span class="status status-<?= e($order['status']) ?>">
                                                <?= e($statusLabels[$order['status']] ?? ucfirst($order['status'])) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </section>

                <aside class="content-panel assistant-panel" id="assistant">
                    <div class="assistant-heading">
                        <span class="assistant-avatar">âœ§</span>
                        <div>
                            <h2>Robot Asisten</h2>
                            <span class="assistant-status">Antarmuka asisten</span>
                        </div>
                    </div>
                    <div class="assistant-message">
                        Halo, <?= e($user->name) ?>! Selamat datang di LabStock. Saya akan membantu Anda menjelajahi inventaris laboratorium.
                    </div>
                    <p class="assistant-caption-text">Apa yang ingin Anda lakukan?</p>
                    <a class="assistant-action" href="<?= e(url('catalog')) ?>">Cari barang di katalog <span>â†’</span></a>
                    <a class="assistant-action" href="<?= e(url('cart')) ?>">Periksa keranjang <span>â†’</span></a>
                    <div class="assistant-input-placeholder">
                        <span>Fitur percakapan asisten akan dikembangkan.</span>
                        <span>âœ§</span>
                    </div>
                    <small class="assistant-disclaimer">Robot Asisten Â· Tahap antarmuka</small>
                </aside>
            </div>

            <section class="quick-access">
                <div>
                    <span class="eyebrow">AKSES CEPAT</span>
                    <h2>Mulai dari kebutuhan Anda.</h2>
                </div>
                <a class="quick-card" href="<?= e(url('catalog')) ?>">
                    <span>â—‡</span><strong>Jelajahi katalog</strong><small>Temukan barang laboratorium</small>
                </a>
                <a class="quick-card" href="<?= e(url('cart')) ?>">
                    <span>â‡„</span><strong>Keranjang belanja</strong><small>Periksa barang pilihan Anda</small>
                </a>
            </section>

            <footer class="user-footer">
                <span>Â© <?= date('Y') ?> LabStock</span>
                <span>Sistem Inventaris Laboratorium</span>
            </footer>
        </div>
    </main>
</div>
</body>
</html>