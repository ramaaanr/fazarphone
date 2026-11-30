<?php
// Cegah akses langsung ke file ini - hanya boleh melalui index.php
if (!defined('MAIN_ACCESS')) {
    header('Location: ../../index.php');
    exit();
}

hakAkses(['pelanggan']);

// Ambil data pelanggan yang sedang login
$id_pelanggan = $_SESSION['id'];
$pelanggan_query = mysqli_query($con, "SELECT * FROM tb_pelanggan WHERE id_pelanggan='$id_pelanggan'");
$pelanggan = mysqli_fetch_array($pelanggan_query);
?>

<!-- Begin Page Content -->
<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Riwayat Perbaikan</h1>
        <a href="?page=home" class="btn btn-primary btn-sm">
            <i class="fas fa-tools"></i> Service Lagi
        </a>
    </div>

    <!-- Info Statistik -->
    <div class="row mb-4">
        <?php
        // Hitung statistik perbaikan
        $stats_query = mysqli_query($con, "
            SELECT 
                COUNT(*) as total_perbaikan,
                SUM(CASE WHEN status_perbaikan = 'selesai' THEN 1 ELSE 0 END) as selesai,
                SUM(CASE WHEN status_perbaikan = 'belum' THEN 1 ELSE 0 END) as belum_selesai,
                SUM(CASE WHEN status_perbaikan = 'selesai' THEN CAST(harga_perbaikan AS UNSIGNED) ELSE 0 END) as total_biaya
            FROM tb_perbaikan 
            WHERE id_pelanggan = '$id_pelanggan'
        ");
        $stats = mysqli_fetch_array($stats_query);
        ?>
        
        <div class="col-lg-3">
            <div class="card border-left-primary shadow">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Perbaikan</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= $stats['total_perbaikan']; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-tools fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3">
            <div class="card border-left-success shadow">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Selesai</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= $stats['selesai']; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-circle fa-2x text-gray-300"></i>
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
                                Dalam Proses</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= $stats['belum_selesai']; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-cog fa-2x text-gray-300"></i>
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
                                Total Biaya</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                Rp. <?= number_format($stats['total_biaya'], 0, ',', '.'); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-money-bill-wave fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Riwayat Perbaikan -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Riwayat Perbaikan</h6>
        </div>
        <div class="card-body">
            <?php
            $query = mysqli_query($con, "SELECT p.*, k.nama as nama_teknisi 
                                        FROM tb_perbaikan p 
                                        JOIN tb_karyawan k ON p.id_karyawan = k.id_karyawan 
                                        WHERE p.id_pelanggan = '$id_pelanggan' 
                                        ORDER BY p.tanggal DESC");

            if (mysqli_num_rows($query) > 0):
            ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover" id="dataTable" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>NO</th>
                                <th>TANGGAL</th>
                                <th>MERK/SERI HP</th>
                                <th>SPAREPART</th>
                                <th>BIAYA PERBAIKAN</th>
                                <th>STATUS</th>
                                <th>TEKNISI</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $no = 1;
                            while($data = mysqli_fetch_array($query)): 
                                // Tentukan badge status
                                $status_badge = '';
                                $status_class = '';
                                switch($data['status_perbaikan']) {
                                    case 'belum':
                                        $status_badge = 'Dalam Proses';
                                        $status_class = 'badge-warning';
                                        break;
                                    case 'selesai':
                                        $status_badge = 'Selesai';
                                        $status_class = 'badge-success';
                                        break;
                                }
                            ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><?= date('d/m/Y', strtotime($data['tanggal'])); ?></td>
                                <td>
                                    <strong><?= $data['merk_seri_hp']; ?></strong>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-microchip text-primary mr-2"></i>
                                        <span><?= $data['nama_sparepart'] ? $data['nama_sparepart'] : 'Service Umum'; ?></span>
                                    </div>
                                </td>
                                <td>
                                    <strong class="text-success">Rp. <?= number_format($data['harga_perbaikan'], 0, ',', '.'); ?></strong>
                                </td>
                                <td>
                                    <span class="badge <?= $status_class; ?>">
                                        <?= $status_badge; ?>
                                    </span>
                                </td>
                                <td><?= $data['nama_teknisi']; ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-tools fa-4x text-muted mb-3"></i>
                    <h5 class="text-muted">Belum Ada Riwayat Perbaikan</h5>
                    <p class="text-muted">Anda belum pernah melakukan service di Fazar Phone.</p>
                    <a href="?page=home" class="btn btn-primary">
                        <i class="fas fa-tools"></i> Mulai Service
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
                <div class="col-md-6">
                    <h6>Status Perbaikan:</h6>
                    <ul class="list-unstyled">
                        <li><span class="badge badge-warning">Dalam Proses</span> - Perbaikan sedang dikerjakan oleh teknisi</li>
                        <li><span class="badge badge-success">Selesai</span> - Perbaikan selesai dan dapat diambil</li>
                    </ul>
                </div>
                <div class="col-md-6">
                    <h6>Layanan Perbaikan:</h6>
                    <ul class="list-unstyled">
                        <li><i class="fas fa-mobile-alt text-primary"></i> Service semua jenis smartphone</li>
                        <li><i class="fas fa-laptop text-success"></i> Perbaikan laptop dan tablet</li>
                        <li><i class="fas fa-shield-alt text-info"></i> Garansi resmi sparepart original</li>
                        <li><i class="fas fa-clock text-warning"></i> Estimasi waktu pengerjaan 1-3 hari</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
