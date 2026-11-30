<?php
session_start();
include('../config/conn.php');
include('../config/function.php');

// Function untuk resize dan crop gambar
function resizeAndCropImage($source, $destination, $target_width = 1080, $target_height = 1080, $quality = 90) {
    // Cek apakah extension GD tersedia
    if (!extension_loaded('gd')) {
        // Jika GD tidak tersedia, copy file saja tanpa resize
        return copy($source, $destination);
    }
    
    // Mendapatkan informasi gambar
    $image_info = getimagesize($source);
    if (!$image_info) {
        return false;
    }
    
    $width = $image_info[0];
    $height = $image_info[1];
    $type = $image_info[2];

    // Membuat resource gambar berdasarkan tipe
    switch ($type) {
        case IMAGETYPE_JPEG:
            if (!function_exists('imagecreatefromjpeg')) {
                return copy($source, $destination);
            }
            $image = imagecreatefromjpeg($source);
            break;
        case IMAGETYPE_PNG:
            if (!function_exists('imagecreatefrompng')) {
                return copy($source, $destination);
            }
            $image = imagecreatefrompng($source);
            break;
        default:
            return copy($source, $destination);
    }

    // Jika gagal membuat resource gambar, fallback ke copy
    if (!$image) {
        return copy($source, $destination);
    }

    // Menghitung rasio untuk crop
    $ratio_orig = $width / $height;
    $ratio_dest = $target_width / $target_height;

    if ($ratio_orig > $ratio_dest) {
        // Crop horizontal (lebar)
        $new_width = $height * $ratio_dest;
        $new_height = $height;
        $x = ($width - $new_width) / 2;
        $y = 0;
    } else {
        // Crop vertical (tinggi)
        $new_width = $width;
        $new_height = $width / $ratio_dest;
        $x = 0;
        $y = ($height - $new_height) / 2;
    }

    // Membuat canvas baru
    if (!function_exists('imagecreatetruecolor')) {
        return copy($source, $destination);
    }
    
    $new_image = imagecreatetruecolor($target_width, $target_height);
    if (!$new_image) {
        imagedestroy($image);
        return copy($source, $destination);
    }

    // Untuk PNG, preserve transparency
    if ($type == IMAGETYPE_PNG) {
        imagealphablending($new_image, false);
        imagesavealpha($new_image, true);
        $transparent = imagecolorallocatealpha($new_image, 255, 255, 255, 127);
        imagefilledrectangle($new_image, 0, 0, $target_width, $target_height, $transparent);
    }

    // Crop dan resize
    imagecopyresampled($new_image, $image, 0, 0, $x, $y, $target_width, $target_height, $new_width, $new_height);

    // Simpan gambar
    $result = false;
    switch ($type) {
        case IMAGETYPE_JPEG:
            $result = imagejpeg($new_image, $destination, $quality);
            break;
        case IMAGETYPE_PNG:
            $result = imagepng($new_image, $destination);
            break;
    }

    // Bersihkan memory
    imagedestroy($image);
    imagedestroy($new_image);

    return $result;
}

