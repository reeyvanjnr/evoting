<?php
declare(strict_types=1);

require_once __DIR__ . '/session.php';
start_app_session();

if (isset($_SESSION['admin_id']) && is_int($_SESSION['admin_id'])) {
    header('Location: admin/dashboard.php');
    exit;
}

$errorMessage = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usernameInput = $_POST['username'] ?? '';
    $username = is_string($usernameInput) ? trim($usernameInput) : '';
    $password = $_POST['password'] ?? '';

    if (!has_valid_csrf_token($_POST['csrf_token'] ?? null)) {
        $errorMessage = 'Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.';
    } elseif ($username === '' || !is_string($password) || $password === '') {
        $errorMessage = 'Username dan password wajib diisi.';
    } else {
        require_once __DIR__ . '/koneksi.php';

        try {
            $statement = $pdo->prepare('SELECT id, password FROM admins WHERE username = :username LIMIT 1');
            $statement->execute(['username' => $username]);
            $admin = $statement->fetch();
        } catch (PDOException $exception) {
            error_log('Login admin gagal saat mengakses database: ' . $exception->getMessage());
            http_response_code(500);
            $errorMessage = 'Layanan login sedang bermasalah. Silakan coba lagi nanti.';
            $admin = false;
        }

        if ($admin !== false && isset($admin['password']) && password_verify($password, (string) $admin['password'])) {
            session_regenerate_id(true);
            unset($_SESSION['voter_id'], $_SESSION['voter_nama']);
            $_SESSION['admin_id'] = (int) $admin['id'];
            header('Location: admin/dashboard.php');
            exit;
        }

        if ($errorMessage === '') {
            $errorMessage = 'Username atau password tidak sesuai.';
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
    <title>Login Admin — Pemilihan Ketua OSIS SMK PGRI 2 Ponorogo</title>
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
                <div class="login-mark" aria-hidden="true">⌂</div>
                <p class="eyebrow">Portal resmi sekolah</p>
                <h1>Pemilihan Ketua OSIS SMK PGRI 2 Ponorogo</h1>
                <p>Kelola kandidat, pemilih, dan informasi pemilihan dalam satu tempat.</p>
            </div>
        </section>
        <section class="login-form-panel">
            <div class="login-form-card">
                <p class="eyebrow">Area pengelola</p>
                <h2>Login Admin</h2>
                <p>Masuk untuk mengelola pemilihan Ketua OSIS.</p>
                <?php if ($errorMessage !== ''): ?>
                    <p class="auth-error" role="alert"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
                <form method="post" action="login_admin.php">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <div class="field">
                        <label for="username">Username</label>
                        <input id="username" name="username" type="text" autocomplete="username" placeholder="Masukkan username" value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="field">
                        <label for="password">Password</label>
                        <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Masukkan password" required>
                    </div>
                    <button type="submit">Masuk sebagai admin</button>
                </form>
                <a class="back-link" href="index.php">← Kembali ke beranda</a>
            </div>
            <footer class="site-footer">© 2026 OSIS &amp; Laboratorium RPL — SMK PGRI 2 Ponorogo</footer>
        </section>
    </main>
</body>
</html>
