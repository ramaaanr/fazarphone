<?php
session_start();
include('../config/conn.php');
include('../config/function.php');

if (!isset($_GET['id_penjualan'])) {
    die("ID penjualan tidak ditemukan.");
}

$id_penjualan = $_GET['id_penjualan'];

// Ambil data penjualan berdasarkan id_penjualan

$query = mysqli_query($con, "SELECT x.*, x1.nama_barang, x1.harga_jual, x2.nama AS nama_kasir, x3.nama AS nama_pembeli 
    FROM tb_penjualan x 
    JOIN tb_barang x1 ON x1.id_barang = x.id_barang 
    JOIN tb_karyawan x2 ON x2.id_karyawan = x.id_karyawan 
    JOIN tb_pelanggan x3 ON x3.id_pelanggan = x.id_pelanggan 
    WHERE x.id_penjualan = '$id_penjualan'");

if (!$query) {
    die("Query gagal: " . mysqli_error($con));
}

$data = mysqli_fetch_array($query);
if (!$data) {
    die("Data transaksi tidak ditemukan.");
}

// Konversi nilai ke integer untuk memastikan tidak ada string yang menyebabkan error
$harga_jual = (int) str_replace('.', '', $data['harga_jual']); // Jika harga tersimpan dengan titik pemisah
$stok_dijual = (int) $data['stok_dijual'];
$total_bayar = $harga_jual * $stok_dijual; // Hitung ulang jika total_bayar masih 0

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <style>
        * {
            font-family: Arial, sans-serif;
            font-size: 12pt;
        }

        body {
            text-align: center;
            max-width: 400px;
            margin: auto;
        }

        h2 {
            margin-bottom: 5px;
            font-size: 16pt;
        }

        .receipt {
            border-top: 1px dashed #000;
            border-bottom: 1px dashed #000;
            padding: 10px 0;
        }

        .content {
            text-align: left;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        table th, table td {
            padding: 5px;
        }

        .right {
            text-align: right;
        }

        .center {
            text-align: center;
        }

        .total {
            font-weight: bold;
        }

        .spacer {
            padding: 5px 0;
        }

        @media print {
            body {
                width: 100%;
                max-width: 400px;
                margin: 0 auto; /* Memastikan struk berada di tengah */
                padding: 0;
            }

            .content, .receipt {
                text-align: center;
            }
        }
    </style>
</head>


<body>

    <h2>FAZAR PHONE</h2>
    <div class="receipt">
        <p><strong>Kode Transaksi:</strong> <?= htmlspecialchars($data['kode_transaksi']); ?></p>
        <p><strong>Tanggal:</strong> <?= htmlspecialchars(date('d-m-Y', strtotime($data['tanggal']))); ?></p>
    </div>

    <div class="content">
        <table>
            <tr>
                <th style="width: 40%;">Nama Barang</th>
                <th style="width: 20%;" class="right">Harga</th>
                <th style="width: 15%;" class="right">Qty</th>
                <th style="width: 25%;" class="right">Total</th>
            </tr>
            <tr>
                <td><?= htmlspecialchars($data['nama_barang']); ?></td>
                <td class="right">Rp <?= number_format($harga_jual, 0, ',', '.'); ?></td>
                <td class="right"><?= htmlspecialchars($stok_dijual); ?></td>
                <td class="right">Rp <?= number_format($total_bayar, 0, ',', '.'); ?></td>
            </tr>
            <tr>
                <td colspan="3" class="right total spacer">TOTAL BAYAR</td>
                <td class="right total">Rp <?= number_format($total_bayar, 0, ',', '.'); ?></td>
            </tr>
        </table>
    </div>

    <div class="receipt spacer">
        <p><strong>Kasir:</strong> <?= htmlspecialchars($data['nama_kasir']); ?></p>
        <p><strong>Pembeli:</strong> <?= isset($data['nama_pembeli']) ? htmlspecialchars($data['nama_pembeli']) : '-'; ?></p>
    </div>

    <p>Terima kasih telah berbelanja di FAZAR PHONE</p>

</body>

</html>

<script>
    // Otomatis mencetak struk saat halaman dibuka
    window.onload = function () {
        window.print();
    }
</script>