// Tambah Hadiah
if (isset($_POST['tambah'])) {
    $nama_hadiah = mysqli_real_escape_string($con, $_POST['nama_hadiah']);
    $poin_dibutuhkan = $_POST['poin_dibutuhkan'];
    $jumlah_tersedia = $_POST['jumlah_tersedia'];
    $masa_berlaku = $_POST['masa_berlaku'];
    $status_hadiah = $_POST['status_hadiah'];
    $gambar_hadiah = '';

    // Handle upload gambar
    if (isset($_FILES['gambar_hadiah']) && $_FILES['gambar_hadiah']['error'] == 0) {
        $file = $_FILES['gambar_hadiah'];
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png'];
        $max_size = 2 * 1024 * 1024; // 2MB

        // Validasi tipe file
        if (!in_array($file['type'], $allowed_types)) {
            $_SESSION['error'] = 'Format file tidak didukung. Gunakan JPG atau PNG.';
            header('Location:../?hadiah');
            exit();
        }

        // Validasi ukuran file
        if ($file['size'] > $max_size) {
            $_SESSION['error'] = 'Ukuran file terlalu besar. Maksimal 2MB.';
            header('Location:../?hadiah');
            exit();
        }

        // Generate nama file unique
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $gambar_hadiah = 'hadiah_' . time() . '_' . uniqid() . '.' . $ext;
        $upload_path = '../assets/img/hadiah/' . $gambar_hadiah;

        // Resize dan crop gambar
        if (!resizeAndCropImage($file['tmp_name'], $upload_path)) {
            $_SESSION['error'] = 'Gagal memproses gambar.';
            header('Location:../?hadiah');
            exit();
        }
    }

    $insert = mysqli_query($con, "
        INSERT INTO tb_hadiah 
        (nama_hadiah, gambar_hadiah, poin_dibutuhkan, jumlah_tersedia, masa_berlaku, status_hadiah) 
        VALUES 
        ('$nama_hadiah', '$gambar_hadiah', '$poin_dibutuhkan', '$jumlah_tersedia', '$masa_berlaku', '$status_hadiah')
    ") or die(mysqli_error($con));

    $_SESSION[$insert ? 'success' : 'error'] = $insert ? 'Berhasil menambahkan hadiah' : 'Gagal menambahkan hadiah';
    header('Location:../?hadiah');
    exit();
}

// Ubah Hadiah
if (isset($_POST['ubah'])) {
    $id = $_POST['id'];
    
    // Validasi ID
    if (empty($id) || !is_numeric($id)) {
        $_SESSION['error'] = 'ID hadiah tidak valid';
        header('Location:../?hadiah');
        exit();
    }
    
    $nama_hadiah = mysqli_real_escape_string($con, $_POST['nama_hadiah']);
    $poin_dibutuhkan = $_POST['poin_dibutuhkan'];
    $jumlah_tersedia = $_POST['jumlah_tersedia'];
    $masa_berlaku = $_POST['masa_berlaku'];
    $status_hadiah = $_POST['status_hadiah'];

    // Get data lama untuk gambar
    $old_data = mysqli_query($con, "SELECT gambar_hadiah FROM tb_hadiah WHERE id_hadiah='$id'");
    
    if (mysqli_num_rows($old_data) == 0) {
        $_SESSION['error'] = 'Data hadiah tidak ditemukan';
        header('Location:../?hadiah');
        exit();
    }
    
    $old_row = mysqli_fetch_array($old_data);
    $gambar_hadiah = $old_row['gambar_hadiah'];

    // Handle upload gambar baru
    if (isset($_FILES['gambar_hadiah']) && $_FILES['gambar_hadiah']['error'] == 0) {
        $file = $_FILES['gambar_hadiah'];
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png'];
        $max_size = 2 * 1024 * 1024; // 2MB

        // Validasi tipe file
        if (!in_array($file['type'], $allowed_types)) {
            $_SESSION['error'] = 'Format file tidak didukung. Gunakan JPG atau PNG.';
            header('Location:../?hadiah');
            exit();
        }

        // Validasi ukuran file
        if ($file['size'] > $max_size) {
            $_SESSION['error'] = 'Ukuran file terlalu besar. Maksimal 2MB.';
            header('Location:../?hadiah');
            exit();
        }

        // Hapus gambar lama jika ada
        if ($gambar_hadiah && file_exists('../assets/img/hadiah/' . $gambar_hadiah)) {
            unlink('../assets/img/hadiah/' . $gambar_hadiah);
        }

        // Generate nama file unique
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $gambar_hadiah = 'hadiah_' . time() . '_' . uniqid() . '.' . $ext;
        $upload_path = '../assets/img/hadiah/' . $gambar_hadiah;

        // Resize dan crop gambar
        if (!resizeAndCropImage($file['tmp_name'], $upload_path)) {
            $_SESSION['error'] = 'Gagal memproses gambar.';
            header('Location:../?hadiah');
            exit();
        }
    }

    $update = mysqli_query($con, "
        UPDATE tb_hadiah SET 
            nama_hadiah='$nama_hadiah', 
            gambar_hadiah='$gambar_hadiah',
            poin_dibutuhkan='$poin_dibutuhkan', 
            jumlah_tersedia='$jumlah_tersedia', 
            masa_berlaku='$masa_berlaku', 
            status_hadiah='$status_hadiah'
        WHERE id_hadiah='$id'
    ") or die(mysqli_error($con));

    $_SESSION[$update ? 'success' : 'error'] = $update ? 'Berhasil mengubah hadiah' : 'Gagal mengubah hadiah';
    header('Location:../?hadiah');
    exit();
}

// Hapus Hadiah
if (decrypt($_GET['act']) == 'delete' && isset($_GET['id']) != "") {
    $id = decrypt($_GET['id']);

    // Cek apakah hadiah sudah pernah di-redeem
    $cek_redeem = mysqli_query($con, "SELECT COUNT(*) as total FROM tb_redeem WHERE id_hadiah='$id'");
    $cek = mysqli_fetch_array($cek_redeem);

    if ($cek['total'] > 0) {
        $_SESSION['error'] = 'Hadiah tidak dapat dihapus karena sudah pernah di-redeem!';
    } else {
        // Get data gambar untuk dihapus
        $data = mysqli_query($con, "SELECT gambar_hadiah FROM tb_hadiah WHERE id_hadiah='$id'");
        $row = mysqli_fetch_array($data);

        // Hapus file gambar jika ada
        if ($row['gambar_hadiah'] && file_exists('../assets/img/hadiah/' . $row['gambar_hadiah'])) {
            unlink('../assets/img/hadiah/' . $row['gambar_hadiah']);
        }

        $query = mysqli_query($con, "DELETE FROM tb_hadiah WHERE id_hadiah='$id'") or die(mysqli_error($con));
        $_SESSION['success'] = 'Berhasil menghapus hadiah';
    }

    header('Location:../?hadiah');
    exit();
}
?>
