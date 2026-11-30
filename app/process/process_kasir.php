<?php
session_start();
include('../config/conn.php');
include('../config/function.php');

if(isset($_POST['tambah'])){
    $username = mysqli_real_escape_string($con, $_POST['username']);
    $nama = mysqli_real_escape_string($con, $_POST['nama']);
    $password = mysqli_real_escape_string($con, $_POST['password']);
    $role = 'kasir';

    $cek = mysqli_query($con, "SELECT * FROM tb_karyawan WHERE username='$username'");
    if(mysqli_num_rows($cek) == 0){
        $insert = mysqli_query($con, "INSERT INTO tb_karyawan (nama, username, password, role) VALUES ('$nama','$username','$password','$role')");
        $_SESSION['success'] = $insert ? 'Berhasil menambahkan data kasir' : 'Gagal menambahkan data kasir';
    } else {
        $_SESSION['error'] = 'Kasir telah terdaftar!';
    }
    header('Location:../?kasir');
}

if(isset($_POST['ubah'])){
    $id = mysqli_real_escape_string($con, $_POST['id']);
    $nama = mysqli_real_escape_string($con, $_POST['nama']);
    $password = mysqli_real_escape_string($con, $_POST['password']);

    $query = empty($password) ? 
        "UPDATE tb_karyawan SET nama='$nama' WHERE id_karyawan='$id'" :
        "UPDATE tb_karyawan SET nama='$nama', password='$password' WHERE id_karyawan='$id'";
    
    $update = mysqli_query($con, $query);
    $_SESSION['success'] = $update ? 'Berhasil mengubah data kasir' : 'Gagal mengubah data kasir';
    header('Location:../?kasir');
}

if(decrypt($_GET['act'])=='delete' && isset($_GET['id'])!=""){
    $id = decrypt($_GET['id']);
    
    // Cek apakah kasir memiliki data terkait
    $check_pengeluaran = mysqli_query($con, "SELECT COUNT(*) as count FROM tb_pengeluaran WHERE id_karyawan='$id'");
    $count_pengeluaran = mysqli_fetch_array($check_pengeluaran)['count'];
    
    $check_penjualan = mysqli_query($con, "SELECT COUNT(*) as count FROM tb_penjualan WHERE id_karyawan='$id'");
    $count_penjualan = mysqli_fetch_array($check_penjualan)['count'];
    
    $check_perbaikan = mysqli_query($con, "SELECT COUNT(*) as count FROM tb_perbaikan WHERE id_karyawan='$id'");
    $count_perbaikan = mysqli_fetch_array($check_perbaikan)['count'];
    
    $check_redeem = mysqli_query($con, "SELECT COUNT(*) as count FROM tb_redeem WHERE id_karyawan='$id'");
    $count_redeem = mysqli_fetch_array($check_redeem)['count'];
    
    $total_related = $count_pengeluaran + $count_penjualan + $count_perbaikan + $count_redeem;
    
    if($total_related > 0) {
        $_SESSION['error'] = "Tidak dapat menghapus kasir karena masih memiliki data transaksi terkait. Total: $total_related record";
    } else {
        $delete = mysqli_query($con, "DELETE FROM tb_karyawan WHERE id_karyawan='$id'");
        $_SESSION['success'] = $delete ? "Data kasir berhasil dihapus" : "Data kasir gagal dihapus";
    }
    header('Location:../?kasir');
}

if(decrypt($_GET['act'])=='ganti_pass' && isset($_POST['ubah_pass'])){
    $id = mysqli_real_escape_string($con, $_POST['id']);
    $password_lama = $_POST['password_lama'];
    $password_baru = mysqli_real_escape_string($con, $_POST['password_baru']);

    $cek_password = mysqli_query($con, "SELECT password FROM tb_karyawan WHERE id_karyawan = '$id'");
    $data_password = mysqli_fetch_array($cek_password);
    
    if($password_lama !== $data_password['password']) {
        $_SESSION['error'] = 'Password lama tidak sesuai!';
    } else {
        $update = mysqli_query($con, "UPDATE tb_karyawan SET password='$password_baru' WHERE id_karyawan='$id'");
        $_SESSION['success'] = $update ? "Password berhasil diubah" : "Gagal mengubah password";
    }
    
    if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        echo json_encode(['status' => 'success']);
        exit;
    } else {
        echo '<script>setTimeout(function() { window.history.back(); }, 100);</script>';
    }
}
?>