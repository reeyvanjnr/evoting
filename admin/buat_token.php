<?php
declare(strict_types=1);

require_once __DIR__ . '/_common.php';
require_once __DIR__ . '/../session.php';

$errorMessage = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!has_valid_csrf_token($_POST['csrf_token'] ?? null)) {
        $errorMessage = 'Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.';
    } else {
        $voterInput = $_POST['voter_id'] ?? '';
        $voterId = is_string($voterInput) ? filter_var($voterInput, FILTER_VALIDATE_INT) : false;

        try {
            if ($voterId === false || $voterId < 1) {
                throw new RuntimeException('Pilih pemilih yang valid.');
            }

            $voterCheck = $pdo->prepare('SELECT status_memilih FROM voters WHERE id = :id LIMIT 1');
            $voterCheck->execute(['id' => $voterId]);
            $voter = $voterCheck->fetch();
            if ($voter === false) {
                throw new RuntimeException('Data pemilih tidak ditemukan.');
            }
            if ((int) $voter['status_memilih'] === 1) {
                throw new RuntimeException('Token pemilih yang sudah menggunakan hak pilih tidak dapat diganti.');
            }

            $token = admin_token($pdo);
            $update = $pdo->prepare('UPDATE voters SET token = :token WHERE id = :id AND status_memilih = 0');
            $update->execute(['token' => $token, 'id' => $voterId]);
            if ($update->rowCount() !== 1) {
                throw new RuntimeException('Token tidak dapat diperbarui. Periksa kembali status pemilih.');
            }

            admin_flash('success', 'Token baru berhasil dibuat: ' . $token);
            header('Location: buat_token.php');
            exit;
        } catch (RuntimeException $exception) {
            $errorMessage = $exception->getMessage();
        } catch (PDOException $exception) {
            error_log('Gagal membuat token pemilih: ' . $exception->getMessage());
            $errorMessage = 'Token tidak dapat dibuat saat ini.';
        }
    }
}

$voters = $pdo->query(
    'SELECT id, nama, kelas, token, status_memilih
     FROM voters
     ORDER BY status_memilih ASC, nama ASC'
)->fetchAll();
$flash = admin_take_flash();
$csrfToken = csrf_token();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Buat Token — Pemilihan Ketua OSIS SMK PGRI 2 Ponorogo</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="admin-layout"><?php require __DIR__ . '/_sidebar.php'; ?><div class="admin-content">
        <header class="admin-topbar"><strong>Panel Admin</strong><span>Pembuatan token</span></header>
        <main class="admin-main">
            <p class="eyebrow">Perlengkapan pemilihan</p><h1>Buat Token Pemilih</h1><p class="muted">Pemilihan Ketua OSIS SMK PGRI 2 Ponorogo</p>
            <?php admin_render_flash($flash); ?>
            <?php if ($errorMessage !== ''): ?><p class="admin-alert admin-alert-error" role="alert"><?= admin_escape($errorMessage) ?></p><?php endif; ?>
            <section class="content-card admin-section">
                <h2>Generate token unik</h2>
                <p class="muted">Buat token baru dengan format EV + 4 karakter acak. Token lama akan diganti dan token pemilih yang sudah memilih tidak dapat diubah.</p>
                <form method="post" class="admin-form-grid admin-form-compact">
                    <input type="hidden" name="csrf_token" value="<?= admin_escape($csrfToken) ?>">
                    <div class="field"><label for="voter_id">Pemilih</label>
                        <select id="voter_id" name="voter_id" required>
                            <option value="">Pilih pemilih</option>
                            <?php foreach ($voters as $voter): ?>
                                <option value="<?= (int) $voter['id'] ?>" <?= (int) $voter['status_memilih'] === 1 ? 'disabled' : '' ?>>
                                    <?= admin_escape($voter['nama']) ?> — <?= admin_escape($voter['kelas']) ?><?= (int) $voter['status_memilih'] === 1 ? ' (sudah memilih)' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field admin-form-submit"><span class="field-label">Aksi</span><button type="submit">Buat token baru</button></div>
                </form>
            </section>
            <section class="content-card admin-section">
                <div class="section-heading"><div><p class="eyebrow">Token aktif</p><h2>Token Pemilih</h2></div></div>
                <?php if ($voters === []): ?><p class="muted">Belum ada data pemilih.</p><?php else: ?>
                    <div class="table-wrap"><table>
                        <thead><tr><th>Nama</th><th>Kelas</th><th>Token</th><th>Status</th></tr></thead>
                        <tbody><?php foreach ($voters as $voter): ?><tr>
                            <td><?= admin_escape($voter['nama']) ?></td><td><?= admin_escape($voter['kelas']) ?></td>
                            <td><code><?= admin_escape($voter['token']) ?></code></td>
                            <td><span class="badge <?= (int) $voter['status_memilih'] === 1 ? 'badge-voted' : 'badge-not-voted' ?>"><?= (int) $voter['status_memilih'] === 1 ? 'Sudah Memilih' : 'Belum Memilih' ?></span></td>
                        </tr><?php endforeach; ?></tbody>
                    </table></div>
                <?php endif; ?>
            </section>
        </main>
        <footer class="site-footer">© 2026 OSIS &amp; Laboratorium RPL — SMK PGRI 2 Ponorogo</footer>
    </div></div>
</body>
</html>
