<?php
// Redirect ke index.php jika diakses langsung
if (!defined('MAIN_ACCESS')) {
    header("Location: ../index.php");
    exit();
}

// Halaman khusus untuk pelanggan
hakAkses(['pelanggan']);
?>

<!-- Begin Page Content -->
<div class="container-fluid">

    <!-- Page Heading -->
    <div class="d-flex align-items-center justify-content-center mb-4">
        <h1 class="h3 mb-0 text-gray-800">Dashboard Pelanggan</h1>
    </div>

    <div class="card">
        <div class="card-header bg-info text-white">
            <marquee class="teks"> SELAMAT DATANG DI FAZAR PHONE, TERPERCAYA SEJAK 2001! </marquee>
        </div>
        <div class="card-body">
            <h5 class="card-title">Halo, <?= $_SESSION['name'] ?></h5>
            <p class="card-text">Selamat datang di portal pelanggan Fazar Phone. Anda dapat melihat riwayat transaksi dan status perbaikan barang Anda.</p>
        </div>
    </div>

    <!-- Row untuk informasi pelanggan -->
    <div class="row mt-4">

        <!-- Card Info Pelanggan -->
        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Informasi Pelanggan</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= $_SESSION['name'] ?>
                            </div>
                            <div class="text-xs text-gray-600">
                                No. Telepon: <?= $_SESSION['no_telp'] ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-user fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card Point Pelanggan -->
        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Point Saya</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php
                                // Hitung poin real-time
                                $id_pelanggan = $_SESSION['id'];
                                $poin_terkumpul_query = mysqli_query($con, "SELECT COALESCE(SUM(point_total), 0) as total_poin FROM tb_penjualan WHERE id_pelanggan = '$id_pelanggan'");
                                $poin_terkumpul = mysqli_fetch_array($poin_terkumpul_query)['total_poin'];
                                
                                $poin_terpakai_query = mysqli_query($con, "SELECT COALESCE(SUM(poin_digunakan), 0) as poin_terpakai FROM tb_redeem WHERE id_pelanggan = '$id_pelanggan' AND status_redeem = 'selesai'");
                                $poin_terpakai = mysqli_fetch_array($poin_terpakai_query)['poin_terpakai'];
                                
                                $poin_saat_ini = $poin_terkumpul - $poin_terpakai;
                                echo number_format($poin_saat_ini, 0, ',', '.');
                                ?> Poin
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-coins fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card Hadiah Tersedia -->
        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Hadiah Tersedia</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php
                                $today = date('Y-m-d');
                                $query_hadiah = mysqli_query($con, "
                                    SELECT COUNT(*) as total_hadiah
                                    FROM tb_hadiah h
                                    WHERE h.status_hadiah = 'aktif' 
                                      AND h.masa_berlaku >= '$today'
                                      AND h.jumlah_tersedia > 0
                                ");
                                $result = mysqli_fetch_array($query_hadiah);
                                echo $result['total_hadiah'];
                                ?> Hadiah
                            </div>
                            <div class="text-xs">
                                <a href="?tukar_hadiah" class="text-info">Lihat Hadiah <i class="fas fa-arrow-right"></i></a>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-gift fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- Row untuk quick actions -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-bolt"></i> Menu Cepat
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <a href="?tukar_hadiah" class="btn btn-success btn-block">
                                <i class="fas fa-gift"></i><br>
                                Tukar Hadiah
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="?riwayat_redeem" class="btn btn-info btn-block">
                                <i class="fas fa-history"></i><br>
                                Riwayat Redeem
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="?riwayat_pembelian" class="btn btn-primary btn-block">
                                <i class="fas fa-shopping-cart"></i><br>
                                Riwayat Pembelian
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="?riwayat_perbaikan" class="btn btn-warning btn-block">
                                <i class="fas fa-tools"></i><br>
                                Riwayat Perbaikan
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Card untuk riwayat transaksi -->
    <div class="card mt-4">
        <div class="card-header bg-primary text-white">
            <i class="fas fa-shopping-cart mr-2"></i>
            5 dRiwayat Pembelian Terakhir
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal</th>
                            <th>Barang</th>
                            <th>Jumlah</th>
                            <th>Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $query_riwayat = mysqli_query($con, "SELECT p.*, b.nama_barang 
                                                        FROM tb_penjualan p 
                                                        JOIN tb_barang b ON p.id_barang = b.id_barang 
                                                        WHERE p.id_pelanggan = '" . $_SESSION['id'] . "' 
                                                        ORDER BY p.tanggal DESC 
                                                        LIMIT 5");
                        $no = 1;
                        if (mysqli_num_rows($query_riwayat) > 0) {
                            while ($data_riwayat = mysqli_fetch_array($query_riwayat)) {
                        ?>
                                <tr>
                                    <td><?= $no++; ?></td>
                                    <td><?= date('d/m/Y', strtotime($data_riwayat['tanggal'])); ?></td>
                                    <td><?= htmlspecialchars($data_riwayat['nama_barang']); ?></td>
                                    <td><?= $data_riwayat['stok_dijual']; ?></td>
                                    <td>Rp <?= number_format($data_riwayat['total_bayar'], 0, ',', '.'); ?></td>
                                    <td><span class="badge badge-success">Selesai</span></td>
                                </tr>
                            <?php
                            }
                        } else {
                            ?>
                            <tr>
                                <td colspan="6" class="text-center">Belum ada riwayat pembelian</td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Card untuk riwayat perbaikan -->
    <div class="card mt-4">
        <div class="card-header bg-warning text-white">
            <i class="fas fa-tools mr-2"></i>
            5 Riwayat Perbaikan
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal</th>
                            <th>Merk/Seri</th>
                            <th>Layanan</th>
                            <th>Biaya</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $query_perbaikan = mysqli_query($con, "SELECT p.*, k.nama as nama_teknisi 
                                                          FROM tb_perbaikan p 
                                                          JOIN tb_karyawan k ON p.id_karyawan = k.id_karyawan 
                                                          WHERE p.id_pelanggan = '" . $_SESSION['id'] . "' 
                                                          ORDER BY p.tanggal DESC 
                                                          LIMIT 5");
                        $no = 1;
                        if (mysqli_num_rows($query_perbaikan) > 0) {
                            while ($data_perbaikan = mysqli_fetch_array($query_perbaikan)) {
                        ?>
                                <tr>
                                    <td><?= $no++; ?></td>
                                    <td><?= date('d/m/Y', strtotime($data_perbaikan['tanggal'])); ?></td>
                                    <td><?= htmlspecialchars($data_perbaikan['merk_seri_hp']); ?></td>
                                    <td>Perbaikan <?= htmlspecialchars($data_perbaikan['nama_sparepart'] ? $data_perbaikan['nama_sparepart'] : 'Service Umum'); ?></td>
                                    <td>Rp <?= number_format($data_perbaikan['harga_perbaikan'], 0, ',', '.'); ?></td>
                                    <td>
                                        <?php if ($data_perbaikan['status_perbaikan'] == 'selesai') { ?>
                                            <span class="badge badge-success">Selesai</span>
                                        <?php } else { ?>
                                            <span class="badge badge-warning">Belum Selesai</span>
                                        <?php } ?>
                                    </td>
                                </tr>
                            <?php
                            }
                        } else {
                            ?>
                            <tr>
                                <td colspan="6" class="text-center">Belum ada riwayat perbaikan</td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
<!-- /.container-fluid -->