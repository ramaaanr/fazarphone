<?php
// Cegah akses langsung ke file ini - hanya boleh melalui index.php
if (!defined('MAIN_ACCESS')) {
    header('Location: ../../index.php');
    exit();
}

hakAkses(['admin', 'kasir']);
?>
<!-- Begin Page Content -->
<div class="container-fluid">

    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Laporan Laba Rugi</h1>
    </div>

    <!-- Filter Form -->
    <div class="card shadow mb-4">
        <div class="card-body">
            <form method="post">
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="tanggal_awal">Tanggal Awal</label>
                            <input type="date" name="tanggal_awal" id="tanggal_awal" class="form-control"
                                value="<?= $_POST['tanggal_awal'] ?? date('Y-m-01'); ?>">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="tanggal_akhir">Tanggal Akhir</label>
                            <input type="date" name="tanggal_akhir" id="tanggal_akhir" class="form-control"
                                value="<?= $_POST['tanggal_akhir'] ?? date('Y-m-d'); ?>">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label>&nbsp;</label>
                        <div class="d-block">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Tampilkan</button>
                        </div>
                    </div>
                </div>
            </form>
            
            <!-- Tombol Cetak -->
            <div class="mt-3">
                <form action="<?= base_url(); ?>process/cetak_keuntungan.php" method="post" target="_blank">
                    <input type="hidden" name="tanggal_awal" value="<?= $_POST['tanggal_awal'] ?? date('Y-m-01'); ?>">
                    <input type="hidden" name="tanggal_akhir" value="<?= $_POST['tanggal_akhir'] ?? date('Y-m-d'); ?>">
                    <button type="submit" class="btn btn-info"><i class="fas fa-print"></i> Cetak Laporan</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Data Table -->
    <div class="card shadow mb-4">
        <div class="card-body">
            <?php
            // Ambil data untuk perhitungan laba rugi
            $tanggal_awal = $_POST['tanggal_awal'] ?? date('Y-m-01');
            $tanggal_akhir = $_POST['tanggal_akhir'] ?? date('Y-m-d');

            // Total pengeluaran
            $query_pengeluaran = mysqli_query($con, "SELECT SUM(total_pengeluaran) AS total_pengeluaran FROM tb_pengeluaran 
                WHERE tanggal BETWEEN '$tanggal_awal' AND '$tanggal_akhir'");
            $data_pengeluaran = mysqli_fetch_assoc($query_pengeluaran);
            $total_pengeluaran = $data_pengeluaran['total_pengeluaran'] ?? 0;

            // Total penjualan
            $query_penjualan = mysqli_query($con, "SELECT SUM(total_bayar) AS total_penjualan FROM tb_penjualan 
                WHERE tanggal BETWEEN '$tanggal_awal' AND '$tanggal_akhir'");
            $data_penjualan = mysqli_fetch_assoc($query_penjualan);
            $total_penjualan = $data_penjualan['total_penjualan'] ?? 0;

            // Total perbaikan
            $query_perbaikan = mysqli_query($con, "SELECT SUM(p.harga_perbaikan + COALESCE(p.harga_sparepart, 0)) AS total_perbaikan 
                FROM tb_perbaikan p
                WHERE p.tanggal BETWEEN '$tanggal_awal' AND '$tanggal_akhir' AND p.status_perbaikan = 'selesai'");
            $data_perbaikan = mysqli_fetch_assoc($query_perbaikan);
            $total_perbaikan = $data_perbaikan['total_perbaikan'] ?? 0;

            // Total pemasukan
            $total_pemasukan = $total_penjualan + $total_perbaikan;

            // Laba bersih
            $laba_bersih = $total_pemasukan - $total_pengeluaran;
            ?>
            
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead class="bg-light">
                        <tr>
                            <th width="60%">Keterangan</th>
                            <th width="40%">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong>PEMASUKAN</strong></td>
                            <td></td>
                        </tr>
                        <tr>
                            <td>Total Penjualan</td>
                            <td>Rp. <?= number_format($total_penjualan, 0, ',', '.'); ?></td>
                        </tr>
                        <tr>
                            <td>Total Perbaikan</td>
                            <td>Rp. <?= number_format($total_perbaikan, 0, ',', '.'); ?></td>
                        </tr>
                        <tr class="bg-light">
                            <td><strong>Total Pemasukan</strong></td>
                            <td><strong>Rp. <?= number_format($total_pemasukan, 0, ',', '.'); ?></strong></td>
                        </tr>
                        <tr>
                            <td><strong>PENGELUARAN</strong></td>
                            <td></td>
                        </tr>
                        <tr>
                            <td>Total Pengeluaran</td>
                            <td>Rp. <?= number_format($total_pengeluaran, 0, ',', '.'); ?></td>
                        </tr>
                        <tr class="<?= $laba_bersih >= 0 ? 'table-success' : 'table-danger'; ?>">
                            <td><strong><?= $laba_bersih >= 0 ? 'LABA BERSIH' : 'RUGI'; ?></strong></td>
                            <td><strong>Rp. <?= number_format(abs($laba_bersih), 0, ',', '.'); ?></strong></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
<!-- /.container-fluid -->
