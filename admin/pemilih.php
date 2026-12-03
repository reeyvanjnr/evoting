<?php
declare(strict_types=1);

require_once __DIR__ . '/_common.php';
require_once __DIR__ . '/../session.php';

$errorMessage = '';
$formValues = ['nama' => '', 'kelas' => ''];
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
$editingVoter = null;

if (is_int($editId) && $editId > 0) {
    $statement = $pdo->prepare('SELECT id, nama, kelas FROM voters WHERE id = :id LIMIT 1');
    $statement->execute(['id' => $editId]);
    $editingVoter = $statement->fetch();
    if ($editingVoter === false) {
        $editId = null;
        $errorMessage = 'Data pemilih yang akan diubah tidak ditemukan.';
    } else {
        $formValues = $editingVoter;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!has_valid_csrf_token($_POST['csrf_token'] ?? null)) {
        $errorMessage = 'Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.';
    } else {
        $action = $_POST['action'] ?? '';
        $voterId = filter_var($_POST['voter_id'] ?? null, FILTER_VALIDATE_INT);

        try {
            if ($action === 'delete' && $voterId !== false && $voterId > 0) {
                $voteCheck = $pdo->prepare('SELECT COUNT(*) FROM votes WHERE voter_id = :id');
                $voteCheck->execute(['id' => $voterId]);
                if ((int) $voteCheck->fetchColumn() > 0) {
                    throw new RuntimeException('Pemilih yang sudah menggunakan hak pilih tidak dapat dihapus.');
                }

                $delete = $pdo->prepare('DELETE FROM voters WHERE id = :id');
                $delete->execute(['id' => $voterId]);
                if ($delete->rowCount() !== 1) {
                    throw new RuntimeException('Data pemilih tidak ditemukan atau sudah dihapus.');
                }
                admin_flash('success', 'Data pemilih berhasil dihapus.');
                header('Location: pemilih.php');
                exit;
            }

            if (!in_array($action, ['create', 'update'], true)) {
                throw new RuntimeException('Aksi data pemilih tidak valid.');
            }

            $nameInput = $_POST['nama'] ?? '';
            $classInput = $_POST['kelas'] ?? '';
            $name = is_string($nameInput) ? trim($nameInput) : '';
            $class = is_string($classInput) ? trim($classInput) : '';
            $formValues = ['nama' => $name, 'kelas' => $class];

            if ($name === '' || strlen($name) > 100 || $class === '' || strlen($class) > 30) {
                throw new RuntimeException('Nama wajib diisi (maksimal 100 karakter) dan kelas wajib diisi (maksimal 30 karakter).');
            }

            if ($action === 'create') {
                $token = admin_token($pdo);
                $insert = $pdo->prepare(
                    'INSERT INTO voters (nama, kelas, token, rfid_uid, status_memilih)
                     VALUES (:nama, :kelas, :token, NULL, 0)'
                );
                $insert->execute(['nama' => $name, 'kelas' => $class, 'token' => $token]);
                admin_flash('success', 'Pemilih berhasil ditambahkan. Token awal: ' . $token);
            } else {
                if ($voterId === false || $voterId < 1) {
                    throw new RuntimeException('ID pemilih tidak valid.');
                }
                $update = $pdo->prepare('UPDATE voters SET nama = :nama, kelas = :kelas WHERE id = :id');
                $update->execute(['nama' => $name, 'kelas' => $class, 'id' => $voterId]);
                admin_flash('success', 'Data pemilih berhasil diperbarui.');
            }

            header('Location: pemilih.php');
            exit;
        } catch (RuntimeException $exception) {
            $errorMessage = $exception->getMessage();
            $editId = $action === 'update' && $voterId !== false ? $voterId : null;
        } catch (PDOException $exception) {
            error_log('Gagal mengelola data pemilih: ' . $exception->getMessage());
            $errorMessage = 'Data pemilih tidak dapat disimpan saat ini.';
        }
    }
}

