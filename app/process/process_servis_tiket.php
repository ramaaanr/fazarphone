<?php
session_start();
require_once __DIR__ . '/../config/conn.php';
require_once __DIR__ . '/../config/function.php';
require_once __DIR__ . '/../config/stok.php';
require_once __DIR__ . '/../config/imei.php';
require_once __DIR__ . '/../config/servis.php';

function servis_ajax_request(): bool
{
    return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
}

function servis_finish(int $id, bool $success, string $message, array $data = []): void
{
    if (servis_ajax_request()) {
        http_response_code($success ? 200 : 422);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok' => $success,
            'message' => $message,
            'data' => $data,
        ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    $_SESSION[$success ? 'success' : 'error'] = $message;
    $target = $id > 0 ? '../?servis_detail&id=' . $id : '../?perbaikan';
    header('Location: ' . $target);
    exit;
}

function servis_get_ticket(mysqli $con, int $id, bool $lock = false): ?array
{
    $sql = 'SELECT * FROM tb_perbaikan WHERE id_perbaikan = ?' . ($lock ? ' FOR UPDATE' : '');
    $st = $con->prepare($sql);
    $st->bind_param('i', $id);
    $st->execute();
    $ticket = $st->get_result()->fetch_assoc() ?: null;
    $st->close();
    return $ticket;
}

function servis_sync_sparepart_total(mysqli $con, int $id): float
{
    $st = $con->prepare(
        'SELECT COALESCE(SUM(subtotal), 0) AS total FROM tb_perbaikan_sparepart WHERE id_perbaikan = ?'
    );
    $st->bind_param('i', $id);
    $st->execute();
    $sum = (float) ($st->get_result()->fetch_assoc()['total'] ?? 0);
    $st->close();

    $total = number_format($sum, 2, '.', '');
    $st = $con->prepare(
        "UPDATE tb_perbaikan
         SET harga_sparepart = ?,
             keputusan_estimasi = IF(keputusan_estimasi = 'disetujui', 'menunggu', keputusan_estimasi)
         WHERE id_perbaikan = ?"
    );
    $st->bind_param('si', $total, $id);
    if (!$st->execute()) {
        throw new Exception('Gagal memperbarui total sparepart: ' . $st->error);
    }
    $st->close();

    return $sum;
}

function servis_ajax_payload(mysqli $con, int $id): array
{
    $st = $con->prepare(
        'SELECT id, nama_sparepart, jumlah, harga_satuan, subtotal
         FROM tb_perbaikan_sparepart WHERE id_perbaikan = ? ORDER BY id ASC'
    );
    $st->bind_param('i', $id);
    $st->execute();
    $parts = $st->get_result()->fetch_all(MYSQLI_ASSOC);
    $st->close();

    $ticket = servis_get_ticket($con, $id);
    return [
        'spareparts' => $parts,
        'harga_sparepart' => (float) ($ticket['harga_sparepart'] ?? 0),
        'total_estimasi' => (float) ($ticket['estimasi_jasa'] ?? 0) + (float) ($ticket['harga_sparepart'] ?? 0),
        'keputusan_estimasi' => (string) ($ticket['keputusan_estimasi'] ?? 'menunggu'),
    ];
}

// Service actions are restricted to authenticated employees, never to customer sessions.
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'kasir'], true)) {
    $_SESSION['error'] = 'Akses ditolak.';
    header('Location: ../');
    exit;
}

$actorId = filter_var($_SESSION['id'] ?? null, FILTER_VALIDATE_INT);
if (!$actorId || $actorId < 1) {
    $_SESSION['error'] = 'Sesi karyawan tidak valid. Silakan login kembali.';
    header('Location: ../login.php');
    exit;
}

