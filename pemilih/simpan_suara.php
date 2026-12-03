<?php
declare(strict_types=1);

require_once __DIR__ . '/_auth.php';
require_once __DIR__ . '/../session.php';
require_once __DIR__ . '/../koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: kandidat.php');
    exit;
}

$errorMessage = '';
$errorStatus = 400;
$candidateInput = $_POST['candidate_id'] ?? null;
$candidateId = is_string($candidateInput) ? filter_var($candidateInput, FILTER_VALIDATE_INT) : false;
$voterId = $_SESSION['voter_id'];
$voterName = (string) ($_SESSION['voter_nama'] ?? 'Pemilih');

if (!has_valid_csrf_token($_POST['csrf_token'] ?? null)) {
    $errorMessage = 'Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.';
} elseif ($candidateId === false || $candidateId < 1) {
    $errorMessage = 'Kandidat yang dipilih tidak valid.';
} else {
    try {
        $pdo->beginTransaction();

        $settingsStatement = $pdo->query(
            'SELECT status_pemilihan
             FROM settings
             ORDER BY id ASC
             LIMIT 1
             LOCK IN SHARE MODE'
        );
        $electionStatus = $settingsStatement->fetchColumn();

        if ($electionStatus === false) {
            throw new RuntimeException('Status pemilihan belum tersedia.');
        }

        if ($electionStatus !== 'dibuka') {
            $pdo->rollBack();
            $errorMessage = $electionStatus === 'ditutup'
                ? 'Pemilihan sedang ditutup. Suara Anda belum disimpan.'
                : 'Status pemilihan tidak valid. Silakan hubungi panitia.';
            $errorStatus = 409;
        } else {
            $voterStatement = $pdo->prepare(
                'SELECT status_memilih
                 FROM voters
                 WHERE id = :voter_id
                 FOR UPDATE'
            );
            $voterStatement->execute(['voter_id' => $voterId]);
            $voter = $voterStatement->fetch();

            if ($voter === false) {
                $pdo->rollBack();
                unset($_SESSION['voter_id'], $_SESSION['voter_nama']);
                session_regenerate_id(true);
                header('Location: ../login_pemilih.php');
                exit;
            }

            if ((int) $voter['status_memilih'] !== 0) {
                $pdo->rollBack();
                $errorMessage = 'Anda sudah menggunakan hak pilih.';
                $errorStatus = 409;
            } else {
                $candidateStatement = $pdo->prepare('SELECT id FROM candidates WHERE id = :candidate_id LIMIT 1');
                $candidateStatement->execute(['candidate_id' => $candidateId]);

                if ($candidateStatement->fetchColumn() === false) {
                    $pdo->rollBack();
                    $errorMessage = 'Kandidat yang dipilih tidak ditemukan.';
                    $errorStatus = 404;
                } else {
                    $voteStatement = $pdo->prepare(
                        'INSERT INTO votes (voter_id, candidate_id, created_at)
                         VALUES (:voter_id, :candidate_id, CURRENT_TIMESTAMP)'
                    );
                    $voteStatement->execute([
                        'voter_id' => $voterId,
                        'candidate_id' => $candidateId,
                    ]);

                    $updateStatement = $pdo->prepare(
                        'UPDATE voters
                         SET status_memilih = 1
                         WHERE id = :voter_id AND status_memilih = 0'
                    );
                    $updateStatement->execute(['voter_id' => $voterId]);

                    if ($updateStatement->rowCount() !== 1) {
                        throw new RuntimeException('Status pemilih berubah saat penyimpanan suara.');
                    }

                    $pdo->commit();
                    unset($_SESSION['voter_id'], $_SESSION['voter_nama'], $_SESSION['csrf_token']);
                    session_regenerate_id(true);
                }
            }
        }
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        if (($exception->errorInfo[0] ?? null) === '23000' && (int) ($exception->errorInfo[1] ?? 0) === 1062) {
            $errorMessage = 'Suara Anda sudah tercatat. Setiap pemilih hanya dapat memilih satu kali.';
            $errorStatus = 409;
        } else {
            error_log('Gagal menyimpan suara pemilih: ' . $exception->getMessage());
            $errorMessage = 'Suara belum dapat disimpan karena terjadi kesalahan. Silakan coba lagi.';
            $errorStatus = 500;
        }
    } catch (RuntimeException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log('Transaksi pemungutan suara dibatalkan: ' . $exception->getMessage());
        $errorMessage = 'Suara belum dapat disimpan karena status pemilihan bermasalah. Silakan hubungi panitia.';
        $errorStatus = 500;
    }
}

if ($errorMessage !== '') {
    http_response_code($errorStatus);
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $errorMessage === '' ? 'Terima Kasih' : 'Suara Belum Tersimpan' ?> — Pemilihan Ketua OSIS SMK PGRI 2 Ponorogo</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <?php if ($errorMessage === ''): ?>
        <meta http-equiv="refresh" content="8;url=../login_pemilih.php">
    <?php endif; ?>
</head>
<body>
    <div class="page-shell">
        <header class="voter-header">
            <img src="../assets/img/logo-smk-pgri-2-hd.png" alt="Logo SMK PGRI 2 Ponorogo">
            <span>
                <strong>E-VOTING OSIS — SMK PGRI 2 PONOROGO</strong>
                <small>Pemilihan Ketua OSIS SMK PGRI 2 Ponorogo</small>
            </span>
        </header>
        <main class="voter-main">
            <section class="content-card vote-result<?= $errorMessage === '' ? ' vote-success' : ' vote-failure' ?>">
                <?php if ($errorMessage === ''): ?>
                    <div class="result-icon" aria-hidden="true">✓</div>
                    <p class="eyebrow">Suara berhasil disimpan</p>
                    <h1>Terima kasih, <?= htmlspecialchars($voterName, ENT_QUOTES, 'UTF-8') ?>.</h1>
                    <p class="muted">Partisipasi Anda telah tercatat dalam Pemilihan Ketua OSIS SMK PGRI 2 Ponorogo.</p>
                    <p class="form-note">Anda akan diarahkan kembali ke halaman login dalam beberapa detik.</p>
                    <a class="button" href="../login_pemilih.php">Kembali ke login sekarang</a>
                <?php else: ?>
                    <p class="eyebrow">Pemilihan Ketua OSIS SMK PGRI 2 Ponorogo</p>
                    <h1>Suara belum tersimpan</h1>
                    <p class="auth-error" role="alert"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p>
                    <a class="button" href="kandidat.php">Kembali ke bilik suara</a>
                <?php endif; ?>
            </section>
        </main>
        <footer class="site-footer">© 2026 OSIS &amp; Laboratorium RPL — SMK PGRI 2 Ponorogo</footer>
    </div>
</body>
</html>
