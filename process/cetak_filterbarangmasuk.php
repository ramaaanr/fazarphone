<?php
include('../config/conn.php');
include('../config/function.php');

// Ambil parameter POST dengan default value
$no_vendor = $_POST['id_vendor'] ?? '';
$id_vendor = $_POST['no_vendor'] ?? $_POST['id_vendor'] ?? '';
$tgl_awal = $_POST['tgl_awal'] ?? '';
$tgl_akhir = $_POST['tgl_akhir'] ?? '';

// Ambil nama vendor
if (!empty($id_vendor)) {
    $q_vendor = mysqli_query($con, "SELECT nama_vendor FROM tb_vendor WHERE id_vendor = '$id_vendor'");
    $vendor = mysqli_fetch_assoc($q_vendor);
    $nama_vendor = $vendor['nama_vendor'] ?? 'Tidak Diketahui';
} else {
    $nama_vendor = 'Semua Vendor';
}

// Ambil data barang masuk sesuai filter
$where_conditions = [];
if (!empty($id_vendor)) {
    $where_conditions[] = "bm.id_vendor = '$id_vendor'";
}
if (!empty($tgl_awal) && !empty($tgl_akhir)) {
    $where_conditions[] = "bm.tanggal BETWEEN '$tgl_awal' AND '$tgl_akhir'";
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

$q_transaksi = mysqli_query($con, "
    SELECT 
        bm.id_barang_masuk,
        bm.bm_kode,
        bm.tanggal
    FROM tb_barang_masuk bm
    $where_clause
    ORDER BY bm.tanggal ASC
") or die(mysqli_error($con));
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Laporan Barang Masuk</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 11pt; }
        table { border-collapse: collapse; width: 100%; margin-top: 20px; }
        th, td { border: 1px solid black; padding: 6px; text-align: center; vertical-align: middle; }
        h2, h4 { text-align: center; margin: 0; }
    </style>
</head>
<body>

    <h2>LAPORAN BARANG MASUK</h2>
    <h4>Vendor: <?= $nama_vendor ?></h4>
    <?php if (!empty($tgl_awal) && !empty($tgl_akhir)): ?>
        <h4>Periode: <?= date('d-m-Y', strtotime($tgl_awal)) ?> s.d <?= date('d-m-Y', strtotime($tgl_akhir)) ?></h4>
    <?php else: ?>
        <h4>Periode: Semua Tanggal</h4>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>No.</th>
                <th>Kode BM</th>
                <th>Tanggal</th>
                <th>Nama Barang</th>
                <th>Jumlah Barang</th>
                <th>Harga</th>
                <th>Total Harga</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $no = 1;
            $grand_total = 0;

            while ($tr = mysqli_fetch_assoc($q_transaksi)):
                $id_bm = $tr['id_barang_masuk'];
                $kode = $tr['bm_kode'];
                $tanggal = date('d/m/Y', strtotime($tr['tanggal']));

                // Ambil detail barang
                $q_detail = mysqli_query($con, "
                    SELECT 
                        b.nama_barang,
                        db.jumlah,
                        db.harga_total,
                        (db.harga_total / db.jumlah) AS harga_satuan
                    FROM tb_bm_detail db
                    JOIN tb_barang b ON b.id_barang = db.id_barang
                    WHERE db.id_barang_masuk = '$id_bm'
                ") or die(mysqli_error($con));

                $data_detail = [];
                $subtotal = 0;
                while ($d = mysqli_fetch_assoc($q_detail)) {
                    $data_detail[] = $d;
                    $subtotal += $d['harga_total'];
                }
                $rowspan = count($data_detail);
                $grand_total += $subtotal;

                foreach ($data_detail as $index => $d) {
                    // Tambahkan garis tebal di baris pertama dari transaksi
                    $tr_style = $index === 0 ? 'style="border-top:2px solid black;"' : '';

                    echo "<tr $tr_style>";
                    if ($index === 0) {
                        echo "<td rowspan='{$rowspan}'>" . $no++ . "</td>";
                        echo "<td rowspan='{$rowspan}'>{$kode}</td>";
                        echo "<td rowspan='{$rowspan}'>{$tanggal}</td>";
                    }

                    echo "<td>{$d['nama_barang']}</td>";
                    echo "<td>{$d['jumlah']}</td>";
                    echo "<td>Rp " . number_format($d['harga_satuan'], 0, ',', '.') . "</td>";

                    if ($index === 0) {
                        echo "<td rowspan='{$rowspan}'>Rp " . number_format($subtotal, 0, ',', '.') . "</td>";
                    }

                    echo "</tr>";
                }
            endwhile;
            ?>
        </tbody>
        <tfoot>
            <tr>
                <th colspan="6" style="text-align:middle;">Total</th>
                <th>Rp <?= number_format($grand_total, 0, ',', '.') ?></th>
            </tr>
        </tfoot>
    </table>

    <script> window.print(); </script>

</body>
</html>
