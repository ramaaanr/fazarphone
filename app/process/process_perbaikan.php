<?php
// Legacy endpoint intentionally made read-only. All service mutations now go
// through process_servis_tiket.php so lifecycle validation and audit logging
// cannot be bypassed by old GET links or legacy modal submissions.
session_start();

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'kasir'], true)) {
    $_SESSION['error'] = 'Akses ditolak.';
    header('Location: ../');
    exit;
}

$_SESSION['error'] = 'Handler servis lama sudah dinonaktifkan. Gunakan halaman tiket servis dan tombol Progress.';
header('Location: ../?perbaikan');
exit;
