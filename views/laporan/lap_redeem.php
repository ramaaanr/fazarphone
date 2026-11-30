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
        <h1 class="h3 mb-0 text-gray-800">Laporan Redeem Point</h1>
    </div>

    <!-- Filter Form -->
    <!-- Filter Form -->
    <div class="card shadow mb-4">
        <div class="card-body">
            <form method="post">
                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="tanggal_awal">Tanggal Awal</label>
                            <input type="date" name="tanggal_awal" id="tanggal_awal" class="form-control"
                                value="<?= $_POST['tanggal_awal'] ?? date('Y-m-01'); ?>">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="tanggal_akhir">Tanggal Akhir</label>
                            <input type="date" name="tanggal_akhir" id="tanggal_akhir" class="form-control"
                                value="<?= $_POST['tanggal_akhir'] ?? date('Y-m-d'); ?>">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="status_redeem">Status Redeem</label>
                            <select name="status_redeem" id="status_redeem" class="form-control">
                                <option value="">Semua Status</option>
                                <option value="pending" <?= isset($_POST['status_redeem']) && $_POST['status_redeem'] == 'pending' ? 'selected' : ''; ?>>Menunggu Proses</option>
                                <option value="selesai" <?= isset($_POST['status_redeem']) && $_POST['status_redeem'] == 'selesai' ? 'selected' : ''; ?>>Selesai</option>
                                <option value="dibatalkan" <?= isset($_POST['status_redeem']) && $_POST['status_redeem'] == 'dibatalkan' ? 'selected' : ''; ?>>Dibatalkan</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label>&nbsp;</label>
                        <div class="d-block">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Tampilkan</button>
                        </div>
                    </div>
                </div>
            </form>
            
            <!-- Tombol Cetak -->
            <div class="mt-3">
                <form action="<?= base_url(); ?>process/cetak_redeem.php" method="post" target="_blank">
                    <input type="hidden" name="tanggal_awal" value="<?= $_POST['tanggal_awal'] ?? date('Y-m-01'); ?>">
                    <input type="hidden" name="tanggal_akhir" value="<?= $_POST['tanggal_akhir'] ?? date('Y-m-d'); ?>">
                    <input type="hidden" name="status_redeem" value="<?= $_POST['status_redeem'] ?? ''; ?>">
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
                            <th>PELANGGAN</th>
                            <th>NO TELP</th>
                            <th>HADIAH</th>
                            <th>STATUS</th>
                            <th>DIPROSES OLEH</th>
                            <th>CATATAN</th>
                            <th>POIN DIGUNAKAN</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $n = 1;
                        $total_poin = 0;
                        
                        // Build query dengan filter
                        $where_conditions = array();
                        
                        // Filter tanggal
                        if (isset($_POST['tanggal_awal']) && isset($_POST['tanggal_akhir'])) {
                            $tanggal_awal = $_POST['tanggal_awal'];
                            $tanggal_akhir = $_POST['tanggal_akhir'];
                            $where_conditions[] = "DATE(r.tanggal_redeem) >= '$tanggal_awal'";
                            $where_conditions[] = "DATE(r.tanggal_redeem) <= '$tanggal_akhir'";
                        }

                        // Filter status jika dipilih
                        if (isset($_POST['status_redeem']) && !empty($_POST['status_redeem'])) {
                            $status_redeem = $_POST['status_redeem'];
                            $where_conditions[] = "r.status_redeem = '$status_redeem'";
                        }

                        $where_clause = "";
                        if (!empty($where_conditions)) {
                            $where_clause = "WHERE " . implode(" AND ", $where_conditions);
                        }
                        
                        $query = mysqli_query($con, "
                            SELECT 
                                r.*,
                                p.nama as nama_pelanggan,
                                p.no_telp,
                                h.nama_hadiah,
                                k.nama as nama_karyawan
                            FROM tb_redeem r
                            LEFT JOIN tb_pelanggan p ON r.id_pelanggan = p.id_pelanggan
                            LEFT JOIN tb_hadiah h ON r.id_hadiah = h.id_hadiah
                            LEFT JOIN tb_karyawan k ON r.id_karyawan = k.id_karyawan
                            $where_clause
                            ORDER BY r.tanggal_redeem DESC
                        ") or die(mysqli_error($con));

                        while ($row = mysqli_fetch_array($query)):
                            $total_poin += $row['poin_digunakan'];

                            // Tentukan badge status
                            $status_badge = '';
                            switch ($row['status_redeem']) {
                                case 'pending':
                                    $status_badge = 'Menunggu Proses';
                                    break;
                                case 'selesai':
                                    $status_badge = 'Selesai';
                                    break;
                                case 'dibatalkan':
                                    $status_badge = 'Dibatalkan';
                                    break;
                            }
                        ?>
                            <tr>
                                <td><?= $n++; ?></td>
                                <td><?= date('d-m-Y H:i', strtotime($row['tanggal_redeem'])); ?></td>
                                <td><?= $row['nama_pelanggan']; ?></td>
                                <td><?= $row['no_telp']; ?></td>
                                <td><?= $row['nama_hadiah']; ?></td>
                                <td>
                                    <?php if ($row['status_redeem'] == 'pending'): ?>
                                        <span class="badge badge-warning"><?= $status_badge; ?></span>
                                    <?php elseif ($row['status_redeem'] == 'selesai'): ?>
                                        <span class="badge badge-success"><?= $status_badge; ?></span>
                                    <?php else: ?>
                                        <span class="badge badge-danger"><?= $status_badge; ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><?= $row['nama_karyawan'] ?: '-'; ?></td>
                                <td><?= $row['catatan'] ?: '-'; ?></td>
                                <td><?= number_format($row['poin_digunakan'], 0, ',', '.'); ?> poin</td>
                            </tr>
                        <?php endwhile; ?>
                        <tr>
                            <td colspan="8" align="center"><b>TOTAL POIN DIREDEEM</b></td>
                            <td><b><?= number_format($total_poin, 0, ',', '.'); ?> poin</b></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
<!-- /.container-fluid -->