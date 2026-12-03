<?php
declare(strict_types=1);

require_once __DIR__ . '/_common.php';

try {
    $electionStatus = $pdo->query('SELECT status_pemilihan FROM settings ORDER BY id ASC LIMIT 1')->fetchColumn();
    $results = [];
    $totalVotes = 0;

    if ($electionStatus === 'ditutup') {
        $results = $pdo->query(
            'SELECT c.id, c.nomor_urut, c.nama, c.kelas, c.foto, COUNT(v.id) AS jumlah_suara
             FROM candidates c
             LEFT JOIN votes v ON v.candidate_id = c.id
             GROUP BY c.id, c.nomor_urut, c.nama, c.kelas, c.foto
             ORDER BY jumlah_suara DESC, c.nomor_urut ASC, c.id ASC'
        )->fetchAll();
        $totalVotes = (int) $pdo->query('SELECT COUNT(*) FROM votes')->fetchColumn();
    }
} catch (PDOException $exception) {
    error_log('Gagal memuat quick count: ' . $exception->getMessage());
    http_response_code(500);
    $electionStatus = false;
    $results = [];
    $totalVotes = 0;
    $loadError = 'Data quick count tidak dapat dimuat saat ini.';
}

$topVotes = $results !== [] ? (int) $results[0]['jumlah_suara'] : 0;
$labels = [];
$voteCounts = [];
foreach ($results as $result) {
    $voteCount = (int) $result['jumlah_suara'];
    $labels[] = 'No. ' . $result['nomor_urut'] . ' — ' . $result['nama'];
    $voteCounts[] = $voteCount;
}
$flash = admin_take_flash();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Quick Count — Pemilihan Ketua OSIS SMK PGRI 2 Ponorogo</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="admin-layout"><?php require __DIR__ . '/_sidebar.php'; ?><div class="admin-content">
        <header class="admin-topbar"><strong>Panel Admin</strong><span>Quick Count</span></header>
        <main class="admin-main">
            <p class="eyebrow">Rekapitulasi</p><h1>Quick Count</h1><p class="muted">Pemilihan Ketua OSIS SMK PGRI 2 Ponorogo</p>
            <?php admin_render_flash($flash); ?>
            <?php if (isset($loadError)): ?>
                <p class="admin-alert admin-alert-error" role="alert"><?= admin_escape($loadError) ?></p>
            <?php elseif ($electionStatus !== 'ditutup'): ?>
                <section class="content-card quick-count-locked">
                    <span class="quick-count-lock" aria-hidden="true">⌑</span>
                    <h2>Hasil belum tersedia</h2>
                    <p class="muted">Quick Count hanya dapat dilihat setelah pemilihan ditutup.</p>
                    <span class="badge <?= $electionStatus === 'dibuka' ? 'badge-open' : 'badge-closed' ?>">Status: <?= admin_escape($electionStatus === 'dibuka' ? 'Dibuka' : 'Belum diatur') ?></span>
                </section>
            <?php else: ?>
                <section class="quick-count-summary">
                    <div><span class="stat-label">Total Suara Sah</span><strong class="stat-value"><?= number_format($totalVotes, 0, ',', '.') ?></strong></div>
                    <span class="badge badge-closed">Pemilihan Ditutup</span>
                </section>
                <section class="content-card admin-section">
                    <div class="section-heading"><div><p class="eyebrow">Perolehan suara</p><h2>Hasil per Kandidat</h2></div></div>
                    <?php if ($results === []): ?>
                        <p class="muted">Belum ada kandidat yang terdaftar.</p>
                    <?php else: ?>
                        <div class="table-wrap"><table>
                            <thead><tr><th>Kandidat</th><th>Jumlah Suara</th><th>Persentase</th><th>Hasil</th></tr></thead>
                            <tbody><?php foreach ($results as $result): ?>
                                <?php
                                $voteCount = (int) $result['jumlah_suara'];
                                $percentage = $totalVotes > 0 ? round(($voteCount / $totalVotes) * 100, 1) : 0.0;
                                $photoName = basename(str_replace('\\', '/', (string) $result['foto']));
                                $isWinner = $topVotes > 0 && $voteCount === $topVotes;
                                ?>
                                <tr<?= $isWinner ? ' class="winner-row"' : '' ?>>
                                    <td class="result-candidate">
                                        <?php if ($photoName !== ''): ?><img class="table-photo" src="../uploads/kandidat/<?= rawurlencode($photoName) ?>" alt="Foto <?= admin_escape($result['nama']) ?>"><?php else: ?><span class="table-photo table-photo-empty">—</span><?php endif; ?>
                                        <span><strong>No. <?= admin_escape($result['nomor_urut']) ?> — <?= admin_escape($result['nama']) ?></strong><br><span class="muted"><?= admin_escape($result['kelas']) ?></span></span>
                                    </td>
                                    <td><?= number_format($voteCount, 0, ',', '.') ?></td>
                                    <td><?= number_format($percentage, 1, ',', '.') ?>%</td>
                                    <td><?= $isWinner ? '<span class="badge badge-winner">Suara terbanyak</span>' : '<span class="muted">—</span>' ?></td>
                                </tr>
                            <?php endforeach; ?></tbody>
                        </table></div>
                    <?php endif; ?>
                </section>
                <?php if ($results !== []): ?>
                    <section class="chart-grid" aria-label="Grafik hasil pemilihan">
                        <article class="content-card chart-card"><h2>Grafik Batang</h2><div class="chart-container"><canvas id="votes-bar-chart" role="img" aria-label="Grafik batang jumlah suara kandidat"></canvas></div></article>
                        <article class="content-card chart-card"><h2>Grafik Donat</h2><div class="chart-container chart-container-doughnut"><canvas id="votes-doughnut-chart" role="img" aria-label="Grafik donat persentase suara kandidat"></canvas></div></article>
                    </section>
                    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js" defer></script>
                    <script>
                        window.addEventListener('DOMContentLoaded', () => {
                            if (typeof Chart === 'undefined') return;
                            const labels = <?= json_encode($labels, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                            const votes = <?= json_encode($voteCounts, JSON_NUMERIC_CHECK) ?>;
                            const colors = ['#0f294a', '#f59e0b', '#15803d', '#2563eb', '#9333ea', '#0891b2', '#be123c'];
                            const chartColors = labels.map((_, index) => colors[index % colors.length]);
                            const common = { responsive: true, maintainAspectRatio: false };
                            new Chart(document.getElementById('votes-bar-chart'), {
                                type: 'bar',
                                data: { labels, datasets: [{ label: 'Jumlah suara', data: votes, backgroundColor: chartColors, borderRadius: 8, maxBarThickness: 54 }] },
                                options: { ...common, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }, plugins: { legend: { display: false } } }
                            });
                            new Chart(document.getElementById('votes-doughnut-chart'), {
                                type: 'doughnut',
                                data: { labels, datasets: [{ data: votes, backgroundColor: chartColors, borderWidth: 2, borderColor: '#fff' }] },
                                options: { ...common, plugins: { legend: { position: 'bottom' } } }
                            });
                        });
                    </script>
                <?php endif; ?>
            <?php endif; ?>
        </main>
        <footer class="site-footer">© 2026 OSIS &amp; Laboratorium RPL — SMK PGRI 2 Ponorogo</footer>
    </div></div>
</body>
</html>
