<?php
declare(strict_types=1);

require_once __DIR__ . '/../session.php';
start_app_session();

if (!isset($_SESSION['admin_id']) || !is_int($_SESSION['admin_id'])) {
    header('Location: ../login_admin.php');
    exit;
}
