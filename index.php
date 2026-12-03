<?php
declare(strict_types=1);

require_once __DIR__ . '/koneksi.php';

$electionStatus = null;
$totalVoters = null;
$totalCandidates = null;
$statsError = '';

try {
    $electionStatus = $pdo->query(
        'SELECT status_pemilihan FROM settings ORDER BY id ASC LIMIT 1'
    )->fetchColumn();
    $totalVoters = (int) $pdo->query('SELECT COUNT(*) FROM voters')->fetchColumn();
    $totalCandidates = (int) $pdo->query('SELECT COUNT(*) FROM candidates')->fetchColumn();
} catch (PDOException $exception) {
    error_log('Statistik landing page gagal dimuat: ' . $exception->getMessage());
    http_response_code(500);
    $statsError = 'Informasi status pemilihan belum dapat dimuat. Silakan coba beberapa saat lagi.';
}

$statusLabel = match ($electionStatus) {
    'dibuka' => 'Dibuka',
    'ditutup' => 'Ditutup',
    default => 'Belum diatur',
};
$statusBadgeClass = match ($electionStatus) {
    'dibuka' => 'badge-open',
    'ditutup' => 'badge-closed',
    default => 'badge-unknown',
};
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#e0e7ff">
    <meta name="description" content="Halaman resmi E-Voting Pemilihan Ketua dan Wakil Ketua OSIS SMK PGRI 2 Ponorogo 2026.">
    <title>E-Voting OSIS — SMK PGRI 2 Ponorogo</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="landing-page">
    <div class="page-shell">
        <header class="landing-nav">
            <a class="landing-brand" href="index.php" aria-label="Beranda E-Voting OSIS SMK PGRI 2 Ponorogo">
                <img src="assets/img/logo-smk-pgri-2-hd.png" alt="Logo SMK PGRI 2 Ponorogo">
                <span>OSIS SMK PGRI 2 PONOROGO</span>
            </a>
            <nav class="landing-nav-actions" aria-label="Navigasi utama">
                <a class="button button-secondary" href="login_pemilih.php">Masuk Pemilih</a>
                <a class="button landing-admin-link" href="login_admin.php">Panel Admin</a>
            </nav>
        </header>

        <main class="landing-main">
            <section class="landing-hero" aria-labelledby="landing-title">
                <span class="landing-kicker">Pemilihan Ketua &amp; Wakil Ketua OSIS 2026</span>
                <h1 id="landing-title">Suaramu, Masa Depan Organisasimu</h1>
                <p class="landing-description">
                    Gunakan hak pilihmu dengan jujur, cepat, dan aman. Masuk ke bilik suara
                    menggunakan token pemilih atau kartu RFID.
                </p>
                <div class="landing-hero-actions">
                    <a class="button landing-primary" href="login_pemilih.php">Mulai Memilih (Login Pemilih) <span aria-hidden="true">→</span></a>
                    <a class="button button-secondary" href="login_admin.php">Login Panitia / Admin</a>
                </div>
            </section>

            <section class="landing-stats" aria-label="Informasi pemilihan terkini">
                <?php if ($statsError !== ''): ?>
                    <p class="landing-stats-error" role="alert"><?= htmlspecialchars($statsError, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
                <article class="landing-stat-card">
                    <span class="landing-stat-icon stat-icon-blue" aria-hidden="true">◷</span>
                    <span class="landing-stat-label">Status Pemilihan</span>
                    <span class="badge <?= htmlspecialchars($statusBadgeClass, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?></span>
                </article>
                <article class="landing-stat-card">
                    <span class="landing-stat-icon stat-icon-violet" aria-hidden="true">♙</span>
                    <span class="landing-stat-label">Total Pemilih (DPT)</span>
                    <strong class="landing-stat-value"><?= $totalVoters === null ? '—' : number_format($totalVoters, 0, ',', '.') ?></strong>
                </article>
                <article class="landing-stat-card">
                    <span class="landing-stat-icon stat-icon-amber" aria-hidden="true">◇</span>
                    <span class="landing-stat-label">Jumlah Kandidat</span>
                    <strong class="landing-stat-value"><?= $totalCandidates === null ? '—' : number_format($totalCandidates, 0, ',', '.') ?></strong>
                </article>
            </section>

            <section class="landing-guide" aria-labelledby="landing-guide-title">
                <div class="landing-section-heading">
                    <p class="eyebrow">Mudah dan aman</p>
                    <h2 id="landing-guide-title">Tiga Langkah Memilih</h2>
                </div>
                <div class="landing-guide-grid">
                    <article class="landing-guide-card">
                        <span class="landing-step-number">01</span>
                        <h3>Siapkan Kartu RFID / Token</h3>
                        <p>Gunakan kartu RFID terdaftar atau token pemilih yang telah diberikan.</p>
                    </article>
                    <article class="landing-guide-card">
                        <span class="landing-step-number">02</span>
                        <h3>Masuk ke Bilik Suara</h3>
                        <p>Login sebagai pemilih untuk membuka halaman pemungutan suara.</p>
                    </article>
                    <article class="landing-guide-card">
                        <span class="landing-step-number">03</span>
                        <h3>Pilih Kandidat &amp; Konfirmasi</h3>
                        <p>Tinjau pilihanmu dan konfirmasi suara untuk menyelesaikan pemilihan.</p>
                    </article>
                </div>
            </section>
        </main>

        <footer class="site-footer">© 2026 OSIS &amp; Laboratorium RPL — SMK PGRI 2 Ponorogo</footer>
    </div>
</body>
</html>
