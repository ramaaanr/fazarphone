<?php
/**
 * Rules and shared request helpers for the service-ticket lifecycle.
 */
function servis_sparepart_boleh_diubah(string $status, int $stok_terpotong): bool
{
    return $stok_terpotong === 0
        && in_array($status, ['diterima', 'diagnosis', 'menunggu_persetujuan'], true);
}

function servis_transisi_status(): array
{
    return [
        'diterima'             => ['diagnosis', 'dibatalkan'],
        'diagnosis'            => ['menunggu_persetujuan', 'dibatalkan'],
        'menunggu_persetujuan' => ['proses', 'dibatalkan'],
        'proses'               => ['siap_diambil', 'dibatalkan'],
        'siap_diambil'         => ['sudah_diambil', 'dibatalkan'],
        'sudah_diambil'        => [],
        'dibatalkan'           => [],
    ];
}

function servis_csrf_token(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (empty($_SESSION['servis_csrf_token'])) {
        $_SESSION['servis_csrf_token'] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION['servis_csrf_token'];
}

function servis_csrf_valid($token): bool
{
    return is_string($token)
        && isset($_SESSION['servis_csrf_token'])
        && hash_equals((string) $_SESSION['servis_csrf_token'], $token);
}

function servis_tanggal_valid(string $tanggal): bool
{
    $date = DateTime::createFromFormat('!Y-m-d', $tanggal);
    return $date !== false && $date->format('Y-m-d') === $tanggal;
}

function servis_log_activity(mysqli $con, int $id, int $actor, string $action, array $detail = []): void
{
    $json = $detail ? json_encode($detail, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) : null;
    $st = $con->prepare(
        'INSERT INTO tb_perbaikan_activity_log (id_perbaikan, id_karyawan, aksi, detail) VALUES (?, ?, ?, ?)'
    );
    $st->bind_param('iiss', $id, $actor, $action, $json);
    if (!$st->execute()) {
        throw new Exception('Gagal mencatat activity log: ' . $st->error);
    }
    $st->close();
}

function servis_log_status(mysqli $con, int $id, string $status, int $actor, string $note = ''): void
{
    $st = $con->prepare(
        'INSERT INTO tb_perbaikan_status_log (id_perbaikan, status, id_karyawan, catatan) VALUES (?, ?, ?, ?)'
    );
    $st->bind_param('isis', $id, $status, $actor, $note);
    if (!$st->execute()) {
        throw new Exception('Gagal mencatat timeline status: ' . $st->error);
    }
    $st->close();
}
