<?php
session_start();
include('../config/conn.php');
include('../config/function.php');

// Function untuk generate kode transaksi otomatis berurutan
function generateKodeTransaksi($con) {
    $query = mysqli_query($con, "SELECT kode_transaksi FROM tb_penjualan ORDER BY id_penjualan DESC LIMIT 1");
    $row = mysqli_fetch_array($query);

    if ($row) {
        $lastNumber = intval(substr($row['kode_transaksi'], 4)); // Ambil angka dari kode terakhir
        $newNumber = $lastNumber + 1;
    } else {
        $newNumber = 1; // Jika belum ada transaksi, mulai dari TRX-00001
    }

    return 'TRX-' . str_pad($newNumber, 5, '0', STR_PAD_LEFT);
}

// Proses tambah penjualan
if (isset($_POST['tambah'])) {
    $id_barang    = $_POST['id_barang'];
    $id_karyawan     = $_SESSION['id'];
    $id_pelanggan = $_POST['id_pelanggan'];
    $stok_dijual  = $_POST['stok_dijual'];
    $total_bayar  = preg_replace('/\D/', '', $_POST['total_bayar']); // pastikan hanya angka
    $tanggal      = $_POST['tanggal'];
    $kode_transaksi = generateKodeTransaksi($con); // Generate kode transaksi otomatis berurutan
    // Hitung poin berdasarkan kelipatan 100 ribu dari total harga
    $point_total  = floor($total_bayar / 100000);

    // Validasi stok tersedia sebelum melakukan penjualan
    $stok_check = mysqli_query($con, "
        SELECT 
            tb_barang.stok_barang,
            COALESCE(SUM(tb_penjualan.stok_dijual), 0) as stok_terjual,
            (tb_barang.stok_barang - COALESCE(SUM(tb_penjualan.stok_dijual), 0)) as stok_tersisa
        FROM tb_barang 
        LEFT JOIN tb_penjualan ON tb_barang.id_barang = tb_penjualan.id_barang
        WHERE tb_barang.id_barang = '$id_barang'
        GROUP BY tb_barang.id_barang
    ");
    
    $stok_data = mysqli_fetch_array($stok_check);
    $stok_tersisa = $stok_data['stok_tersisa'];
    
    if ($stok_dijual > $stok_tersisa) {
        $_SESSION['error'] = "Stok tidak mencukupi! Stok tersisa: $stok_tersisa, diminta: $stok_dijual";
        header('Location:../?penjualan');
        exit;
    }

    mysqli_autocommit($con, false);
    $query_success = true;

    // Insert data penjualan dengan kode transaksi
    $insert = mysqli_query($con, "INSERT INTO tb_penjualan (kode_transaksi, id_barang, id_karyawan, stok_dijual, total_bayar, tanggal, point_total, id_pelanggan) 
                                  VALUES ('$kode_transaksi', '$id_barang', '$id_karyawan', '$stok_dijual', '$total_bayar', '$tanggal', '$point_total', '$id_pelanggan')")
                                  or die(mysqli_error($con));

    if (!$insert) {
        $query_success = false;
    }

    // Tambahkan poin ke pelanggan
    if ($query_success && $point_total > 0) {
        $update_poin = mysqli_query($con, "UPDATE tb_pelanggan SET point_pelanggan = point_pelanggan + $point_total WHERE id_pelanggan = '$id_pelanggan'");
        if (!$update_poin) {
            $query_success = false;
        }
    }

    if ($query_success) {
        mysqli_commit($con);
        mysqli_autocommit($con, true);
        $_SESSION['success'] = 'Berhasil menambahkan data penjualan';
    } else {
        mysqli_rollback($con);
        mysqli_autocommit($con, true);
        $_SESSION['error'] = 'Gagal menambahkan data penjualan';
    }
    header('Location:../?penjualan');
}

// Proses ubah data penjualan
if (isset($_POST['ubah'])) {
    $id                = $_POST['id'];
    $id_barang         = $_POST['id_barang'];
    $id_karyawan          = $_SESSION['role'] == 'admin' ? $_POST['id_karyawan'] : $_SESSION['id'];
    $id_pelanggan      = $_POST['id_pelanggan'];
    $stok_dijual       = $_POST['stok_dijual'];
    $total_bayar       = preg_replace('/\D/', '', $_POST['total_bayar']);
    $tanggal           = $_POST['tanggal'];
    // Hitung poin berdasarkan kelipatan 100 ribu dari total harga
    $point_total       = floor($total_bayar / 100000);

    // Ambil data penjualan lama
    $old_data = mysqli_query($con, "SELECT stok_dijual, id_barang, point_total, id_pelanggan FROM tb_penjualan WHERE id_penjualan='$id'");
    $old_row = mysqli_fetch_array($old_data);
    $old_stok_dijual = $old_row['stok_dijual'];
    $old_id_barang = $old_row['id_barang'];
    $old_point = $old_row['point_total'];
    $old_pelanggan = $old_row['id_pelanggan'];

    // Validasi stok tersedia untuk barang baru
    $stok_check = mysqli_query($con, "
        SELECT 
            tb_barang.stok_barang,
            COALESCE(SUM(tb_penjualan.stok_dijual), 0) as stok_terjual,
            (tb_barang.stok_barang - COALESCE(SUM(tb_penjualan.stok_dijual), 0)) as stok_tersisa
        FROM tb_barang 
        LEFT JOIN tb_penjualan ON tb_barang.id_barang = tb_penjualan.id_barang AND tb_penjualan.id_penjualan != '$id'
        WHERE tb_barang.id_barang = '$id_barang'
        GROUP BY tb_barang.id_barang
    ");
    
    $stok_data = mysqli_fetch_array($stok_check);
    $stok_tersisa = $stok_data['stok_tersisa'];
    
    // Jika barang berubah atau jumlah dijual bertambah, cek stok
    if ($id_barang != $old_id_barang || $stok_dijual > $old_stok_dijual) {
        $selisih_stok = ($id_barang == $old_id_barang) ? ($stok_dijual - $old_stok_dijual) : $stok_dijual;
        
        if ($selisih_stok > $stok_tersisa) {
            $_SESSION['error'] = "Stok tidak mencukupi! Stok tersisa: $stok_tersisa, diperlukan tambahan: $selisih_stok";
            header('Location:../?penjualan');
            exit;
        }
    }

    mysqli_autocommit($con, false);
    $query_success = true;

    // Update data penjualan tanpa mengubah kode_transaksi
    $update = mysqli_query($con, "UPDATE tb_penjualan 
                                  SET id_barang='$id_barang', id_karyawan='$id_karyawan', 
                                      stok_dijual='$stok_dijual', total_bayar='$total_bayar', tanggal='$tanggal', point_total='$point_total', id_pelanggan='$id_pelanggan'
                                  WHERE id_penjualan='$id'") 
                                  or die(mysqli_error($con));

    if (!$update) {
        $query_success = false;
    }

    // Update poin pelanggan jika ada perubahan
    if ($query_success) {
        // Kurangi poin lama dari pelanggan lama
        if ($old_point > 0) {
            $update_old_poin = mysqli_query($con, "UPDATE tb_pelanggan SET point_pelanggan = point_pelanggan - $old_point WHERE id_pelanggan = '$old_pelanggan'");
            if (!$update_old_poin) {
                $query_success = false;
            }
        }
        
        // Tambahkan poin baru ke pelanggan baru
        if ($query_success && $point_total > 0) {
            $update_new_poin = mysqli_query($con, "UPDATE tb_pelanggan SET point_pelanggan = point_pelanggan + $point_total WHERE id_pelanggan = '$id_pelanggan'");
            if (!$update_new_poin) {
                $query_success = false;
            }
        }
    }

    if ($query_success) {
        mysqli_commit($con);
        mysqli_autocommit($con, true);
        $_SESSION['success'] = 'Berhasil mengubah data penjualan';
    } else {
        mysqli_rollback($con);
        mysqli_autocommit($con, true);
        $_SESSION['error'] = 'Gagal mengubah data penjualan';
    }
    header('Location:../?penjualan');
}

// Proses hapus data penjualan
if (decrypt($_GET['act']) == 'delete' && isset($_GET['id']) != "") {
    if ($_SESSION['role'] != 'admin') {
        $_SESSION['error'] = 'Kasir tidak dapat menghapus data!';
        header('Location:../?penjualan');
    }

    $id = decrypt($_GET['id']);
    
    mysqli_autocommit($con, false);
    $query_success = true;
    
    // Ambil data penjualan untuk mengembalikan poin
    $data = mysqli_query($con, "SELECT point_total, id_pelanggan FROM tb_penjualan WHERE id_penjualan='$id'");
    $row = mysqli_fetch_array($data);
    
    // Hapus data penjualan
    $query = mysqli_query($con, "DELETE FROM tb_penjualan WHERE id_penjualan='$id'") or die(mysqli_error($con));
    
    if (!$query) {
        $query_success = false;
    }
    
    // Kurangi poin dari pelanggan
    if ($query_success && $row['point_total'] > 0) {
        $update_poin = mysqli_query($con, "UPDATE tb_pelanggan SET point_pelanggan = point_pelanggan - ".$row['point_total']." WHERE id_pelanggan = '".$row['id_pelanggan']."'");
        if (!$update_poin) {
            $query_success = false;
        }
    }

    if ($query_success) {
        mysqli_commit($con);
        mysqli_autocommit($con, true);
        $_SESSION['success'] = 'Berhasil menghapus data penjualan';
    } else {
        mysqli_rollback($con);
        mysqli_autocommit($con, true);
        $_SESSION['error'] = 'Gagal menghapus data penjualan';
    }
    header('Location:../?penjualan');
}
?>