$actorRole = (string) $_SESSION['role'];
$actorCheck = $con->prepare('SELECT id_karyawan FROM tb_karyawan WHERE id_karyawan = ? AND role = ? LIMIT 1');
$actorCheck->bind_param('is', $actorId, $actorRole);
$actorCheck->execute();
$actorValid = (bool) $actorCheck->get_result()->fetch_assoc();
$actorCheck->close();
if (!$actorValid) {
    $_SESSION['error'] = 'Identitas karyawan pada sesi tidak valid. Silakan login kembali.';
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../?perbaikan');
    exit;
}

$id = (int) ($_POST['id_perbaikan'] ?? 0);
if (!servis_csrf_valid($_POST['_csrf'] ?? null)) {
    servis_finish($id, false, 'Token keamanan tidak valid atau kedaluwarsa. Muat ulang halaman lalu coba kembali.');
}

// Create a new ticket from the current service intake form.
if (isset($_POST['buat_tiket'])) {
    $customerId = (int) ($_POST['id_pelanggan'] ?? 0);
    $device = trim((string) ($_POST['merk_seri_hp'] ?? ''));
    $imei = trim((string) ($_POST['imei'] ?? '')) ?: null;
    $serial = trim((string) ($_POST['serial_number'] ?? '')) ?: null;
    $complaint = trim((string) ($_POST['keluhan'] ?? ''));
    $condition = trim((string) ($_POST['kondisi_fisik'] ?? ''));
    $accessories = trim((string) ($_POST['kelengkapan'] ?? ''));
    $date = trim((string) ($_POST['tanggal'] ?? date('Y-m-d')));

    try {
        if ($customerId < 1 || $device === '' || $complaint === '' || !servis_tanggal_valid($date)) {
            throw new Exception('Pelanggan, perangkat, keluhan, dan tanggal wajib diisi dengan benar.');
        }
        if ($imei !== null && !imei_valid($imei)) {
            throw new Exception('IMEI tidak valid (harus 15 digit dan lolos checksum Luhn).');
        }

        $customerCheck = $con->prepare('SELECT id_pelanggan FROM tb_pelanggan WHERE id_pelanggan = ? LIMIT 1');
        $customerCheck->bind_param('i', $customerId);
        $customerCheck->execute();
        $customerExists = (bool) $customerCheck->get_result()->fetch_assoc();
        $customerCheck->close();
        if (!$customerExists) {
            throw new Exception('Pelanggan tidak ditemukan. Pilih pelanggan yang valid.');
        }

        $con->begin_transaction();
        $year = (int) date('Y', strtotime($date));
        $sequence = nomor_berikut($con, 'servis', $year);
        $ticketNumber = 'SRV-' . $year . '-' . str_pad((string) $sequence, 6, '0', STR_PAD_LEFT);
        $st = $con->prepare(
            "INSERT INTO tb_perbaikan
                (no_tiket, id_pelanggan, id_karyawan, merk_seri_hp, imei, serial_number,
                 keluhan, kondisi_fisik, kelengkapan, tanggal, status_perbaikan,
                 harga_perbaikan, harga_sparepart)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'diterima', 0, 0)"
        );
        $st->bind_param(
            'siisssssss', $ticketNumber, $customerId, $actorId, $device, $imei,
            $serial, $complaint, $condition, $accessories, $date
        );
        if (!$st->execute()) {
            throw new Exception('Gagal membuat tiket: ' . $st->error);
        }
        $newId = (int) $con->insert_id;
        $st->close();
        servis_log_status($con, $newId, 'diterima', $actorId, 'Tiket servis diterima.');
        servis_log_activity($con, $newId, $actorId, 'ticket_created', [
            'no_tiket' => $ticketNumber,
            'id_pelanggan' => $customerId,
            'perangkat' => $device,
        ]);
        $con->commit();
        $_SESSION['success'] = "Tiket servis {$ticketNumber} berhasil dibuat.";
        header('Location: ../?servis_detail&id=' . $newId);
        exit;
    } catch (Throwable $e) {
        try { $con->rollback(); } catch (Throwable $ignored) {}
        servis_finish(0, false, $e->getMessage());
    }
}

