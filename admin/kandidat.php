<?php
declare(strict_types=1);

require_once __DIR__ . '/_common.php';
require_once __DIR__ . '/../session.php';

$errorMessage = '';
$newPhoto = '';
$editingCandidate = null;
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
$formValues = ['nomor_urut' => '', 'nama' => '', 'kelas' => '', 'visi' => '', 'misi' => ''];
$existingPhoto = '';

if (is_int($editId) && $editId > 0) {
    $editStatement = $pdo->prepare('SELECT * FROM candidates WHERE id = :id LIMIT 1');
    $editStatement->execute(['id' => $editId]);
    $editingCandidate = $editStatement->fetch();
    if ($editingCandidate === false) {
        $editId = null;
        $errorMessage = 'Kandidat yang akan diubah tidak ditemukan.';
    } else {
        $formValues = $editingCandidate;
        $existingPhoto = (string) $editingCandidate['foto'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!has_valid_csrf_token($_POST['csrf_token'] ?? null)) {
        $errorMessage = 'Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.';
    } else {
        $action = $_POST['action'] ?? '';
        $candidateId = filter_var($_POST['candidate_id'] ?? null, FILTER_VALIDATE_INT);

        try {
            if ($action === 'delete' && $candidateId !== false && $candidateId > 0) {
                $voteCheck = $pdo->prepare('SELECT COUNT(*) FROM votes WHERE candidate_id = :id');
                $voteCheck->execute(['id' => $candidateId]);
                if ((int) $voteCheck->fetchColumn() > 0) {
                    throw new RuntimeException('Kandidat yang sudah menerima suara tidak dapat dihapus.');
                }

                $photoStatement = $pdo->prepare('SELECT foto FROM candidates WHERE id = :id');
                $photoStatement->execute(['id' => $candidateId]);
                $oldPhoto = $photoStatement->fetchColumn();
                $deleteStatement = $pdo->prepare('DELETE FROM candidates WHERE id = :id');
                $deleteStatement->execute(['id' => $candidateId]);
                if ($deleteStatement->rowCount() !== 1) {
                    throw new RuntimeException('Kandidat tidak ditemukan atau sudah dihapus.');
                }

                if (is_string($oldPhoto)) {
                    admin_remove_candidate_photo($oldPhoto);
                }
                admin_flash('success', 'Data kandidat berhasil dihapus.');
                header('Location: kandidat.php');
                exit;
            }

            if (!in_array($action, ['create', 'update'], true)) {
                throw new RuntimeException('Aksi kandidat tidak valid.');
            }

            $numberInput = $_POST['nomor_urut'] ?? '';
            $number = is_string($numberInput) ? filter_var($numberInput, FILTER_VALIDATE_INT) : false;
            $name = trim(is_string($_POST['nama'] ?? null) ? $_POST['nama'] : '');
            $class = trim(is_string($_POST['kelas'] ?? null) ? $_POST['kelas'] : '');
            $vision = trim(is_string($_POST['visi'] ?? null) ? $_POST['visi'] : '');
            $mission = trim(is_string($_POST['misi'] ?? null) ? $_POST['misi'] : '');
            $formValues = ['nomor_urut' => $numberInput, 'nama' => $name, 'kelas' => $class, 'visi' => $vision, 'misi' => $mission];
            $editId = $action === 'update' && $candidateId !== false && $candidateId > 0 ? $candidateId : null;

            if ($number === false || $number < 1 || $name === '' || strlen($name) > 100 || $class === '' || strlen($class) > 30 || $vision === '' || $mission === '') {
                throw new RuntimeException('Lengkapi nomor urut, nama (maksimal 100 karakter), kelas (maksimal 30 karakter), visi, dan misi.');
            }

            if ($action === 'update' && $editId === null) {
                throw new RuntimeException('ID kandidat tidak valid.');
            }

            $existingPhoto = '';
            if ($editId !== null) {
                $photoQuery = $pdo->prepare('SELECT foto FROM candidates WHERE id = :id LIMIT 1');
                $photoQuery->execute(['id' => $editId]);
                $photoValue = $photoQuery->fetchColumn();
                if ($photoValue === false) {
                    throw new RuntimeException('Kandidat yang akan diubah tidak ditemukan.');
                }
                $existingPhoto = (string) $photoValue;
            }

            $newPhoto = admin_store_candidate_photo($_FILES['foto'] ?? []);
            $photoToSave = $newPhoto !== '' ? $newPhoto : $existingPhoto;

            if ($action === 'create') {
                $statement = $pdo->prepare(
                    'INSERT INTO candidates (nomor_urut, nama, kelas, foto, visi, misi)
                     VALUES (:nomor_urut, :nama, :kelas, :foto, :visi, :misi)'
                );
            } else {
                $statement = $pdo->prepare(
                    'UPDATE candidates
                     SET nomor_urut = :nomor_urut, nama = :nama, kelas = :kelas, foto = :foto, visi = :visi, misi = :misi
                     WHERE id = :id'
                );
                $statement->bindValue(':id', $editId, PDO::PARAM_INT);
            }

            $statement->bindValue(':nomor_urut', $number, PDO::PARAM_INT);
            $statement->bindValue(':nama', $name);
            $statement->bindValue(':kelas', $class);
            $statement->bindValue(':foto', $photoToSave);
            $statement->bindValue(':visi', $vision);
            $statement->bindValue(':misi', $mission);
            $statement->execute();

            if ($newPhoto !== '' && $existingPhoto !== '') {
                admin_remove_candidate_photo($existingPhoto);
            }
            admin_flash('success', $action === 'create' ? 'Kandidat berhasil ditambahkan.' : 'Data kandidat berhasil diperbarui.');
            header('Location: kandidat.php');
            exit;
        } catch (RuntimeException $exception) {
            if ($newPhoto !== '') {
                admin_remove_candidate_photo($newPhoto);
            }
            $errorMessage = $exception->getMessage();
        } catch (PDOException $exception) {
            if ($newPhoto !== '') {
                admin_remove_candidate_photo($newPhoto);
            }
            error_log('Gagal menyimpan data kandidat: ' . $exception->getMessage());
            $errorMessage = admin_is_unique_violation($exception)
                ? 'Data kandidat bertabrakan dengan data yang sudah ada.'
                : 'Data kandidat tidak dapat disimpan saat ini.';
        }
    }
}

$candidates = $pdo->query(
    'SELECT c.*, (SELECT COUNT(*) FROM votes v WHERE v.candidate_id = c.id) AS jumlah_suara
     FROM candidates c
     ORDER BY c.nomor_urut ASC, c.id ASC'
)->fetchAll();
$flash = admin_take_flash();
$csrfToken = csrf_token();
$isEditing = $editId !== null && $editingCandidate !== false;
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kandidat — Pemilihan Ketua OSIS SMK PGRI 2 Ponorogo</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="admin-layout"><?php require __DIR__ . '/_sidebar.php'; ?><div class="admin-content">
        <header class="admin-topbar"><strong>Panel Admin</strong><span>Pengelolaan kandidat</span></header>
        <main class="admin-main">
            <p class="eyebrow">Data pemilihan</p><h1>Data Kandidat</h1><p class="muted">Pemilihan Ketua OSIS SMK PGRI 2 Ponorogo</p>
            <?php admin_render_flash($flash); ?>
            <?php if ($errorMessage !== ''): ?><p class="admin-alert admin-alert-error" role="alert"><?= admin_escape($errorMessage) ?></p><?php endif; ?>

            <section class="content-card admin-section">
                <div class="section-heading"><div><p class="eyebrow"><?= $isEditing ? 'Ubah data' : 'Data pemilihan' ?></p><h2><?= $isEditing ? 'Ubah Kandidat' : 'Tambah Kandidat' ?></h2></div><?php if ($isEditing): ?><a class="button button-secondary" href="kandidat.php">Batal mengubah</a><?php endif; ?></div>
                <form method="post" enctype="multipart/form-data" class="admin-form-grid">
                    <input type="hidden" name="csrf_token" value="<?= admin_escape($csrfToken) ?>">
                    <input type="hidden" name="action" value="<?= $isEditing ? 'update' : 'create' ?>">
                    <?php if ($isEditing): ?><input type="hidden" name="candidate_id" value="<?= admin_escape($editId) ?>"><?php endif; ?>
                    <div class="field"><label for="nomor_urut">Nomor urut</label><input id="nomor_urut" name="nomor_urut" type="number" min="1" value="<?= admin_escape($formValues['nomor_urut'] ?? '') ?>" required></div>
                    <div class="field"><label for="nama">Nama kandidat</label><input id="nama" name="nama" type="text" maxlength="100" value="<?= admin_escape($formValues['nama'] ?? '') ?>" required></div>
                    <div class="field"><label for="kelas">Kelas</label><input id="kelas" name="kelas" type="text" maxlength="30" value="<?= admin_escape($formValues['kelas'] ?? '') ?>" required></div>
                    <div class="field"><label for="foto">Foto <span class="muted">(JPG/PNG/WEBP, maks. 3 MB)</span></label><input id="foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp"><?php if ($existingPhoto !== ''): ?><img class="admin-photo-preview" src="../uploads/kandidat/<?= rawurlencode(basename($existingPhoto)) ?>" alt="Foto saat ini"><?php endif; ?></div>
                    <div class="field admin-field-wide"><label for="visi">Visi</label><textarea id="visi" name="visi" rows="3" required><?= admin_escape($formValues['visi'] ?? '') ?></textarea></div>
                    <div class="field admin-field-wide"><label for="misi">Misi</label><textarea id="misi" name="misi" rows="4" required><?= admin_escape($formValues['misi'] ?? '') ?></textarea></div>
                    <div class="admin-field-wide"><button type="submit"><?= $isEditing ? 'Simpan perubahan' : 'Tambah kandidat' ?></button></div>
                </form>
            </section>

            <section class="content-card admin-section">
                <div class="section-heading"><div><p class="eyebrow">Daftar kandidat</p><h2>Kandidat terdaftar</h2></div><span class="badge badge-open"><?= count($candidates) ?> kandidat</span></div>
                <?php if ($candidates === []): ?><p class="muted">Belum ada data kandidat.</p><?php else: ?>
                    <div class="table-wrap"><table>
                        <thead><tr><th>Foto</th><th>No.</th><th>Nama / Kelas</th><th>Visi &amp; Misi</th><th>Suara</th><th>Aksi</th></tr></thead>
                        <tbody><?php foreach ($candidates as $candidate): ?>
                            <tr>
                                <td><?php if ($candidate['foto'] !== ''): ?><img class="table-photo" src="../uploads/kandidat/<?= rawurlencode(basename((string) $candidate['foto'])) ?>" alt="Foto kandidat"><?php else: ?><span class="table-photo table-photo-empty">—</span><?php endif; ?></td>
                                <td><?= admin_escape($candidate['nomor_urut']) ?></td>
                                <td><strong><?= admin_escape($candidate['nama']) ?></strong><br><span class="muted"><?= admin_escape($candidate['kelas']) ?></span></td>
                                <td><strong>Visi:</strong> <?= admin_escape($candidate['visi']) ?><br><strong>Misi:</strong> <?= admin_escape($candidate['misi']) ?></td>
                                <td><?= number_format((int) $candidate['jumlah_suara'], 0, ',', '.') ?></td>
                                <td><div class="action-buttons"><a class="button button-secondary" href="kandidat.php?edit=<?= (int) $candidate['id'] ?>">Ubah</a>
                                    <form method="post" onsubmit="return confirm('Hapus kandidat ini? Tindakan ini tidak dapat dibatalkan.');">
                                        <input type="hidden" name="csrf_token" value="<?= admin_escape($csrfToken) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="candidate_id" value="<?= (int) $candidate['id'] ?>">
                                        <button class="button-danger" type="submit">Hapus</button>
                                    </form>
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
