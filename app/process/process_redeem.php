<?php
session_start();
include('../config/conn.php');
include('../config/function.php');

// Redeem Hadiah oleh Pelanggan
if (isset($_POST['redeem_hadiah']) && $_SESSION['role'] == 'pelanggan') {
    $id_pelanggan = $_SESSION['id'];
    $id_hadiah = $_POST['id_hadiah'];
    
    // Validasi pelanggan
    $pelanggan_query = mysqli_query($con, "SELECT * FROM tb_pelanggan WHERE id_pelanggan='$id_pelanggan'");
    $pelanggan = mysqli_fetch_array($pelanggan_query);
    
    if (!$pelanggan) {
        $_SESSION['error'] = 'Data pelanggan tidak ditemukan!';
        header('Location:../?tukar_hadiah');
        exit();
    }
    
    // Validasi hadiah dan stok
    $hadiah_query = mysqli_query($con, "
        SELECT h.*, COUNT(r.id_redeem) as total_redeem 
        FROM tb_hadiah h
        LEFT JOIN tb_redeem r ON h.id_hadiah = r.id_hadiah AND r.status_redeem = 'selesai'
        WHERE h.id_hadiah = '$id_hadiah' 
          AND h.status_hadiah = 'aktif' 
          AND h.masa_berlaku >= CURDATE()
        GROUP BY h.id_hadiah
    ");
    $hadiah = mysqli_fetch_array($hadiah_query);
    
    if (!$hadiah) {
        $_SESSION['error'] = 'Hadiah tidak tersedia atau sudah expired!';
        header('Location:../?tukar_hadiah');
        exit();
    }
    
    // Validasi stok hadiah berdasarkan jumlah_tersedia yang real-time
    if ($hadiah['jumlah_tersedia'] <= 0) {
        $_SESSION['error'] = 'Stok hadiah sudah habis!';
        header('Location:../?tukar_hadiah');
        exit();
    }
    
    // Hitung poin saat ini secara real-time
    $poin_terkumpul_query = mysqli_query($con, "SELECT COALESCE(SUM(point_total), 0) as total_poin FROM tb_penjualan WHERE id_pelanggan = '$id_pelanggan'");
    $poin_terkumpul = mysqli_fetch_array($poin_terkumpul_query)['total_poin'];
    
    $poin_terpakai_query = mysqli_query($con, "SELECT COALESCE(SUM(poin_digunakan), 0) as poin_terpakai FROM tb_redeem WHERE id_pelanggan = '$id_pelanggan' AND status_redeem = 'selesai'");
    $poin_terpakai = mysqli_fetch_array($poin_terpakai_query)['poin_terpakai'];
    
    $poin_saat_ini = $poin_terkumpul - $poin_terpakai;
    
    // Validasi poin pelanggan
    if ($poin_saat_ini < $hadiah['poin_dibutuhkan']) {
        $_SESSION['error'] = 'Poin Anda tidak mencukupi untuk menukar hadiah ini!';
        header('Location:../?tukar_hadiah');
        exit();
    }
    
    // Mulai transaksi
    mysqli_autocommit($con, false);
    
    try {
        // Kurangi stok hadiah terlebih dahulu (reserve stok)
        $update_stok_hadiah = mysqli_query($con, "
            UPDATE tb_hadiah 
            SET jumlah_tersedia = jumlah_tersedia - 1 
            WHERE id_hadiah = '$id_hadiah' AND jumlah_tersedia > 0
        ");
        
        if (!$update_stok_hadiah) {
            throw new Exception('Gagal mengurangi stok hadiah');
        }
        
        // Cek apakah update stok berhasil (affected rows > 0)
        if (mysqli_affected_rows($con) == 0) {
            throw new Exception('Stok hadiah sudah habis atau tidak tersedia');
        }
        
        // Insert data redeem
        $insert_redeem = mysqli_query($con, "
            INSERT INTO tb_redeem 
            (id_pelanggan, id_hadiah, poin_digunakan, tanggal_redeem, status_redeem) 
            VALUES 
            ('$id_pelanggan', '$id_hadiah', '".$hadiah['poin_dibutuhkan']."', NOW(), 'pending')
        ");
        
        if (!$insert_redeem) {
            throw new Exception('Gagal menyimpan data redeem');
        }
        
        // Update poin pelanggan berdasarkan perhitungan real-time
        $poin_baru = $poin_saat_ini - $hadiah['poin_dibutuhkan'];
        $update_poin = mysqli_query($con, "
            UPDATE tb_pelanggan 
            SET point_pelanggan = '$poin_baru' 
            WHERE id_pelanggan = '$id_pelanggan'
        ");
        
        if (!$update_poin) {
            throw new Exception('Gagal mengurangi poin pelanggan');
        }
        
        // Cek apakah stok hadiah sudah habis, jika ya ubah status jadi nonaktif
        $check_stok = mysqli_query($con, "SELECT jumlah_tersedia FROM tb_hadiah WHERE id_hadiah = '$id_hadiah'");
        $stok_data = mysqli_fetch_array($check_stok);
        
        if ($stok_data && $stok_data['jumlah_tersedia'] <= 0) {
            $update_status_hadiah = mysqli_query($con, "
                UPDATE tb_hadiah 
                SET status_hadiah = 'nonaktif' 
                WHERE id_hadiah = '$id_hadiah'
            ");
            
            if (!$update_status_hadiah) {
                throw new Exception('Gagal update status hadiah');
            }
        }
        
        // Commit transaksi
        mysqli_commit($con);
        $_SESSION['success'] = 'Berhasil redeem hadiah! Silakan tunggu konfirmasi dari admin/kasir.';
        
    } catch (Exception $e) {
        // Rollback transaksi
        mysqli_rollback($con);
        $_SESSION['error'] = 'Gagal redeem hadiah: ' . $e->getMessage();
    }
    
    mysqli_autocommit($con, true);
    header('Location:../?riwayat_redeem');
    exit();
}

// Kelola Redeem oleh Admin/Kasir
if (isset($_POST['kelola_redeem']) && ($_SESSION['role'] == 'admin' || $_SESSION['role'] == 'kasir')) {
    $id_redeem = $_POST['id_redeem'];
    $status_redeem = $_POST['status_redeem'];
    $catatan = mysqli_real_escape_string($con, $_POST['catatan']);
    $id_karyawan = $_SESSION['id'];
    
    // Validasi status
    if (!in_array($status_redeem, ['selesai', 'dibatalkan'])) {
        $_SESSION['error'] = 'Status redeem tidak valid!';
        header('Location:../?redeem');
        exit();
    }
    
    // Ambil data redeem
    $redeem_query = mysqli_query($con, "
        SELECT r.*, h.nama_hadiah
        FROM tb_redeem r
        LEFT JOIN tb_hadiah h ON r.id_hadiah = h.id_hadiah
        WHERE r.id_redeem = '$id_redeem' AND r.status_redeem = 'pending'
    ");
    $redeem = mysqli_fetch_array($redeem_query);
    
    if (!$redeem) {
        $_SESSION['error'] = 'Data redeem tidak ditemukan atau sudah diproses!';
        header('Location:../?redeem');
        exit();
    }
    
    // Mulai transaksi
    mysqli_autocommit($con, false);
    
    try {
        // Update status redeem
        $update_redeem = mysqli_query($con, "
            UPDATE tb_redeem 
            SET status_redeem = '$status_redeem', 
                id_karyawan = '$id_karyawan', 
                catatan = '$catatan'
            WHERE id_redeem = '$id_redeem'
        ");
        
        if (!$update_redeem) {
            throw new Exception('Gagal update status redeem');
        }
        
        // Jika dibatalkan, kembalikan poin ke pelanggan dan kembalikan stok hadiah
        if ($status_redeem == 'dibatalkan') {
            // Hitung ulang poin pelanggan secara real-time
            $id_pelanggan_redeem = $redeem['id_pelanggan'];
            $poin_terkumpul_query = mysqli_query($con, "SELECT COALESCE(SUM(point_total), 0) as total_poin FROM tb_penjualan WHERE id_pelanggan = '$id_pelanggan_redeem'");
            $poin_terkumpul = mysqli_fetch_array($poin_terkumpul_query)['total_poin'];
            
            $poin_terpakai_query = mysqli_query($con, "SELECT COALESCE(SUM(poin_digunakan), 0) as poin_terpakai FROM tb_redeem WHERE id_pelanggan = '$id_pelanggan_redeem' AND status_redeem = 'selesai' AND id_redeem != '$id_redeem'");
            $poin_terpakai = mysqli_fetch_array($poin_terpakai_query)['poin_terpakai'];
            
            $poin_kembali = $poin_terkumpul - $poin_terpakai;
            $update_poin = mysqli_query($con, "
                UPDATE tb_pelanggan 
                SET point_pelanggan = '$poin_kembali' 
                WHERE id_pelanggan = '$id_pelanggan_redeem'
            ");
            
            if (!$update_poin) {
                throw new Exception('Gagal mengembalikan poin pelanggan');
            }
            
            // Kembalikan stok hadiah karena redeem dibatalkan
            $restore_stok_hadiah = mysqli_query($con, "
                UPDATE tb_hadiah 
                SET jumlah_tersedia = jumlah_tersedia + 1,
                    status_hadiah = 'aktif'
                WHERE id_hadiah = '".$redeem['id_hadiah']."'
            ");
            
            if (!$restore_stok_hadiah) {
                throw new Exception('Gagal mengembalikan stok hadiah');
            }
        }
        
        // Jika redeem selesai, tidak perlu mengurangi stok lagi karena sudah dikurangi saat redeem
        // Hanya perlu mengecek apakah stok masih mencukupi
        if ($status_redeem == 'selesai') {
            // Cek stok saat ini
            $check_stok = mysqli_query($con, "
                SELECT jumlah_tersedia 
                FROM tb_hadiah 
                WHERE id_hadiah = '".$redeem['id_hadiah']."'
            ");
            $stok_data = mysqli_fetch_array($check_stok);
            
            // Jika stok sudah habis (0), ubah status hadiah jadi nonaktif
            if ($stok_data && $stok_data['jumlah_tersedia'] <= 0) {
                $update_hadiah = mysqli_query($con, "
                    UPDATE tb_hadiah 
                    SET status_hadiah = 'nonaktif' 
                    WHERE id_hadiah = '".$redeem['id_hadiah']."'
                ");
                
                if (!$update_hadiah) {
                    throw new Exception('Gagal update status hadiah');
                }
            }
        }
        
        // Commit transaksi
        mysqli_commit($con);
        
        $status_text = ($status_redeem == 'selesai') ? 'diselesaikan' : 'dibatalkan';
        $_SESSION['success'] = "Redeem hadiah berhasil {$status_text}!";
        
    } catch (Exception $e) {
        // Rollback transaksi
        mysqli_rollback($con);
        $_SESSION['error'] = 'Gagal memproses redeem: ' . $e->getMessage();
    }
    
    mysqli_autocommit($con, true);
    header('Location:../?redeem');
    exit();
}

// Jika tidak ada aksi yang valid
$_SESSION['error'] = 'Aksi tidak valid!';
header('Location:../?#');
exit();
?>