// Update intake/device information. The ticket is immutable once repair starts.
if (isset($_POST['ubah_data_tiket'])) {
    try {
        if ($id < 1) throw new Exception('ID tiket tidak valid.');
        $con->begin_transaction();
        $ticket = servis_get_ticket($con, $id, true);
        if (!$ticket) throw new Exception('Tiket tidak ditemukan.');
        if (!servis_sparepart_boleh_diubah($ticket['status_perbaikan'], (int) $ticket['stok_terpotong'])) {
            throw new Exception('Data penerimaan tidak dapat diubah setelah servis dimulai atau stok dipotong.');
        }

        $customerId = (int) ($_POST['id_pelanggan'] ?? 0);
        $device = trim((string) ($_POST['merk_seri_hp'] ?? ''));
        $imei = trim((string) ($_POST['imei'] ?? '')) ?: null;
        $serial = trim((string) ($_POST['serial_number'] ?? '')) ?: null;
        $complaint = trim((string) ($_POST['keluhan'] ?? ''));
        $condition = trim((string) ($_POST['kondisi_fisik'] ?? ''));
        $accessories = trim((string) ($_POST['kelengkapan'] ?? ''));
        $date = trim((string) ($_POST['tanggal'] ?? ''));

        if ($customerId < 1 || $device === '' || $complaint === '' || !servis_tanggal_valid($date)) {
            throw new Exception('Pelanggan, perangkat, keluhan, dan tanggal wajib diisi dengan benar.');
        }
        if ($imei !== null && !imei_valid($imei)) {
            throw new Exception('IMEI tidak valid (harus 15 digit dan lolos checksum Luhn).');
        }
        $customerCheck = $con->prepare('SELECT id_pelanggan FROM tb_pelanggan WHERE id_pelanggan = ? LIMIT 1');
        $customerCheck->bind_param('i', $customerId);
        $customerCheck->execute();
        $customerExists = (bool) $customerCheck->get_result()->fetch_assoc();
        $customerCheck->close();
        if (!$customerExists) throw new Exception('Pelanggan tidak ditemukan.');

        $st = $con->prepare(
            'UPDATE tb_perbaikan
             SET id_pelanggan = ?, merk_seri_hp = ?, imei = ?, serial_number = ?,
                 keluhan = ?, kondisi_fisik = ?, kelengkapan = ?, tanggal = ?
             WHERE id_perbaikan = ?'
        );
        $st->bind_param(
            'isssssssi', $customerId, $device, $imei, $serial, $complaint,
            $condition, $accessories, $date, $id
        );
        if (!$st->execute()) throw new Exception('Gagal memperbarui data tiket: ' . $st->error);
        $st->close();
        servis_log_activity($con, $id, $actorId, 'ticket_updated', [
            'id_pelanggan' => $customerId,
            'perangkat' => $device,
            'imei_diubah' => $imei !== ($ticket['imei'] ?? null),
            'keluhan_diubah' => $complaint !== (string) ($ticket['keluhan'] ?? ''),
        ]);
        $con->commit();
        servis_finish($id, true, 'Data penerimaan tiket diperbarui.');
    } catch (Throwable $e) {
        try { $con->rollback(); } catch (Throwable $ignored) {}
        servis_finish($id, false, $e->getMessage());
    }
}

