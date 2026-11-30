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
        <h1 class="h3 mb-0 text-gray-800">Laporan Pengeluaran</h1>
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
                <form action="<?= base_url(); ?>process/cetak_pengeluaran.php" method="post" target="_blank">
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
                            <th>KEPERLUAN</th>
                            <th>DESKRIPSI</th>
                            <th>BUKTI</th>
                            <th>KASIR</th>
                            <th>PENGELUARAN</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $n = 1;
                        $total_pengeluaran = 0;
                        
                        // Filter berdasarkan tanggal jika ada POST
                        $where_condition = "";
                        if (isset($_POST['tanggal_awal']) && isset($_POST['tanggal_akhir'])) {
                            $tanggal_awal = $_POST['tanggal_awal'];
                            $tanggal_akhir = $_POST['tanggal_akhir'];
                            $where_condition = "WHERE tanggal >= '$tanggal_awal' AND tanggal <= '$tanggal_akhir'";
                        }
                        
                        $query = mysqli_query($con, "SELECT * FROM tb_pengeluaran 
                            LEFT JOIN tb_karyawan ON tb_pengeluaran.id_karyawan = tb_karyawan.id_karyawan 
                            $where_condition
                            ORDER BY tb_pengeluaran.tanggal ASC") or die(mysqli_error($con));
                        while ($row = mysqli_fetch_array($query)):
                            $total_pengeluaran += $row['total_pengeluaran'];
                            ?>
                            <tr>
                                <td><?= $n++; ?></td>
                                <td><?= date('d-m-Y', strtotime($row['tanggal'])); ?></td>
                                <td><?= $row['keperluan']; ?></td>
                                <td><?= $row['deskripsi']; ?></td>
                                <td>
                                    <a data-toggle="modal" href="#buktiModal"
                                        onclick="setBuktiModalImg('<?= base_url() . 'bukti/' . $row['bukti'] ?>')">Lihat
                                        bukti</a>
                                </td>
                                <td><?= $row['nama']; ?></td>
                                <td>Rp. <?= number_format($row['total_pengeluaran'], 0, ',', '.'); ?></td>
                            </tr>
                        <?php endwhile; ?>
                        <tr class="bg-light">
                            <td colspan="6" align="center"><b>TOTAL</b></td>
                            <td><b>Rp. <?= number_format($total_pengeluaran, 0, ',', '.'); ?></b></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal Lihat Bukti -->
    <div class="modal fade" id="buktiModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Bukti Pengeluaran</h5>
                    <button class="close" type="button" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <img id="buktiImg" src="" class="img-fluid">
                </div>
            </div>
        </div>
    </div>

</div>
<!-- /.container-fluid -->

<script>
function setBuktiModalImg(src) {
    document.getElementById('buktiImg').src = src;
}
</script>
