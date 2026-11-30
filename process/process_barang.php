<?php
session_start();
include('../config/conn.php');
include('../config/function.php');

// Tambah Barang
if (isset($_POST['tambah'])) {
    $kode_barang      = $_POST['kode_barang'];
    $nama_barang      = $_POST['nama_barang'];
    $id_jenis         = $_POST['id_jenis'];
    $deskripsi_barang = $_POST['deskripsi_barang'];
    $point_barang     = $_POST['point_barang'];
    $stok_barang        = $_POST['stok_barang'];
    $harga_beli       = $_POST['harga_beli'];
    $harga_jual       = $_POST['harga_jual'];

    $insert = mysqli_query($con, "
        INSERT INTO tb_barang 
        (kode_barang, nama_barang, id_jenis, point_barang, deskripsi_barang, harga_beli, harga_jual, stok_barang) 
        VALUES 
        ('$kode_barang', '$nama_barang', '$id_jenis', '$point_barang', '$deskripsi_barang', '$harga_beli', '$harga_jual', '$stok_barang')
    ") or die(mysqli_error($con));

    $_SESSION[$insert ? 'success' : 'error'] = $insert ? 'Berhasil menambahkan data barang' : 'Gagal menambahkan data barang';
    
    // Check parameter 'from' atau referrer untuk redirect
    $redirect_page = 'barang'; // default
    if (isset($_GET['from']) && $_GET['from'] === 'stok_barang') {
        $redirect_page = 'stok_barang';
    } elseif (isset($_SERVER['HTTP_REFERER']) && strpos($_SERVER['HTTP_REFERER'], 'stok_barang') !== false) {
        $redirect_page = 'stok_barang';
    }
    
    header('Location:../?'.$redirect_page);
    exit();
}

// Ubah Barang
if (isset($_POST['ubah'])) {
    $id               = $_POST['id'];
    $kode_barang      = $_POST['kode_barang'];
    $nama_barang      = $_POST['nama_barang'];
    $id_jenis         = $_POST['id_jenis'];
    $deskripsi_barang = $_POST['deskripsi_barang'];
    $point_barang     = $_POST['point_barang'];
    $stok_barang        = $_POST['stok_barang'];
    $harga_beli       = $_POST['harga_beli'];
    $harga_jual       = $_POST['harga_jual'];

    $update = mysqli_query($con, "
        UPDATE tb_barang SET 
            kode_barang='$kode_barang', 
            nama_barang='$nama_barang', 
            id_jenis='$id_jenis', 
            point_barang='$point_barang',
            deskripsi_barang='$deskripsi_barang', 
            harga_beli='$harga_beli', 
            harga_jual='$harga_jual', 
            stok_barang='$stok_barang'
        WHERE id_barang='$id'
    ") or die(mysqli_error($con));

    $_SESSION[$update ? 'success' : 'error'] = $update ? 'Berhasil mengubah data barang' : 'Gagal mengubah data barang';
    
    // Check parameter 'from' atau referrer untuk redirect
    $redirect_page = 'barang'; // default
    if (isset($_GET['from']) && $_GET['from'] === 'stok_barang') {
        $redirect_page = 'stok_barang';
    } elseif (isset($_SERVER['HTTP_REFERER']) && strpos($_SERVER['HTTP_REFERER'], 'stok_barang') !== false) {
        $redirect_page = 'stok_barang';
    }
    
    header('Location:../?'.$redirect_page);
    exit();
}

// Hapus Barang
if (decrypt($_GET['act']) == 'delete' && isset($_GET['id']) != "") {
    $id = decrypt($_GET['id']);

    // Cek apakah barang sudah pernah terjual
    $cek_penjualan = mysqli_query($con, "SELECT COUNT(*) as total FROM tb_penjualan WHERE id_barang='$id'");
    $penjualan = mysqli_fetch_array($cek_penjualan);

    if ($penjualan['total'] > 0) {
        $_SESSION['error'] = 'Barang tidak dapat dihapus karena sudah pernah terjual! Gunakan opsi kosongkan stok jika ingin menghentikan penjualan.';
    } else {
        // Cek apakah barang sudah digunakan dalam transaksi pengeluaran
        // TIDAK termasuk barang masuk (tb_bm_detail) karena itu adalah proses pembuatan barang
        $cek_transaksi = mysqli_query($con, "
            SELECT COUNT(*) as total FROM (
                SELECT id_opsional FROM tb_pengeluaran WHERE id_opsional='$id'
            ) as transaksi
        ");
        $cek = mysqli_fetch_array($cek_transaksi);

        if ($cek['total'] > 0) {
            $_SESSION['error'] = 'Barang tidak dapat dihapus karena sudah digunakan dalam transaksi pengeluaran!';
        } else {
            // PENTING: Cek apakah barang berasal dari pengadaan (memiliki record di tb_bm_detail)
            $cek_pengadaan = mysqli_query($con, "SELECT COUNT(*) as total FROM tb_bm_detail WHERE id_barang='$id'");
            $pengadaan = mysqli_fetch_array($cek_pengadaan);

            if ($pengadaan['total'] > 0) {
                $_SESSION['error'] = 'Barang tidak dapat dihapus karena berasal dari pengadaan! Data pengadaan harus dipertahankan untuk audit. Gunakan opsi kosongkan stok jika ingin menghentikan penjualan barang ini.';
            } else {
                // Hapus data terkait di tb_vendor_barang (jika tabel ada)
                $check_vendor_table = mysqli_query($con, "SHOW TABLES LIKE 'tb_vendor_barang'");
                if (mysqli_num_rows($check_vendor_table) > 0) {
                    mysqli_query($con, "DELETE FROM tb_vendor_barang WHERE id_barang='$id'");
                }
                
                // Hapus barang dari tb_barang (hanya barang yang bukan dari pengadaan)
                $query = mysqli_query($con, "DELETE FROM tb_barang WHERE id_barang='$id'") or die(mysqli_error($con));
                
                if ($query) {
                    $_SESSION['success'] = 'Berhasil menghapus data barang';
                } else {
                    $_SESSION['error'] = 'Gagal menghapus data barang';
                }
            }
        }
    }

    // Check parameter 'from' atau referrer untuk redirect
    $redirect_page = 'barang'; // default
    if (isset($_GET['from']) && $_GET['from'] === 'stok_barang') {
        $redirect_page = 'stok_barang';
    } elseif (isset($_SERVER['HTTP_REFERER']) && strpos($_SERVER['HTTP_REFERER'], 'stok_barang') !== false) {
        $redirect_page = 'stok_barang';
    }
    
    header('Location:../?'.$redirect_page);
    exit();
}

// Kosongkan Stok Barang (untuk barang yang belum terjual)
if (decrypt($_GET['act']) == 'clear_stock' && isset($_GET['id']) != "") {
    $id = decrypt($_GET['id']);

    // Cek apakah barang sudah pernah terjual
    $cek_penjualan = mysqli_query($con, "SELECT COUNT(*) as total FROM tb_penjualan WHERE id_barang='$id'");
    $penjualan = mysqli_fetch_array($cek_penjualan);

    if ($penjualan['total'] > 0) {
        $_SESSION['error'] = 'Barang ini sudah pernah terjual. Gunakan opsi "Hapus Stok Tersisa" untuk menghapus stok yang tidak laku.';
    } else {
        // Ambil data barang untuk log
        $barang_query = mysqli_query($con, "SELECT nama_barang, stok_barang FROM tb_barang WHERE id_barang='$id'");
        $barang = mysqli_fetch_array($barang_query);

        if ($barang) {
            // Update stok menjadi 0
            $update = mysqli_query($con, "UPDATE tb_barang SET stok_barang = 0 WHERE id_barang='$id'") or die(mysqli_error($con));
            
            if ($update) {
                $_SESSION['success'] = "Berhasil mengosongkan stok barang '{$barang['nama_barang']}'. Stok sebelumnya: {$barang['stok_barang']} unit.";
            } else {
                $_SESSION['error'] = 'Gagal mengosongkan stok barang';
            }
        } else {
            $_SESSION['error'] = 'Data barang tidak ditemukan!';
        }
    }

    // Check parameter 'from' atau referrer untuk redirect
    $redirect_page = 'barang'; // default
    if (isset($_GET['from']) && $_GET['from'] === 'stok_barang') {
        $redirect_page = 'stok_barang';
    } elseif (isset($_SERVER['HTTP_REFERER']) && strpos($_SERVER['HTTP_REFERER'], 'stok_barang') !== false) {
        $redirect_page = 'stok_barang';
    }
    
    header('Location:../?'.$redirect_page);
    exit();
}

// Hapus Stok Tersisa (untuk barang yang sudah terjual tapi masih ada stok)
if (decrypt($_GET['act']) == 'clear_remaining_stock' && isset($_GET['id']) != "") {
    $id = decrypt($_GET['id']);

    // Ambil data barang untuk log
    $barang_query = mysqli_query($con, "SELECT nama_barang, stok_barang FROM tb_barang WHERE id_barang='$id'");
    $barang = mysqli_fetch_array($barang_query);

    if ($barang) {
        // Cek apakah barang sudah pernah terjual
        $cek_penjualan = mysqli_query($con, "SELECT COUNT(*) as total FROM tb_penjualan WHERE id_barang='$id'");
        $penjualan = mysqli_fetch_array($cek_penjualan);

        if ($penjualan['total'] == 0) {
            $_SESSION['error'] = 'Barang ini belum pernah terjual. Gunakan opsi "Kosongkan Stok" atau "Hapus Barang".';
        } else {
            // Update stok menjadi jumlah yang sudah terjual (hapus stok tersisa)
            $total_terjual_query = mysqli_query($con, "SELECT SUM(stok_dijual) as total_terjual FROM tb_penjualan WHERE id_barang='$id'");
            $total_terjual = mysqli_fetch_array($total_terjual_query)['total_terjual'] ?? 0;
            
            $update = mysqli_query($con, "UPDATE tb_barang SET stok_barang = '$total_terjual' WHERE id_barang='$id'") or die(mysqli_error($con));
            
            if ($update) {
                $stok_tersisa = $barang['stok_barang'] - $total_terjual;
                $_SESSION['success'] = "Berhasil menghapus stok tersisa '{$barang['nama_barang']}'. Stok tersisa yang dihapus: {$stok_tersisa} unit. Stok sekarang sama dengan yang sudah terjual: {$total_terjual} unit.";
            } else {
                $_SESSION['error'] = 'Gagal menghapus stok tersisa';
            }
        }
    } else {
        $_SESSION['error'] = 'Data barang tidak ditemukan!';
    }

    // Check parameter 'from' atau referrer untuk redirect
    $redirect_page = 'barang'; // default
    if (isset($_GET['from']) && $_GET['from'] === 'stok_barang') {
        $redirect_page = 'stok_barang';
    } elseif (isset($_SERVER['HTTP_REFERER']) && strpos($_SERVER['HTTP_REFERER'], 'stok_barang') !== false) {
        $redirect_page = 'stok_barang';
    }
    
    header('Location:../?'.$redirect_page);
    exit();
}
?>