$voters = $pdo->query(
    'SELECT v.id, v.nama, v.kelas, v.token, v.rfid_uid, v.status_memilih,
            (SELECT COUNT(*) FROM votes votes WHERE votes.voter_id = v.id) AS has_vote
     FROM voters v
     ORDER BY v.nama ASC, v.id ASC'
)->fetchAll();
$flash = admin_take_flash();
$csrfToken = csrf_token();
$isEditing = $editId !== null;
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Data Pemilih — Pemilihan Ketua OSIS SMK PGRI 2 Ponorogo</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="admin-layout"><?php require __DIR__ . '/_sidebar.php'; ?><div class="admin-content">
        <header class="admin-topbar"><strong>Panel Admin</strong><span>Pengelolaan data pemilih</span></header>
        <main class="admin-main">
            <p class="eyebrow">Data pemilihan</p><h1>Data Pemilih</h1><p class="muted">Pemilihan Ketua OSIS SMK PGRI 2 Ponorogo</p>
            <?php admin_render_flash($flash); ?>
            <?php if ($errorMessage !== ''): ?><p class="admin-alert admin-alert-error" role="alert"><?= admin_escape($errorMessage) ?></p><?php endif; ?>

            <section class="content-card admin-section">
                <div class="section-heading"><div><p class="eyebrow"><?= $isEditing ? 'Ubah data' : 'Daftar pemilih' ?></p><h2><?= $isEditing ? 'Ubah Pemilih' : 'Tambah Pemilih' ?></h2></div><?php if ($isEditing): ?><a class="button button-secondary" href="pemilih.php">Batal mengubah</a><?php endif; ?></div>
                <form method="post" class="admin-form-grid admin-form-compact">
                    <input type="hidden" name="csrf_token" value="<?= admin_escape($csrfToken) ?>">
                    <input type="hidden" name="action" value="<?= $isEditing ? 'update' : 'create' ?>">
                    <?php if ($isEditing): ?><input type="hidden" name="voter_id" value="<?= (int) $editId ?>"><?php endif; ?>
                    <div class="field"><label for="nama">Nama pemilih</label><input id="nama" name="nama" type="text" maxlength="100" value="<?= admin_escape($formValues['nama']) ?>" required></div>
                    <div class="field"><label for="kelas">Kelas</label><input id="kelas" name="kelas" type="text" maxlength="30" value="<?= admin_escape($formValues['kelas']) ?>" required></div>
                    <div class="field admin-form-submit"><span class="field-label">Aksi</span><button type="submit"><?= $isEditing ? 'Simpan perubahan' : 'Tambah pemilih' ?></button></div>
                </form>
                <?php if (!$isEditing): ?><p class="form-note">Token unik format EV + 4 karakter acak akan dibuat otomatis untuk pemilih baru.</p><?php endif; ?>
            </section>

            <section class="content-card admin-section">
                <div class="section-heading"><div><p class="eyebrow">Daftar pemilih</p><h2>Data Pemilih Terdaftar</h2></div><span class="badge badge-open"><?= count($voters) ?> pemilih</span></div>
                <?php if ($voters === []): ?><p class="muted">Belum ada data pemilih.</p><?php else: ?>
                    <div class="table-wrap"><table>
                        <thead><tr><th>Nama / Kelas</th><th>Token</th><th>UID RFID</th><th>Status</th><th>Aksi</th></tr></thead>
                        <tbody><?php foreach ($voters as $voter): ?>
                            <tr>
                                <td><strong><?= admin_escape($voter['nama']) ?></strong><br><span class="muted"><?= admin_escape($voter['kelas']) ?></span></td>
                                <td><code><?= admin_escape($voter['token']) ?></code></td>
                                <td><?= admin_escape($voter['rfid_uid'] ?: '—') ?></td>
                                <td><span class="badge <?= (int) $voter['status_memilih'] === 1 ? 'badge-voted' : 'badge-not-voted' ?>"><?= (int) $voter['status_memilih'] === 1 ? 'Sudah Memilih' : 'Belum Memilih' ?></span></td>
                                <td><div class="action-buttons"><a class="button button-secondary" href="pemilih.php?edit=<?= (int) $voter['id'] ?>">Ubah</a>
                                    <?php if ((int) $voter['has_vote'] === 0): ?>
                                        <form method="post" onsubmit="return confirm('Hapus data pemilih ini?');">
                                            <input type="hidden" name="csrf_token" value="<?= admin_escape($csrfToken) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="voter_id" value="<?= (int) $voter['id'] ?>">
                                            <button class="button-danger" type="submit">Hapus</button>
                                        </form>
                                    <?php endif; ?>
                                </div></td>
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
