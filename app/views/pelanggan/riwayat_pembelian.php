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
        <h1 class="h3 mb-0 text-gray-800">Riwayat Pembelian</h1>
        <a href="?page=home" class="btn btn-primary btn-sm">
            <i class="fas fa-shopping-cart"></i> Belanja Lagi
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
        // Hitung statistik pembelian
        $stats_query = mysqli_query($con, "
            SELECT 
                COUNT(*) as total_transaksi,
                SUM(stok_dijual) as total_items,
                SUM(CAST(total_bayar AS UNSIGNED)) as total_belanja
            FROM tb_penjualan 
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
                                Total Transaksi</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= $stats['total_transaksi']; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-receipt fa-2x text-gray-300"></i>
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
                                Total Belanja</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                Rp. <?= number_format($stats['total_belanja'], 0, ',', '.'); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-money-bill-wave fa-2x text-gray-300"></i>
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
                                Poin Terkumpul</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($poin_terkumpul, 0, ',', '.'); ?>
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

    <!-- Tabel Riwayat Pembelian -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Riwayat Pembelian</h6>
        </div>
        <div class="card-body">
            <?php
            $query = mysqli_query($con, "SELECT p.*, b.nama_barang, b.harga_jual, k.nama as nama_kasir 
                                        FROM tb_penjualan p 
                                        JOIN tb_barang b ON p.id_barang = b.id_barang 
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
                                <th>KODE TRANSAKSI</th>
                                <th>TANGGAL</th>
                                <th>BARANG</th>
                                <th>JUMLAH</th>
                                <th>HARGA SATUAN</th>
                                <th>TOTAL BAYAR</th>
                                <th>POIN DIDAPAT</th>
                                <th>KASIR</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $no = 1;
                            while($data = mysqli_fetch_array($query)): 
                            ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td>
                                    <span class="badge badge-info"><?= $data['kode_transaksi']; ?></span>
                                </td>
                                <td><?= date('d/m/Y H:i', strtotime($data['tanggal'])); ?></td>
                                <td>
                                    <strong><?= $data['nama_barang']; ?></strong>
                                </td>
                                <td>
                                    <span class="badge badge-secondary"><?= $data['stok_dijual']; ?> pcs</span>
                                </td>
                                <td>Rp. <?= number_format($data['harga_jual'], 0, ',', '.'); ?></td>
                                <td>
                                    <strong class="text-success">Rp. <?= number_format($data['total_bayar'], 0, ',', '.'); ?></strong>
                                    <?php if (($data['metode_bayar'] ?? 'tunai') === 'tempo'): ?>
                                        <br><a href="?tagihan_garansi" class="badge badge-warning">Cicilan / Tempo</a>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge badge-primary">+<?= $data['point_total']; ?> poin</span>
                                </td>
                                <td><?= $data['nama_kasir']; ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-shopping-cart fa-4x text-muted mb-3"></i>
                    <h5 class="text-muted">Belum Ada Riwayat Pembelian</h5>
                    <p class="text-muted">Anda belum pernah melakukan pembelian di Fazar Phone.</p>
                    <a href="?page=home" class="btn btn-primary">
                        <i class="fas fa-shopping-cart"></i> Mulai Belanja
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
                    <h6>Keterangan Poin:</h6>
                    <ul class="list-unstyled">
                        <li><i class="fas fa-star text-warning"></i> Setiap pembelian mendapatkan poin sesuai dengan barang yang dibeli</li>
                        <li><i class="fas fa-gift text-success"></i> Poin dapat ditukarkan dengan hadiah menarik</li>
                        <li><i class="fas fa-history text-info"></i> Riwayat poin dapat dilihat di menu Riwayat Redeem</li>
                    </ul>
                </div>
                <div class="col-md-6">
                    <h6>Status Transaksi:</h6>
                    <ul class="list-unstyled">
                        <li><span class="badge badge-info">Kode Transaksi</span> - Nomor unik untuk setiap transaksi</li>
                        <li><span class="badge badge-primary">Poin</span> - Poin yang didapat dari transaksi</li>
                        <li><span class="badge badge-secondary">Jumlah</span> - Kuantitas barang yang dibeli</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
