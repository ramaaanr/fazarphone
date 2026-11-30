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
        <h1 class="h3 mb-0 text-gray-800">Laporan Reparasi</h1>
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
                <form action="<?= base_url(); ?>process/cetak_perbaikan.php" method="post" target="_blank">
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
                            <th>MERK</th>
                            <th>BARANG</th>
                            <th>JASA SERVIS</th>
                            <th>HARGA BARANG</th>
                            <th>PEMILIK</th>
                            <th>ALAMAT</th>
                            <th>HP</th>
                            <th>STATUS</th>
                            <th>KASIR</th>
                            <th>TOTAL HARGA</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $n = 1;
                        $total_keseluruhan = 0;
                        
                        // Filter berdasarkan tanggal jika ada POST
                        $where_condition = "";
                        if (isset($_POST['tanggal_awal']) && isset($_POST['tanggal_akhir'])) {
                            $tanggal_awal = $_POST['tanggal_awal'];
                            $tanggal_akhir = $_POST['tanggal_akhir'];
                            $where_condition = "WHERE x.tanggal BETWEEN '$tanggal_awal' AND '$tanggal_akhir'";
                        }
                        
                        $query = mysqli_query($con, "SELECT x.*, 
                                    x.nama_sparepart AS nama_barang, 
                                    x.harga_sparepart AS harga_barang, 
                                    x2.nama AS nama_karyawan, 
                                    x3.nama AS nama_pelanggan, x3.alamat, x3.no_telp 
    FROM tb_perbaikan x 
    JOIN tb_karyawan x2 ON x2.id_karyawan = x.id_karyawan 
    LEFT JOIN tb_pelanggan x3 ON x3.id_pelanggan = x.id_pelanggan
    $where_condition
    ORDER BY x.status_perbaikan ASC, x.tanggal ASC")
                            or die(mysqli_error($con));

                        while ($row = mysqli_fetch_array($query)):
                            $total_harga = $row['harga_perbaikan'] + $row['harga_barang'];
                            $total_keseluruhan += $total_harga;
                        ?>
                            <tr>
                                <td><?= $n++; ?></td>
                                <td><?= date('d-m-Y', strtotime($row['tanggal'])); ?></td>
                                <td><?= $row['merk_seri_hp']; ?></td>
                                <td><?= $row['nama_barang']; ?></td>
                                <td>Rp. <?= number_format($row['harga_perbaikan'], 0, ',', '.'); ?></td>
                                <td>Rp. <?= number_format($row['harga_barang'], 0, ',', '.'); ?></td>
                                <td><?= $row['nama_pelanggan'] ? $row['nama_pelanggan'] : 'Umum'; ?></td>
                                <td><?= $row['alamat'] ?? '-'; ?></td>
                                <td><?= $row['no_telp'] ?? '-'; ?></td>
                                <td>
                                    <?php if ($row['status_perbaikan'] == 'selesai'): ?>
                                        <span class="badge badge-success">Selesai</span>
                                    <?php else: ?>
                                        <span class="badge badge-warning">Proses</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= $row['nama_karyawan']; ?></td>
                                <td><b>Rp. <?= number_format($total_harga, 0, ',', '.'); ?></b></td>
                            </tr>
                        <?php endwhile; ?>
                        <tr class="bg-light">
                            <td colspan="11" align="center"><b>TOTAL KESELURUHAN</b></td>
                            <td><b>Rp. <?= number_format($total_keseluruhan, 0, ',', '.'); ?></b></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
<!-- /.container-fluid -->