// Save diagnosis and service-labour estimate before work starts.
if (isset($_POST['simpan_estimasi'])) {
    try {
        if ($id < 1) throw new Exception('ID tiket tidak valid.');
        $diagnosis = trim((string) ($_POST['diagnosis'] ?? ''));
        $rawEstimate = $_POST['estimasi_jasa'] ?? null;
        if (!is_numeric($rawEstimate) || (float) $rawEstimate < 0 || (float) $rawEstimate > 9999999999.99) {
            throw new Exception('Estimasi jasa harus berupa angka antara 0 dan 9.999.999.999,99.');
        }
        $estimate = round((float) $rawEstimate, 2);
        $con->begin_transaction();
        $ticket = servis_get_ticket($con, $id, true);
        if (!$ticket) throw new Exception('Tiket tidak ditemukan.');
        if (!servis_sparepart_boleh_diubah($ticket['status_perbaikan'], (int) $ticket['stok_terpotong'])) {
            throw new Exception('Diagnosis dan estimasi terkunci setelah servis dimulai.');
        }

        $oldEstimate = round((float) $ticket['estimasi_jasa'], 2);
        $decision = (string) $ticket['keputusan_estimasi'];
        if ($decision === 'disetujui' && $oldEstimate !== $estimate) $decision = 'menunggu';
        $legacyPrice = number_format($estimate, 2, '.', '');
        $st = $con->prepare(
            'UPDATE tb_perbaikan
             SET diagnosis = ?, estimasi_jasa = ?, harga_perbaikan = ?, keputusan_estimasi = ?
             WHERE id_perbaikan = ?'
        );
        $st->bind_param('sdssi', $diagnosis, $estimate, $legacyPrice, $decision, $id);
        if (!$st->execute()) throw new Exception('Gagal menyimpan diagnosis: ' . $st->error);
        $st->close();
        servis_log_activity($con, $id, $actorId, 'diagnosis_updated', [
            'estimasi_jasa_lama' => $oldEstimate,
            'estimasi_jasa_baru' => $estimate,
            'diagnosis_diubah' => $diagnosis !== (string) ($ticket['diagnosis'] ?? ''),
            'keputusan_estimasi' => $decision,
        ]);
        $con->commit();
        servis_finish($id, true, 'Diagnosis dan estimasi diperbarui.');
    } catch (Throwable $e) {
        try { $con->rollback(); } catch (Throwable $ignored) {}
        servis_finish($id, false, $e->getMessage());
    }
}

