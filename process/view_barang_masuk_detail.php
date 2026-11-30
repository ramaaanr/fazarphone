<?php
// File untuk menampilkan detail barang masuk via AJAX
session_start();
include('../config/conn.php');
include('../config/function.php');

if (isset($_POST['id_barang_masuk'])) {
    $id_barang_masuk = $_POST['id_barang_masuk'];
    
    $query = mysqli_query($con, "SELECT bm.*, v.nama_vendor 
                                FROM tb_barang_masuk bm 
                                LEFT JOIN tb_vendor v ON bm.id_vendor = v.id_vendor 
                                WHERE bm.id_barang_masuk = '$id_barang_masuk'");
    
    $barang_masuk = mysqli_fetch_assoc($query);
    
    // Ambil detail barang
    $detail_query = mysqli_query($con, "SELECT bd.*, b.nama_barang 
                                       FROM tb_bm_detail bd 
                                       LEFT JOIN tb_barang b ON bd.id_barang = b.id_barang 
                                       WHERE bd.id_barang_masuk = '$id_barang_masuk'");
    
    $detail_barang = [];
    while ($detail = mysqli_fetch_assoc($detail_query)) {
        $detail_barang[] = $detail;
    }
    
    $response = [
        'barang_masuk' => $barang_masuk,
        'detail_barang' => $detail_barang
    ];
    
    header('Content-Type: application/json');
    echo json_encode($response);
}
?>
