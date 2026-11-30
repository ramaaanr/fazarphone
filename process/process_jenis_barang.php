<?php
session_start();
include('../config/conn.php');
include('../config/function.php');

if (isset($_POST['tambah'])) {
    $nama_jenis = $_POST['nama_jenis'];
    $ket         = $_POST['ket'];

    $insert = mysqli_query($con, "INSERT INTO tb_jenis_barang (nama_jenis, ket) VALUES ('$nama_jenis','$ket')") or die(mysqli_error($con));
    if ($insert) {
        $success = 'Berhasil menambahkan data jenis barang';
    } else {
        $error = 'Gagal menambahkan data jenis barang';
    }
    $_SESSION['success'] = $success;
    $_SESSION['error']   = $error;
    header('Location:../?jenis_barang');
}

//proses ubah
if (isset($_POST['ubah'])) {
    $id          = $_POST['id'];
    $nama_jenis = $_POST['nama_jenis'];
    $ket         = $_POST['ket'];

    $update = mysqli_query($con, "UPDATE tb_jenis_barang SET nama_jenis='$nama_jenis', ket='$ket' WHERE id='$id'") or die(mysqli_error($con));

    if ($update) {
        $success = 'Berhasil mengubah data jenis_barang';
    } else {
        $error = 'Gagal mengubah data jenis_barang';
    }
    $_SESSION['success'] = $success;
    $_SESSION['error']   = $error;
    header('Location:../?jenis_barang');
}

//proses hapus
if (decrypt($_GET['act']) == 'delete' && isset($_GET['id']) != "") {
    $id = decrypt($_GET['id']);
    $query = mysqli_query($con, "DELETE FROM tb_jenis_barang WHERE id='$id'") or die(mysqli_error($con));
    if ($query) {
        $success = 'Berhasil menghapus data jenis_barang';
    } else {
        $error = 'Gagal menghapus data jenis_barang';
    }
    $_SESSION['success'] = $success;
    $_SESSION['error']   = $error;
    header('Location:../?jenis_barang');
}

?>
