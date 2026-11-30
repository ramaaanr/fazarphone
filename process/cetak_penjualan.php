<?php
// session_start();
include ('../config/conn.php');
include ('../config/function.php');
?>
<html>

<head>
    <style>
        h2 {
            padding: 0px;
            margin: 0px;
            font-size: 14pt;
        }

        h4 {
            font-size: 12pt;
        }

        text {
            padding: 0px;
        }

        table {
            border-collapse: collapse;
            border: 1px solid #000;
            font-size: 11pt;
        }

        th, td {
            border: 1px solid #000;
            padding: 5px;
        }

        table.tab {
            table-layout: auto;
            width: 100%;
        }
    </style>
    <title>Cetak Laporan Penjualan</title>
</head>

<body>
    <?php
    $tanggal_awal  = $_POST['tanggal_awal'] ?? date('Y-m-01');
    $tanggal_akhir = $_POST['tanggal_akhir'] ?? date('Y-m-d');

    // Query yang sama dengan halaman view untuk konsistensi data
    $query = mysqli_query($con, "SELECT x.*, x1.nama_barang, x1.harga_jual, x1.harga_beli, x2.nama, x3.nama AS nama_pelanggan
        FROM tb_penjualan x 
        JOIN tb_barang x1 ON x1.id_barang = x.id_barang 
        JOIN tb_karyawan x2 ON x2.id_karyawan = x.id_karyawan 
        LEFT JOIN tb_pelanggan x3 ON x3.id_pelanggan = x.id_pelanggan
        WHERE x.tanggal >= '$tanggal_awal' AND x.tanggal <= '$tanggal_akhir' 
        ORDER BY x.tanggal ASC") or die(mysqli_error($con));
    ?>

    <div style="page-break-after:always;text-align:center;margin-top:5%;">
        <div style="line-height:5px;">
            <h2>LAPORAN PENJUALAN</h2>
            <h4><?= date('d-m-Y', strtotime($tanggal_awal)); ?> - <?= date('d-m-Y', strtotime($tanggal_akhir)); ?></h4>
        </div>
        <hr style="border-color:black;">
        <table class="tab">
            <tr>
                <th width="20">NO</th>
                <th>TGL</th>
                <th>NAMA BARANG</th>
                <th>QTY</th>
                <th>PEMBELI</th>
                <th>KASIR</th>
                <th>HARGA JUAL</th>
                <th>JUMLAH</th>
                <th>LABA</th>
            </tr>
            <?php 
            $n = 1; 
            $total = 0;
            $total_laba = 0;

            while ($row = mysqli_fetch_array($query)): 
                $subtotal = $row['stok_dijual'] * $row['harga_jual'];
                $laba = ($row['harga_jual'] - $row['harga_beli']) * $row['stok_dijual'];
                
                $total += $subtotal;
                $total_laba += $laba;
            ?>
            <tr>
                <td align="center"><?= $n++.'.'; ?></td>
                <td><?= date('d-m-Y', strtotime($row['tanggal'])); ?></td>
                <td><?= $row['nama_barang']; ?></td>
                <td><?= $row['stok_dijual']; ?></td>
                <td><?= $row['nama_pelanggan'] ? $row['nama_pelanggan'] : 'Umum'; ?></td>
                <td><?= $row['nama']; ?></td>
                <td>Rp <?= number_format($row['harga_jual'], 0, ',', '.'); ?></td>
                <td>Rp <?= number_format($subtotal, 0, ',', '.'); ?></td>
                <td>Rp <?= number_format($laba, 0, ',', '.'); ?></td>
            </tr>
            <?php endwhile; ?>
            <tr>
                <td colspan="7" align="center"><b>TOTAL</b></td>
                <td><b>Rp <?= number_format($total, 0, ',', '.'); ?></b></td>
                <td><b>Rp <?= number_format($total_laba, 0, ',', '.'); ?></b></td>
            </tr>
        </table>
    </div>
</body>

</html>

<script>
window.print();
</script>
