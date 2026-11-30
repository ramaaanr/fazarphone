<?php
// Redirect ke index.php jika diakses langsung
if (!defined('MAIN_ACCESS')) {
    header("Location: ../../index.php");
    exit();
}

// Halaman profil untuk pelanggan
if (isset($_POST['update_profil'])) {
    $nama = $_POST['nama'];
    $no_telp = $_POST['no_telp'];
    $alamat = $_POST['alamat'];
    
    // Update tanpa ganti password
    $query = mysqli_query($con, "UPDATE tb_pelanggan SET 
                                nama = '$nama', 
                                no_telp = '$no_telp', 
                                alamat = '$alamat' 
                                WHERE id_pelanggan = '".$_SESSION['id']."'");
    if ($query) {
        $_SESSION['success'] = 'Profil berhasil diperbarui!';
        $_SESSION['name'] = $nama;
        $_SESSION['no_telp'] = $no_telp;
    } else {
        $_SESSION['error'] = 'Gagal memperbarui profil!';
    }
}

// Ambil data pelanggan
$query_profil = mysqli_query($con, "SELECT * FROM tb_pelanggan WHERE id_pelanggan = '".$_SESSION['id']."'");
$data_profil = mysqli_fetch_array($query_profil);

// Hitung poin real-time
$id_pelanggan = $_SESSION['id'];
$poin_terkumpul_query = mysqli_query($con, "SELECT COALESCE(SUM(point_total), 0) as total_poin FROM tb_penjualan WHERE id_pelanggan = '$id_pelanggan'");
$poin_terkumpul = mysqli_fetch_array($poin_terkumpul_query)['total_poin'];

$poin_terpakai_query = mysqli_query($con, "SELECT COALESCE(SUM(poin_digunakan), 0) as poin_terpakai FROM tb_redeem WHERE id_pelanggan = '$id_pelanggan' AND status_redeem = 'selesai'");
$poin_terpakai = mysqli_fetch_array($poin_terpakai_query)['poin_terpakai'];

$poin_saat_ini = $poin_terkumpul - $poin_terpakai;
?>

<!-- Begin Page Content -->
<div class="container-fluid">

    <!-- Page Heading -->
    <h1 class="h3 mb-2 text-gray-800">Profil Saya</h1>
    <p class="mb-4">Kelola informasi profil dan kata sandi Anda.</p>

    <div class="row">
        <div class="col-lg-8">
            <!-- Profile Card -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Informasi Profil</h6>
                </div>
                <div class="card-body">
                    <form method="post" action="">
                        <div class="form-group">
                            <label for="nama">Nama Lengkap</label>
                            <input type="text" class="form-control" id="nama" name="nama" 
                                   value="<?= $data_profil['nama']; ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="no_telp">Nomor Telepon</label>
                            <input type="text" class="form-control" id="no_telp" name="no_telp" 
                                   value="<?= $data_profil['no_telp']; ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="alamat">Alamat</label>
                            <textarea class="form-control" id="alamat" name="alamat" rows="3" 
                                      required><?= $data_profil['alamat']; ?></textarea>
                        </div>
                        
                        <div class="d-flex justify-content-between align-items-center">
                            <button type="submit" name="update_profil" class="btn btn-primary">
                                <i class="fas fa-save"></i> Simpan Perubahan
                            </button>
                            <button type="button" class="btn btn-warning" data-toggle="modal" data-target="#gantiPasswordModal">
                                <i class="fas fa-key"></i> Ganti Password
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <!-- Point Card -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-success">Point Pelanggan</h6>
                </div>
                <div class="card-body text-center">
                    <div class="text-success mb-3">
                        <i class="fas fa-star fa-3x"></i>
                    </div>
                    <h3 class="font-weight-bold text-gray-800">
                        <?= number_format($data_profil['point_pelanggan'], 0, ',', '.'); ?>
                    </h3>
                    <p class="text-muted">Total Point Anda</p>
                </div>
            </div>
            
            <!-- Info Card -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-info">Informasi Akun</h6>
                </div>
                <div class="card-body">
                    <p><strong>ID Pelanggan:</strong> <?= $data_profil['id_pelanggan']; ?></p>
                    <p><strong>Status:</strong> <span class="badge badge-success">Aktif</span></p>
                    <p><strong>Bergabung:</strong> Member Fazar Phone</p>
                </div>
            </div>
        </div>
    </div>

</div>
<!-- /.container-fluid -->
