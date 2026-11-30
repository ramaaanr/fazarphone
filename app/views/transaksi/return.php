<?php
// Cegah akses langsung ke file ini - hanya boleh melalui index.php
if (!defined('MAIN_ACCESS')) {
    header('Location: ../../index.php');
    exit();
}

hakAkses(['admin', 'kasir']);
?>
<script>
function openAddModal() {
    $('#addReturnModal').modal('show');
    resetAddForm();
}

function openEditModal(id) {
    $('#editReturnModal').modal('show');
    loadEditData(id);
}

function resetAddForm() {
    $('#addForm')[0].reset();
    $('#add_vendor').prop('disabled', false);
    $('#add_barang').html('<option value="">Pilih vendor dulu</option>').prop('disabled', true);
    $('#add_tanggal_return').val(new Date().toISOString().split('T')[0]);
    $('#add_stok_info').html(`
        <div class="alert alert-secondary py-2 mb-0">
            <i class="fas fa-info-circle"></i> 
            Pilih barang terlebih dahulu untuk melihat stok
        </div>
    `);
}

function loadEditData(id) {
    $.ajax({
        type: "POST",
        data: { id: id },
        url: '../../process/view_return.php',
        dataType: 'json',
        success: function(data) {
            if (data.error) {
                alert('Error: ' + data.error);
                return;
            }
            $('#edit_id').val(data.id_return);
            $('#edit_vendor').val(data.id_vendor).prop('disabled', true);
            $('#edit_tanggal_return').val(data.tanggal_return).prop('readonly', true);
            $('#edit_alasan_return').val(data.alasan_return).prop('readonly', true);
            $('#edit_jumlah_return').val(data.jumlah_return).prop('readonly', true);
            
            loadEditBarang(data.id_vendor, data.id_barang);
        },
        error: function() {
            alert('Gagal memuat data return');
        }
    });
}

function loadEditBarang(vendorId, selectedBarangId) {
    $.ajax({
        type: "POST",
        data: { id_vendor: vendorId },
        url: '../../process/get_barang_by_vendor.php',
        dataType: 'json',
        success: function(data) {
            let options = '<option value="">Pilih barang</option>';
            if (data && Array.isArray(data) && data.length > 0) {
                $.each(data, function(index, item) {
                    let selected = (selectedBarangId == item.id_barang) ? 'selected' : '';
                    options += `<option value="${item.id_barang}" data-stok="${item.stok_barang}" ${selected}>
                        ${item.kode_barang} - ${item.nama_barang} (Stok: ${item.stok_barang})
                    </option>`;
                });
            }
            $('#edit_barang').html(options).prop('disabled', true);
        }
    });
}

function loadAddBarang(vendorId) {
    if (!vendorId) {
        $('#add_barang').html('<option value="">Pilih vendor dulu</option>').prop('disabled', true);
        $('#add_stok_info').html(`
            <div class="alert alert-secondary py-2 mb-0">
                <i class="fas fa-info-circle"></i> 
                Pilih barang terlebih dahulu untuk melihat stok
            </div>
        `);
        return;
    }

    $('#add_barang').html('<option value="">Loading barang...</option>').prop('disabled', true);
    
    $.ajax({
        type: "POST",
        data: { id_vendor: vendorId },
        url: '../../process/get_barang_by_vendor.php',
        dataType: 'json',
        success: function(data) {
            console.log('Response data:', data);
            let options = '<option value="">Pilih barang</option>';
            
            if (data && data.error) {
                $('#add_barang').html('<option value="">Error: ' + data.error + '</option>').prop('disabled', true);
                $('#add_stok_info').html(`
                    <div class="alert alert-danger py-2 mb-0">
                        <i class="fas fa-exclamation-triangle"></i> 
                        Error: ${data.error}
                    </div>
                `);
                return;
            }
            
            if (data && Array.isArray(data) && data.length > 0) {
                $.each(data, function(index, item) {
                    options += `<option value="${item.id_barang}" data-stok="${item.stok_barang}">
                        ${item.kode_barang} - ${item.nama_barang} (Stok: ${item.stok_barang})
                    </option>`;
                });
                $('#add_barang').html(options).prop('disabled', false);
                $('#add_stok_info').html(`
                    <div class="alert alert-success py-2 mb-0">
                        <i class="fas fa-check-circle"></i> 
                        Berhasil memuat ${data.length} barang dari vendor ini
                    </div>
                `);
            } else {
                $('#add_barang').html('<option value="">Tidak ada barang tersedia</option>').prop('disabled', true);
                $('#add_stok_info').html(`
                    <div class="alert alert-warning py-2 mb-0">
                        <i class="fas fa-exclamation-triangle"></i> 
                        Tidak ada barang tersedia untuk vendor ini
                    </div>
                `);
            }
        },
        error: function(xhr, status, error) {
            console.error('AJAX Error:', xhr.responseText);
            $('#add_barang').html('<option value="">Error loading data</option>').prop('disabled', true);
            $('#add_stok_info').html(`
                <div class="alert alert-danger py-2 mb-0">
                    <i class="fas fa-times-circle"></i> 
                    Gagal memuat data barang. Silakan coba lagi.
                </div>
            `);
        }
    });
}

