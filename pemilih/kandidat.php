<?php
declare(strict_types=1);

require_once __DIR__ . '/_auth.php';
require_once __DIR__ . '/../session.php';
require_once __DIR__ . '/../koneksi.php';

try {
    $candidates = $pdo->query(
        'SELECT id, nomor_urut, nama, kelas, foto, visi, misi
         FROM candidates
         ORDER BY nomor_urut ASC, id ASC'
    )->fetchAll();
} catch (PDOException $exception) {
    error_log('Gagal memuat kandidat di bilik suara: ' . $exception->getMessage());
    http_response_code(500);
    $candidates = [];
    $loadError = 'Daftar kandidat tidak dapat dimuat saat ini. Silakan coba lagi nanti.';
}

$csrfToken = csrf_token();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bilik Suara — Pemilihan Ketua OSIS SMK PGRI 2 Ponorogo</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="page-shell">
        <header class="voter-header">
            <img src="../assets/img/logo-smk-pgri-2-hd.png" alt="Logo SMK PGRI 2 Ponorogo">
            <span>
                <strong>E-VOTING OSIS — SMK PGRI 2 PONOROGO</strong>
                <small>Pemilihan Ketua OSIS SMK PGRI 2 Ponorogo</small>
            </span>
            <span class="voter-identity">Pemilih: <?= htmlspecialchars((string) ($_SESSION['voter_nama'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
        </header>
        <main class="voter-main">
            <p class="eyebrow">Bilik suara digital</p>
            <h1>Pilih Kandidat</h1>
            <p class="muted">Kenali kandidat dan pilih satu calon Ketua OSIS pilihan Anda.</p>
            <div class="notice">Pastikan pilihan Anda sudah benar. Suara yang dikirim tidak dapat diubah.</div>

            <?php if (isset($loadError)): ?>
                <p class="auth-error" role="alert"><?= htmlspecialchars($loadError, ENT_QUOTES, 'UTF-8') ?></p>
            <?php elseif ($candidates === []): ?>
                <section class="content-card candidate-empty">
                    <h2>Kandidat belum tersedia</h2>
                    <p class="muted">Silakan hubungi panitia pemilihan.</p>
                </section>
            <?php else: ?>
                <section class="candidate-grid" aria-label="Daftar kandidat">
                    <?php foreach ($candidates as $candidate): ?>
                        <?php
                        $candidateName = (string) $candidate['nama'];
                        $photoName = basename(str_replace('\\', '/', trim((string) $candidate['foto'])));
                        ?>
                        <article class="candidate-card">
                            <?php if ($photoName !== '' && $photoName !== '.' && $photoName !== '..'): ?>
                                <img class="candidate-photo" src="../uploads/kandidat/<?= rawurlencode($photoName) ?>" alt="Foto <?= htmlspecialchars($candidateName, ENT_QUOTES, 'UTF-8') ?>">
                            <?php else: ?>
                                <div class="candidate-photo candidate-photo-placeholder" aria-hidden="true">OSIS</div>
                            <?php endif; ?>
                            <span class="candidate-number"><?= htmlspecialchars((string) $candidate['nomor_urut'], ENT_QUOTES, 'UTF-8') ?></span>
                            <h2><?= htmlspecialchars($candidateName, ENT_QUOTES, 'UTF-8') ?></h2>
                            <p class="candidate-class">Kelas <?= htmlspecialchars((string) $candidate['kelas'], ENT_QUOTES, 'UTF-8') ?></p>
                            <div class="candidate-description">
                                <h3>Visi</h3>
                                <p><?= nl2br(htmlspecialchars((string) $candidate['visi'], ENT_QUOTES, 'UTF-8')) ?></p>
                                <h3>Misi</h3>
                                <p><?= nl2br(htmlspecialchars((string) $candidate['misi'], ENT_QUOTES, 'UTF-8')) ?></p>
                            </div>
                            <form class="vote-form" method="post" action="simpan_suara.php" data-candidate-name="<?= htmlspecialchars($candidateName, ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="candidate_id" value="<?= htmlspecialchars((string) $candidate['id'], ENT_QUOTES, 'UTF-8') ?>">
                                <button class="button button-gold" type="submit">Pilih</button>
                            </form>
                        </article>
                    <?php endforeach; ?>
                </section>
            <?php endif; ?>
        </main>
        <footer class="site-footer">© 2026 OSIS &amp; Laboratorium RPL — SMK PGRI 2 Ponorogo</footer>
    </div>

    <dialog class="vote-dialog" id="vote-confirmation" aria-labelledby="vote-dialog-title">
        <div class="vote-dialog-content">
            <p class="eyebrow">Konfirmasi pilihan</p>
            <h2 id="vote-dialog-title">Kirim suara Anda?</h2>
            <p>Anda akan memilih <strong id="selected-candidate"></strong>. Pilihan tidak dapat diubah setelah dikirim.</p>
            <div class="vote-dialog-actions">
                <button class="button button-secondary" type="button" data-dialog-cancel>Periksa lagi</button>
                <button class="button button-gold" type="button" data-dialog-confirm>Ya, kirim suara</button>
            </div>
        </div>
    </dialog>
    <script src="../assets/js/voting.js" defer></script>
</body>
</html>
