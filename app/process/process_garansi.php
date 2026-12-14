<?php
session_start();
require_once __DIR__ . '/../config/conn.php';
require_once __DIR__ . '/../config/function.php';
require_once __DIR__ . '/../config/stok.php';
require_once __DIR__ . '/../config/servis.php';

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'kasir'], true)) {
    $_SESSION['error'] = 'Akses ditolak.';
    header('Location: ../');
    exit;
}

$actorId = filter_var($_SESSION['id'] ?? null, FILTER_VALIDATE_INT);
$actorRole = (string) $_SESSION['role'];
if (!$actorId || $actorId < 1) {
    $_SESSION['error'] = 'Sesi karyawan tidak valid. Silakan login kembali.';
    header('Location: ../login.php');
    exit;
}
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

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !servis_csrf_valid($_POST['_csrf'] ?? null)) {
    $_SESSION['error'] = 'Permintaan tidak valid atau token keamanan kedaluwarsa.';
    header('Location: ../?garansi');
    exit;
}

$con->begin_transaction();
try {
    if (isset($_POST['buat_klaim'])) {
        $saleId = (int) ($_POST['id_penjualan'] ?? 0);
        $complaint = trim((string) ($_POST['keluhan'] ?? ''));
        if ($saleId < 1 || $complaint === '' || strlen($complaint) > 1000) {
            throw new Exception('Transaksi dan keluhan wajib diisi dengan benar (maksimal 1.000 karakter).');
        }

        $st = $con->prepare(
            "SELECT p.tanggal, b.masa_garansi_bulan,
                    DATEDIFF(DATE_ADD(p.tanggal, INTERVAL b.masa_garansi_bulan MONTH), CURDATE()) AS sisa
             FROM tb_penjualan p JOIN tb_barang b ON b.id_barang = p.id_barang
             WHERE p.id_penjualan = ? FOR UPDATE"
        );
        $st->bind_param('i', $saleId);
        $st->execute();
        $sale = $st->get_result()->fetch_assoc();
        $st->close();
        if (!$sale || (int) $sale['masa_garansi_bulan'] <= 0 || (int) $sale['sisa'] < 0) {
            throw new Exception('Garansi tidak aktif atau sudah berakhir.');
        }

        $next = (int) $con->query("SELECT COALESCE(MAX(id_klaim), 0) + 1 AS n FROM tb_klaim_garansi")->fetch_assoc()['n'];
        $code = 'KLM-' . str_pad((string) $next, 5, '0', STR_PAD_LEFT);
        $date = date('Y-m-d');
        $st = $con->prepare(
            "INSERT INTO tb_klaim_garansi (kode, id_penjualan, tanggal_klaim, keluhan, status, id_karyawan)
             VALUES (?, ?, ?, ?, 'diajukan', ?)"
        );
        $st->bind_param('sissi', $code, $saleId, $date, $complaint, $actorId);
        if (!$st->execute()) throw new Exception('Gagal mengajukan klaim: ' . $st->error);
        $st->close();
        $_SESSION['success'] = "Klaim garansi {$code} berhasil diajukan.";
    } elseif (isset($_POST['selesaikan'])) {
        $claimId = (int) ($_POST['id_klaim'] ?? 0);
        $resolution = (string) ($_POST['resolusi'] ?? '');
        if ($claimId < 1 || !in_array($resolution, ['servis', 'ganti_unit', 'refund', 'ditolak'], true)) {
            throw new Exception('Klaim atau resolusi tidak valid.');
        }

        $st = $con->prepare(
            "SELECT k.*, p.id_barang, p.id_gudang, p.id_pelanggan
             FROM tb_klaim_garansi k
             JOIN tb_penjualan p ON p.id_penjualan = k.id_penjualan
             WHERE k.id_klaim = ? FOR UPDATE"
        );
        $st->bind_param('i', $claimId);
        $st->execute();
        $claim = $st->get_result()->fetch_assoc();
        $st->close();
        if (!$claim) throw new Exception('Klaim tidak ditemukan.');
        if ($claim['status'] !== 'diajukan') throw new Exception('Klaim ini sudah pernah diproses.');

        $newStatus = $resolution === 'ditolak' ? 'ditolak' : 'selesai';
        $replacementItemId = null;

        if ($resolution === 'ganti_unit') {
            $replacementItemId = (int) $claim['id_barang'];
            stok_ubah(
                $con,
                $replacementItemId,
                (int) ($claim['id_gudang'] ?? 1),
                -1,
                'garansi_ganti',
                $claimId,
                "Ganti unit klaim {$claim['kode']}",
                $actorId
            );
        } elseif ($resolution === 'servis') {
            $year = (int) date('Y');
            $sequence = nomor_berikut($con, 'servis', $year);
            $ticketNumber = 'SRV-' . $year . '-' . str_pad((string) $sequence, 6, '0', STR_PAD_LEFT);
            $date = date('Y-m-d');
            $st = $con->prepare(
                "INSERT INTO tb_perbaikan
                    (no_tiket, id_pelanggan, id_karyawan, merk_seri_hp, keluhan, tanggal,
                     status_perbaikan, harga_perbaikan, harga_sparepart, id_klaim_garansi)
                 VALUES (?, ?, ?, 'Garansi', ?, ?, 'diterima', 0, 0, ?)"
            );
            $st->bind_param('siissi', $ticketNumber, $claim['id_pelanggan'], $actorId, $claim['keluhan'], $date, $claimId);
            if (!$st->execute()) throw new Exception('Gagal membuat tiket servis garansi: ' . $st->error);
            $ticketId = (int) $con->insert_id;
            $st->close();

            servis_log_status($con, $ticketId, 'diterima', $actorId, 'Tiket servis dibuat dari klaim garansi ' . $claim['kode'] . '.');
            servis_log_activity($con, $ticketId, $actorId, 'ticket_created', [
                'no_tiket' => $ticketNumber,
                'id_pelanggan' => (int) $claim['id_pelanggan'],
                'sumber' => 'klaim_garansi',
                'id_klaim_garansi' => $claimId,
                'kode_klaim' => $claim['kode'],
            ]);
        }

        $st = $con->prepare(
            'UPDATE tb_klaim_garansi SET status = ?, resolusi = ?, id_barang_pengganti = ? WHERE id_klaim = ?'
        );
        $st->bind_param('ssii', $newStatus, $resolution, $replacementItemId, $claimId);
        if (!$st->execute()) throw new Exception('Gagal memperbarui status klaim: ' . $st->error);
        $st->close();
        $_SESSION['success'] = "Klaim {$claim['kode']} diproses ({$resolution}).";
    } else {
        throw new Exception('Aksi klaim tidak dikenali.');
    }

    $con->commit();
} catch (Throwable $e) {
    $con->rollback();
    $_SESSION['error'] = $e->getMessage();
}

header('Location: ../?garansi');
exit;
