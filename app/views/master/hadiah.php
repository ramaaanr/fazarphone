<?php
// Cegah akses langsung ke file ini - hanya boleh melalui index.php
if (!defined('MAIN_ACCESS')) {
    header('Location: ../../index.php');
    exit();
}

hakAkses(['admin', 'kasir']);
?>

<script>
$(document).ready(function() {
    // Reset modal ketika ditutup hanya jika bukan dalam mode edit
    $('#hadiahModal').on('hidden.bs.modal', function() {
        // Hanya reset jika tombol tambah yang terlihat (mode add)
        if ($('[name="tambah"]').is(':visible')) {
            $(this).find('form')[0].reset();
            $('#preview_gambar').hide();
        }
        // Reset visibility buttons untuk keamanan
        $('[name="tambah"]').show();
        $('[name="ubah"]').hide();
    });
    
    // Tambahkan validasi sebelum submit form edit
    $('#hadiahModal form').on('submit', function(e) {
        if ($('[name="ubah"]').is(':visible')) {
            var id = $('[name="id"]').val();
            if (!id || id.trim() === '') {
                e.preventDefault();
                alert('Error: ID hadiah tidak ditemukan. Silakan tutup modal dan coba lagi.');
                return false;
            }
            console.log('Submitting edit for ID:', id);
        }
    });
});

function submit(x) {
    if (x == 'add') {
        $('#hadiahModal .modal-title').html('Tambah Hadiah');
        $('#hadiahModal form')[0].reset();
        $('#preview_gambar').hide();
        $('[name="tambah"]').show();
        $('[name="ubah"]').hide();
        $('[name="id"]').val(''); // Clear ID for add mode
    } else {
        $('#hadiahModal .modal-title').html('Edit Hadiah');
        $('[name="tambah"]').hide();
        $('[name="ubah"]').show();

        $.ajax({
            type: "POST",
            data: { id: x },
            url: '<?= base_url(); ?>process/view_hadiah.php',
            dataType: 'json',
            success: function(data) {
                console.log('Data loaded:', data); // Debug log
                $('[name="id"]').val(data.id_hadiah);
                $('[name="nama_hadiah"]').val(data.nama_hadiah);
                $('[name="poin_dibutuhkan"]').val(data.poin_dibutuhkan);
                $('[name="jumlah_tersedia"]').val(data.jumlah_tersedia);
                $('[name="masa_berlaku"]').val(data.masa_berlaku);
                $('[name="status_hadiah"]').val(data.status_hadiah);
                
                if (data.gambar_hadiah) {
                    $('#preview_gambar').attr('src', '<?= base_url(); ?>assets/img/hadiah/' + data.gambar_hadiah).show();
                } else {
                    $('#preview_gambar').hide();
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', error); // Debug log
                alert('Gagal memuat data hadiah: ' + error);
            }
        });
    }
}

function previewImage(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            $('#preview_gambar').attr('src', e.target.result).show();
        }
        reader.readAsDataURL(input.files[0]);
    }
}

function viewRedeemDetail(id_hadiah) {
    $.ajax({
        type: "POST",
        data: { id_hadiah: id_hadiah },
        url: '<?= base_url(); ?>process/view_redeem_detail.php',
        success: function(data) {
            $('#redeemDetailModal .modal-body').html(data);
            $('#redeemDetailModal').modal('show');
        },
        error: function() {
            alert('Gagal memuat detail redeem');
        }
    });
}
</script>

