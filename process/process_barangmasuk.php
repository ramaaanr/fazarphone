<?php
session_start();
include('../config/conn.php');
include('../config/function.php');

if (isset($_POST['tambah'])) {
    $bm_kode   = 'BM' . rand(10000, 99999);
    $id_vendor = $_POST['id_vendor'];
    $tanggal   = $_POST['tanggal'];

    $id_barang = $_POST['id_barang'];
    $jumlah    = $_POST['jumlah'];
    $harga     = $_POST['harga'];

    mysqli_autocommit($con, false);
    $query_success = true;

    // Simpan ke tabel barang masuk (header)
    $insert_header = mysqli_query($con, "INSERT INTO tb_barang_masuk (bm_kode, id_vendor, tanggal) 
                                         VALUES ('$bm_kode', '$id_vendor', '$tanggal')");

    if (!$insert_header) {
        $query_success = false;
    } else {
        $last_id = mysqli_insert_id($con); // id_barang_masuk terakhir

        for ($i = 0; $i < count($id_barang); $i++) {
            $id     = $id_barang[$i];
            $qty    = $jumlah[$i];
            $harga_ = $harga[$i];
            $total  = $qty * $harga_;

            // Simpan detail barang masuk
            $insert_detail = mysqli_query($con, "INSERT INTO tb_bm_detail (id_barang_masuk, id_barang, jumlah, harga_total) 
                                                 VALUES ('$last_id', '$id', '$qty', '$total')");
            if (!$insert_detail) {
                $query_success = false;
                break;
            }

            // Tambahkan stok ke tabel barang
            $update_stok = mysqli_query($con, "UPDATE tb_barang SET stok = stok + $qty WHERE id_barang = '$id'");
            if (!$update_stok) {
                $query_success = false;
                break;
            }
        }
    }

    if ($query_success) {
        mysqli_commit($con);
        $_SESSION['success'] = 'Berhasil menambahkan barang masuk';
    } else {
        mysqli_rollback($con);
        $_SESSION['error'] = 'Gagal menambahkan barang masuk';
    }

    mysqli_autocommit($con, true);
    header('Location:../?barang_masuk');
}

// Proses hapus barang masuk
if (decrypt($_GET['act']) == 'delete' && isset($_GET['id']) != "") {
    if ($_SESSION['role'] != 'admin') {
        $_SESSION['error'] = 'Hanya admin yang bisa menghapus data barang masuk!';
        header('Location:../?barang_masuk');
    }

    $id = decrypt($_GET['id']);

    mysqli_autocommit($con, false);
    $query_success = true;

    // Ambil detail barang untuk rollback stok
    $qDetail = mysqli_query($con, "SELECT * FROM tb_bm_detail WHERE id_barang_masuk = '$id'");
    while ($d = mysqli_fetch_array($qDetail)) {
        $rollback = mysqli_query($con, "UPDATE tb_barang SET stok = stok - {$d['jumlah']} WHERE id_barang = '{$d['id_barang']}'");
        if (!$rollback) {
            $query_success = false;
            break;
        }
    }

    // Hapus detail
    $del_detail = mysqli_query($con, "DELETE FROM tb_bm_detail WHERE id_barang_masuk = '$id'");
    if (!$del_detail) {
        $query_success = false;
    }

    // Hapus header
    $del_header = mysqli_query($con, "DELETE FROM tb_barang_masuk WHERE id_barang_masuk = '$id'");
    if (!$del_header) {
        $query_success = false;
    }

    if ($query_success) {
        mysqli_commit($con);
        $_SESSION['success'] = 'Berhasil menghapus data barang masuk';
    } else {
        mysqli_rollback($con);
        $_SESSION['error'] = 'Gagal menghapus data barang masuk';
    }

    mysqli_autocommit($con, true);
    header('Location:../?barang_masuk');
}
?>
