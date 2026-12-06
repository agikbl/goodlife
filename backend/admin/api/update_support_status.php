<?php
require __DIR__ . '/../includes/bootstrap.php';
admin_require_post();

if (empty($_SESSION['admin_authenticated'])) {
    header('Location: ../login.php');
    exit;
}

if (!admin_verify_csrf($_POST['csrf_token'] ?? '')) {
    admin_flash('Sesi formulir tidak valid. Muat ulang halaman.', 'error');
    header('Location: ../statistik.php');
    exit;
}

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
$status = trim((string)($_POST['status'] ?? ''));
$allowedStatuses = ['Baru', 'Ditangani', 'Selesai'];

if ($id === false || $id <= 0 || !in_array($status, $allowedStatuses, true)) {
    admin_flash('Data status laporan tidak valid.', 'error');
    header('Location: ../statistik.php');
    exit;
}

try {
    goodlife_db_update_support_status((int)$id, $status);
    admin_flash('Status laporan support diperbarui menjadi "' . $status . '".', 'success');
} catch (Throwable $e) {
    error_log('Support status update failed: ' . $e->getMessage());
    admin_flash('Gagal memperbarui status laporan support.', 'error');
}

$returnFilter = trim((string)($_POST['filter'] ?? ''));
$redirect = '../statistik.php';
if (in_array($returnFilter, ['Baru', 'Ditangani', 'Selesai'], true)) {
    $redirect .= '?status=' . rawurlencode($returnFilter);
}
header('Location: ' . $redirect);
exit;
