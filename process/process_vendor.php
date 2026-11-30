<?php
session_start();
include('../config/conn.php');
include('../config/function.php');

// Proses Tambah Vendor
if (isset($_POST['tambah'])) {
    $nama_vendor = $_POST['nama_vendor'];
    $alamat      = $_POST['alamat'];
    $no_telp     = $_POST['no_telp'];
    $email       = $_POST['email'];

    $insert = mysqli_query($con, "INSERT INTO tb_vendor (nama_vendor, alamat, no_telp, email) 
                                  VALUES ('$nama_vendor','$alamat','$no_telp','$email')") or die(mysqli_error($con));
    
    if ($insert) {
        $success = 'Berhasil menambahkan data vendor';
    } else {
        $error = 'Gagal menambahkan data vendor';
    }

    $_SESSION['success'] = $success;
    $_SESSION['error']   = $error;
    header('Location:../?vendor');
}

// Proses Ubah Vendor
if (isset($_POST['ubah'])) {
    $id_vendor   = $_POST['id'];
    $nama_vendor = $_POST['nama_vendor'];
    $alamat      = $_POST['alamat'];
    $no_telp     = $_POST['no_telp'];
    $email       = $_POST['email'];

    $update = mysqli_query($con, "UPDATE tb_vendor 
                                  SET nama_vendor='$nama_vendor',
                                      alamat='$alamat',
                                      no_telp='$no_telp',
                                      email='$email' 
                                  WHERE id_vendor='$id_vendor'") or die(mysqli_error($con));

    if ($update) {
        $success = 'Berhasil mengubah data vendor';
    } else {
        $error = 'Gagal mengubah data vendor';
    }

    $_SESSION['success'] = $success;
    $_SESSION['error']   = $error;
    header('Location:../?vendor');
}

// Proses Hapus Vendor
if (decrypt($_GET['act']) == 'delete' && isset($_GET['id']) && $_GET['id'] != "") {
    $id = decrypt($_GET['id']);
    $query = mysqli_query($con, "DELETE FROM tb_vendor WHERE id_vendor='$id'") or die(mysqli_error($con));
    
    if ($query) {
        $success = 'Berhasil menghapus data vendor';
    } else {
        $error = 'Gagal menghapus data vendor';
    }

    $_SESSION['success'] = $success;
    $_SESSION['error']   = $error;
    header('Location:../?vendor');
}
?>
