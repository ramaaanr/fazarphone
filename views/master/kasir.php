<?php
// Redirect ke index.php jika diakses langsung
if (!defined('MAIN_ACCESS')) {
    header("Location: ../../index.php");
    exit();
}

hakAkses(['admin']) ?>
<script>
    function submit(x) {
        if (x == 'add') {
            $('[name="username"]').val("");
            $('[name="nama"]').val("");
            $('#kasirModal .modal-title').html('Tambah kasir');
            $('[name="username"]').prop('readonly', false);
            $('[name="password"]').prop('required', true);
            $('#passwordHelp').hide();
            $('[name="ubah"]').hide();
            $('[name="tambah"]').show();
        } else {
            $('#kasirModal .modal-title').html('Edit kasir');
            $('[name="username"]').prop('readonly', true);
            $('[name="password"]').prop('required', false);
            $('#passwordHelp').show();
            $('[name="tambah"]').hide();
            $('[name="ubah"]').show();

            $.ajax({
                type: "POST",
                data: {
                    id: x
                },
                url: '<?= base_url(); ?>process/view_kasir.php',
                dataType: 'json',
                success: function(data) {
                    $('[name="id"]').val(data.id_karyawan);
                    $('[name="username"]').val(data.username);
                    $('[name="nama"]').val(data.nama);
                }
            });
        }
    }

    function confirmDelete(id, nama, url) {
        $.ajax({
            type: "POST",
            data: { id_karyawan: id },
            url: '<?= base_url(); ?>process/check_kasir_relations.php',
            dataType: 'json',
            success: function(data) {
                if(data.can_delete) {
                    if(confirm(`Yakin ingin menghapus kasir "${nama}"?`)) {
                        window.location.href = url;
                    }
                } else {
                    let message = `Tidak dapat menghapus kasir "${nama}" karena masih memiliki data terkait:\n\n`;
                    data.relations.forEach(relation => {
                        message += `• ${relation}\n`;
                    });
                    message += `\nTotal: ${data.total} record terkait`;
                    alert(message);
                }
            },
            error: function() {
                if(confirm(`Yakin ingin menghapus kasir "${nama}"?`)) {
                    window.location.href = url;
                }
            }
        });
        return false;
    }
</script>
<!-- Begin Page Content -->
<div class="container-fluid">

    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Kasir</h1>
    </div>

    <!-- Statistik Kasir -->
    <div class="row mb-4">
        <?php
        $stats_query = mysqli_query($con, "
            SELECT 
                COUNT(CASE WHEN role = 'kasir' THEN 1 END) as kasir_aktif,
                (SELECT COUNT(DISTINCT p.id_karyawan) 
                 FROM tb_penjualan p JOIN tb_karyawan k ON p.id_karyawan = k.id_karyawan 
                 WHERE k.role = 'kasir' AND MONTH(p.tanggal) = MONTH(CURDATE()) AND YEAR(p.tanggal) = YEAR(CURDATE())) as kasir_aktif_bulan_ini,
                (SELECT COUNT(p.id_penjualan) 
                 FROM tb_penjualan p JOIN tb_karyawan k ON p.id_karyawan = k.id_karyawan 
                 WHERE k.role = 'kasir' AND MONTH(p.tanggal) = MONTH(CURDATE()) AND YEAR(p.tanggal) = YEAR(CURDATE())) as transaksi_bulan_ini
            FROM tb_karyawan
        ");
        $stats = mysqli_fetch_array($stats_query);

        $top_kasir_query = mysqli_query($con, "
            SELECT k.nama, COUNT(p.id_penjualan) as jumlah_transaksi
            FROM tb_karyawan k
            LEFT JOIN tb_penjualan p ON k.id_karyawan = p.id_karyawan
            WHERE k.role = 'kasir'
            GROUP BY k.id_karyawan
            ORDER BY jumlah_transaksi DESC
            LIMIT 1
        ");
        $top_kasir = mysqli_fetch_array($top_kasir_query);
        ?>

        <div class="col-lg-3">
            <div class="card border-left-primary shadow">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Kasir</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($stats['kasir_aktif'], 0, ',', '.'); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-user-tie fa-2x text-gray-300"></i>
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
                                Aktif Bulan Ini</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($stats['kasir_aktif_bulan_ini'], 0, ',', '.'); ?>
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
                                Transaksi Bulan Ini</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($stats['transaksi_bulan_ini'], 0, ',', '.'); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-cash-register fa-2x text-gray-300"></i>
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
                                Kasir Terbaik
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800" >
                                <?= $top_kasir['nama'] ?: 'Belum ada'; ?>
                                <span class="text-xs text-muted" style="font-weight: normal;">
                                    (<?= number_format($top_kasir['jumlah_transaksi'] ?: 0, 0, ',', '.'); ?> transaksi)
                                </span>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-trophy fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- DataTales Example -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <a href="#" class="btn btn-success btn-icon-split btn-sm" data-toggle="modal" data-target="#kasirModal"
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
                            <th>NAMA</th>
                            <th>USERNAME</th>
                            <th>PASSWORD</th>
                            <th width="50">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $n = 1;
                        $query = mysqli_query($con, "SELECT * FROM tb_karyawan WHERE role = 'kasir' ORDER BY id_karyawan DESC") or die(mysqli_error($con));
                        while ($row = mysqli_fetch_array($query)):
                        ?>
                            <tr>
                                <td><?= $n++; ?></td>
                                <td><?= $row['nama']; ?></td>
                                <td><?= $row['username']; ?></td>
                                <td><?= $row['password']; ?></td>
                                <td>
                                    <div class="d-inline-flex p-2">
                                        <!-- <a href="#kasirModal" data-toggle="modal" onclick="submit(<?= $row['id_karyawan']; ?>)"
                                            class="btn btn-sm btn-circle btn-info mr-2"><i class="fas fa-edit"></i></a> -->
                                        <a href="#" onclick="confirmDelete(<?= $row['id_karyawan']; ?>, '<?= addslashes($row['nama']); ?>', '<?= base_url(); ?>/process/process_kasir.php?act=<?= encrypt('delete'); ?>&id=<?= encrypt($row['id_karyawan']); ?>')"
                                            class="btn btn-sm btn-circle btn-danger"><i class="fas fa-trash"></i></a>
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
<!-- /.container-fluid -->

<!-- Modal Tambah Kasir -->
<div class="modal fade" id="kasirModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel"
    aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form action="<?= base_url(); ?>process/process_kasir.php" method="post">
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
                                <label>Nama Lengkap</label>
                                <input type="hidden" name="id" class="form-control">
                                <input type="text" class="form-control" name="nama" required>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Username</label>
                                <input type="text" class="form-control" name="username" required>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Password</label>
                                <input type="password" class="form-control" name="password"
                                    aria-describedby="passwordHelp">
                                <small id="passwordHelp" class="form-text" style="color:red;">Biarkan kosong jika tidak ingin merubah password</small>
                            </div>
                        </div>
                    </div>
                    <hr class="sidebar-divider">
                    <button class="btn btn-secondary" type="button" data-dismiss="modal"><i class="fas fa-times"></i>
                        Batal</button>
                    <button class="btn btn-primary float-right" type="submit" name="tambah"><i class="fas fa-save"></i>
                        Tambah</button>
                        <!-- <button class="btn btn-primary float-right" type="submit" name="ubah"><i class="fas fa-save"></i>
                            Ubah</button> -->
                </div>
            </form>
        </div>
    </div>
</div>