// Add sparepart without navigating away from the detail page (AJAX).
if (isset($_POST['tambah_sparepart'])) {
    try {
        if ($id < 1) throw new Exception('ID tiket tidak valid.');
        $itemId = ($_POST['id_barang'] ?? '') !== '' ? (int) $_POST['id_barang'] : null;
        $name = trim((string) ($_POST['nama_sparepart'] ?? ''));
        $quantity = filter_var($_POST['jumlah'] ?? null, FILTER_VALIDATE_INT);
        $priceRaw = $_POST['harga_satuan'] ?? null;
        if ($quantity === false || $quantity < 1 || $quantity > 1000000) throw new Exception('Jumlah sparepart harus antara 1 dan 1.000.000.');
        if (!is_numeric($priceRaw) || (float) $priceRaw < 0 || (float) $priceRaw > 9999999999.99) throw new Exception('Harga sparepart tidak valid.');
        $price = round((float) $priceRaw, 2);
        $warehouseId = null;

        $con->begin_transaction();
        $ticket = servis_get_ticket($con, $id, true);
        if (!$ticket) throw new Exception('Tiket tidak ditemukan.');
        if (!servis_sparepart_boleh_diubah($ticket['status_perbaikan'], (int) $ticket['stok_terpotong'])) {
            throw new Exception('Sparepart terkunci setelah servis dimulai atau stok dipotong.');
        }

        if ($itemId !== null) {
            $item = $con->prepare('SELECT nama_barang, harga_jual FROM tb_barang WHERE id_barang = ? AND id_jenis = 1 LIMIT 1');
            $item->bind_param('i', $itemId);
            $item->execute();
            $itemRow = $item->get_result()->fetch_assoc();
            $item->close();
            if (!$itemRow) throw new Exception('Barang sparepart tidak ditemukan.');
            if ($name === '') $name = (string) $itemRow['nama_barang'];
            if ($price <= 0) $price = (float) $itemRow['harga_jual'];

            $warehouseId = (int) ($_POST['id_gudang'] ?? 0);
            if ($warehouseId < 1) throw new Exception('Pilih gudang sumber sparepart.');
            $warehouse = $con->prepare('SELECT id_gudang FROM tb_gudang WHERE id_gudang = ? AND aktif = 1 LIMIT 1');
            $warehouse->bind_param('i', $warehouseId);
            $warehouse->execute();
            $warehouseExists = (bool) $warehouse->get_result()->fetch_assoc();
            $warehouse->close();
            if (!$warehouseExists) throw new Exception('Gudang tidak ditemukan atau sedang nonaktif.');
            $available = stok_tersedia($con, $itemId, $warehouseId);
            if ($available < $quantity) {
                throw new Exception("Stok di gudang yang dipilih tidak cukup (tersedia: {$available}).");
            }
        } elseif ($name === '') {
            throw new Exception('Nama sparepart luar wajib diisi.');
        }

        $subtotal = round($quantity * $price, 2);
        $st = $con->prepare(
            'INSERT INTO tb_perbaikan_sparepart
             (id_perbaikan, id_barang, nama_sparepart, jumlah, harga_satuan, subtotal, id_gudang)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $st->bind_param('iisiddi', $id, $itemId, $name, $quantity, $price, $subtotal, $warehouseId);
        if (!$st->execute()) throw new Exception('Gagal menambahkan sparepart: ' . $st->error);
        $partId = (int) $con->insert_id;
        $st->close();

        $oldTotal = (float) $ticket['harga_sparepart'];
        $newTotal = servis_sync_sparepart_total($con, $id);
        servis_log_activity($con, $id, $actorId, 'sparepart_added', [
            'id_sparepart' => $partId,
            'nama' => $name,
            'id_barang' => $itemId,
            'jumlah' => $quantity,
            'harga_satuan' => $price,
            'subtotal' => $subtotal,
            'total_sparepart_sebelum' => $oldTotal,
            'total_sparepart_sesudah' => $newTotal,
        ]);
        $con->commit();
        servis_finish($id, true, 'Sparepart ditambahkan.', servis_ajax_payload($con, $id));
    } catch (Throwable $e) {
        try { $con->rollback(); } catch (Throwable $ignored) {}
        servis_finish($id, false, $e->getMessage());
    }
}

// Delete a sparepart only while the ticket is still editable and before stock deduction.
if (isset($_POST['hapus_sparepart'])) {
    try {
        if ($id < 1) throw new Exception('ID tiket tidak valid.');
        $partId = (int) ($_POST['id_sparepart'] ?? 0);
        if ($partId < 1) throw new Exception('ID sparepart tidak valid.');

        $con->begin_transaction();
        $ticket = servis_get_ticket($con, $id, true);
        if (!$ticket) throw new Exception('Tiket tidak ditemukan.');
        if (!servis_sparepart_boleh_diubah($ticket['status_perbaikan'], (int) $ticket['stok_terpotong'])) {
            throw new Exception('Sparepart tidak dapat dihapus setelah servis dimulai atau stok dipotong. Untuk mengembalikan stok yang sudah dipotong, batalkan tiket melalui alur status.');
        }
        $part = $con->prepare(
            'SELECT id, id_barang, nama_sparepart, jumlah, harga_satuan, subtotal, id_gudang
             FROM tb_perbaikan_sparepart WHERE id = ? AND id_perbaikan = ? FOR UPDATE'
        );
        $part->bind_param('ii', $partId, $id);
        $part->execute();
        $partRow = $part->get_result()->fetch_assoc();
        $part->close();
        if (!$partRow) throw new Exception('Sparepart tidak ditemukan pada tiket ini.');

        $delete = $con->prepare('DELETE FROM tb_perbaikan_sparepart WHERE id = ? AND id_perbaikan = ?');
        $delete->bind_param('ii', $partId, $id);
        if (!$delete->execute() || $delete->affected_rows !== 1) {
            throw new Exception('Sparepart gagal dihapus.');
        }
        $delete->close();
        $oldTotal = (float) $ticket['harga_sparepart'];
        $newTotal = servis_sync_sparepart_total($con, $id);
        servis_log_activity($con, $id, $actorId, 'sparepart_deleted', [
            'id_sparepart' => $partId,
            'nama' => $partRow['nama_sparepart'],
            'id_barang' => $partRow['id_barang'],
            'jumlah' => (int) $partRow['jumlah'],
            'subtotal' => (float) $partRow['subtotal'],
            'stok_dikembalikan' => false,
            'total_sparepart_sebelum' => $oldTotal,
            'total_sparepart_sesudah' => $newTotal,
        ]);
        $con->commit();
        servis_finish($id, true, 'Sparepart dihapus.', servis_ajax_payload($con, $id));
    } catch (Throwable $e) {
        try { $con->rollback(); } catch (Throwable $ignored) {}
        servis_finish($id, false, $e->getMessage());
    }
}

// Estimation approval is a state-changing POST and requires a CSRF token.
if (isset($_POST['keputusan_estimasi'])) {
    try {
        if ($id < 1) throw new Exception('ID tiket tidak valid.');
        $decision = (string) $_POST['keputusan_estimasi'];
        if (!in_array($decision, ['disetujui', 'ditolak'], true)) throw new Exception('Keputusan estimasi tidak valid.');
        $con->begin_transaction();
        $ticket = servis_get_ticket($con, $id, true);
        if (!$ticket) throw new Exception('Tiket tidak ditemukan.');
        if ($ticket['status_perbaikan'] !== 'menunggu_persetujuan') {
            throw new Exception('Persetujuan hanya dapat dicatat pada status menunggu persetujuan.');
        }
        if ($decision === 'disetujui' && trim((string) $ticket['diagnosis']) === '') {
            throw new Exception('Isi diagnosis sebelum menyetujui estimasi.');
        }
        $st = $con->prepare('UPDATE tb_perbaikan SET keputusan_estimasi = ?, tanggal_keputusan = NOW() WHERE id_perbaikan = ?');
        $st->bind_param('si', $decision, $id);
        if (!$st->execute()) throw new Exception('Gagal menyimpan keputusan estimasi: ' . $st->error);
        $st->close();
        servis_log_activity($con, $id, $actorId, 'estimate_decision_changed', [
            'keputusan_sebelumnya' => $ticket['keputusan_estimasi'],
            'keputusan_baru' => $decision,
        ]);
        $con->commit();
        servis_finish($id, true, 'Estimasi ' . $decision . '.');
    } catch (Throwable $e) {
        try { $con->rollback(); } catch (Throwable $ignored) {}
        servis_finish($id, false, $e->getMessage());
    }
}

// Status changes and stock mutations are committed or rolled back together.
if (isset($_POST['ubah_status'])) {
    try {
        if ($id < 1) throw new Exception('ID tiket tidak valid.');
        $newStatus = trim((string) ($_POST['status_baru'] ?? ''));
        $note = trim((string) ($_POST['catatan'] ?? ''));
        if (preg_match('/^.{256,}$/us', $note)) throw new Exception('Catatan maksimal 255 karakter.');

        $con->begin_transaction();
        $ticket = servis_get_ticket($con, $id, true);
        if (!$ticket) throw new Exception('Tiket tidak ditemukan.');
        $oldStatus = (string) $ticket['status_perbaikan'];
        $transitions = servis_transisi_status();
        if (!in_array($newStatus, $transitions[$oldStatus] ?? [], true)) {
            throw new Exception("Transisi status dari '{$oldStatus}' ke '{$newStatus}' tidak valid.");
        }
        if ($newStatus === 'proses' && $ticket['keputusan_estimasi'] !== 'disetujui') {
            throw new Exception('Tiket hanya dapat masuk proses setelah estimasi disetujui.');
        }

        if ($newStatus === 'siap_diambil' && (int) $ticket['stok_terpotong'] === 0) {
            $parts = $con->prepare(
                'SELECT id_barang, id_gudang, jumlah FROM tb_perbaikan_sparepart
                 WHERE id_perbaikan = ? AND id_barang IS NOT NULL FOR UPDATE'
            );
            $parts->bind_param('i', $id);
            $parts->execute();
            $rows = $parts->get_result()->fetch_all(MYSQLI_ASSOC);
            $parts->close();
            foreach ($rows as $part) {
                if (empty($part['id_gudang'])) throw new Exception('Gudang sumber sparepart tidak tercatat.');
                stok_ubah(
                    $con,
                    (int) $part['id_barang'],
                    (int) $part['id_gudang'],
                    -(int) $part['jumlah'],
                    'servis',
                    $id,
                    'Servis ' . $ticket['no_tiket'],
                    (int) $actorId
                );
            }
            $st = $con->prepare('UPDATE tb_perbaikan SET stok_terpotong = 1 WHERE id_perbaikan = ?');
            $st->bind_param('i', $id);
            if (!$st->execute()) throw new Exception('Gagal mengunci status pemotongan stok.');
            $st->close();
        }

        if ($newStatus === 'dibatalkan' && (int) $ticket['stok_terpotong'] === 1) {
            $parts = $con->prepare(
                'SELECT id_barang, id_gudang, jumlah FROM tb_perbaikan_sparepart
                 WHERE id_perbaikan = ? AND id_barang IS NOT NULL FOR UPDATE'
            );
            $parts->bind_param('i', $id);
            $parts->execute();
            $rows = $parts->get_result()->fetch_all(MYSQLI_ASSOC);
            $parts->close();
            foreach ($rows as $part) {
                if (empty($part['id_gudang'])) throw new Exception('Gudang sumber sparepart tidak tercatat; pembatalan dibatalkan agar stok tidak salah.');
                stok_ubah(
                    $con,
                    (int) $part['id_barang'],
                    (int) $part['id_gudang'],
                    (int) $part['jumlah'],
                    'servis',
                    $id,
                    'Pengembalian stok pembatalan servis ' . $ticket['no_tiket'],
                    (int) $actorId
                );
            }
            $st = $con->prepare('UPDATE tb_perbaikan SET stok_terpotong = 0 WHERE id_perbaikan = ?');
            $st->bind_param('i', $id);
            if (!$st->execute()) throw new Exception('Gagal memperbarui status stok setelah pembatalan.');
            $st->close();
        }

        $pickedUpDate = $newStatus === 'sudah_diambil' ? date('Y-m-d') : $ticket['tanggal_diambil'];
        $st = $con->prepare('UPDATE tb_perbaikan SET status_perbaikan = ?, tanggal_diambil = ? WHERE id_perbaikan = ?');
        $st->bind_param('ssi', $newStatus, $pickedUpDate, $id);
        if (!$st->execute()) throw new Exception('Gagal memperbarui status tiket: ' . $st->error);
        $st->close();

        servis_log_status($con, $id, $newStatus, $actorId, $note);
        servis_log_activity($con, $id, $actorId, 'status_changed', [
            'status_sebelumnya' => $oldStatus,
            'status_baru' => $newStatus,
            'catatan' => $note,
            'stok_terpotong' => $newStatus === 'siap_diambil' ? 1 : ($newStatus === 'dibatalkan' ? 0 : (int) $ticket['stok_terpotong']),
        ]);
        $con->commit();
        servis_finish($id, true, "Status tiket diperbarui menjadi {$newStatus}.");
    } catch (Throwable $e) {
        try { $con->rollback(); } catch (Throwable $ignored) {}
        servis_finish($id, false, $e->getMessage());
    }
}

servis_finish($id, false, 'Aksi servis tidak dikenali.');