$(document).ready(function() {
    // Add Modal Events
    $('#add_vendor').on('change', function() {
        const vendorId = $(this).val();
        console.log('Vendor selected:', vendorId);
        
        // Reset barang and info
        $('#add_barang').html('<option value="">Pilih vendor dulu</option>').prop('disabled', true);
        $('#add_stok_info').html(`
            <div class="alert alert-secondary py-2 mb-0">
                <i class="fas fa-info-circle"></i> 
                Pilih barang terlebih dahulu untuk melihat stok
            </div>
        `);
        $('#add_jumlah_return').removeAttr('max').val('').attr('placeholder', 'Jumlah return');
        
        if (vendorId && vendorId !== '') {
            loadAddBarang(vendorId);
        }
    });

    $('#add_barang').on('change', function() {
        const selectedOption = $(this).find('option:selected');
        const stok = selectedOption.data('stok');
        const barangValue = $(this).val();
        
        if (barangValue && barangValue !== '' && stok !== undefined) {
            $('#add_stok_info').html(`
                <div class="alert alert-info py-2 mt-2 mb-0">
                    <i class="fas fa-info-circle"></i> 
                    <strong>Stok Tersedia:</strong> ${stok} unit<br>
                    <small class="text-muted">Maksimal return yang dapat dilakukan: ${stok} unit</small>
                </div>
            `);
            $('#add_jumlah_return').attr('max', stok).attr('placeholder', `Maksimal ${stok} unit`);
        } else if (barangValue === '') {
            $('#add_stok_info').html(`
                <div class="alert alert-secondary py-2 mb-0">
                    <i class="fas fa-info-circle"></i> 
                    Pilih barang terlebih dahulu untuk melihat stok
                </div>
            `);
            $('#add_jumlah_return').removeAttr('max').attr('placeholder', 'Jumlah return');
        }
    });

    $('#add_jumlah_return').on('input', function() {
        const maxStok = parseInt($(this).attr('max'));
        const jumlahReturn = parseInt($(this).val());
        
        if (maxStok && jumlahReturn > maxStok) {
            $(this).val(maxStok);
            const selectedOption = $('#add_barang').find('option:selected');
            const stok = selectedOption.data('stok');
            $('#add_stok_info').html(`
                <div class="alert alert-warning py-2 mt-2 mb-0">
                    <i class="fas fa-exclamation-triangle"></i> 
                    <strong>Peringatan:</strong> Jumlah return otomatis disesuaikan ke maksimal ${maxStok} unit<br>
                    <small class="text-muted">Stok tersedia: ${stok} unit</small>
                </div>
            `);
        }
    });
});
</script>

