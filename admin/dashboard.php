<?php
declare(strict_types=1);

require_once __DIR__ . '/_common.php';

try {
    $totalVoters = (int) $pdo->query('SELECT COUNT(*) FROM voters')->fetchColumn();
    $votesCast = (int) $pdo->query('SELECT COUNT(*) FROM votes')->fetchColumn();
    $notVoted = max(0, $totalVoters - $votesCast);
    $turnout = $totalVoters > 0 ? round(($votesCast / $totalVoters) * 100, 1) : 0;
    $electionStatus = $pdo->query('SELECT status_pemilihan FROM settings ORDER BY id ASC LIMIT 1')->fetchColumn();
    $recentVotes = $pdo->query(
        'SELECT v.nama, v.kelas, v.rfid_uid, votes.created_at
         FROM votes
         INNER JOIN voters v ON v.id = votes.voter_id
         ORDER BY votes.created_at DESC
         LIMIT 10'
    )->fetchAll();
} catch (PDOException $exception) {
    error_log('Gagal memuat dashboard admin: ' . $exception->getMessage());
    http_response_code(500);
    $totalVoters = $votesCast = $notVoted = 0;
    $turnout = 0;
    $electionStatus = false;
    $recentVotes = [];
    $loadError = 'Data dashboard tidak dapat dimuat saat ini.';
}

$statusLabel = $electionStatus === 'dibuka' ? 'Dibuka' : ($electionStatus === 'ditutup' ? 'Ditutup' : 'Belum diatur');
$statusBadge = $electionStatus === 'dibuka' ? 'badge-open' : 'badge-closed';
$flash = admin_take_flash();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard — Pemilihan Ketua OSIS SMK PGRI 2 Ponorogo</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="admin-layout">
        <?php require __DIR__ . '/_sidebar.php'; ?>
        <div class="admin-content">
            <header class="admin-topbar"><strong>Panel Admin</strong><span class="badge <?= $statusBadge ?>">Pemilihan <?= admin_escape(strtolower($statusLabel)) ?></span></header>
            <main class="admin-main">
                <p class="eyebrow">Ringkasan</p>
                <h1>Dashboard Admin</h1>
                <p class="muted">Pemilihan Ketua OSIS SMK PGRI 2 Ponorogo</p>
                <?php admin_render_flash($flash); ?>
                <?php if (isset($loadError)): ?><p class="admin-alert admin-alert-error" role="alert"><?= admin_escape($loadError) ?></p><?php endif; ?>

                <section class="stats-grid" aria-label="Statistik pemilihan">
                    <article class="stat-card">
                        <div class="stat-card-top"><span class="stat-label">Total DPT</span><span class="stat-icon stat-icon-blue" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg></span></div>
                        <strong class="stat-value"><?= number_format($totalVoters, 0, ',', '.') ?></strong>
                        <span class="stat-hint">Pemilih terdaftar</span>
                    </article>
                    <article class="stat-card">
                        <div class="stat-card-top"><span class="stat-label">Suara Masuk</span><span class="stat-icon stat-icon-green" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span></div>
                        <strong class="stat-value"><?= number_format($votesCast, 0, ',', '.') ?></strong>
                        <span class="stat-hint"><?= number_format($turnout, 1, ',', '.') ?>% dari total DPT</span>
                    </article>
                    <article class="stat-card">
                        <div class="stat-card-top"><span class="stat-label">Belum Memilih</span><span class="stat-icon stat-icon-amber" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span></div>
                        <strong class="stat-value"><?= number_format($notVoted, 0, ',', '.') ?></strong>
                        <span class="stat-hint">Pemilih yang belum menggunakan hak pilih</span>
                    </article>
                    <article class="stat-card">
                        <div class="stat-card-top"><span class="stat-label">Status Pemilihan</span><span class="stat-icon stat-icon-violet" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 19V5m0 14h16M8 15V9m4 10V5m4 14v-7m4 7V8"/></svg></span></div>
                        <strong class="stat-value stat-status"><?= admin_escape($statusLabel) ?></strong>
                        <span class="stat-hint">Status saat ini</span>
                    </article>
                </section>

                <section class="content-card admin-section">
                    <div class="section-heading">
                        <div><p class="eyebrow">Aktivitas terbaru</p><h2>Tap Kartu RFID / Pemilih Terbaru</h2></div>
                        <span class="badge badge-voted"><?= count($recentVotes) ?> terbaru</span>
                    </div>
                    <?php if ($recentVotes === []): ?>
                        <p class="muted">Belum ada suara masuk.</p>
                    <?php else: ?>
                        <div class="table-wrap">
                            <table>
                                <thead><tr><th>Pemilih</th><th>Kelas</th><th>UID RFID</th><th>Waktu memilih</th><th>Status</th></tr></thead>
                                <tbody>
                                    <?php foreach ($recentVotes as $vote): ?>
                                        <tr>
                                            <td><?= admin_escape($vote['nama']) ?></td>
                                            <td><?= admin_escape($vote['kelas']) ?></td>
                                            <td><?= admin_escape($vote['rfid_uid'] ?: '—') ?></td>
                                            <td><?= admin_escape($vote['created_at']) ?></td>
                                            <td><span class="badge badge-voted">Sudah Memilih</span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </section>
            </main>
            <footer class="site-footer">© 2026 OSIS &amp; Laboratorium RPL — SMK PGRI 2 Ponorogo</footer>
        </div>
    </div>
</body>
</html>
