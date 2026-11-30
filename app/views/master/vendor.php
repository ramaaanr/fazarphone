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
            $('#vendorModal .modal-title').html('Tambah Vendor');
            
            // Reset form untuk tambah data
            $('[name="id"]').val("");
            $('[name="nama_vendor"]').val("");
            $('[name="alamat"]').val("");
            $('[name="no_telp"]').val("");
            $('[name="email"]').val("");
            
            // Sembunyikan tombol ubah, tampilkan tombol tambah
            $('[name="ubah"]').hide();
            $('[name="tambah"]').show();
        } else {
            $('#vendorModal .modal-title').html('Edit Vendor');
            
            // Sembunyikan tombol tambah, tampilkan tombol ubah
            $('[name="tambah"]').hide();
            $('[name="ubah"]').show();

            // Ambil data vendor via AJAX
            $.ajax({
                type: "POST",
                data: { id: x },
                url: '<?= base_url(); ?>process/view_vendor.php',
                dataType: 'json',
                success: function (data) {
                    console.log('Data received:', data); // Debug log
                    
                    // Isi form dengan data vendor
                    $('[name="id"]').val(data.id_vendor);
                    $('[name="nama_vendor"]').val(data.nama_vendor);
                    $('[name="alamat"]').val(data.alamat);
                    $('[name="no_telp"]').val(data.no_telp);
                    $('[name="email"]').val(data.email);
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', error);
                    alert('Gagal memuat data vendor. Silakan coba lagi.');
                }
            });
        }
    }
    
    // Reset form ketika modal ditutup
    $(document).ready(function() {
        $('#vendorModal').on('hidden.bs.modal', function () {
            // Reset semua input di form
            $(this).find('form')[0].reset();
        });
    });
</script>

<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Data Vendor</h1>
    </div>

    <!-- Statistik Vendor -->
    <div class="row mb-4">
        <?php
        $stats_query = mysqli_query($con, "
            SELECT 
                COUNT(*) as total_vendor,
                COUNT(DISTINCT bm.id_vendor) as vendor_aktif,
                COUNT(DISTINCT r.id_vendor) as vendor_dengan_return
            FROM tb_vendor v
            LEFT JOIN tb_barang_masuk bm ON v.id_vendor = bm.id_vendor
            LEFT JOIN tb_return r ON v.id_vendor = r.id_vendor
        ");
        $stats = mysqli_fetch_array($stats_query);
        
        $transaction_query = mysqli_query($con, "
            SELECT 
                COUNT(bm.id_barang_masuk) as total_pengadaan,
                SUM(bm.total_harga) as total_pembelian,
                COUNT(r.id_return) as total_return
            FROM tb_vendor v
            LEFT JOIN tb_barang_masuk bm ON v.id_vendor = bm.id_vendor
            LEFT JOIN tb_return r ON v.id_vendor = r.id_vendor
        ");
        $transaction = mysqli_fetch_array($transaction_query);
        
        $top_vendor_query = mysqli_query($con, "
            SELECT v.nama_vendor, COUNT(bm.id_barang_masuk) as jumlah_pengadaan
            FROM tb_vendor v
            LEFT JOIN tb_barang_masuk bm ON v.id_vendor = bm.id_vendor
            GROUP BY v.id_vendor
            ORDER BY jumlah_pengadaan DESC
            LIMIT 1
        ");
        $top_vendor = mysqli_fetch_array($top_vendor_query);
        ?>
        
        <!--
        <div class="col-lg-3">
            <div class="card border-left-primary shadow">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Vendor</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($stats['total_vendor'], 0, ',', '.'); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-truck fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        -->
        
        <div class="col-lg-3">
            <div class="card border-left-success shadow">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Vendor Aktif</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($stats['vendor_aktif'], 0, ',', '.'); ?>
                            </div>
                            <!-- <div class="text-xs text-muted">
                                Pernah supply barang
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
                                Total Pembelian</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                Rp. <?= number_format($transaction['total_pembelian'], 0, ',', '.'); ?>
                            </div>
                            <!-- <div class="text-xs text-muted">
                                <?= number_format($transaction['total_pengadaan'], 0, ',', '.'); ?> transaksi
                            </div> -->
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-shopping-cart fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- <div class="col-lg-3">
            <div class="card border-left-warning shadow">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Vendor Terbaik</div>
                            <div class="h6 mb-0 font-weight-bold text-gray-800" style="font-size: 0.9rem;">
                                <?= $top_vendor['nama_vendor'] ?: 'Belum ada'; ?>
                            </div>
                            <div class="text-xs text-muted">
                                <?= number_format($top_vendor['jumlah_pengadaan'] ?: 0, 0, ',', '.'); ?> pengadaan
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-star fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div> -->
    </div>

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <a href="#" class="btn btn-success btn-icon-split btn-sm" data-toggle="modal" data-target="#vendorModal" onclick="submit('add')">
                <span class="icon text-white-50"><i class="fas fa-plus"></i></span>
                <span class="text">Tambah</span>
            </a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="dataTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>NO</th>
                            <th>Nama Vendor</th>
                            <th>Alamat</th>
                            <th>No. Telepon</th>
                            <th>Email</th>
                            <th width="80">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $n = 1;
                        $query = mysqli_query($con, "SELECT * FROM tb_vendor ORDER BY id_vendor DESC") or die(mysqli_error($con));
                        while ($row = mysqli_fetch_array($query)):
                        ?>
                        <tr>
                            <td><?= $n++; ?></td>
                            <td><?= $row['nama_vendor']; ?></td>
                            <td><?= $row['alamat']; ?></td>
                            <td><?= $row['no_telp']; ?></td>
                            <td><?= $row['email']; ?></td>
                            <td>
                                <div class="d-inline-flex p-2">
                                    <a href="#vendorModal" data-toggle="modal" onclick="submit(<?= $row['id_vendor']; ?>)" class="btn btn-sm btn-circle btn-info mr-2" title="Edit Vendor"><i class="fas fa-edit"></i></a>
                                    <a href="<?= base_url(); ?>/process/process_vendor.php?act=<?= encrypt('delete'); ?>&id=<?= encrypt($row['id_vendor']); ?>" class="btn btn-sm btn-circle btn-danger btn-hapus" title="Hapus Vendor"><i class="fas fa-trash"></i></a>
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

<div class="modal fade" id="vendorModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form action="<?= base_url(); ?>process/process_vendor.php" method="post">
                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLabel"></h5>
                    <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" class="form-control">
                    <div class="form-group">
                        <label>Nama Vendor</label>
                        <input type="text" class="form-control" name="nama_vendor" required>
                    </div>
                    <div class="form-group">
                        <label>Alamat</label>
                        <textarea name="alamat" rows="3" class="form-control" required></textarea>
                    </div>
                    <div class="form-group">
                        <label>No. Telepon</label>
                        <input type="text" class="form-control" name="no_telp" required>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" class="form-control" name="email" required>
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
