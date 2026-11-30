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
            $('#jenisBarangModal .modal-title').html('Tambah Jenis Barang');
            $('[name="nama_jenis"]').val("").trigger('change');
            $('[name="ket"]').val("").trigger('change');
            $('[name="ubah"]').hide();
            $('[name="tambah"]').show();
        } else {
            $('#jenisBarangModal .modal-title').html('Edit Jenis Barang');
            $('[name="nama_jenis"]').val("").trigger('change');
            $('[name="ket"]').val("").trigger('change');
            $('[name="tambah"]').hide();
            $('[name="ubah"]').show();

            $.ajax({
                type: "POST",
                data: { id: x },
                url: '<?= base_url(); ?>process/view_jenis_barang.php',
                dataType: 'json',
                success: function (data) {
                    $('[name="id"]').val(data.id);
                    $('[name="nama_jenis"]').val(data.nama_jenis);
                    $('[name="ket"]').val(data.ket);
                }
            });
        }
    }
</script>

<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Jenis Barang</h1>
    </div>

    <!-- Statistik Jenis Barang -->
    <div class="row mb-4">
        <?php
        $stats_query = mysqli_query($con, "
            SELECT 
                COUNT(*) as total_jenis,
                (SELECT COUNT(*) FROM tb_barang b 
                 JOIN tb_jenis_barang j ON b.id_jenis = j.id) as total_barang_terkategorisasi,
                (SELECT COUNT(DISTINCT b.id_jenis) FROM tb_barang b 
                 JOIN tb_jenis_barang j ON b.id_jenis = j.id) as jenis_terpakai
            FROM tb_jenis_barang
        ");
        $stats = mysqli_fetch_array($stats_query);
        
        $popular_jenis_query = mysqli_query($con, "
            SELECT j.nama_jenis, COUNT(b.id_barang) as jumlah_barang
            FROM tb_jenis_barang j
            LEFT JOIN tb_barang b ON j.id = b.id_jenis
            GROUP BY j.id
            ORDER BY jumlah_barang DESC
            LIMIT 1
        ");
        $popular_jenis = mysqli_fetch_array($popular_jenis_query);
        ?>
        
        <div class="col-lg-3">
            <div class="card border-left-primary shadow">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Jenis Barang</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($stats['total_jenis'], 0, ',', '.'); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-tags fa-2x text-gray-300"></i>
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
                                Jenis Terpakai</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($stats['jenis_terpakai'], 0, ',', '.'); ?>
                            </div>
                            <!-- <div class="text-xs text-muted">
                                dari <?= number_format($stats['total_jenis'], 0, ',', '.'); ?> jenis
                            </div> -->
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-circle fa-2x text-gray-300"></i>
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
                                Total Barang</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($stats['total_barang_terkategorisasi'], 0, ',', '.'); ?>
                            </div>
                            <!-- <div class="text-xs text-muted">
                                Terkategorisasi
                            </div> -->
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-boxes fa-2x text-gray-300"></i>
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
                                Jenis Terpopuler</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= $popular_jenis['nama_jenis'] ?: 'Belum ada'; ?>
                            </div>
                            <!-- <div class="text-xs text-muted">
                                <?= number_format($popular_jenis['jumlah_barang'] ?: 0, 0, ',', '.'); ?> barang
                            </div> -->
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-star fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <a href="#" class="btn btn-success btn-icon-split btn-sm" data-toggle="modal" data-target="#jenisBarangModal" onclick="submit('add')">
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
                            <th>NAMA JENIS</th>
                            <th>KETERANGAN</th>
                            <th width="50">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $n = 1;
                        $query = mysqli_query($con, "SELECT * FROM tb_jenis_barang ORDER BY id DESC") or die(mysqli_error($con));
                        while ($row = mysqli_fetch_array($query)):
                        ?>
                        <tr>
                            <td><?= $n++; ?></td>
                            <td><?= $row['nama_jenis']; ?></td>
                            <td><?= $row['ket']; ?></td>
                            <td>
                                <div class="d-inline-flex p-2">
                                    <a href="#jenisBarangModal" data-toggle="modal" onclick="submit(<?= $row['id']; ?>)" class="btn btn-sm btn-circle btn-info mr-2"><i class="fas fa-edit"></i></a>
                                    <a href="<?= base_url(); ?>/process/process_jenis_barang.php?act=<?= encrypt('delete'); ?>&id=<?= encrypt($row['id']); ?>" class="btn btn-sm btn-circle btn-danger btn-hapus"><i class="fas fa-trash"></i></a>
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

<div class="modal fade" id="jenisBarangModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form action="<?= base_url(); ?>process/process_jenis_barang.php" method="post">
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
                                <label>Nama Jenis</label>
                                <input type="hidden" name="id" class="form-control">
                                <input type="text" class="form-control" name="nama_jenis" required>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Keterangan</label>
                                <textarea name="ket" id="ket" cols="30" rows="3" class="form-control" required></textarea>
                            </div>
                        </div>
                    </div>
                    <hr class="sidebar-divider">
                    <button class="btn btn-secondary" type="button" data-dismiss="modal"><i class="fas fa-times"></i> Batal</button>
                    <button class="btn btn-primary float-right" type="submit" name="tambah"><i class="fas fa-save"></i> Tambah</button>
                    <button class="btn btn-primary float-right" type="submit" name="ubah"><i class="fas fa-save"></i> Ubah</button>
                </div>
            </form>
        </div>
    </div>
</div>
