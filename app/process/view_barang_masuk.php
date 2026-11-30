<?php
session_start();
include('../config/conn.php');

if(isset($_POST['id'])){
    $id = $_POST['id'];
    
    // Ambil data barang masuk
    $query = mysqli_query($con, "
        SELECT bm.*, v.nama_vendor 
        FROM tb_barang_masuk bm
        LEFT JOIN tb_vendor v ON v.id_vendor = bm.id_vendor
        WHERE bm.id_barang_masuk='$id'
    ");
    $data = mysqli_fetch_array($query);
    
    // Ambil detail barang
    $detail_query = mysqli_query($con, "
        SELECT d.*, b.kode_barang, b.nama_barang, b.id_jenis, b.point_barang, 
               b.deskripsi_barang, b.harga_beli, b.harga_jual
        FROM tb_bm_detail d
        LEFT JOIN tb_barang b ON d.id_barang = b.id_barang
        WHERE d.id_barang_masuk='$id'
    ");
    
    $detail = array();
    while ($row = mysqli_fetch_array($detail_query)) {
        $detail[] = $row;
    }
    
    $data['detail'] = $detail;
    echo json_encode($data);
}
?>