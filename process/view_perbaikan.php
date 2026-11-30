<?php
session_start();
include('../config/conn.php');

// Validasi input untuk mencegah SQL Injection
if (isset($_POST['id']) || isset($_GET['id'])) {
    $id = isset($_POST['id']) ? mysqli_real_escape_string($con, $_POST['id']) : mysqli_real_escape_string($con, $_GET['id']);

    $query = mysqli_query($con, "
        SELECT 
            p.id_perbaikan,
            p.id_karyawan,
            p.id_pelanggan,
            p.nama_sparepart,
            p.harga_sparepart,
            p.harga_perbaikan,
            p.merk_seri_hp,
            p.status_perbaikan,
            p.tanggal,
            k.nama AS nama_kasir
        FROM tb_perbaikan p 
        JOIN tb_karyawan k ON k.id_karyawan = p.id_karyawan 
        WHERE p.id_perbaikan = '$id'
    ") or die(json_encode(['error' => mysqli_error($con)]));

    $data = mysqli_fetch_assoc($query);

    if ($data) {
        echo json_encode($data);
    } else {
        echo json_encode(['error' => 'Data tidak ditemukan']);
    }
}
