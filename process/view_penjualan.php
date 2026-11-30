<?php
session_start();
include ('../config/conn.php');

if(isset($_POST['id'])){
    $id = $_POST['id'];
    $query = mysqli_query($con,"
        SELECT 
            x.*, 
            x1.nama_barang, 
            x1.harga_jual, 
            x1.stok_barang,
            x2.nama,
            COALESCE(stok_keluar.total_stok_keluar, 0) as total_stok_terjual,
            (x1.stok_barang - COALESCE(stok_keluar.total_stok_keluar, 0) + x.stok_dijual) as stok_tersisa_saat_edit
        FROM tb_penjualan x 
        JOIN tb_barang x1 ON x1.id_barang = x.id_barang 
        JOIN tb_karyawan x2 ON x2.id_karyawan = x.id_karyawan 
        LEFT JOIN (
            SELECT id_barang, SUM(stok_dijual) as total_stok_keluar
            FROM tb_penjualan 
            WHERE id_penjualan != '$id'
            GROUP BY id_barang
        ) stok_keluar ON x1.id_barang = stok_keluar.id_barang
        WHERE x.id_penjualan='$id'
    ") or die(mysqli_error($con));
    $data = mysqli_fetch_array($query);
    echo json_encode($data);
}
?>