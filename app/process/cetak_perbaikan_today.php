<?php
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

        .text-center {
            text-align: center;
        }

        .font-bold {
            font-weight: bold;
        }
    </style>
    <title>Cetak Laporan Reparasi Hari Ini</title>
</head>

<body>
    <?php
    $now = date('Y-m-d');
    
    $query = mysqli_query($con, "SELECT x.*, 
                x.nama_sparepart AS nama_barang, 
                x.harga_sparepart AS harga_barang, 
                x2.nama,
                x3.nama AS nama_pelanggan
        FROM tb_perbaikan x 
        JOIN tb_karyawan x2 ON x2.id_karyawan = x.id_karyawan 
        LEFT JOIN tb_pelanggan x3 ON x3.id_pelanggan = x.id_pelanggan
        WHERE x.tanggal = '$now' 
        ORDER BY x.tanggal ASC") 
        or die(mysqli_error($con));
    ?>
    
    <div style="page-break-after:always;text-align:center;margin-top:5%;">
        <div style="line-height:5px;">
            <h2>LAPORAN REPARASI SELESAI</h2>
            <h4>SEMUA REPARASI HARI INI</h4>
        </div>
        <hr style="border-color:black;">
        <table class="tab">
            <tr>
                <th width="20">NO</th>
                <th>TGL</th>
                <th>BARANG</th>
                <th>HARGA BARANG</th>
                <th>BIAYA PERBAIKAN</th>
                <th>TOTAL HARGA</th>
                <th>MERK</th>
                <th>PEMILIK</th>
                <th>KASIR</th>
            </tr>
            <?php 
            $n = 1; 
            $total_keseluruhan = 0; 
            while ($row = mysqli_fetch_array($query)): 
                $total_harga = $row['harga_perbaikan'] + $row['harga_barang'];
                $total_keseluruhan += $total_harga;
            ?>
            <tr>
                <td class="text-center"><?= $n++; ?></td>
                <td class="text-center"><?= date('d-m-Y', strtotime($row['tanggal'])); ?></td>
                <td><?= $row['nama_barang']; ?></td>
                <td class="text-center">Rp <?= number_format($row['harga_barang'], 0, ',', '.'); ?></td>
                <td class="text-center">Rp <?= number_format($row['harga_perbaikan'], 0, ',', '.'); ?></td>
                <td class="text-center font-bold">Rp <?= number_format($total_harga, 0, ',', '.'); ?></td>
                <td><?= $row['merk_seri_hp']; ?></td>
                <td><?= $row['nama_pelanggan']; ?></td>
                <td><?= $row['nama']; ?></td>
            </tr>
            <?php endwhile; ?>
            <tr>
                <td colspan="5" align="center" class="font-bold">TOTAL HARGA KESELURUHAN</td>
                <td colspan="4" class="text-center font-bold">Rp <?= number_format($total_keseluruhan, 0, ',', '.'); ?></td>
            </tr>
        </table>
    </div>
</body>

</html>

<script>
window.print();
</script>
