<?php
require_once __DIR__ . '/_auth.php';

$currentPage = basename($_SERVER['PHP_SELF']);
$adminMenu = [
    'dashboard.php' => ['Dashboard', '⌂'],
    'kandidat.php' => ['Kandidat', '◇'],
    'pemilih.php' => ['Data Pemilih', '♙'],
    'buat_token.php' => ['Buat Token', '＋'],
    'daftar_rfid.php' => ['Daftar RFID', '▤'],
    'pengaturan.php' => ['Pengaturan', '⚙'],
    'hasil.php' => ['Hasil Pemilihan', '▥'],
];
?>
<aside class="admin-sidebar">
    <a class="sidebar-brand" href="dashboard.php">
        <img src="../assets/img/logo-smk-pgri-2-hd.png" alt="Logo SMK PGRI 2 Ponorogo">
        <span>
            <strong>OSIS SMK PGRI 2</strong>
            <small>PONOROGO</small>
        </span>
    </a>
    <p class="sidebar-caption">MENU UTAMA</p>
    <nav class="sidebar-nav" aria-label="Navigasi admin">
        <?php foreach ($adminMenu as $file => [$label, $icon]): ?>
            <a class="sidebar-link<?= $currentPage === $file ? ' is-active' : '' ?>"
               href="<?= htmlspecialchars($file, ENT_QUOTES, 'UTF-8') ?>"
               <?= $currentPage === $file ? 'aria-current="page"' : '' ?>>
                <span class="menu-icon" aria-hidden="true"><?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') ?></span>
                <span><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
    <a class="sidebar-logout" href="../logout.php">Keluar</a>
</aside>