<!-- Begin Page Content -->
<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Hadiah Point</h1>
    </div>

    <!-- Statistik Hadiah -->
    <div class="row mb-4">
        <?php
        $stats_query = mysqli_query($con, "
            SELECT 
                COUNT(*) as total_hadiah,
                SUM(CASE WHEN status_hadiah = 'aktif' THEN 1 ELSE 0 END) as hadiah_aktif,
                SUM(jumlah_tersedia) as total_stok_hadiah
            FROM tb_hadiah
        ");
        $stats = mysqli_fetch_array($stats_query);
        
        $redeem_stats_query = mysqli_query($con, "
            SELECT COUNT(*) as total_redeem
            FROM tb_redeem
            WHERE status_redeem = 'selesai'
        ");
        $redeem_stats = mysqli_fetch_array($redeem_stats_query);
        
        $popular_hadiah_query = mysqli_query($con, "
            SELECT h.nama_hadiah, COUNT(r.id_redeem) as jumlah_redeem
            FROM tb_hadiah h
            LEFT JOIN tb_redeem r ON h.id_hadiah = r.id_hadiah AND r.status_redeem = 'selesai'
            GROUP BY h.id_hadiah
            ORDER BY jumlah_redeem DESC
            LIMIT 1
        ");
        $popular_hadiah = mysqli_fetch_array($popular_hadiah_query);
        ?>
        
        <div class="col-lg-3">
            <div class="card border-left-primary shadow">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Hadiah</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($stats['total_hadiah'], 0, ',', '.'); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-gift fa-2x text-gray-300"></i>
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
                                Hadiah Aktif</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($stats['hadiah_aktif'], 0, ',', '.'); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-circle fa-2x text-gray-300"></i>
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
                                Total Redeem</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($redeem_stats['total_redeem'], 0, ',', '.'); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-exchange-alt fa-2x text-gray-300"></i>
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
                                Hadiah Terpopuler</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= $popular_hadiah['nama_hadiah'] ?: 'Belum ada'; ?>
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

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <a href="#" class="btn btn-success btn-icon-split btn-sm" data-toggle="modal" data-target="#hadiahModal"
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
                            <th width="5">NO</th>
                            <th>NAMA HADIAH</th>
                            <th>GAMBAR</th>
                            <th>POINT</th>
                            <th>STOK</th>
                            <th>MASA BERLAKU</th>
                            <th>STATUS</th>
                            <th>REDEEM</th>
                            <th width="50">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $n = 1;
                        $query = mysqli_query($con, "SELECT * FROM tb_hadiah ORDER BY id_hadiah DESC") or die(mysqli_error($con));
                        while ($row = mysqli_fetch_array($query)):
                        ?>
                            <tr>
                                <td><?= $n++; ?></td>
                                <td><?= $row['nama_hadiah']; ?></td>
                                <td class="text-center">
                                    <?php if ($row['gambar_hadiah']): ?>
                                        <img src="<?= base_url(); ?>assets/img/hadiah/<?= $row['gambar_hadiah']; ?>" 
                                             class="img-thumbnail" style="width: 60px; height: 60px; object-fit: cover;">
                                    <?php else: ?>
                                        <div class="bg-light d-flex align-items-center justify-content-center" 
                                             style="width: 60px; height: 60px;">
                                            <i class="fas fa-gift text-muted"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><?= number_format($row['poin_dibutuhkan'], 0, ',', '.'); ?> poin</td>
                                <td><?= $row['jumlah_tersedia']; ?></td>
                                <td><?= date('d/m/Y', strtotime($row['masa_berlaku'])); ?></td>
                                <td>
                                    <?php if ($row['status_hadiah'] == 'aktif'): ?>
                                        <span class="badge badge-success">Aktif</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Tidak Aktif</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <button class="btn btn-sm btn-info" onclick="viewRedeemDetail(<?= $row['id_hadiah']; ?>)">
                                        <i class="fas fa-eye"></i> Detail
                                    </button>
                                </td>
                                <td>
                                    <div class="d-inline-flex p-2">
                                        <button class="btn btn-sm btn-circle btn-info mr-2" onclick="submit(<?= $row['id_hadiah']; ?>)" data-toggle="modal" data-target="#hadiahModal" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <a href="<?= base_url(); ?>/process/process_hadiah.php?act=<?= encrypt('delete'); ?>&id=<?= encrypt($row['id_hadiah']); ?>" 
                                           class="btn btn-sm btn-circle btn-danger btn-hapus" title="Hapus">
                                            <i class="fas fa-trash"></i>
                                        </a>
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

<!-- Modal Hadiah -->
<div class="modal fade" id="hadiahModal" tabindex="-1" role="dialog" aria-labelledby="hadiahModalLabel" aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form action="<?= base_url(); ?>process/process_hadiah.php" method="POST" enctype="multipart/form-data">
                <div class="modal-header">
                    <h5 class="modal-title" id="hadiahModalLabel">Tambah Hadiah</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id">
                    
                    <div class="row">
                        <div class="col-md-8">
                            <div class="form-group">
                                <label>Nama Hadiah <span class="text-danger">*</span></label>
                                <input type="text" name="nama_hadiah" class="form-control" required>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Poin Dibutuhkan <span class="text-danger">*</span></label>
                                        <input type="number" name="poin_dibutuhkan" class="form-control" min="1" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Jumlah Tersedia <span class="text-danger">*</span></label>
                                        <input type="number" name="jumlah_tersedia" class="form-control" min="0" required>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Masa Berlaku <span class="text-danger">*</span></label>
                                        <input type="date" name="masa_berlaku" class="form-control" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Status <span class="text-danger">*</span></label>
                                        <select name="status_hadiah" class="form-control" required>
                                            <option value="aktif">Aktif</option>
                                            <option value="nonaktif">Tidak Aktif</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Gambar Hadiah</label>
                                <input type="file" name="gambar_hadiah" class="form-control-file mb-2" accept="image/*" onchange="previewImage(this)">
                                <small class="text-muted">Format: JPG, PNG. Maksimal 2MB</small>
                                <div class="mt-2">
                                    <img id="preview_gambar" src="" class="img-thumbnail" style="max-width: 150px; max-height: 150px; display: none;">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" name="tambah" class="btn btn-success">
                        <i class="fas fa-save"></i> Simpan
                    </button>
                    <button type="submit" name="ubah" class="btn btn-primary" style="display: none;">
                        <i class="fas fa-edit"></i> Update
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Detail Redeem -->
<div class="modal fade" id="redeemDetailModal" tabindex="-1" role="dialog" aria-labelledby="redeemDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="redeemDetailModalLabel"><i class="fas fa-gift"></i> Detail Hadiah & Riwayat Redeem</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <!-- Content akan dimuat via AJAX -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
