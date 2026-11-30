<?php
include('../config/conn.php');
include('../config/function.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_barang_masuk'])) {
    $id_bm = $_POST['id_barang_masuk'];

    // Ambil data header barang masuk
    $q_bm = mysqli_query($con, "
        SELECT 
            bm.*, v.nama_vendor
        FROM tb_barang_masuk bm
        LEFT JOIN tb_vendor v ON bm.id_vendor = v.id_vendor
        WHERE bm.id_barang_masuk = '$id_bm'
    ") or die(mysqli_error($con));

    if (mysqli_num_rows($q_bm) === 0) {
        die("Data barang masuk tidak ditemukan.");
    }

    $bm = mysqli_fetch_assoc($q_bm);
    $nama_vendor = $bm['nama_vendor'] ?? 'Tidak Diketahui';

    // Ambil detail barang masuk
    $q_detail = mysqli_query($con, "
        SELECT 
            b.nama_barang,
            d.jumlah,
            d.harga_total,
            (d.harga_total / NULLIF(d.jumlah, 0)) AS harga_satuan
        FROM tb_bm_detail d
        JOIN tb_barang b ON b.id_barang = d.id_barang
        WHERE d.id_barang_masuk = '$id_bm'
    ") or die(mysqli_error($con));

} else {
    die("Akses tidak sah.");
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Cetak Barang Masuk</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 11pt; }
        table { border-collapse: collapse; width: 100%; margin-top: 20px; }
        th, td { border: 1px solid black; padding: 6px; text-align: center; vertical-align: middle; }
        h2, h4 { text-align: center; margin: 0; }
    </style>
</head>
<body>

    <h2>DETAIL BARANG MASUK</h2>
    <h4>Kode Transaksi: <?= $bm['bm_kode'] ?></h4>
    <h4>Tanggal: <?= date('d-m-Y', strtotime($bm['tanggal'])) ?></h4>
    <h4>Vendor: <?= $nama_vendor ?></h4>

    <table>
        <thead>
            <tr>
                <th>No.</th>
                <th>Nama Barang</th>
                <th>Jumlah</th>
                <th>Harga Satuan</th>
                <th>Total Harga</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $no = 1;
            $grand_total = 0;
            while ($d = mysqli_fetch_assoc($q_detail)):
                $grand_total += $d['harga_total'];
            ?>
            <tr>
                <td><?= $no++ ?></td>
                <td><?= $d['nama_barang'] ?></td>
                <td><?= $d['jumlah'] ?></td>
                <td>Rp <?= number_format($d['harga_satuan'], 0, ',', '.') ?></td>
                <td>Rp <?= number_format($d['harga_total'], 0, ',', '.') ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
        <tfoot>
            <tr>
                <th colspan="4">Total</th>
                <th>Rp <?= number_format($grand_total, 0, ',', '.') ?></th>
            </tr>
        </tfoot>
    </table>

    <script> window.onload = function() { window.print(); } </script>

</body>
</html>
