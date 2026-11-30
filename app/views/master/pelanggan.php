<?php
// Cegah akses langsung ke file ini - hanya boleh melalui index.php
if (!defined('MAIN_ACCESS')) {
    header('Location: ../../index.php');
    exit();
}

hakAkses(['admin']);
?>
<script>
    function submit(x) {
        if (x == 'add') {
            $('#pelangganModal .modal-title').html('Tambah pelanggan');
            $('[name="id"]').val("");
            $('[name="nama"]').val("");
            $('[name="no_telp"]').val("");
            $('[name="password"]').val("");
            $('[name="alamat"]').val("");
            $('[name="point_pelanggan"]').val("");
            $('[name="ubah"]').hide();
            $('[name="tambah"]').show();
            $('[name="reset_password"]').hide();
            $('#passwordField').prop('type', 'text'); // Show password when adding
            $('#passwordLabel').text('Password (otomatis)');

            // Generate password awal
            setTimeout(function() {
                var password = generatePassword();
                $('[name="password"]').val(password);
            }, 100);
        } else {
            $('#pelangganModal .modal-title').html('Edit pelanggan');
            $('[name="tambah"]').hide();
            $('[name="ubah"]').show();
            $('[name="reset_password"]').show();
            $('#passwordField').prop('type', 'password'); // Hide password when editing
            $('#passwordLabel').text('Password');

            $.ajax({
                type: "POST",
                data: {
                    id: x
                },
                url: '<?= base_url(); ?>process/view_pelanggan.php',
                dataType: 'json',
                success: function(data) {
                    $('[name="id"]').val(data.id_pelanggan);
                    $('[name="nama"]').val(data.nama);
                    $('[name="no_telp"]').val(data.no_telp);
                    $('[name="password"]').val('********'); // Mask password
                    $('[name="alamat"]').val(data.alamat);
                    $('[name="point_pelanggan"]').val(data.point_pelanggan);
                }
            });
        }
    }

    // Auto-generate password dari nama depan + 3 angka
    function generatePassword() {
        var nama = $('[name="nama"]').val().trim();
        var namaDepan = nama.split(" ")[0] || "user";
        var angka = Math.floor(100 + Math.random() * 900);
        return namaDepan.toLowerCase() + angka;
    }

    // Reset password
    function resetPassword() {
        var newPassword = generatePassword();
        $('[name="password"]').val(newPassword);
        $('#passwordField').prop('type', 'text'); // Temporarily show new password
        setTimeout(function() {
            $('#passwordField').prop('type', 'password'); // Hide again after 3 seconds
        }, 3000);
    }

    // Ubah password otomatis setiap nama diubah
    $(document).ready(function() {
        $('[name="nama"]').on('input', function() {
            if ($('#pelangganModal .modal-title').html() === 'Tambah pelanggan') {
                var password = generatePassword();
                $('[name="password"]').val(password);
            }
        });
    });
</script>

