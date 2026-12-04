<?php
// session_start();
include('../config/conn.php');
include('../config/function.php');
?>
<!DOCTYPE html>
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
            width: 100%;
        }

        th, td {
            border: 1px solid #000;
            padding: 5px;
            text-align: center;
        }

        .text-left {
            text-align: left;
        }
    </style>
    <title>Cetak Laporan Stok</title>
</head>

<body>
    <?php
    $all = isset($_POST['all']) ? true : false;
    $id_jenis = $_POST['id_jenis'] ?? '';

    if (!$all && empty($id_jenis)) {
        die("<h3 style='color:red;'>Error: Jenis Barang tidak dipilih!</h3>");
    }

    $query = "SELECT 
                tb_barang.id_barang, 
                tb_barang.kode_barang, 
                tb_barang.nama_barang, 
                tb_jenis_barang.nama_jenis, 
                COALESCE(SUM(sg.stok), 0) + COALESCE(stok_keluar, 0) AS stok_awal, 
                COALESCE(SUM(sg.stok), 0) AS stok_tersisa, 
                COALESCE(stok_keluar, 0) AS stok_keluar,
                COALESCE(SUM(sg.stok), 0) AS total_stok
            FROM tb_barang
            LEFT JOIN tb_jenis_barang ON tb_barang.id_jenis = tb_jenis_barang.id
            LEFT JOIN tb_stok_gudang sg ON tb_barang.id_barang = sg.id_barang
            LEFT JOIN (
                -- Stok keluar hanya dari penjualan
                SELECT id_barang, SUM(stok_dijual) AS stok_keluar 
                FROM tb_penjualan 
                GROUP BY id_barang
            ) sub_stok_keluar ON tb_barang.id_barang = sub_stok_keluar.id_barang";

    if (!$all) {
        $query .= " WHERE tb_barang.id_jenis = '$id_jenis'";
    }

    $el_barang = mysqli_query($con, $query) or die(mysqli_error($con));
    ?>

    <div style="page-break-after:always;text-align:center;margin-top:5%;">
        <div style="line-height:5px;">
            <h2>LAPORAN STOK BARANG TERAPI PONSEL</h2>
        </div>
        <hr style="border-color:black;">
        <table>
            <tr>
                <th width="5%">NO</th>
                <th width="15%">Kode Barang</th>
                <th class="text-left">Nama Barang</th>
                <th>Jenis Barang</th>
                <th>Stok Awal</th>
                <th>Stok Terjual</th>
                <th>Jumlah</th>
            </tr>
            <?php 
            $n = 1;
            $total = 0;
            while ($row = mysqli_fetch_array($el_barang)): ?>
                <tr>
                    <td><?= $n++; ?></td>
                    <td><?= $row['kode_barang']; ?></td>
                    <td class="text-left"><?= $row['nama_barang']; ?></td>
                    <td><?= $row['nama_jenis']; ?></td>
                    <td><?= number_format($row['stok_awal'], 0, ',', '.'); ?></td>
                    <td><?= number_format($row['stok_keluar'], 0, ',', '.'); ?></td>
                    <td><?= number_format($row['total_stok'], 0, ',', '.'); ?></td>
                </tr>
                <?php 
                $total += $row['total_stok'];
            endwhile; ?>
            <tr>
                <td colspan="6"><b>Total</b></td>
                <td><b><?= number_format($total, 0, ',', '.'); ?></b></td>
            </tr>
        </table>
    </div>
</body>

</html>

<script>
    window.print();
</script>
