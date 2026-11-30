<?php
include('../config/conn.php');
include('../config/function.php');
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
            width: 100%;
        }
    </style>
    <title>Cetak Laporan Return Barang</title>
</head>

<body>
    <?php
    $tanggal_awal = $_POST['tanggal_awal'] ?? date('Y-m-01');
    $tanggal_akhir = $_POST['tanggal_akhir'] ?? date('Y-m-d');

    $query = mysqli_query($con, "
        SELECT r.*, b.nama_barang, v.nama_vendor
        FROM tb_return r
        JOIN tb_barang b ON r.id_barang = b.id_barang
        JOIN tb_vendor v ON r.id_vendor = v.id_vendor
        WHERE r.tanggal_return BETWEEN '$tanggal_awal' AND '$tanggal_akhir'
        ORDER BY r.tanggal_return ASC
    ") or die(mysqli_error($con));
    ?>

    <div style="page-break-after:always;text-align:center;margin-top:5%;">
        <div style="line-height:5px;">
            <h2>LAPORAN RETURN BARANG</h2>
             <h4><?= date('d-m-Y', strtotime($tanggal_awal)); ?> - <?= date('d-m-Y', strtotime($tanggal_akhir)); ?></h4>
        </div>
        <hr style="border-color:black;">

        <table class="tab">
            <tr>
                <th width="20">NO</th>
                <th>TANGGAL</th>
                <th>NAMA BARANG</th>
                <th>JUMLAH</th>
                <th>VENDOR</th>
                <th>ALASAN RETURN</th>
            </tr>
            <?php 
            $no = 1;
            while ($row = mysqli_fetch_array($query)): ?>
                <tr>
                    <td align="center"><?= $no++; ?>.</td>
                    <td><?= date('d-m-Y', strtotime($row['tanggal_return'])); ?></td>
                    <td><?= $row['nama_barang']; ?></td>
                    <td><?= $row['jumlah_return']; ?></td>
                    <td><?= $row['nama_vendor']; ?></td>
                    <td><?= $row['alasan_return']; ?></td>
                </tr>
            <?php endwhile; ?>
        </table>
    </div>
</body>

</html>

<script>
    window.print();
</script>
