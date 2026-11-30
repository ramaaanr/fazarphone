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
        <h1 class="h3 mb-0 text-gray-800">Laporan Return Barang</h1>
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
                <form action="<?= base_url(); ?>process/cetak_return.php" method="post" target="_blank">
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
                            <th>NAMA BARANG</th>
                            <th>JUMLAH</th>
                            <th>VENDOR</th>
                            <th>ALASAN RETURN</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $n = 1;
                        
                        // Filter berdasarkan tanggal jika ada POST
                        $where_condition = "";
                        if (isset($_POST['tanggal_awal']) && isset($_POST['tanggal_akhir'])) {
                            $tanggal_awal = $_POST['tanggal_awal'];
                            $tanggal_akhir = $_POST['tanggal_akhir'];
                            $where_condition = "WHERE r.tanggal_return BETWEEN '$tanggal_awal' AND '$tanggal_akhir'";
                        }
                        
                        $query = mysqli_query($con, "
                            SELECT r.*, b.nama_barang, v.nama_vendor
                            FROM tb_return r
                            JOIN tb_barang b ON r.id_barang = b.id_barang
                            JOIN tb_vendor v ON r.id_vendor = v.id_vendor
                            $where_condition
                            ORDER BY r.tanggal_return ASC
                        ") or die(mysqli_error($con));

                        while ($row = mysqli_fetch_array($query)):
                        ?>
                        <tr>
                            <td><?= $n++; ?></td>
                            <td><?= date('d-m-Y', strtotime($row['tanggal_return'])); ?></td>
                            <td><?= $row['nama_barang']; ?></td>
                            <td><?= $row['jumlah_return']; ?></td>
                            <td><?= $row['nama_vendor']; ?></td>
                            <td><?= $row['alasan_return']; ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
<!-- /.container-fluid -->
