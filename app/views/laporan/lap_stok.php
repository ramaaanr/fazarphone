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
        <h1 class="h3 mb-0 text-gray-800">Laporan Stok</h1>
    </div>

    <!-- Filter Form -->
    <div class="card shadow mb-4">
        <div class="card-body">
            <form method="post">
                <div class="row">
                    <div class="col-md-9">
                        <div class="form-group">
                            <label for="id_jenis">Jenis Barang</label>
                            <select name="id_jenis" id="id_jenis" class="form-control">
                                <option value="">-- Semua Jenis Barang --</option>
                                <?php
                                $jenis_barang = mysqli_query($con, "SELECT * FROM tb_jenis_barang");
                                while ($jb = mysqli_fetch_array($jenis_barang)): ?>
                                    <option value="<?= $jb['id']; ?>" <?= isset($_POST['id_jenis']) && $_POST['id_jenis'] == $jb['id'] ? 'selected' : ''; ?>><?= $jb['nama_jenis']; ?></option>
                                <?php endwhile; ?>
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
                <form action="<?= base_url(); ?>process/cetak_stok.php" method="post" target="_blank" class="d-inline-block">
                    <input type="hidden" name="id_jenis" value="<?= $_POST['id_jenis'] ?? ''; ?>">
                    <button type="submit" class="btn btn-info"><i class="fas fa-print"></i> Cetak Jenis Terpilih</button>
                </form>
                <form action="<?= base_url(); ?>process/cetak_stok.php" method="post" target="_blank" class="d-inline-block ml-2">
                    <button type="submit" name="all" class="btn btn-success"><i class="fas fa-print"></i> Cetak Semua</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Data Table -->
    <div class="card shadow mb-4">
        <div class="card-body">
            <table class="table table-bordered">
                <thead>
                    <tr class="bg-light">
                        <th>No</th>
                        <th>Kode Barang</th>
                        <th>Nama Barang</th>
                        <th>Jenis Barang</th>
                        <th>Stok Awal</th>
                        <th>Stok Keluar</th>
                        <th>Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Filter berdasarkan jenis barang
                    $all = !isset($_POST['id_jenis']) || empty($_POST['id_jenis']);
                    $id_jenis = $_POST['id_jenis'] ?? '';

                    $query = "SELECT 
                            tb_barang.id_barang, 
                            tb_barang.kode_barang,
                            tb_barang.nama_barang, 
                            tb_jenis_barang.nama_jenis, 
                            tb_barang.stok_barang AS stok_awal, 
                            COALESCE(stok_keluar, 0) AS stok_keluar,
                            (tb_barang.stok_barang - COALESCE(stok_keluar, 0)) AS total_stok
                        FROM tb_barang
                        LEFT JOIN tb_jenis_barang ON tb_barang.id_jenis = tb_jenis_barang.id
                        LEFT JOIN (
                            SELECT id_barang, SUM(stok_dijual) AS stok_keluar 
                            FROM tb_penjualan 
                            GROUP BY id_barang
                        ) sub_stok_keluar ON tb_barang.id_barang = sub_stok_keluar.id_barang";

                    if (!$all) {
                        $query .= " WHERE tb_barang.id_jenis = '$id_jenis'";
                    }

                    $el_barang = mysqli_query($con, $query) or die(mysqli_error($con));

                    $n = 1;
                    $total = 0;
                    while ($row = mysqli_fetch_array($el_barang)): ?>
                        <tr>
                            <td><?= $n++; ?></td>
                            <td><?= $row['kode_barang']; ?></td>
                            <td><?= $row['nama_barang']; ?></td>
                            <td><?= $row['nama_jenis']; ?></td>
                            <td><?= number_format($row['stok_awal'], 0, ',', '.'); ?></td>
                            <td><?= number_format($row['stok_keluar'], 0, ',', '.'); ?></td>
                            <td><?= number_format($row['total_stok'], 0, ',', '.'); ?></td>
                        </tr>
                        <?php $total += $row['total_stok']; ?>
                    <?php endwhile; ?>
                    <tr class="bg-light">
                        <td colspan="6" align="center"><b>Total</b></td>
                        <td><b><?= number_format($total, 0, ',', '.'); ?></b></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

</div>
<!-- /.container-fluid -->
