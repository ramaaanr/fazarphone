<?php
session_start();
include('../config/conn.php');
include('../config/function.php');

if(isset($_POST['id_karyawan'])) {
    $id = $_POST['id_karyawan'];
    
    $relations = [];
    
    // Cek pengeluaran
    $check_pengeluaran = mysqli_query($con, "SELECT COUNT(*) as count FROM tb_pengeluaran WHERE id_karyawan='$id'");
    $count_pengeluaran = mysqli_fetch_array($check_pengeluaran)['count'];
    if($count_pengeluaran > 0) {
        $relations[] = "Pengeluaran: $count_pengeluaran record";
    }
    
    // Cek penjualan
    $check_penjualan = mysqli_query($con, "SELECT COUNT(*) as count FROM tb_penjualan WHERE id_karyawan='$id'");
    $count_penjualan = mysqli_fetch_array($check_penjualan)['count'];
    if($count_penjualan > 0) {
        $relations[] = "Penjualan: $count_penjualan record";
    }
    
    // Cek perbaikan
    $check_perbaikan = mysqli_query($con, "SELECT COUNT(*) as count FROM tb_perbaikan WHERE id_karyawan='$id'");
    $count_perbaikan = mysqli_fetch_array($check_perbaikan)['count'];
    if($count_perbaikan > 0) {
        $relations[] = "Perbaikan: $count_perbaikan record";
    }
    
    // Cek redeem
    $check_redeem = mysqli_query($con, "SELECT COUNT(*) as count FROM tb_redeem WHERE id_karyawan='$id'");
    $count_redeem = mysqli_fetch_array($check_redeem)['count'];
    if($count_redeem > 0) {
        $relations[] = "Redeem: $count_redeem record";
    }
    
    echo json_encode([
        'can_delete' => empty($relations),
        'relations' => $relations,
        'total' => $count_pengeluaran + $count_penjualan + $count_perbaikan + $count_redeem
    ]);
}
?>
