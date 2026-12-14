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

$redirect_tab = ($_POST['jenis'] ?? 'piutang') === 'hutang' ? 'hutang' : 'piutang';
$id_karyawan = (int) ($_SESSION['id'] ?? 0);
if ($id_karyawan <= 0 || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error'] = 'Permintaan pembayaran tidak valid.';
    header('Location: ../?piutang_hutang&tab=piutang');
    exit;
}
if (!tagihan_csrf_valid($_POST['csrf_token'] ?? null)) {
    $_SESSION['error'] = 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba kembali.';
    header('Location: ../?piutang_hutang&tab=' . $redirect_tab);
    exit;
}

if (isset($_POST['bayar'])) {
    $jenis = $_POST['jenis'] ?? '';
    $id_sumber = (int) ($_POST['id_sumber'] ?? 0);
    $jumlah = (float) ($_POST['jumlah'] ?? 0);
    $catatan = trim((string) ($_POST['catatan'] ?? 'Cicilan'));
    $tanggal = trim((string) ($_POST['tanggal'] ?? date('Y-m-d')));

    $con->begin_transaction();
    try {
        bayar($con, $jenis, $id_sumber, $tanggal, $jumlah, $catatan, $id_karyawan);
        $con->commit();
        $_SESSION['success'] = 'Pembayaran berhasil dicatat.';
    } catch (Throwable $e) {
        $con->rollback();
        $_SESSION['error'] = $e->getMessage();
    }
} elseif (isset($_POST['hapus'])) {
    if ($_SESSION['role'] !== 'admin') {
        $_SESSION['error'] = 'Hanya admin yang dapat membatalkan pencatatan pembayaran.';
        header('Location: ../?piutang_hutang&tab=' . $redirect_tab);
        exit;
    }

    $id_pb = (int) ($_POST['id_pembayaran'] ?? 0);
    $con->begin_transaction();
    try {
        $st = $con->prepare('SELECT jenis, id_sumber, ref_retur_id FROM tb_pembayaran WHERE id_pembayaran = ?');
        $st->bind_param('i', $id_pb);
        $st->execute();
        $pb = $st->get_result()->fetch_assoc();
        $st->close();

        if (!$pb) throw new Exception('Pembayaran tidak ditemukan.');
        if ($pb['ref_retur_id'] !== null) {
            throw new Exception('Pembayaran yang berasal dari retur tidak dapat dihapus dari halaman ini.');
        }

        // Lock tagihan induk agar pembatalan pembayaran terserialisasi dengan pembayaran baru.
        tagihan_sisa_terkunci($con, $pb['jenis'], (int) $pb['id_sumber']);

        $st = $con->prepare('DELETE FROM tb_pembayaran WHERE id_pembayaran = ? AND ref_retur_id IS NULL');
        $st->bind_param('i', $id_pb);
        $st->execute();
        if ($st->affected_rows !== 1) throw new Exception('Pembayaran tidak dapat dibatalkan.');
        $st->close();

        $redirect_tab = $pb['jenis'];
        $con->commit();
        $_SESSION['success'] = 'Pembayaran berhasil dibatalkan. Sisa tagihan telah dihitung ulang.';
    } catch (Throwable $e) {
        $con->rollback();
        $_SESSION['error'] = $e->getMessage();
    }
}

header('Location: ../?piutang_hutang&tab=' . $redirect_tab);
exit;
