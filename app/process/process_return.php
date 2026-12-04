<?php
session_start();
include('../config/conn.php');
include('../config/function.php');
include('../config/stok.php');

// Proses tambah data return
if (isset($_POST['tambah'])) {
    $id_barang      = $_POST['id_barang'];
    $id_vendor      = $_POST['id_vendor'];
    $tanggal_return = $_POST['tanggal_return'];
    $alasan_return  = $_POST['alasan_return'];
    $jumlah_return  = $_POST['jumlah_return'];

    mysqli_autocommit($con, false);
    $query_success = true;

    // Cek stok barang terlebih dahulu
    $id_gudang = (int)($_POST['id_gudang'] ?? 1);
    $stok_tersedia = stok_tersedia($con, (int)$id_barang, $id_gudang);

    if ($jumlah_return > $stok_tersedia) {
        mysqli_rollback($con);
        mysqli_autocommit($con, true);
        $_SESSION['error'] = 'Gagal! Jumlah return (' . $jumlah_return . ') melebihi stok tersedia (' . $stok_tersedia . ')';
        header('Location:../index.php?return');
        exit;
    }

    // Insert data return
    $insert = mysqli_query($con, "INSERT INTO tb_return (id_barang, id_gudang, id_vendor, tanggal_return, alasan_return, jumlah_return) 
                                  VALUES ('$id_barang', '$id_gudang', '$id_vendor', '$tanggal_return', '$alasan_return', '$jumlah_return')");

    if (!$insert) {
        $query_success = false;
    }

    // Update stok barang (kurangi stok)
    if ($query_success) {
        $id_return_baru = mysqli_insert_id($con);
        try {
            stok_ubah($con, (int)$id_barang, $id_gudang, -(int)$jumlah_return, 'retur_vendor', (int)$id_return_baru, 'Retur Vendor', $_SESSION['id_karyawan'] ?? null);
        } catch (Exception $e) {
            $query_success = false;
        }
    }

    if ($query_success) {
        mysqli_commit($con);
        $_SESSION['success'] = 'Berhasil menambahkan data return barang. Stok barang telah dikurangi sebanyak ' . $jumlah_return . ' unit';
    } else {
        mysqli_rollback($con);
        $_SESSION['error'] = 'Gagal menambahkan data return barang';
    }
    mysqli_autocommit($con, true);
    header('Location:../index.php?return');
    exit;
}

// Proses ubah data return
if (isset($_POST['ubah'])) {
    $id             = $_POST['id'];
    $id_barang      = !empty($_POST['id_barang_hidden']) ? $_POST['id_barang_hidden'] : $_POST['id_barang'];
    $id_vendor      = !empty($_POST['id_vendor_hidden']) ? $_POST['id_vendor_hidden'] : $_POST['id_vendor'];
    $tanggal_return = $_POST['tanggal_return'];
    $alasan_return  = $_POST['alasan_return'];
    $jumlah_return  = $_POST['jumlah_return'];

    mysqli_autocommit($con, false);
    $query_success = true;

    // Ambil data return lama untuk mengembalikan stok
    $old_return = mysqli_query($con, "SELECT * FROM tb_return WHERE id_return = '$id'");
    $old_data = mysqli_fetch_assoc($old_return);
    $old_jumlah = $old_data['jumlah_return'];
    $old_id_barang = $old_data['id_barang'];

    // Kembalikan stok dari return lama
    if ($old_id_barang == $id_barang) {
        // Barang sama, hitung selisih
        $selisih_jumlah = $jumlah_return - $old_jumlah;
        
        // Cek stok barang saat ini
        $check_stok = mysqli_query($con, "SELECT stok_barang FROM tb_barang WHERE id_barang = '$id_barang'");
        $stok_data = mysqli_fetch_assoc($check_stok);
        $stok_sekarang = $stok_data['stok_barang'];
        
        if ($selisih_jumlah > $stok_sekarang) {
            $_SESSION['error'] = 'Gagal! Jumlah return baru (' . $jumlah_return . ') melebihi stok yang tersedia';
            header('Location:../index.php?return');
            exit;
        }
        
        $new_stok = $stok_sekarang - $selisih_jumlah;
        $update_stok = mysqli_query($con, "UPDATE tb_barang SET stok_barang = '$new_stok' WHERE id_barang = '$id_barang'");
        if (!$update_stok) {
            $query_success = false;
        }
    } else {
        // Barang berbeda, kembalikan stok barang lama dan kurangi stok barang baru
        $kembalikan_stok_lama = mysqli_query($con, "UPDATE tb_barang SET stok_barang = stok_barang + '$old_jumlah' WHERE id_barang = '$old_id_barang'");
        
        // Cek stok barang baru
        $check_stok_baru = mysqli_query($con, "SELECT stok_barang FROM tb_barang WHERE id_barang = '$id_barang'");
        $stok_baru = mysqli_fetch_assoc($check_stok_baru)['stok_barang'];
        
        if ($jumlah_return > $stok_baru) {
            $_SESSION['error'] = 'Gagal! Jumlah return (' . $jumlah_return . ') melebihi stok barang baru (' . $stok_baru . ')';
            header('Location:../index.php?return');
            exit;
        }
        
        $kurangi_stok_baru = mysqli_query($con, "UPDATE tb_barang SET stok_barang = stok_barang - '$jumlah_return' WHERE id_barang = '$id_barang'");
        
        if (!$kembalikan_stok_lama || !$kurangi_stok_baru) {
            $query_success = false;
        }
    }

    // Update data return
    if ($query_success) {
        $update = mysqli_query($con, "UPDATE tb_return 
                                      SET id_barang='$id_barang', id_vendor='$id_vendor', tanggal_return='$tanggal_return', 
                                          alasan_return='$alasan_return', jumlah_return='$jumlah_return'
                                      WHERE id_return='$id'")
                                      or die(mysqli_error($con));

        if (!$update) {
            $query_success = false;
        }
    }

    if ($query_success) {
        mysqli_commit($con);
        $_SESSION['success'] = 'Berhasil mengubah data return barang. Stok telah disesuaikan';
    } else {
        mysqli_rollback($con);
        $_SESSION['error'] = 'Gagal mengubah data return barang';
    }
    mysqli_autocommit($con, true);
    header('Location:../index.php?return');
    exit;
}

// Proses hapus data return
if (decrypt($_GET['act']) == 'delete' && isset($_GET['id']) != "") {
    if ($_SESSION['role'] != 'admin') {
        $_SESSION['error'] = 'Akses ditolak!';
        header('Location:../index.php?return');
        exit;
    }

    $id = decrypt($_GET['id']);
    
    mysqli_autocommit($con, false);
    $query_success = true;

    // Ambil data return untuk mengembalikan stok
    $return_data = mysqli_query($con, "SELECT * FROM tb_return WHERE id_return = '$id'");
    $return_info = mysqli_fetch_assoc($return_data);
    
    if ($return_info) {
        $id_barang = $return_info['id_barang'];
        $jumlah_return = $return_info['jumlah_return'];
        
        // Kembalikan stok barang
        try {
            stok_ubah($con, (int)$id_barang, (int)($return_info['id_gudang'] ?? 1), (int)$jumlah_return, 'retur_vendor', (int)$id, 'Hapus Retur Vendor', $_SESSION['id_karyawan'] ?? null);
        } catch (Exception $e) {
            $query_success = false;
        }
        
        // Hapus data return
        if ($query_success) {
            $hapus_return = mysqli_query($con, "DELETE FROM tb_return WHERE id_return='$id'") or die(mysqli_error($con));
            if (!$hapus_return) {
                $query_success = false;
            }
        }
    } else {
        $query_success = false;
    }

    if ($query_success) {
        mysqli_commit($con);
        $_SESSION['success'] = 'Berhasil menghapus data return barang. Stok telah dikembalikan sebanyak ' . $jumlah_return . ' unit';
    } else {
        mysqli_rollback($con);
        $_SESSION['error'] = 'Gagal menghapus data return barang';
    }
    
    mysqli_autocommit($con, true);
    header('Location:../index.php?return');
    exit;
}
?>
