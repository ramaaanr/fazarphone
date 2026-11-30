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
        <h1 class="h3 mb-0 text-gray-800">Laporan Penjualan</h1>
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
                <form action="<?= base_url(); ?>process/cetak_penjualan.php" method="post" target="_blank">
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
            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="dataTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th width="5">NO</th>
                            <th>TANGGAL</th>
                            <th>BARANG</th>
                            <th>JML</th>
                            <th>PEMBELI</th>
                            <th>KASIR</th>
                            <th>HARGA BELI</th>
                            <th>HARGA JUAL</th>
                            <th>TOTAL HARGA</th>
                            <th>LABA</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $n = 1;
                        $totalLaba = 0;
                        $totalHargaKeseluruhan = 0;
                        
                        // Filter berdasarkan tanggal jika ada POST
                        $where_condition = "";
                        if (isset($_POST['tanggal_awal']) && isset($_POST['tanggal_akhir'])) {
                            $tanggal_awal = $_POST['tanggal_awal'];
                            $tanggal_akhir = $_POST['tanggal_akhir'];
                            $where_condition = "WHERE x.tanggal >= '$tanggal_awal' AND x.tanggal <= '$tanggal_akhir'";
                        }
                        
                        $query = mysqli_query($con, "SELECT x.*, x1.nama_barang, x1.harga_beli, x1.harga_jual, x2.nama, x3.nama AS nama_pelanggan
    FROM tb_penjualan x 
    JOIN tb_barang x1 ON x1.id_barang = x.id_barang 
    JOIN tb_karyawan x2 ON x2.id_karyawan = x.id_karyawan 
    LEFT JOIN tb_pelanggan x3 ON x3.id_pelanggan = x.id_pelanggan
    $where_condition
    ORDER BY x.tanggal ASC")
                            or die(mysqli_error($con));

                        while ($row = mysqli_fetch_array($query)):
                            $totalHarga = $row['stok_dijual'] * $row['harga_jual'];
                            $laba = ($row['harga_jual'] - $row['harga_beli']) * $row['stok_dijual'];
                            $totalLaba += $laba;
                            $totalHargaKeseluruhan += $totalHarga;
                        ?>
                            <tr>
                                <td><?= $n++; ?></td>
                                <td><?= date('d-m-Y', strtotime($row['tanggal'])); ?></td>
                                <td><?= $row['nama_barang']; ?></td>
                                <td><?= $row['stok_dijual']; ?></td>
                                <td><?= $row['nama_pelanggan'] ? $row['nama_pelanggan'] : 'Umum'; ?></td>
                                <td><?= $row['nama']; ?></td>
                                <td>Rp. <?= number_format($row['harga_beli'], 0, ',', '.'); ?></td>
                                <td>Rp. <?= number_format($row['harga_jual'], 0, ',', '.'); ?></td>
                                <td>Rp. <?= number_format($totalHarga, 0, ',', '.'); ?></td>
                                <td>Rp. <?= number_format($laba, 0, ',', '.'); ?></td>
                            </tr>
                        <?php endwhile; ?>
                        <tr class="bg-light">
                            <td colspan="8" align="center"><b>TOTAL</b></td>
                            <td><b>Rp. <?= number_format($totalHargaKeseluruhan, 0, ',', '.'); ?></b></td>
                            <td><b>Rp. <?= number_format($totalLaba, 0, ',', '.'); ?></b></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
<!-- /.container-fluid -->