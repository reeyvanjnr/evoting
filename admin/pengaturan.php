<?php
declare(strict_types=1);

require_once __DIR__ . '/_common.php';
require_once __DIR__ . '/../session.php';

$errorMessage = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!has_valid_csrf_token($_POST['csrf_token'] ?? null)) {
        $errorMessage = 'Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.';
    } else {
        $requestedStatus = $_POST['status_pemilihan'] ?? '';
        if (!is_string($requestedStatus) || !in_array($requestedStatus, ['dibuka', 'ditutup'], true)) {
            $errorMessage = 'Status pemilihan tidak valid.';
        } else {
            try {
                $pdo->beginTransaction();
                $settingsId = $pdo->query('SELECT id FROM settings ORDER BY id ASC LIMIT 1 FOR UPDATE')->fetchColumn();
                if ($settingsId === false) {
                    $insert = $pdo->prepare('INSERT INTO settings (status_pemilihan) VALUES (:status)');
                    $insert->execute(['status' => $requestedStatus]);
                } else {
                    $update = $pdo->prepare('UPDATE settings SET status_pemilihan = :status WHERE id = :id');
                    $update->execute(['status' => $requestedStatus, 'id' => $settingsId]);
                }
                $pdo->commit();
                admin_flash('success', 'Status pemilihan berhasil diubah menjadi ' . $requestedStatus . '.');
                header('Location: pengaturan.php');
                exit;
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Gagal mengubah status pemilihan: ' . $exception->getMessage());
                $errorMessage = 'Status pemilihan tidak dapat diperbarui saat ini.';
            }
        }
    }
}

$status = $pdo->query('SELECT status_pemilihan FROM settings ORDER BY id ASC LIMIT 1')->fetchColumn();
$flash = admin_take_flash();
$csrfToken = csrf_token();
$isOpen = $status === 'dibuka';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pengaturan — Pemilihan Ketua OSIS SMK PGRI 2 Ponorogo</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="admin-layout"><?php require __DIR__ . '/_sidebar.php'; ?><div class="admin-content">
        <header class="admin-topbar"><strong>Panel Admin</strong><span>Pengaturan pemilihan</span></header>
        <main class="admin-main">
            <p class="eyebrow">Konfigurasi</p><h1>Pengaturan Pemilihan</h1><p class="muted">Pemilihan Ketua OSIS SMK PGRI 2 Ponorogo</p>
            <?php admin_render_flash($flash); ?>
            <?php if ($errorMessage !== ''): ?><p class="admin-alert admin-alert-error" role="alert"><?= admin_escape($errorMessage) ?></p><?php endif; ?>
            <section class="content-card settings-card">
                <p class="eyebrow">Status pemilihan saat ini</p>
                <?php if ($status === false): ?>
                    <h2>Status belum tersedia</h2>
                    <p class="muted">Belum ada baris status di tabel pengaturan.</p>
                <?php else: ?>
                    <h2><span class="badge <?= $isOpen ? 'badge-open' : 'badge-closed' ?>"><?= admin_escape(ucfirst((string) $status)) ?></span></h2>
                    <p class="muted"><?= $isOpen ? 'Pemilih dapat masuk dan menggunakan hak pilih.' : 'Login pemilih dan pengiriman suara sedang ditutup.' ?></p>
                    <form method="post" class="settings-action">
                        <input type="hidden" name="csrf_token" value="<?= admin_escape($csrfToken) ?>">
                        <input type="hidden" name="status_pemilihan" value="<?= $isOpen ? 'ditutup' : 'dibuka' ?>">
                        <button class="<?= $isOpen ? 'button-danger' : 'button-gold' ?>" type="submit"><?= $isOpen ? 'Tutup pemilihan' : 'Buka pemilihan' ?></button>
                    </form>
                <?php endif; ?>
            </section>
        </main>
        <footer class="site-footer">© 2026 OSIS &amp; Laboratorium RPL — SMK PGRI 2 Ponorogo</footer>
    </div></div>
</body>
</html>
