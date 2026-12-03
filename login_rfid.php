<?php
declare(strict_types=1);

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/voter_auth.php';
start_app_session();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login_pemilih.php?method=rfid');
    exit;
}

$errorMessage = '';
$uidInput = $_POST['rfid_uid'] ?? '';
$uid = is_string($uidInput) ? trim($uidInput) : '';

if (!has_valid_csrf_token($_POST['csrf_token'] ?? null)) {
    $errorMessage = 'Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.';
} elseif ($uid === '') {
    $errorMessage = 'UID RFID wajib diisi.';
} else {
    require_once __DIR__ . '/koneksi.php';

    try {
        $errorMessage = authenticate_voter($pdo, 'rfid', $uid) ?? '';
    } catch (PDOException $exception) {
        error_log('Login pemilih dengan RFID gagal saat mengakses database: ' . $exception->getMessage());
        http_response_code(500);
        $errorMessage = 'Layanan login sedang bermasalah. Silakan coba lagi nanti.';
    }

    if ($errorMessage === '') {
        header('Location: pemilih/kandidat.php');
        exit;
    }
}

$_SESSION['login_error'] = $errorMessage;
header('Location: login_pemilih.php?method=rfid');
exit;
?>
