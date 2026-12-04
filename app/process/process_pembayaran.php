<?php
session_start();
include('../config/conn.php');
include('../config/function.php');
include('../config/tagihan.php');

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'kasir'], true)) {
    $_SESSION['error'] = 'Akses ditolak.';
    header('Location: ../');
    exit;
}

$id_karyawan = (int)($_SESSION['id_karyawan'] ?? 1);
$jenis = ($_POST['jenis'] ?? $_GET['jenis'] ?? 'piutang') === 'hutang' ? 'hutang' : 'piutang';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bayar'])) {
    $id_sumber = (int)($_POST['id_sumber'] ?? 0);
    $jumlah = (float)($_POST['jumlah'] ?? 0);
    $catatan = trim($_POST['catatan'] ?? 'Cicilan');
    $tanggal = $_POST['tanggal'] ?? date('Y-m-d');

    $con->begin_transaction();
    try {
        bayar($con, $jenis, $id_sumber, $tanggal, $jumlah, $catatan, $id_karyawan);
        $con->commit();
        $_SESSION['success'] = 'Pembayaran berhasil dicatat.';
    } catch (Exception $e) {
        $con->rollback();
        $_SESSION['error'] = $e->getMessage();
    }
} elseif (isset($_GET['hapus'])) {
    $id_pb = (int)$_GET['hapus'];
    $st = $con->prepare("DELETE FROM tb_pembayaran WHERE id_pembayaran = ?");
    $st->bind_param('i', $id_pb);
    $st->execute();
    $st->close();
    $_SESSION['success'] = 'Pembayaran dihapus.';
}

header('Location: ../?piutang_hutang&tab=' . $jenis);
exit;
