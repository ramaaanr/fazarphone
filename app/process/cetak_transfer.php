<?php
session_start();
include('../config/conn.php');
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'kasir'], true)) {
    die('Akses ditolak');
}
$id = (int)($_GET['id'] ?? 0);
$stmt = $con->prepare(
    "SELECT t.*, ga.nama AS gudang_asal, gt.nama AS gudang_tujuan, b.kode_barang, b.nama_barang, td.jumlah
     FROM tb_transfer t
     JOIN tb_gudang ga ON ga.id_gudang = t.id_gudang_asal
     JOIN tb_gudang gt ON gt.id_gudang = t.id_gudang_tujuan
     JOIN tb_transfer_detail td ON td.id_transfer = t.id_transfer
     JOIN tb_barang b ON b.id_barang = td.id_barang
     WHERE t.id_transfer = ?"
);
$stmt->bind_param('i', $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$row) die('Data tidak ditemukan');
?>
<!DOCTYPE html>
<html>
<head><title>Cetak Transfer <?= htmlspecialchars($row['kode']); ?></title>
<style>body{font-family:Arial,sans-serif;font-size:12px;}table{width:100%;border-collapse:collapse;margin-top:10px;}th,td{border:1px solid #333;padding:6px;}</style>
</head>
<body onload="window.print()">
    <h3>SURAT TRANSFER GUDANG — <?= htmlspecialchars($row['kode']); ?></h3>
    <p>Tanggal: <?= htmlspecialchars($row['tanggal']); ?> | Status: <?= htmlspecialchars($row['status']); ?></p>
    <p>Dari: <strong><?= htmlspecialchars($row['gudang_asal']); ?></strong> → Ke: <strong><?= htmlspecialchars($row['gudang_tujuan']); ?></strong></p>
    <table>
        <thead><tr><th>Kode Barang</th><th>Nama Barang</th><th>Jumlah</th></tr></thead>
        <tbody><tr><td><?= htmlspecialchars($row['kode_barang']); ?></td><td><?= htmlspecialchars($row['nama_barang']); ?></td><td><?= (int)$row['jumlah']; ?></td></tr></tbody>
    </table>
</body>
</html>
