<?php
session_start();
include('../config/conn.php');
include('../config/function.php');

// Fungsi untuk mengurangi stok sparepart
function kurangiStokSparepart($con, $nama_sparepart) {
    if (empty($nama_sparepart)) return true;
    
    // Cari barang sparepart berdasarkan nama (ambil yang stoknya > 0 terlebih dahulu)
    $check_stok = mysqli_query($con, "
        SELECT id_barang, stok_barang 
        FROM tb_barang 
        WHERE nama_barang = '" . mysqli_real_escape_string($con, $nama_sparepart) . "' 
        AND id_jenis = 1 
        AND stok_barang > 0 
        ORDER BY stok_barang DESC
        LIMIT 1
    ");
    
    if (mysqli_num_rows($check_stok) > 0) {
        $barang = mysqli_fetch_array($check_stok);
        $id_barang = $barang['id_barang'];
        $stok_sekarang = $barang['stok_barang'];
        
        // Kurangi stok sebanyak 1
        $update_stok = mysqli_query($con, "
            UPDATE tb_barang 
            SET stok_barang = stok_barang - 1 
            WHERE id_barang = '$id_barang' 
            AND stok_barang > 0
        ");
        
        return $update_stok;
    }
    
    return true; // Jika tidak ada stok, lanjutkan proses (mungkin sparepart dari luar)
}

if (isset($_POST['tambah'])) {
    $id_karyawan        = $_SESSION['role'] == 'admin' && isset($_POST['id_karyawan']) && $_POST['id_karyawan'] ? 
                          mysqli_real_escape_string($con, $_POST['id_karyawan']) : 
                          mysqli_real_escape_string($con, $_SESSION['id']);
    $id_pelanggan       = mysqli_real_escape_string($con, $_POST['id_pelanggan']);
    $nama_sparepart     = $_POST['nama_sparepart'] ? mysqli_real_escape_string($con, $_POST['nama_sparepart']) : null;
    $harga_sparepart    = $_POST['harga_sparepart'] ? mysqli_real_escape_string($con, $_POST['harga_sparepart']) : 0;
    $harga_perbaikan    = mysqli_real_escape_string($con, $_POST['harga_perbaikan']);
    $merk_seri_hp       = mysqli_real_escape_string($con, $_POST['merk_seri_hp']);
    $tanggal            = mysqli_real_escape_string($con, $_POST['tanggal']);
    $status_perbaikan   = 'belum'; // Default status

    // Validasi input
    if (empty($id_pelanggan) || empty($harga_perbaikan) || empty($merk_seri_hp) || empty($tanggal)) {
        $_SESSION['error'] = 'Harap lengkapi semua data yang wajib diisi!';
        header('Location:../?perbaikan');
        exit;
    }

    // Begin transaction
    mysqli_begin_transaction($con);
    
    try {
        $insert = mysqli_query($con, "
            INSERT INTO tb_perbaikan 
            (id_karyawan, id_pelanggan, nama_sparepart, harga_sparepart, harga_perbaikan, merk_seri_hp, tanggal, status_perbaikan) 
            VALUES 
            ('$id_karyawan', '$id_pelanggan', " . ($nama_sparepart ? "'$nama_sparepart'" : "NULL") . ", '$harga_sparepart', '$harga_perbaikan', '$merk_seri_hp', '$tanggal', '$status_perbaikan')
        ");

        if (!$insert) {
            throw new Exception('Gagal menambahkan data perbaikan: ' . mysqli_error($con));
        }

        // Jika status selesai dan ada sparepart, kurangi stok
        if ($status_perbaikan == 'selesai' && $nama_sparepart) {
            if (!kurangiStokSparepart($con, $nama_sparepart)) {
                throw new Exception('Gagal mengurangi stok sparepart');
            }
        }

        mysqli_commit($con);
        $_SESSION['success'] = 'Berhasil menambahkan data perbaikan';
        
    } catch (Exception $e) {
        mysqli_rollback($con);
        $_SESSION['error'] = $e->getMessage();
    }
    
    header('Location:../?perbaikan');
}

// Proses ubah data perbaikan
if (isset($_POST['ubah'])) {
    $id                 = mysqli_real_escape_string($con, $_POST['id']);
    $id_karyawan        = $_SESSION['role'] == 'admin' ? mysqli_real_escape_string($con, $_POST['id_karyawan']) : mysqli_real_escape_string($con, $_SESSION['id']);
    $id_pelanggan       = mysqli_real_escape_string($con, $_POST['id_pelanggan']);
    $nama_sparepart     = $_POST['nama_sparepart'] ? mysqli_real_escape_string($con, $_POST['nama_sparepart']) : null;
    $harga_sparepart    = $_POST['harga_sparepart'] ? mysqli_real_escape_string($con, $_POST['harga_sparepart']) : 0;
    $harga_perbaikan    = mysqli_real_escape_string($con, $_POST['harga_perbaikan']);
    $merk_seri_hp       = mysqli_real_escape_string($con, $_POST['merk_seri_hp']);
    $status_perbaikan   = mysqli_real_escape_string($con, $_POST['status_perbaikan']);
    $tanggal            = mysqli_real_escape_string($con, $_POST['tanggal']);

    // Validasi input
    if (empty($id) || empty($id_pelanggan) || empty($harga_perbaikan) || empty($merk_seri_hp) || empty($tanggal)) {
        $_SESSION['error'] = 'Harap lengkapi semua data yang wajib diisi!';
        header('Location:../?perbaikan');
        exit;
    }

    // Cek status sebelumnya untuk menentukan apakah perlu kurangi stok
    $check_status = mysqli_query($con, "
        SELECT status_perbaikan, nama_sparepart 
        FROM tb_perbaikan 
        WHERE id_perbaikan = '$id'
    ");
    $data_lama = mysqli_fetch_array($check_status);
    $status_lama = $data_lama['status_perbaikan'];
    $sparepart_lama = $data_lama['nama_sparepart'];

    // Begin transaction
    mysqli_begin_transaction($con);
    
    try {
        $update = mysqli_query($con, "
            UPDATE tb_perbaikan SET 
                id_karyawan = '$id_karyawan',
                id_pelanggan = '$id_pelanggan',
                nama_sparepart = " . ($nama_sparepart ? "'$nama_sparepart'" : "NULL") . ",
                harga_sparepart = '$harga_sparepart',
                harga_perbaikan = '$harga_perbaikan',
                merk_seri_hp = '$merk_seri_hp',
                status_perbaikan = '$status_perbaikan',
                tanggal = '$tanggal'
            WHERE id_perbaikan = '$id'
        ");

        if (!$update) {
            throw new Exception('Gagal mengubah data perbaikan: ' . mysqli_error($con));
        }

        // Jika status berubah dari 'belum' ke 'selesai' dan ada sparepart, kurangi stok
        if ($status_lama == 'belum' && $status_perbaikan == 'selesai' && $nama_sparepart) {
            if (!kurangiStokSparepart($con, $nama_sparepart)) {
                throw new Exception('Gagal mengurangi stok sparepart');
            }
        }
        
        // Jika status berubah dari 'selesai' ke 'belum' dan ada sparepart, kembalikan stok
        if ($status_lama == 'selesai' && $status_perbaikan == 'belum' && $sparepart_lama) {
            // Kembalikan stok sparepart
            $return_stok = mysqli_query($con, "
                UPDATE tb_barang 
                SET stok_barang = stok_barang + 1 
                WHERE nama_barang = '" . mysqli_real_escape_string($con, $sparepart_lama) . "' 
                AND id_jenis = 1
                LIMIT 1
            ");
            
            if (!$return_stok) {
                throw new Exception('Gagal mengembalikan stok sparepart');
            }
        }

        mysqli_commit($con);
        $_SESSION['success'] = 'Berhasil mengubah data perbaikan';
        
    } catch (Exception $e) {
        mysqli_rollback($con);
        $_SESSION['error'] = $e->getMessage();
    }
    
    header('Location:../?perbaikan');
}

// Proses hapus data perbaikan
if (isset($_GET['act']) && decrypt($_GET['act']) == 'delete' && isset($_GET['id']) && $_GET['id'] != "") {
    if ($_SESSION['role'] != 'admin') {
        $_SESSION['error'] = 'Kasir tidak dapat menghapus data!';
        header('Location:../?perbaikan');
        exit;
    }

    $id = mysqli_real_escape_string($con, decrypt($_GET['id']));
    $query = mysqli_query($con, "DELETE FROM tb_perbaikan WHERE id_perbaikan = '$id'");

    $_SESSION[!$query ? 'error' : 'success'] = !$query ? 'Gagal menghapus data perbaikan' : 'Berhasil menghapus data perbaikan';
    header('Location:../?perbaikan');
}

// Proses selesai perbaikan
if (isset($_GET['act']) && decrypt($_GET['act']) == 'selesai' && isset($_GET['id']) && $_GET['id'] != "") {
    $id = mysqli_real_escape_string($con, decrypt($_GET['id']));
    
    // Cek data perbaikan untuk mendapatkan info sparepart
    $check_perbaikan = mysqli_query($con, "
        SELECT nama_sparepart, status_perbaikan 
        FROM tb_perbaikan 
        WHERE id_perbaikan = '$id'
    ");
    
    if (mysqli_num_rows($check_perbaikan) > 0) {
        $perbaikan = mysqli_fetch_array($check_perbaikan);
        $nama_sparepart = $perbaikan['nama_sparepart'];
        $status_sekarang = $perbaikan['status_perbaikan'];
        
        // Begin transaction
        mysqli_begin_transaction($con);
        
        try {
            // Update status ke selesai
            $query = mysqli_query($con, "UPDATE tb_perbaikan SET status_perbaikan = 'selesai' WHERE id_perbaikan = '$id'");
            
            if (!$query) {
                throw new Exception('Gagal menyelesaikan perbaikan');
            }
            
            // Jika status sebelumnya bukan 'selesai' dan ada sparepart, kurangi stok
            if ($status_sekarang != 'selesai' && $nama_sparepart) {
                if (!kurangiStokSparepart($con, $nama_sparepart)) {
                    throw new Exception('Gagal mengurangi stok sparepart');
                }
            }
            
            mysqli_commit($con);
            $_SESSION['success'] = 'Berhasil menyelesaikan perbaikan';
            
        } catch (Exception $e) {
            mysqli_rollback($con);
            $_SESSION['error'] = $e->getMessage();
        }
    } else {
        $_SESSION['error'] = 'Data perbaikan tidak ditemukan';
    }
    
    header('Location:../?perbaikan');
}
