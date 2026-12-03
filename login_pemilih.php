<?php
declare(strict_types=1);

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/voter_auth.php';
start_app_session();

if (isset($_SESSION['voter_id']) && is_int($_SESSION['voter_id'])) {
    header('Location: pemilih/kandidat.php');
    exit;
}

$activeMethod = ($_GET['method'] ?? 'token') === 'rfid' ? 'rfid' : 'token';
$errorMessage = (string) ($_SESSION['login_error'] ?? '');
unset($_SESSION['login_error']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $activeMethod = 'token';
    $tokenInput = $_POST['token'] ?? '';
    $token = is_string($tokenInput) ? trim($tokenInput) : '';

    if (!has_valid_csrf_token($_POST['csrf_token'] ?? null)) {
        $errorMessage = 'Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.';
    } elseif ($token === '') {
        $errorMessage = 'Kode token wajib diisi.';
    } else {
        require_once __DIR__ . '/koneksi.php';

        try {
            $errorMessage = authenticate_voter($pdo, 'token', $token) ?? '';
        } catch (PDOException $exception) {
            error_log('Login pemilih dengan token gagal saat mengakses database: ' . $exception->getMessage());
            http_response_code(500);
            $errorMessage = 'Layanan login sedang bermasalah. Silakan coba lagi nanti.';
        }

        if ($errorMessage === '') {
            header('Location: pemilih/kandidat.php');
            exit;
        }
    }
}

$csrfToken = csrf_token();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login Pemilih — Pemilihan Ketua OSIS SMK PGRI 2 Ponorogo</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-page">
    <main class="login-layout">
        <section class="login-panel">
            <a class="login-brand" href="index.php">
                <img src="assets/img/logo-smk-pgri-2-hd.png" alt="Logo SMK PGRI 2 Ponorogo">
                <span>E-VOTING OSIS —<br>SMK PGRI 2 PONOROGO</span>
            </a>
            <div class="login-info">
                <div class="login-mark" aria-hidden="true">✓</div>
                <p class="eyebrow">Suara Anda berarti</p>
                <h1>Pemilihan Ketua OSIS SMK PGRI 2 Ponorogo</h1>
                <p>Masuk dengan token atau kartu RFID untuk melanjutkan ke bilik suara digital.</p>
            </div>
        </section>
        <section class="login-form-panel">
            <div class="login-form-card">
                <p class="eyebrow">Bilik suara digital</p>
                <h2>Login Pemilih</h2>
                <p>Gunakan salah satu metode autentikasi pemilih.</p>
                <div class="auth-tabs" role="tablist" aria-label="Metode login pemilih">
                    <button class="auth-tab<?= $activeMethod === 'token' ? ' is-active' : '' ?>" id="token-tab" type="button" role="tab" aria-selected="<?= $activeMethod === 'token' ? 'true' : 'false' ?>" aria-controls="token-panel" data-auth-tab="token">Login Token</button>
                    <button class="auth-tab<?= $activeMethod === 'rfid' ? ' is-active' : '' ?>" id="rfid-tab" type="button" role="tab" aria-selected="<?= $activeMethod === 'rfid' ? 'true' : 'false' ?>" aria-controls="rfid-panel" data-auth-tab="rfid">Login RFID</button>
                </div>
                <?php if ($errorMessage !== ''): ?>
                    <p class="auth-error" role="alert"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
                <section id="token-panel" role="tabpanel" aria-labelledby="token-tab" data-auth-panel="token"<?= $activeMethod === 'token' ? '' : ' hidden' ?>>
                    <form method="post" action="login_pemilih.php">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <div class="field">
                            <label for="token">Token pemilih</label>
                            <input id="token" name="token" type="text" autocomplete="off" placeholder="Contoh: EV001A" required>
                        </div>
                        <button type="submit">Lanjutkan dengan token</button>
                    </form>
                </section>
                <section id="rfid-panel" role="tabpanel" aria-labelledby="rfid-tab" data-auth-panel="rfid"<?= $activeMethod === 'rfid' ? '' : ' hidden' ?>>
                    <form id="rfid-form" method="post" action="login_rfid.php">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <div class="field">
                            <label for="rfid_uid">UID kartu RFID</label>
                            <input id="rfid_uid" name="rfid_uid" type="text" autocomplete="off" autocapitalize="characters" placeholder="Tempelkan kartu atau ketik UID"<?= $activeMethod === 'rfid' ? ' autofocus' : '' ?> required>
                        </div>
                        <p class="form-note">Input siap menerima ketikan RFID Reader USB atau UID simulasi.</p>
                        <button type="submit">Lanjutkan dengan RFID</button>
                    </form>
                </section>
                <a class="back-link" href="index.php">← Kembali ke beranda</a>
            </div>
            <footer class="site-footer">© 2026 OSIS &amp; Laboratorium RPL — SMK PGRI 2 Ponorogo</footer>
        </section>
    </main>
    <script src="assets/js/login.js" defer></script>
</body>
</html>
