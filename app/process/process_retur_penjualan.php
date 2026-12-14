<?php
session_start();
include('../config/conn.php');
include('../config/function.php');
include('../config/stok.php');
include('../config/tagihan.php');

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'kasir'], true)) {
    $_SESSION['error'] = 'Akses ditolak.';
    header('Location: ../');
    exit;
}

$id_karyawan = (int) ($_SESSION['id'] ?? 0);
if ($id_karyawan <= 0) {
    $_SESSION['error'] = 'Sesi kasir tidak valid.';
    header('Location: ../?retur_penjualan');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan'])) {
    if (!tagihan_csrf_valid($_POST['csrf_token'] ?? null)) {
        $_SESSION['error'] = 'Sesi formulir tidak valid. Muat ulang halaman lalu coba kembali.';
        header('Location: ../?retur_penjualan');
        exit;
    }
    $id_penjualan = (int)($_POST['id_penjualan'] ?? 0);
    $jumlah = (int)($_POST['jumlah'] ?? 0);
    $alasan = $_POST['alasan'] ?? 'cacat';
    $layak_jual = isset($_POST['layak_jual']) ? 1 : 0;
    $nilai_input = trim($_POST['nilai_retur'] ?? '');
    $id_klaim = ($_POST['id_klaim_garansi'] ?? '') !== '' ? (int)$_POST['id_klaim_garansi'] : null;

    $con->begin_transaction();
    try {
        $st = $con->prepare("SELECT * FROM tb_penjualan WHERE id_penjualan = ? FOR UPDATE");
        $st->bind_param('i', $id_penjualan);
        $st->execute();
        $pj = $st->get_result()->fetch_assoc();
        $st->close();
        if (!$pj) throw new Exception('Transaksi penjualan tidak ditemukan.');

        $maks_hari = (int)($con->query("SELECT nilai FROM tb_pengaturan WHERE kunci='retur_maks_hari'")->fetch_assoc()['nilai'] ?? 7);
        $selisih_hari = (int)$con->query("SELECT DATEDIFF(CURDATE(), '{$pj['tanggal']}') AS d")->fetch_assoc()['d'];
        if ($id_klaim === null && $selisih_hari > $maks_hari) {
            throw new Exception("Batas retur maksimal $maks_hari hari sudah terlewati ($selisih_hari hari).");
        }

        $sudah = (int)$con->query("SELECT COALESCE(SUM(jumlah),0) AS s FROM tb_retur_penjualan WHERE id_penjualan = $id_penjualan")->fetch_assoc()['s'];
        $sisa_qty = (int)$pj['stok_dijual'] - $sudah;
        if ($jumlah <= 0 || $jumlah > $sisa_qty) {
            throw new Exception("Jumlah retur tidak valid (maksimal sisa: $sisa_qty).");
        }

        $proporsional = ((float)$pj['total_bayar'] / (int)$pj['stok_dijual']) * $jumlah;
        $nilai_retur = $nilai_input !== '' ? (float)$nilai_input : $proporsional;
        $sisa_piu = $pj['metode_bayar'] === 'tempo' ? sisa_piutang($con, $id_penjualan) : 0.0;
        $potong_piutang = min($nilai_retur, $sisa_piu);
        $poin_kurang = (int)floor(((int)$pj['point_total'] / (int)$pj['stok_dijual']) * $jumlah);

        $nxt = (int)$con->query("SELECT COALESCE(MAX(id_retur_penjualan),0)+1 AS n FROM tb_retur_penjualan")->fetch_assoc()['n'];
        $kode = 'RTJ-' . str_pad((string)$nxt, 5, '0', STR_PAD_LEFT);
        $tgl = date('Y-m-d');
        $id_gudang = (int)($pj['id_gudang'] ?? 1);

        $stI = $con->prepare(
            "INSERT INTO tb_retur_penjualan (kode, id_penjualan, tanggal, jumlah, alasan, layak_jual, nilai_retur, potong_piutang, poin_dikurangi, id_gudang, id_klaim_garansi, id_karyawan)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stI->bind_param('sisisiddiiii', $kode, $id_penjualan, $tgl, $jumlah, $alasan, $layak_jual, $nilai_retur, $potong_piutang, $poin_kurang, $id_gudang, $id_klaim, $id_karyawan);
        $stI->execute();
        $id_retur = $con->insert_id;
        $stI->close();

        if ($potong_piutang > 0) {
            bayar($con, 'piutang', $id_penjualan, $tgl, $potong_piutang, "Potong piutang retur $kode", $id_karyawan, $id_retur);
        }
        if ($layak_jual) {
            stok_ubah($con, (int)$pj['id_barang'], $id_gudang, $jumlah, 'retur_penjualan', $id_retur, "Retur penjualan $kode", $id_karyawan);
        }
        if ($poin_kurang > 0 && !empty($pj['id_pelanggan'])) {
            $con->query("UPDATE tb_pelanggan SET point_pelanggan = GREATEST(0, point_pelanggan - $poin_kurang) WHERE id_pelanggan = " . (int)$pj['id_pelanggan']);
        }

        $con->commit();
        $_SESSION['success'] = "Retur penjualan $kode berhasil diproses.";
    } catch (Exception $e) {
        $con->rollback();
        $_SESSION['error'] = $e->getMessage();
    }
}

header('Location: ../?retur_penjualan');
exit;
