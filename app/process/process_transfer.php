<?php
session_start();
include('../config/conn.php');
include('../config/function.php');
include('../config/stok.php');

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'kasir'], true)) {
    $_SESSION['error'] = 'Akses ditolak.';
    header('Location: ../');
    exit;
}

$id_karyawan = (int)($_SESSION['id_karyawan'] ?? 1);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan'])) {
    $tanggal = $_POST['tanggal'] ?? date('Y-m-d');
    $asal = (int)($_POST['id_gudang_asal'] ?? 0);
    $tujuan = (int)($_POST['id_gudang_tujuan'] ?? 0);
    $id_barang = (int)($_POST['id_barang'] ?? 0);
    $jumlah = (int)($_POST['jumlah'] ?? 0);
    $catatan = trim($_POST['catatan'] ?? '');
    $unit_ids = array_map('intval', $_POST['id_unit'] ?? []);

    if ($asal <= 0 || $tujuan <= 0 || $asal === $tujuan || $id_barang <= 0 || $jumlah <= 0) {
        $_SESSION['error'] = 'Input transfer tidak valid (gudang asal dan tujuan harus berbeda).';
        header('Location: ../?transfer_gudang');
        exit;
    }

    $con->begin_transaction();
    try {
        $last = $con->query("SELECT COALESCE(MAX(id_transfer), 0) + 1 AS nxt FROM tb_transfer")->fetch_assoc();
        $kode = 'TRF-' . str_pad((string)$last['nxt'], 5, '0', STR_PAD_LEFT);

        $st = $con->prepare("INSERT INTO tb_transfer (kode, tanggal, id_gudang_asal, id_gudang_tujuan, status, catatan, id_karyawan) VALUES (?, ?, ?, ?, 'selesai', ?, ?)");
        $st->bind_param('ssiisi', $kode, $tanggal, $asal, $tujuan, $catatan, $id_karyawan);
        if (!$st->execute()) {
            throw new Exception('Gagal menyimpan transfer: ' . $st->error);
        }
        $id_trf = $con->insert_id;
        $st->close();

        $stDet = $con->prepare("INSERT INTO tb_transfer_detail (id_transfer, id_barang, jumlah, id_unit) VALUES (?, ?, ?, ?)");
        $nullUnit = null;
        $stDet->bind_param('iiii', $id_trf, $id_barang, $jumlah, $nullUnit);
        $stDet->execute();
        $stDet->close();

        stok_ubah($con, $id_barang, $asal, -$jumlah, 'transfer_keluar', $id_trf, "Transfer $kode keluar", $id_karyawan);
        stok_ubah($con, $id_barang, $tujuan, $jumlah, 'transfer_masuk', $id_trf, "Transfer $kode masuk", $id_karyawan);

        if (!empty($unit_ids)) {
            $stU = $con->prepare("UPDATE tb_unit_serial SET id_gudang = ? WHERE id_unit = ? AND id_barang = ? AND id_gudang = ? AND status = 'tersedia'");
            foreach ($unit_ids as $uid) {
                $stU->bind_param('iiii', $tujuan, $uid, $id_barang, $asal);
                $stU->execute();
                if ($stU->affected_rows !== 1) {
                    throw new Exception("Unit #$uid tidak tersedia di gudang asal.");
                }
            }
            $stU->close();
        }

        $con->commit();
        $_SESSION['success'] = "Transfer $kode berhasil disimpan.";
    } catch (Exception $e) {
        $con->rollback();
        $_SESSION['error'] = $e->getMessage();
    }
} elseif (isset($_GET['batal'])) {
    $id_trf = (int)$_GET['batal'];
    $con->begin_transaction();
    try {
        $st = $con->prepare("SELECT t.*, td.id_barang, td.jumlah FROM tb_transfer t JOIN tb_transfer_detail td ON td.id_transfer = t.id_transfer WHERE t.id_transfer = ? FOR UPDATE");
        $st->bind_param('i', $id_trf);
        $st->execute();
        $trf = $st->get_result()->fetch_assoc();
        $st->close();

        if (!$trf || $trf['status'] !== 'selesai') {
            throw new Exception('Transfer tidak ditemukan atau sudah dibatalkan.');
        }

        stok_ubah($con, (int)$trf['id_barang'], (int)$trf['id_gudang_tujuan'], -(int)$trf['jumlah'], 'transfer_keluar', $id_trf, "Batal Transfer {$trf['kode']}", $id_karyawan);
        stok_ubah($con, (int)$trf['id_barang'], (int)$trf['id_gudang_asal'], (int)$trf['jumlah'], 'transfer_masuk', $id_trf, "Batal Transfer {$trf['kode']}", $id_karyawan);

        $stUpd = $con->prepare("UPDATE tb_transfer SET status = 'dibatalkan' WHERE id_transfer = ?");
        $stUpd->bind_param('i', $id_trf);
        $stUpd->execute();
        $stUpd->close();

        $con->commit();
        $_SESSION['success'] = "Transfer {$trf['kode']} berhasil dibatalkan.";
    } catch (Exception $e) {
        $con->rollback();
        $_SESSION['error'] = $e->getMessage();
    }
}

header('Location: ../?transfer_gudang');
exit;
