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
        $uidInput = $_POST['rfid_uid'] ?? '';
        $uid = is_string($uidInput) ? strtoupper(trim($uidInput)) : '';

        try {
            if ($voterId === false || $voterId < 1) {
                throw new RuntimeException('Data pemilih tidak valid.');
            }
            if (strlen($uid) > 100) {
                throw new RuntimeException('UID RFID maksimal 100 karakter.');
            }

            $voterCheck = $pdo->prepare('SELECT id FROM voters WHERE id = :id LIMIT 1');
            $voterCheck->execute(['id' => $voterId]);
            if ($voterCheck->fetchColumn() === false) {
                throw new RuntimeException('Data pemilih tidak ditemukan.');
            }

            $update = $pdo->prepare('UPDATE voters SET rfid_uid = :rfid_uid WHERE id = :id');
            $update->execute(['rfid_uid' => $uid === '' ? null : $uid, 'id' => $voterId]);
            admin_flash('success', $uid === '' ? 'UID RFID berhasil dihapus dari pemilih.' : 'UID RFID berhasil disimpan.');
            header('Location: daftar_rfid.php');
            exit;
        } catch (RuntimeException $exception) {
            $errorMessage = $exception->getMessage();
        } catch (PDOException $exception) {
            error_log('Gagal menyimpan UID RFID pemilih: ' . $exception->getMessage());
            $errorMessage = admin_is_unique_violation($exception)
                ? 'UID RFID tersebut sudah terdaftar pada pemilih lain.'
                : 'UID RFID tidak dapat disimpan saat ini.';
        }
    }
}

$voters = $pdo->query(
    'SELECT id, nama, kelas, token, rfid_uid, status_memilih
     FROM voters
     ORDER BY nama ASC, id ASC'
)->fetchAll();
$flash = admin_take_flash();
$csrfToken = csrf_token();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar RFID — Pemilihan Ketua OSIS SMK PGRI 2 Ponorogo</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="admin-layout"><?php require __DIR__ . '/_sidebar.php'; ?><div class="admin-content">
        <header class="admin-topbar"><strong>Panel Admin</strong><span>Perangkat pemilih</span></header>
        <main class="admin-main">
            <p class="eyebrow">Perlengkapan pemilihan</p><h1>Daftar RFID</h1><p class="muted">Daftarkan UID kartu pada data pemilih. UID kosong akan menghapus pendaftaran kartu.</p>
            <?php admin_render_flash($flash); ?>
            <?php if ($errorMessage !== ''): ?><p class="admin-alert admin-alert-error" role="alert"><?= admin_escape($errorMessage) ?></p><?php endif; ?>
            <section class="content-card admin-section">
                <div class="section-heading"><div><p class="eyebrow">Registrasi kartu</p><h2>UID RFID Pemilih</h2></div><span class="badge badge-open"><?= count(array_filter($voters, static fn (array $voter): bool => $voter['rfid_uid'] !== null)) ?> terdaftar</span></div>
                <?php if ($voters === []): ?><p class="muted">Belum ada data pemilih.</p><?php else: ?>
                    <div class="table-wrap"><table>
                        <thead><tr><th>Nama / Kelas</th><th>Token</th><th>UID RFID</th><th>Status</th><th>Ubah UID</th></tr></thead>
                        <tbody><?php foreach ($voters as $voter): ?>
                            <tr>
                                <td><strong><?= admin_escape($voter['nama']) ?></strong><br><span class="muted"><?= admin_escape($voter['kelas']) ?></span></td>
                                <td><code><?= admin_escape($voter['token']) ?></code></td>
                                <td><?= admin_escape($voter['rfid_uid'] ?: 'Belum terdaftar') ?></td>
                                <td><span class="badge <?= (int) $voter['status_memilih'] === 1 ? 'badge-voted' : 'badge-not-voted' ?>"><?= (int) $voter['status_memilih'] === 1 ? 'Sudah Memilih' : 'Belum Memilih' ?></span></td>
                                <td>
                                    <form method="post" class="inline-edit-form">
                                        <input type="hidden" name="csrf_token" value="<?= admin_escape($csrfToken) ?>">
                                        <input type="hidden" name="voter_id" value="<?= (int) $voter['id'] ?>">
                                        <label class="sr-only" for="rfid-<?= (int) $voter['id'] ?>">UID RFID <?= admin_escape($voter['nama']) ?></label>
                                        <input id="rfid-<?= (int) $voter['id'] ?>" name="rfid_uid" type="text" maxlength="100" value="<?= admin_escape($voter['rfid_uid'] ?? '') ?>" placeholder="Tempel/ketik UID" autocomplete="off">
                                        <button type="submit">Simpan</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?></tbody>
                    </table></div>
                <?php endif; ?>
            </section>
        </main>
        <footer class="site-footer">© 2026 OSIS &amp; Laboratorium RPL — SMK PGRI 2 Ponorogo</footer>
    </div></div>
</body>
</html>
