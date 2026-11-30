<?php
include('../config/conn.php');

function generateKodeTransaksi($con) {
    $query = mysqli_query($con, "SELECT kode_transaksi FROM tb_penjualan ORDER BY id_penjualan DESC LIMIT 1");
    $row = mysqli_fetch_array($query);

    if ($row) {
        $lastNumber = intval(substr($row['kode_transaksi'], 4)); // Ambil angka dari kode terakhir
        $newNumber = $lastNumber + 1;
    } else {
        $newNumber = 1; // Jika belum ada transaksi, mulai dari TRX-00001
    }

    return 'TRX-' . str_pad($newNumber, 5, '0', STR_PAD_LEFT);
}

$response = [
    'kode_transaksi' => generateKodeTransaksi($con)
];

echo json_encode($response);
?>
