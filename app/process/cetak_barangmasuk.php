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

        table {
            border-collapse: collapse;
            border: 1px solid #000;
            font-size: 11pt;
            width: 100%;
            margin-bottom: 20px;
        }

        th, td {
            border: 1px solid #000;
            padding: 5px;
            text-align: center;
        }

        .group-header {
            text-align: left;
            font-weight: bold;
            margin-top: 30px;
        }
    </style>
    <title>Cetak Barang Masuk per Kode</title>
</head>

<body>
<?php
$tanggal_awal  = $_POST['tanggal_awal'] ?? date('Y-m-01');
$tanggal_akhir = $_POST['tanggal_akhir'] ?? date('Y-m-d');

// Ambil semua barang masuk dalam rentang tanggal
$query = mysqli_query($con, "
    SELECT 
        bm.id_barang_masuk,
        bm.bm_kode,
        bm.tanggal,
        b.nama_barang,
        db.jumlah,
        db.harga_total,
        (db.harga_total / NULLIF(db.jumlah, 0)) AS harga_satuan
    FROM tb_barang_masuk bm
    JOIN tb_bm_detail db ON db.id_barang_masuk = bm.id_barang_masuk
    JOIN tb_barang b ON b.id_barang = db.id_barang
    WHERE bm.tanggal BETWEEN '$tanggal_awal' AND '$tanggal_akhir'
    ORDER BY bm.bm_kode ASC, bm.tanggal ASC
") or die(mysqli_error($con));

// Kelompokkan data berdasarkan kode BM
$data_grouped = [];
while ($row = mysqli_fetch_assoc($query)) {
    $kode = $row['bm_kode'];
    $data_grouped[$kode]['tanggal'] = $row['tanggal'];
    $data_grouped[$kode]['items'][] = $row;
}
?>

<div style="text-align:center; margin-top:2%;">
    <h2>LAPORAN BARANG MASUK</h2>
    <h4>Periode: <?= date('d-m-Y', strtotime($tanggal_awal)); ?> s.d <?= date('d-m-Y', strtotime($tanggal_akhir)); ?></h4>
</div>
<hr style="border-color:black;">

<?php 
$grand_total = 0;
$no_group = 1;

foreach ($data_grouped as $kode => $group): 
    $sub_total = 0;
?>
    <div class="group-header">
        <?= $no_group++ . ". Kode BM: <strong>" . $kode . "</strong> | Tanggal: " . date('d-m-Y', strtotime($group['tanggal'])); ?>
    </div>
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Nama Barang</th>
                <th>Jumlah</th>
                <th>Harga Satuan</th>
                <th>Total Harga</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $no = 1;
            foreach ($group['items'] as $item):
                $sub_total += $item['harga_total'];
            ?>
            <tr>
                <td><?= $no++; ?></td>
                <td><?= $item['nama_barang']; ?></td>
                <td><?= $item['jumlah']; ?></td>
                <td>Rp <?= number_format($item['harga_satuan'], 0, ',', '.'); ?></td>
                <td>Rp <?= number_format($item['harga_total'], 0, ',', '.'); ?></td>
            </tr>
            <?php endforeach; ?>
            <tr>
                <td colspan="4"><strong>Sub Total</strong></td>
                <td><strong>Rp <?= number_format($sub_total, 0, ',', '.'); ?></strong></td>
            </tr>
        </tbody>
    </table>
<?php 
$grand_total += $sub_total;
endforeach; 
?>

<h4 style="text-align:right; margin-top:20px;">
    GRAND TOTAL: Rp <?= number_format($grand_total, 0, ',', '.'); ?>
</h4>

</body>
</html>

<script>
    window.print();
</script>
