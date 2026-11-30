<?php
include ('../config/conn.php');
include ('../config/function.php');
?>
<html>

<head>
    <style>
        body {
            font-family: Arial, sans-serif;
        }

        h2 {
            padding: 0px;
            margin: 0px;
            font-size: 18pt;
            text-align: center;
        }

        h4 {
            font-size: 12pt;
            text-align: center;
        }

        table {
            border-collapse: collapse;
            width: 100%;
            font-size: 12pt;
        }

        th, td {
            border: 1px solid #000;
            padding: 8px;
            text-align: center;
        }

        .bg-light {
            background-color: #f2f2f2;
        }

        .laba-positif {
            color: green;
            font-weight: bold;
        }

        .laba-negatif {
            color: red;
            font-weight: bold;
        }
    </style>
    <title>Cetak Laporan Laba Rugi</title>
</head>

<body>
    <?php
    $tanggal_awal  = $_POST['tanggal_awal'] ?? date('Y-m-01');
    $tanggal_akhir = $_POST['tanggal_akhir'] ?? date('Y-m-d');

    // Ambil total pengeluaran
    $query_pengeluaran = mysqli_query($con, "SELECT SUM(total_pengeluaran) AS total_pengeluaran FROM tb_pengeluaran 
        WHERE tanggal BETWEEN '$tanggal_awal' AND '$tanggal_akhir'");
    $data_pengeluaran = mysqli_fetch_assoc($query_pengeluaran);
    $total_pengeluaran = $data_pengeluaran['total_pengeluaran'] ?? 0;

    // Ambil total penjualan
    $query_penjualan = mysqli_query($con, "SELECT SUM(total_bayar) AS total_penjualan FROM tb_penjualan 
        WHERE tanggal BETWEEN '$tanggal_awal' AND '$tanggal_akhir'");
    $data_penjualan = mysqli_fetch_assoc($query_penjualan);
    $total_penjualan = $data_penjualan['total_penjualan'] ?? 0;

    // Ambil total reparasi (termasuk biaya barang, hanya yang selesai)
    $query_reparasi = mysqli_query($con, "SELECT SUM(p.harga_perbaikan + COALESCE(p.harga_sparepart, 0)) AS total_reparasi 
        FROM tb_perbaikan p
        WHERE p.tanggal BETWEEN '$tanggal_awal' AND '$tanggal_akhir' AND p.status_perbaikan = 'selesai'");
    $data_reparasi = mysqli_fetch_assoc($query_reparasi);
    $total_reparasi = $data_reparasi['total_reparasi'] ?? 0;

    // Hitung total pendapatan dan laba bersih
    $total_pendapatan = $total_penjualan + $total_reparasi;
    $laba_bersih = $total_pendapatan - $total_pengeluaran;
    ?>

    <div style="margin-top:5%;">
        <h2>LAPORAN LABA RUGI</h2>
        <h4><?= date('d-m-Y', strtotime($tanggal_awal)); ?> - <?= date('d-m-Y', strtotime($tanggal_akhir)); ?></h4>
        <hr>
        <table>
            <tr class="bg-light">
                <th width="10%">No</th>
                <th width="50%">Keterangan</th>
                <th width="40%">Jumlah (Rp)</th>
            </tr>
            <tr>
                <td>1</td>
                <td><strong>Total Penjualan</strong></td>
                <td><?= number_format($total_penjualan, 0, ',', '.'); ?></td>
            </tr>
            <tr>
                <td>2</td>
                <td><strong>Total Reparasi</strong></td>
                <td><?= number_format($total_reparasi, 0, ',', '.'); ?></td>
            </tr>
            <tr class="bg-light">
                <td>3</td>
                <td><strong>Total Pendapatan</strong></td>
                <td><?= number_format($total_pendapatan, 0, ',', '.'); ?></td>
            </tr>
            <tr>
                <td>4</td>
                <td><strong>Total Pengeluaran</strong></td>
                <td><?= number_format($total_pengeluaran, 0, ',', '.'); ?></td>
            </tr>
            <tr class="<?= ($laba_bersih >= 0) ? 'laba-positif' : 'laba-negatif'; ?>">
                <td>5</td>
                <td><strong>Laba Bersih</strong></td>
                <td><?= number_format($laba_bersih, 0, ',', '.'); ?></td>
            </tr>
        </table>
    </div>
</body>

</html>

<script>
window.print();
</script>
