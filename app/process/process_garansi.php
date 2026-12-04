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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['buat_klaim'])) {
    $id_penjualan = (int)($_POST['id_penjualan'] ?? 0);
    $keluhan = trim($_POST['keluhan'] ?? '');

    $con->begin_transaction();
    try {
        $st = $con->prepare(
            "SELECT p.tanggal, b.masa_garansi_bulan,
                    DATEDIFF(DATE_ADD(p.tanggal, INTERVAL b.masa_garansi_bulan MONTH), CURDATE()) AS sisa
             FROM tb_penjualan p JOIN tb_barang b ON b.id_barang = p.id_barang
             WHERE p.id_penjualan = ?"
        );
        $st->bind_param('i', $id_penjualan);
        $st->execute();
        $pj = $st->get_result()->fetch_assoc();
        $st->close();
        if (!$pj || (int)$pj['masa_garansi_bulan'] <= 0 || (int)$pj['sisa'] < 0) {
            throw new Exception('Garansi tidak aktif atau sudah berakhir.');
        }

        $nxt = (int)$con->query("SELECT COALESCE(MAX(id_klaim),0)+1 AS n FROM tb_klaim_garansi")->fetch_assoc()['n'];
        $kode = 'KLM-' . str_pad((string)$nxt, 5, '0', STR_PAD_LEFT);
        $tgl = date('Y-m-d');
        $stI = $con->prepare("INSERT INTO tb_klaim_garansi (kode, id_penjualan, tanggal_klaim, keluhan, status, id_karyawan) VALUES (?, ?, ?, ?, 'diajukan', ?)");
        $stI->bind_param('sissi', $kode, $id_penjualan, $tgl, $keluhan, $id_karyawan);
        $stI->execute();
        $stI->close();

        $con->commit();
        $_SESSION['success'] = "Klaim garansi $kode berhasil diajukan.";
    } catch (Exception $e) {
        $con->rollback();
        $_SESSION['error'] = $e->getMessage();
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['selesaikan'])) {
    $id_klaim = (int)($_POST['id_klaim'] ?? 0);
    $resolusi = $_POST['resolusi'] ?? 'ditolak';

    $con->begin_transaction();
    try {
        $st = $con->prepare("SELECT k.*, p.id_barang, p.id_gudang, p.id_pelanggan FROM tb_klaim_garansi k JOIN tb_penjualan p ON p.id_penjualan = k.id_penjualan WHERE k.id_klaim = ? FOR UPDATE");
        $st->bind_param('i', $id_klaim);
        $st->execute();
        $kl = $st->get_result()->fetch_assoc();
        $st->close();
        if (!$kl) throw new Exception('Klaim tidak ditemukan.');

        $status_baru = $resolusi === 'ditolak' ? 'ditolak' : 'selesai';
        $id_pengganti = null;

        if ($resolusi === 'ganti_unit') {
            $id_pengganti = (int)$kl['id_barang'];
            stok_ubah($con, $id_pengganti, (int)($kl['id_gudang'] ?? 1), -1, 'garansi_ganti', $id_klaim, "Ganti unit klaim {$kl['kode']}", $id_karyawan);
        } elseif ($resolusi === 'servis') {
            $tahun = (int)date('Y');
            $seq = nomor_berikut($con, 'servis', $tahun);
            $no_tiket = 'SRV-' . $tahun . '-' . str_pad((string)$seq, 6, '0', STR_PAD_LEFT);
            $tgl = date('Y-m-d');
            $stS = $con->prepare("INSERT INTO tb_perbaikan (no_tiket, id_pelanggan, id_karyawan, merk_seri_hp, keluhan, tanggal, status_perbaikan, harga_perbaikan, harga_sparepart, id_klaim_garansi) VALUES (?, ?, ?, 'Garansi', ?, ?, 'diterima', '0', '0', ?)");
            $stS->bind_param('siissi', $no_tiket, $kl['id_pelanggan'], $id_karyawan, $kl['keluhan'], $tgl, $id_klaim);
            $stS->execute();
            $stS->close();
        }

        $stU = $con->prepare("UPDATE tb_klaim_garansi SET status = ?, resolusi = ?, id_barang_pengganti = ? WHERE id_klaim = ?");
        $stU->bind_param('ssii', $status_baru, $resolusi, $id_pengganti, $id_klaim);
        $stU->execute();
        $stU->close();

        $con->commit();
        $_SESSION['success'] = "Klaim {$kl['kode']} diproses ($resolusi).";
    } catch (Exception $e) {
        $con->rollback();
        $_SESSION['error'] = $e->getMessage();
    }
}

header('Location: ../?garansi');
exit;
