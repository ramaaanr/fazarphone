<?php
session_start();
include ('../config/conn.php');
include ('../config/function.php');

// TAMBAH
if (isset($_POST['tambah'])) {
    $nama = $_POST['nama'];
    $no_telp = $_POST['no_telp'];
    $password = $_POST['password'];
    $alamat = $_POST['alamat'];

    // Cek apakah nomor telepon sudah terdaftar
    $cek = mysqli_query($con, "SELECT * FROM tb_pelanggan WHERE no_telp='$no_telp'") or die(mysqli_error($con));
    if (mysqli_num_rows($cek) == 0) {
        $insert = mysqli_query($con, "INSERT INTO tb_pelanggan (nama, no_telp, password, alamat, point_pelanggan) 
                                      VALUES ('$nama', '$no_telp', '$password', '$alamat', 0)") or die(mysqli_error($con));
        if ($insert) {
            $success = 'Berhasil menambahkan pelanggan';
        } else {
            $error = 'Gagal menambahkan pelanggan';
        }
    } else {
        $error = 'Nomor telepon sudah terdaftar!';
    }

    $_SESSION['success'] = $success ?? '';
    $_SESSION['error'] = $error ?? '';
    header('Location:../?pelanggan');
}

// UBAH
if (isset($_POST['ubah'])) {
    $id = $_POST['id'];
    $nama = $_POST['nama'];
    $no_telp = $_POST['no_telp'];
    $password = $_POST['password'];
    $alamat = $_POST['alamat'];

    if ($password != "") {
        $update = mysqli_query($con, "UPDATE tb_pelanggan SET 
                        nama='$nama', no_telp='$no_telp', password='$password', alamat='$alamat' 
                        WHERE id_pelanggan='$id'") or die(mysqli_error($con));
    } else {
        $update = mysqli_query($con, "UPDATE tb_pelanggan SET 
                        nama='$nama', no_telp='$no_telp', alamat='$alamat' 
                        WHERE id_pelanggan='$id'") or die(mysqli_error($con));
    }

    if ($update) {
        $success = 'Berhasil mengubah data pelanggan';
    } else {
        $error = 'Gagal mengubah data pelanggan';
    }

    $_SESSION['success'] = $success ?? '';
    $_SESSION['error'] = $error ?? '';
    header('Location:../?pelanggan');
}

// DELETE
if (decrypt($_GET['act']) == 'delete' && !empty($_GET['id'])) {
    $id = decrypt($_GET['id']);
    $delete = mysqli_query($con, "DELETE FROM tb_pelanggan WHERE id_pelanggan='$id'") or die(mysqli_error($con));

    if ($delete) {
        $success = "Data pelanggan berhasil dihapus";
    } else {
        $error = "Data pelanggan gagal dihapus";
    }

    $_SESSION['success'] = $success ?? '';
    $_SESSION['error'] = $error ?? '';
    header('Location:../?pelanggan');
}

// GANTI PASSWORD PELANGGAN
if (decrypt($_GET['act']) == 'ganti_pass_pelanggan' && isset($_POST['ubah_pass'])) {
    $id = $_POST['id'];
    $password_lama = $_POST['password_lama'];
    $password_baru = $_POST['password_baru'];

    // Cek password lama
    $cek_password = mysqli_query($con, "SELECT password FROM tb_pelanggan WHERE id_pelanggan = '$id'");
    $data_password = mysqli_fetch_array($cek_password);
    
    if ($password_lama !== $data_password['password']) {
        $_SESSION['error'] = 'Password lama tidak sesuai!';
    } else {
        // Update password baru
        $update = mysqli_query($con, "UPDATE tb_pelanggan SET password='$password_baru' WHERE id_pelanggan='$id'") or die(mysqli_error($con));
        if ($update) {
            $_SESSION['success'] = "Password berhasil diubah";
        } else {
            $_SESSION['error'] = "Gagal mengubah password";
        }
    }
    
    // Return response untuk AJAX
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        echo json_encode(['status' => 'success']);
        exit;
    } else {
        echo '<script>
            setTimeout(function() {
                window.history.back();
            }, 100);
        </script>';
    }
}
?>
