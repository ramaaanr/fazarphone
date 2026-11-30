<?php
// Cegah akses langsung ke file ini - hanya boleh melalui index.php
if (!defined('MAIN_ACCESS')) {
    header('Location: ../../index.php');
    exit();
}

hakAkses(['pelanggan']);

// Ambil data pelanggan yang sedang login
$id_pelanggan = $_SESSION['id'];

// Hitung poin real-time
$poin_terkumpul_query = mysqli_query($con, "SELECT COALESCE(SUM(point_total), 0) as total_poin FROM tb_penjualan WHERE id_pelanggan = '$id_pelanggan'");
$poin_terkumpul = mysqli_fetch_array($poin_terkumpul_query)['total_poin'];

$poin_terpakai_query = mysqli_query($con, "SELECT COALESCE(SUM(poin_digunakan), 0) as poin_terpakai FROM tb_redeem WHERE id_pelanggan = '$id_pelanggan' AND status_redeem = 'selesai'");
$poin_terpakai = mysqli_fetch_array($poin_terpakai_query)['poin_terpakai'];

$poin_saat_ini = $poin_terkumpul - $poin_terpakai;
?>

<!-- Begin Page Content -->
<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Riwayat Redeem Point</h1>
        <a href="?tukar_hadiah" class="btn btn-primary btn-sm">
            <i class="fas fa-gift"></i> Tukar Hadiah
        </a>
    </div>

    <!-- Info Poin -->
    <div class="row mb-4">
        <div class="col-lg-3">
            <div class="card border-left-primary shadow">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Poin Saat Ini</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($poin_saat_ini, 0, ',', '.'); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-coins fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <?php
        // Hitung statistik redeem
        $stats_query = mysqli_query($con, "
            SELECT 
                COUNT(*) as total_redeem,
                SUM(CASE WHEN status_redeem = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status_redeem = 'selesai' THEN 1 ELSE 0 END) as selesai
            FROM tb_redeem 
            WHERE id_pelanggan = '$id_pelanggan'
        ");
        $stats = mysqli_fetch_array($stats_query);
        ?>
        
        <div class="col-lg-3">
            <div class="card border-left-success shadow">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Total Redeem</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= $stats['total_redeem']; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-exchange-alt fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3">
            <div class="card border-left-warning shadow">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Pending</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= $stats['pending']; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clock fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3">
            <div class="card border-left-info shadow">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Poin Terpakai</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($poin_terpakai, 0, ',', '.'); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-chart-line fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Riwayat Redeem -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Riwayat Redeem Point</h6>
        </div>
        <div class="card-body">
            <?php
            $redeem_query = mysqli_query($con, "
                SELECT 
                    r.*,
                    h.nama_hadiah,
                    h.gambar_hadiah,
                    k.nama as nama_karyawan
                FROM tb_redeem r
                LEFT JOIN tb_hadiah h ON r.id_hadiah = h.id_hadiah
                LEFT JOIN tb_karyawan k ON r.id_karyawan = k.id_karyawan
                WHERE r.id_pelanggan = '$id_pelanggan'
                ORDER BY r.tanggal_redeem DESC
            ");

            if (mysqli_num_rows($redeem_query) > 0):
            ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover" id="dataTable" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>NO</th>
                                <th>TANGGAL</th>
                                <th>HADIAH</th>
                                <th>POIN DIGUNAKAN</th>
                                <th>STATUS</th>
                                <th>DIPROSES OLEH</th>
                                <th>CATATAN</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $n = 1;
                            while ($redeem = mysqli_fetch_array($redeem_query)): 
                                // Tentukan badge status
                                $status_badge = '';
                                $status_class = '';
                                switch($redeem['status_redeem']) {
                                    case 'pending':
                                        $status_badge = 'Menunggu Konfirmasi';
                                        $status_class = 'badge-warning';
                                        break;
                                    case 'selesai':
                                        $status_badge = 'Selesai';
                                        $status_class = 'badge-success';
                                        break;
                                    case 'dibatalkan':
                                        $status_badge = 'Dibatalkan';
                                        $status_class = 'badge-danger';
                                        break;
                                }
                            ?>
                                <tr>
                                    <td><?= $n++; ?></td>
                                    <td><?= date('d/m/Y H:i', strtotime($redeem['tanggal_redeem'])); ?></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <?php if ($redeem['gambar_hadiah']): ?>
                                                <img src="<?= base_url(); ?>assets/img/hadiah/<?= $redeem['gambar_hadiah']; ?>" 
                                                     class="img-thumbnail mr-2" style="width: 50px; height: 50px; object-fit: cover;">
                                            <?php else: ?>
                                                <div class="bg-light mr-2 d-flex align-items-center justify-content-center" 
                                                     style="width: 50px; height: 50px;">
                                                    <i class="fas fa-gift text-muted"></i>
                                                </div>
                                            <?php endif; ?>
                                            <span><?= $redeem['nama_hadiah']; ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge badge-primary">
                                            <?= number_format($redeem['poin_digunakan'], 0, ',', '.'); ?> poin
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge <?= $status_class; ?>">
                                            <?= $status_badge; ?>
                                        </span>
                                    </td>
                                    <td><?= $redeem['nama_karyawan'] ?: '-'; ?></td>
                                    <td><?= $redeem['catatan'] ?: '-'; ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-history fa-4x text-muted mb-3"></i>
                    <h5 class="text-muted">Belum Ada Riwayat Redeem</h5>
                    <p class="text-muted">Anda belum pernah melakukan redeem hadiah.</p>
                    <a href="?tukar_hadiah" class="btn btn-primary">
                        <i class="fas fa-gift"></i> Mulai Tukar Hadiah
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Informasi -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-info">
                <i class="fas fa-info-circle"></i> Informasi
            </h6>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-12">
                    <h6>Status Redeem:</h6>
                    <ul class="list-unstyled">
                        <li><span class="badge badge-warning">Menunggu Konfirmasi</span> - Redeem Anda sedang dalam proses verifikasi oleh admin/kasir</li>
                        <li><span class="badge badge-success">Selesai</span> - Hadiah sudah dapat diambil di toko</li>
                        <li><span class="badge badge-danger">Dibatalkan</span> - Redeem dibatalkan dan poin dikembalikan</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
