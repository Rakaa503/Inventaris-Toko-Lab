<?php

declare(strict_types=1);
?>
<section class="hero">
    <div class="hero-inner">
        <div class="eyebrow">
            <span class="status-dot"></span>
            INVENTORY MANAGEMENT SYSTEM
        </div>

        <h1>
            Kelola inventaris lab.
            <span>Lebih terstruktur.</span>
        </h1>

        <p class="hero-description">
            LabStock membantu pengelolaan barang laboratorium,
            pemantauan stok, pencatatan transaksi, dan administrasi
            dalam satu sistem yang terintegrasi.
        </p>

        <div class="hero-actions">
            <a class="button" href="<?= e(url('login')) ?>">
                Masuk ke LabStock <span aria-hidden="true">→</span>
            </a>
            <a class="button button-secondary" href="#fitur">Pelajari fitur</a>
        </div>

        <div class="hero-note">
            <span>✓</span> Satu sistem untuk pengelolaan inventaris laboratorium
        </div>
    </div>
</section>

<section class="features-section" id="fitur">
    <div class="section-heading">
        <span class="section-label">KEMAMPUAN SISTEM</span>
        <h2>Semua kebutuhan inventaris dalam satu tempat.</h2>
        <p>Dirancang untuk membantu operasional laboratorium sehari-hari.</p>
    </div>

    <div class="feature-grid">
        <article class="feature-card">
            <div class="feature-icon">▦</div>
            <h3>Manajemen inventaris</h3>
            <p>Catat dan kelola barang, informasi stok, kondisi, serta kategori inventaris.</p>
        </article>
        <article class="feature-card">
            <div class="feature-icon">⇄</div>
            <h3>Transaksi barang</h3>
            <p>Dokumentasikan aktivitas barang masuk dan keluar secara terorganisir.</p>
        </article>
        <article class="feature-card">
            <div class="feature-icon">◷</div>
            <h3>Pemantauan stok</h3>
            <p>Identifikasi stok rendah dan kondisi barang yang membutuhkan perhatian.</p>
        </article>
        <article class="feature-card">
            <div class="feature-icon">▤</div>
            <h3>Laporan operasional</h3>
            <p>Bantu proses pemantauan dan evaluasi aktivitas inventaris laboratorium.</p>
        </article>
        <article class="feature-card">
            <div class="feature-icon">♙</div>
            <h3>Manajemen pengguna</h3>
            <p>Pengelolaan akses berdasarkan peran dan tanggung jawab pengguna.</p>
        </article>
        <article class="feature-card">
            <div class="feature-icon">⌑</div>
            <h3>Keamanan akses</h3>
            <p>Autentikasi, validasi permintaan, dan pembatasan akses sesuai hak pengguna.</p>
        </article>
    </div>
</section>

<section class="about-section" id="tentang">
    <div>
        <span class="section-label">TENTANG LABSTOCK</span>
        <h2>Operasional laboratorium yang lebih tertata.</h2>
    </div>
    <p>
        LabStock merupakan aplikasi pengelolaan inventaris laboratorium
        dengan pendekatan terintegrasi. Informasi barang, transaksi,
        dan pengguna dikelola dalam satu aplikasi.
    </p>
</section>

<section class="closing-section">
    <h2>Siap mengelola inventaris?</h2>
    <p>Masuk untuk mengakses sistem inventaris laboratorium.</p>
    <a class="button" href="<?= e(url('login')) ?>">Masuk ke sistem →</a>
</section>