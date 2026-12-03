<?php
declare(strict_types=1);

require_once __DIR__ . '/_auth.php';
require_once __DIR__ . '/../koneksi.php';

function admin_escape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function admin_flash(string $type, string $message): void
{
    $_SESSION['admin_flash'] = ['type' => $type, 'message' => $message];
}

function admin_take_flash(): ?array
{
    $flash = $_SESSION['admin_flash'] ?? null;
    unset($_SESSION['admin_flash']);

    return is_array($flash) ? $flash : null;
}

function admin_token(PDO $pdo): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    for ($attempt = 0; $attempt < 10; $attempt++) {
        $token = 'EV';
        for ($index = 0; $index < 4; $index++) {
            $token .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        $statement = $pdo->prepare('SELECT 1 FROM voters WHERE token = :token LIMIT 1');
        $statement->execute(['token' => $token]);
        if ($statement->fetchColumn() === false) {
            return $token;
        }
    }

    throw new RuntimeException('Token unik gagal dibuat setelah beberapa percobaan.');
}

function admin_is_unique_violation(PDOException $exception): bool
{
    return ($exception->errorInfo[0] ?? null) === '23000'
        && in_array((int) ($exception->errorInfo[1] ?? 0), [1062, 1451, 1452], true);
}

function admin_render_flash(?array $flash): void
{
    if ($flash === null || !isset($flash['message'])) {
        return;
    }

    $type = ($flash['type'] ?? '') === 'success' ? 'success' : 'error';
    ?>
    <p class="admin-alert admin-alert-<?= $type ?>" role="status"><?= admin_escape($flash['message']) ?></p>
    <?php
}

function admin_store_candidate_photo(array $file): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return '';
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK || !isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('Foto gagal diunggah. Silakan pilih ulang berkas.');
    }

    if ((int) ($file['size'] ?? 0) > 3 * 1024 * 1024) {
        throw new RuntimeException('Ukuran foto maksimal 3 MB.');
    }

    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $fileInfo->file($file['tmp_name']);
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($extensions[$mimeType])) {
        throw new RuntimeException('Format foto harus JPG, PNG, atau WEBP.');
    }

    $directory = dirname(__DIR__) . '/uploads/kandidat';
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('Folder upload foto tidak dapat disiapkan.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mimeType];
    if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $filename)) {
        throw new RuntimeException('Foto tidak dapat disimpan ke folder upload.');
    }

    return $filename;
}

function admin_remove_candidate_photo(string $filename): void
{
    $filename = basename(str_replace('\\', '/', $filename));
    if ($filename === '') {
        return;
    }

    $path = dirname(__DIR__) . '/uploads/kandidat/' . $filename;
    if (is_file($path) && !unlink($path)) {
        error_log('Tidak dapat menghapus foto kandidat: ' . $path);
    }
}
