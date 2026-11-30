<?php
session_start();
include('../config/conn.php');
include('../config/function.php');

// Cek akses
hakAkses(['admin']);

if (isset($_POST['year'])) {
    $year = $_POST['year'];
    
    // Query untuk menghitung jumlah pengadaan pada tahun yang dipilih
    $query = mysqli_query($con, "SELECT COUNT(*) as total FROM tb_barang_masuk WHERE YEAR(tanggal) = '$year'");
    $result = mysqli_fetch_assoc($query);
    
    echo json_encode(['count' => $result['total']]);
} else {
    echo json_encode(['count' => 0]);
}
?>