<!-- Begin Page Content -->
<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Pelanggan</h1>
    </div>

    <!-- Statistik Pelanggan -->
    <div class="row mb-4">
        <?php
        // Query untuk statistik dasar pelanggan
        $stats_query = mysqli_query($con, "
            SELECT 
                COUNT(DISTINCT p.id_pelanggan) as total_pelanggan
            FROM tb_pelanggan p
        ");
        $stats = mysqli_fetch_array($stats_query);

        // Query untuk total point terkumpul dan pelanggan berpoint
        $point_query = mysqli_query($con, "
            SELECT 
                SUM(COALESCE(point_total_per_pelanggan, 0)) as total_point_terkumpul,
                COUNT(CASE WHEN point_total_per_pelanggan > 0 THEN 1 END) as pelanggan_berpoint
            FROM (
                SELECT 
                    p.id_pelanggan,
                    COALESCE(SUM(j.point_total), 0) as point_total_per_pelanggan
                FROM tb_pelanggan p 
                LEFT JOIN tb_penjualan j ON p.id_pelanggan = j.id_pelanggan 
                GROUP BY p.id_pelanggan
            ) sub
        ");
        $point_stats = mysqli_fetch_array($point_query);

        $activity_query = mysqli_query($con, "
            SELECT 
                COUNT(DISTINCT p.id_pelanggan) as pelanggan_aktif_bulan_ini
            FROM tb_pelanggan p
            JOIN tb_penjualan j ON p.id_pelanggan = j.id_pelanggan
            WHERE MONTH(j.tanggal) = MONTH(CURDATE()) AND YEAR(j.tanggal) = YEAR(CURDATE())
        ");
        $activity = mysqli_fetch_array($activity_query);

        $redeem_query = mysqli_query($con, "
            SELECT 
                COUNT(*) as total_redeem,
                SUM(poin_digunakan) as total_point_terpakai
            FROM tb_redeem
        ");
        $redeem = mysqli_fetch_array($redeem_query);
        ?>

        <div class="col-lg-3">
            <div class="card border-left-primary shadow">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Pelanggan</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($stats['total_pelanggan'], 0, ',', '.'); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-users fa-2x text-gray-300"></i>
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
                                Pelanggan Berpoint</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($point_stats['pelanggan_berpoint'], 0, ',', '.'); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-star fa-2x text-gray-300"></i>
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
                                Aktif Bulan Ini</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($activity['pelanggan_aktif_bulan_ini'], 0, ',', '.'); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-calendar-check fa-2x text-gray-300"></i>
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
                                Total Point Terkumpul</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($point_stats['total_point_terkumpul'], 0, ',', '.'); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-coins fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <a href="#" class="btn btn-success btn-icon-split btn-sm" data-toggle="modal" data-target="#pelangganModal"
                onclick="submit('add')">
                <span class="icon text-white-50">
                    <i class="fas fa-plus"></i>
                </span>
                <span class="text">Tambah</span>
            </a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="dataTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th width="20">NO</th>
                            <th>Nama</th>
                            <th>No Telp</th>
                            <th>Alamat</th>
                            <th>Point Pelanggan</th>
                            <th width="50">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $n = 1;
                        $query = mysqli_query($con, "SELECT p.*, COALESCE(SUM(j.point_total),0) AS total_point 
                            FROM tb_pelanggan p 
                            LEFT JOIN tb_penjualan j ON p.id_pelanggan = j.id_pelanggan 
                            GROUP BY p.id_pelanggan 
                            ORDER BY p.id_pelanggan DESC") or die(mysqli_error($con));
                        while ($row = mysqli_fetch_array($query)):
                        ?>
                            <tr>
                                <td><?= $n++; ?></td>
                                <td><?= $row['nama']; ?></td>
                                <td><?= $row['no_telp']; ?></td>
                                <td><?= $row['alamat']; ?></td>
                                <td><?= $row['total_point']; ?></td>
                                <td>
                                    <div class="d-inline-flex p-2">
                                        <a href="#pelangganModal" data-toggle="modal" onclick="submit(<?= $row['id_pelanggan']; ?>)"
                                            class="btn btn-sm btn-circle btn-info mr-2"><i class="fas fa-edit"></i></a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah/Ubah Pelanggan -->
<div class="modal fade" id="pelangganModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel"
    aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form action="<?= base_url(); ?>process/process_pelanggan.php" method="post">
                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLabel"></h5>
                    <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Nama</label>
                                <input type="hidden" name="id" class="form-control">
                                <input type="text" class="form-control" name="nama" required>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>No Telp</label>
                                <input type="text" class="form-control" name="no_telp" required>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group">
                                <label id="passwordLabel">Password (otomatis)</label>
                                <div class="input-group">
                                    <input type="password" class="form-control" name="password" id="passwordField" readonly>
                                    <div class="input-group-append">
                                        <button class="btn btn-warning" type="button" name="reset_password" onclick="resetPassword()">
                                            <i class="fas fa-sync-alt"></i> Reset
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Alamat</label>
                                <textarea name="alamat" id="alamat" cols="30" rows="5" class="form-control" required></textarea>
                            </div>
                        </div>
                    </div>
                    <hr class="sidebar-divider">
                    <button class="btn btn-secondary" type="button" data-dismiss="modal"><i class="fas fa-times"></i>
                        Batal</button>
                    <button class="btn btn-primary float-right" type="submit" name="tambah"><i class="fas fa-save"></i>
                        Tambah</button>
                    <button class="btn btn-primary float-right" type="submit" name="ubah"><i class="fas fa-save"></i>
                        Ubah</button>
                </div>
            </form>
        </div>
    </div>
</div>