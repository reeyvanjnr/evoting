<?php
declare(strict_types=1);

function authenticate_voter(PDO $pdo, string $method, string $credential): ?string
{
    if ($method === 'token') {
        $column = 'token';
        $notRegisteredMessage = 'Token tidak terdaftar.';
    } elseif ($method === 'rfid') {
        $column = 'rfid_uid';
        $notRegisteredMessage = 'UID RFID tidak terdaftar.';
    } else {
        throw new InvalidArgumentException('Metode autentikasi pemilih tidak valid.');
    }

    $statement = $pdo->prepare("SELECT id, nama, status_memilih FROM voters WHERE {$column} = :credential LIMIT 1");
    $statement->execute(['credential' => $credential]);
    $voter = $statement->fetch();

    if ($voter === false) {
        return $notRegisteredMessage;
    }

    $settingsStatement = $pdo->query("SELECT status_pemilihan FROM settings ORDER BY id ASC LIMIT 1");
    $electionStatus = $settingsStatement->fetchColumn();

    if ($electionStatus === false) {
        error_log('Autentikasi pemilih gagal: status pemilihan belum tersedia di tabel settings.');
        return 'Status pemilihan belum tersedia. Silakan hubungi panitia.';
    }

    if ($electionStatus === 'ditutup') {
        return 'Pemilihan sedang ditutup';
    }

    if ($electionStatus !== 'dibuka') {
        error_log('Autentikasi pemilih gagal: nilai status pemilihan tidak dikenal.');
        return 'Status pemilihan belum tersedia. Silakan hubungi panitia.';
    }

    if ((int) $voter['status_memilih'] === 1) {
        return 'Anda sudah menggunakan hak pilih';
    }

    session_regenerate_id(true);
    unset($_SESSION['admin_id']);
    $_SESSION['voter_id'] = (int) $voter['id'];
    $_SESSION['voter_nama'] = (string) $voter['nama'];

    return null;
}
