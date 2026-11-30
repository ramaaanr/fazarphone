<?php
session_start();
include('../config/conn.php');
include('../config/function.php');

if (isset($_POST['tambah'])) {
    $id_karyawan          = $_SESSION['id'];
    $keperluan         = $_POST['keperluan'];
    $deskripsi         = $_POST['deskripsi'];
    $total_pengeluaran = $_POST['total_pengeluaran'];
    $bukti             = $_FILES['bukti'];
    $tanggal           = $_POST['tanggal'];

    $id_barang    = $_POST['id_barang'] ?? null;
    $tambah_stok  = $_POST['tambah_stok'] ?? 0;
    $id_barang_masuk = $_POST['id_barang_masuk'] ?? null;
    $id_opsional  = 0;
    $num_opsional = 0;

    if ($keperluan == 'RESTOK') {
        if ($id_barang_masuk) {
            // Jika memilih dari barang masuk yang sudah ada
            $barang_masuk = mysqli_fetch_assoc(mysqli_query($con, "SELECT bm.bm_kode, v.nama_vendor, bm.total_harga 
                                                                  FROM tb_barang_masuk bm 
                                                                  LEFT JOIN tb_vendor v ON bm.id_vendor = v.id_vendor 
                                                                  WHERE bm.id_barang_masuk = '$id_barang_masuk'"));
            if ($barang_masuk) {
                $deskripsi = "Pembelian barang dari vendor " . $barang_masuk['nama_vendor'] . " - Kode: " . $barang_masuk['bm_kode'];
                $total_pengeluaran = $barang_masuk['total_harga'];
                $id_opsional = $id_barang_masuk;
                $num_opsional = $barang_masuk['bm_kode'];
            }
        } elseif ($id_barang) {
            // Jika input manual seperti sebelumnya
            $queryBarang  = mysqli_query($con, "SELECT nama_barang FROM tb_barang WHERE id_barang = '$id_barang'");
            $row          = mysqli_fetch_array($queryBarang);
            $deskripsi    = "Restok " . $row['nama_barang'] . " (" . $tambah_stok . ")";
            $id_opsional  = $id_barang;
            $num_opsional = $tambah_stok;
        }
    }

    // Upload bukti pengeluaran
    $namaFile      = $tanggal . "-" . $id_karyawan . "-" . generateUniqueCode() . "-" . $bukti['name'];
    $namaSementara = $bukti['tmp_name'];
    $dirUpload     = "../bukti/";

    $terupload = move_uploaded_file($namaSementara, $dirUpload . $namaFile);
    if (!$terupload) {
        $_SESSION['error'] = "Gagal mengupload bukti pengeluaran";
        header('Location:../?pengeluaran');
        return;
    }

    mysqli_autocommit($con, false);
    $query_success = true;

    // Insert data pengeluaran
    $insert = mysqli_query($con, "INSERT INTO tb_pengeluaran (id_karyawan, keperluan, id_opsional, num_opsional, deskripsi, total_pengeluaran, bukti, tanggal) 
                                  VALUES ('$id_karyawan', '$keperluan', '$id_opsional', '$num_opsional', '$deskripsi', '$total_pengeluaran', '$namaFile', '$tanggal')")
                                  or die(mysqli_error($con));

    if (!$insert) {
        $query_success = false;
    }

    if ($query_success) {
        mysqli_commit($con);
        mysqli_autocommit($con, true);
        $_SESSION['success'] = 'Berhasil menambahkan data pengeluaran';
    } else {
        mysqli_rollback($con);
        mysqli_autocommit($con, true);
        $_SESSION['error'] = 'Gagal menambahkan data pengeluaran';
    }
    header('Location:../?pengeluaran');
}

// Proses hapus pengeluaran
if (decrypt($_GET['act']) == 'delete' && isset($_GET['id']) != "") {
    if ($_SESSION['role'] != 'admin') {
        $_SESSION['error'] = 'Kasir tidak dapat menghapus data!';
        header('Location:../?pengeluaran');
    }

    $id = decrypt($_GET['id']);
    $query = mysqli_query($con, "DELETE FROM tb_pengeluaran WHERE id_pengeluaran='$id'") or die(mysqli_error($con));

    if ($query) {
        $_SESSION['success'] = 'Berhasil menghapus data pengeluaran';
    } else {
        $_SESSION['error'] = 'Gagal menghapus data pengeluaran';
    }
    header('Location:../?pengeluaran');
}
?>