<!-- Begin Page Content -->
<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Return Barang</h1>
    </div>

    <!-- Statistik Return -->
    <div class="row mb-4">
        <?php
        $stats_query = mysqli_query($con, "
            SELECT 
                COUNT(*) as total_return,
                SUM(jumlah_return) as total_barang_return,
                COUNT(DISTINCT id_vendor) as vendor_terlibat,
                COUNT(DISTINCT id_barang) as jenis_barang_return
            FROM tb_return
        ");
        $stats = mysqli_fetch_array($stats_query);
        
        $today_stats_query = mysqli_query($con, "
            SELECT 
                COUNT(*) as return_hari_ini,
                SUM(jumlah_return) as barang_return_hari_ini
            FROM tb_return
            WHERE DATE(tanggal_return) = CURDATE()
        ");
        $today_stats = mysqli_fetch_array($today_stats_query);
        ?>
        
        <div class="col-lg-3">
            <div class="card border-left-danger shadow">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                Total Return</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($stats['total_return'], 0, ',', '.'); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-undo fa-2x text-gray-300"></i>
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
                                Total Barang Return</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($stats['total_barang_return'], 0, ',', '.'); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-boxes fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3">
            <div class="card border-left-primary shadow">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Vendor Terlibat</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($stats['vendor_terlibat'], 0, ',', '.'); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-truck fa-2x text-gray-300"></i>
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
                                Hari Ini</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($today_stats['return_hari_ini'], 0, ',', '.'); ?> return
                            </div>
                            <!-- <div class="text-xs text-muted">
                                <?= number_format($today_stats['barang_return_hari_ini'], 0, ',', '.'); ?> barang
                            </div> -->
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-calendar-day fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Info Alert -->
    <div class="alert alert-info alert-dismissible fade show">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        <h6><i class="fas fa-info-circle"></i> Informasi Return Barang</h6>
        <div class="row">
            <div class="col-md-6">
                <p class="mb-0"><strong>Proses Return:</strong></p>
                <ul class="mb-0 mt-1">
                    <li>Pilih vendor terlebih dahulu</li>
                    <li>Pilih barang yang tersedia dari vendor</li>
                    <li>Stok akan otomatis berkurang setelah return</li>
                </ul>
            </div>
            <div class="col-md-6">
                <p class="mb-0"><strong>Catatan:</strong></p>
                <ul class="mb-0 mt-1">
                    <li>Hanya barang dengan stok tersedia yang bisa direturn</li>
                    <li>Jumlah return tidak boleh melebihi stok</li>
                    <li>Hapus return akan mengembalikan stok</li>
                </ul>
            </div>
        </div>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <a href="#" class="btn btn-success btn-icon-split btn-sm" onclick="openAddModal()">
                <span class="icon text-white-50">
                    <i class="fas fa-plus"></i>
                </span>
                <span class="text">Tambah Return</span>
            </a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="dataTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th width="20">NO</th>
                            <th>Kode Barang</th>
                            <th>Nama Barang</th>
                            <th>Vendor</th>
                            <th>Tanggal Return</th>
                            <th>Jumlah Return</th>
                            <th>Stok Sisa</th>
                            <th>Alasan Return</th>
                            <th width="80">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $n = 1;
                        $query = mysqli_query($con, "SELECT r.*, b.nama_barang, b.kode_barang, b.stok_barang, v.nama_vendor
    FROM tb_return AS r
    JOIN tb_barang AS b ON r.id_barang = b.id_barang
    JOIN tb_vendor AS v ON r.id_vendor = v.id_vendor
    ORDER BY r.id_return DESC") or die(mysqli_error($con));
                        while ($row = mysqli_fetch_array($query)):
                        ?>
                            <tr>
                                <td><?= $n++; ?></td>
                                <td><code><?= $row['kode_barang']; ?></code></td>
                                <td><?= $row['nama_barang']; ?></td>
                                <td><?= $row['nama_vendor']; ?></td>
                                <td><?= date('d/m/Y', strtotime($row['tanggal_return'])); ?></td>
                                <td><span class="badge badge-warning"><?= $row['jumlah_return']; ?> unit</span></td>
                                <td>
                                    <?php if ($row['stok_barang'] > 0): ?>
                                        <span class="badge badge-success"><?= $row['stok_barang']; ?> unit</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Habis</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-wrap" style="max-width: 200px;"><?= $row['alasan_return']; ?></td>
                                <td>
                                    <div class="d-inline-flex p-2">
                                        <a href="#" onclick="openEditModal(<?= $row['id_return']; ?>)"
                                            class="btn btn-sm btn-circle btn-info mr-2" title="Edit Return"><i class="fas fa-edit"></i></a>
                                        <a href="../../process/process_return.php?act=<?= encrypt('delete'); ?>&id=<?= encrypt($row['id_return']); ?>"
                                            class="btn btn-sm btn-circle btn-danger btn-hapus" title="Hapus Return"><i class="fas fa-trash"></i></a>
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

<!-- Modal Tambah Return -->
<div class="modal fade" id="addReturnModal" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form id="addForm" action="../../process/process_return.php" method="post">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Return Barang</h5>
                    <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>

                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Vendor <span class="text-danger">*</span></label>
                                <select id="add_vendor" name="id_vendor" class="form-control" required>
                                    <option value="">Pilih vendor</option>
                                    <?php 
                                    $vnd = mysqli_query($con, "SELECT * FROM tb_vendor ORDER BY nama_vendor ASC");
                                    while ($v = mysqli_fetch_assoc($vnd)): 
                                    ?>
                                        <option value="<?= $v['id_vendor']; ?>"><?= $v['nama_vendor']; ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Nama Barang <span class="text-danger">*</span></label>
                                <select id="add_barang" name="id_barang" class="form-control" required disabled>
                                    <option value="">Pilih vendor dulu</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Tanggal Return <span class="text-danger">*</span></label>
                                <input type="date" id="add_tanggal_return" class="form-control" name="tanggal_return" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Jumlah Return <span class="text-danger">*</span></label>
                                <input type="number" id="add_jumlah_return" class="form-control" name="jumlah_return" min="1" required>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Informasi Stok</label>
                                <div id="add_stok_info"></div>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Alasan Return <span class="text-danger">*</span></label>
                                <textarea name="alasan_return" cols="30" rows="4" class="form-control" 
                                          placeholder="Jelaskan alasan return barang..." required></textarea>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button class="btn btn-secondary" type="button" data-dismiss="modal">
                        <i class="fas fa-times"></i> Batal
                    </button>
                    <button class="btn btn-primary" type="submit" name="tambah">
                        <i class="fas fa-save"></i> Tambah Return
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Return -->
<div class="modal fade" id="editReturnModal" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form action="../../process/process_return.php" method="post">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Return Barang</h5>
                    <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>

                <div class="modal-body">
                    <input type="hidden" id="edit_id" name="id">
                    
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Vendor</label>
                                <select id="edit_vendor" name="id_vendor" class="form-control" disabled>
                                    <option value="">Loading...</option>
                                    <?php 
                                    $vnd = mysqli_query($con, "SELECT * FROM tb_vendor ORDER BY nama_vendor ASC");
                                    while ($v = mysqli_fetch_assoc($vnd)): 
                                    ?>
                                        <option value="<?= $v['id_vendor']; ?>"><?= $v['nama_vendor']; ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Nama Barang</label>
                                <select id="edit_barang" name="id_barang" class="form-control" disabled>
                                    <option value="">Loading...</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Tanggal Return</label>
                                <input type="date" id="edit_tanggal_return" class="form-control" name="tanggal_return" readonly>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Jumlah Return</label>
                                <input type="number" id="edit_jumlah_return" class="form-control" name="jumlah_return" readonly>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Alasan Return</label>
                                <textarea id="edit_alasan_return" name="alasan_return" cols="30" rows="4" class="form-control" readonly></textarea>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button class="btn btn-secondary" type="button" data-dismiss="modal">
                        <i class="fas fa-times"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
