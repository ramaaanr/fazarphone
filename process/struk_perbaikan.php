<?php
session_start();
include('../config/conn.php');
include('../config/function.php');

if (!isset($_GET['id_perbaikan'])) {
    die("ID perbaikan tidak ditemukan.");
}

$id_perbaikan = $_GET['id_perbaikan'];

// Ambil data perbaikan berdasarkan id_perbaikan
$query = mysqli_query($con, "SELECT x.*, 
                x.nama_sparepart AS nama_barang, 
                x.harga_sparepart AS harga_barang, 
                x2.nama AS nama_kasir,
                x3.nama AS nama_pelanggan, x3.alamat, x3.no_telp
    FROM tb_perbaikan x 
    JOIN tb_karyawan x2 ON x2.id_karyawan = x.id_karyawan 
    LEFT JOIN tb_pelanggan x3 ON x3.id_pelanggan = x.id_pelanggan
    WHERE x.id_perbaikan = '$id_perbaikan'") or die(mysqli_error($con));

$data = mysqli_fetch_array($query);
if (!$data) {
    die("Data transaksi tidak ditemukan.");
}

// Hitung total harga
$total_bayar = $data['harga_perbaikan'] + $data['harga_barang'];
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Perbaikan</title>
    <style>
        * {
            font-family: Arial, sans-serif;
            font-size: 12pt;
        }

        body {
            text-align: center;
            max-width: 300px;
            margin: auto;
        }

        h2 {
            margin-bottom: 5px;
            font-size: 14pt;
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

        .right {
            text-align: right;
        }

        .center {
            text-align: center;
        }

        .total {
            font-weight: bold;
        }

        .print-button {
            display: none;
        }

        @media print {
            .print-button {
                display: none;
            }
        }
    </style>
</head>

<body>

    <h2>FAZAR PHONE</h2>
    <div class="receipt">
        <p><strong>Tanggal:</strong> <?= date('d-m-Y', strtotime($data['tanggal'])); ?></p>
    </div>

    <div class="content">
        <table>
            <tr>
                <td colspan="2"><strong>Merk HP</strong></td>
                <td class="right"><strong><?= $data['merk_seri_hp']; ?></strong></td>
            </tr>
            <tr>
                <td colspan="2"><strong>Nama Barang</strong></td>
                <td class="right"><strong><?= $data['nama_barang']; ?></strong></td>
            </tr>
            <tr>
                <td colspan="2"><strong>Harga Barang</strong></td>
                <td class="right">Rp <?= number_format($data['harga_barang'], 0, ',', '.'); ?></td>
            </tr>
            <tr>
                <td colspan="2"><strong>Harga Perbaikan</strong></td>
                <td class="right">Rp <?= number_format($data['harga_perbaikan'], 0, ',', '.'); ?></td>
            </tr>
            <tr>
                <td colspan="2" class="right total">TOTAL BAYAR</td>
                <td class="right total">Rp <?= number_format($total_bayar, 0, ',', '.'); ?></td>
            </tr>
        </table>
    </div>

    <div class="receipt">
        <p><strong>Pelanggan:</strong> <?= $data['nama_pelanggan']; ?></p>
        <p><strong>Alamat:</strong> <?= $data['alamat']; ?></p>
        <p><strong>No HP:</strong> <?= $data['no_telp']; ?></p>
        <p><strong>Kasir:</strong> <?= $data['nama_kasir']; ?></p>
    </div>

    <p>Terima kasih telah mempercayakan perbaikan di FAZAR PHONE</p>

    <button class="print-button" onclick="window.print();">Cetak Struk</button>

</body>

</html>

<script>
    window.onload = function () {
        window.print();
    }
</script>
