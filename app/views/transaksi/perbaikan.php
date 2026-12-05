<?php
// Cegah akses langsung ke file ini - hanya boleh melalui index.php
if (!defined('MAIN_ACCESS')) {
    header('Location: ../../index.php');
    exit();
}

hakAkses(['admin', 'kasir']);
?>
<script>
// Format mata uang Rupiah
function formatRupiah(angka) {
    if (!angka || angka === 0 || isNaN(angka)) return '';
    return 'Rp. ' + parseInt(angka).toLocaleString('id-ID');
}

// Hitung total harga otomatis
function calculateTotal() {
    console.log('Calculate total called'); // Debug
    
    const hargaPerbaikan = parseInt($('#hargaPerbaikan').val()) || 0;
    const hargaSparepart = parseInt($('#hargaSparepart').val()) || 0;
    const total = hargaPerbaikan + hargaSparepart;
    
    console.log('Harga Perbaikan:', hargaPerbaikan); // Debug
    console.log('Harga Sparepart:', hargaSparepart); // Debug
    console.log('Total:', total); // Debug
    
    if (total > 0) {
        $('#total_harga').val(formatRupiah(total));
    } else {
        $('#total_harga').val('');
    }
}

// Attach event handlers - fungsi terpisah agar bisa dipanggil ulang
function attachEventHandlers() {
    console.log('Attaching event handlers...');
    
    // Remove existing handlers dulu untuk menghindari double binding
    $('#hargaPerbaikanView').off('input keyup blur focus');
    $('#hargaSparepartView').off('input keyup blur focus');
    $('#search_pelanggan').off('input change');
    $('#search_sparepart').off('input change');
    
    // Event handlers untuk input harga
    $('#hargaPerbaikanView').on('input keyup', function() {
        console.log('Harga perbaikan input changed:', $(this).val());
        updateHargaPerbaikan();
    });
    
    $('#hargaSparepartView').on('input keyup', function() {
        console.log('Harga sparepart input changed:', $(this).val());
        updateHargaSparepart();
    });
    
    // Event handler untuk search sparepart
    $('#search_sparepart').on('input change', function() {
        console.log('Sparepart search changed:', $(this).val());
        updateSparepartInfo();
    });
    
    // Event handler untuk search pelanggan
    $('#search_pelanggan').on('input change', function() {
        console.log('Pelanggan search changed:', $(this).val());
        updatePelangganInfo();
    });
    
    // Format saat blur
    $('#hargaPerbaikanView').on('blur', function() {
        let value = $('#hargaPerbaikan').val();
        if (value && value !== '0') {
            $(this).val(formatRupiah(parseInt(value)));
        }
    });
    
    $('#hargaSparepartView').on('blur', function() {
        let value = $('#hargaSparepart').val();
        if (value && value !== '0') {
            $(this).val(formatRupiah(parseInt(value)));
        }
    });
    
    // Show raw saat focus
    $('#hargaPerbaikanView').on('focus', function() {
        let value = $('#hargaPerbaikan').val();
        if (value && value !== '0') {
            $(this).val(value);
        }
    });
    
    $('#hargaSparepartView').on('focus', function() {
        let value = $('#hargaSparepart').val();
        if (value && value !== '0') {
            $(this).val(value);
        }
    });
    
    console.log('Event handlers attached successfully');
}

// Update harga perbaikan
function updateHargaPerbaikan() {
    let value = $('#hargaPerbaikanView').val().replace(/[^0-9]/g, '');
    $('#hargaPerbaikan').val(value || '0');
    calculateTotal();
}

// Update harga sparepart  
function updateHargaSparepart() {
    let value = $('#hargaSparepartView').val().replace(/[^0-9]/g, '');
    $('#hargaSparepart').val(value || '0');
    calculateTotal();
}

// Update sparepart info berdasarkan search input
function updateSparepartInfo() {
    const selectedValue = $('#search_sparepart').val();
    console.log('Selected sparepart name:', selectedValue);
    
    if (!selectedValue) {
        $('#hargaSparepart').val('0');
        $('#hargaSparepartView').val('');
        $('#nama_sparepart').val('');
        calculateTotal();
        return;
    }
    
    // Cari option yang sesuai di datalist
    const selectedOption = $('#sparepart_list option').filter(function() {
        return $(this).val() === selectedValue;
    });
    
    if (selectedOption.length > 0) {
        const sparepartId = selectedOption.attr('data-id');
        const sparepartHarga = selectedOption.attr('data-harga');
        const sparepartStok = selectedOption.attr('data-stok');
        const sparepartVendor = selectedOption.attr('data-vendor');
        
        console.log('Updating sparepart info:');
        console.log('- ID:', sparepartId);
        console.log('- Harga:', sparepartHarga);
        console.log('- Stok:', sparepartStok);
        console.log('- Vendor:', sparepartVendor);
        
        // Set nama sparepart ke hidden input
        $('#nama_sparepart').val(selectedValue);
        
        // Set harga sparepart otomatis
        $('#hargaSparepart').val(sparepartHarga);
        $('#hargaSparepartView').val(formatRupiah(parseInt(sparepartHarga)));
        
        // Trigger change event untuk memastikan update
        $('#hargaSparepartView').trigger('change');
        
        // Tampilkan info stok sebagai title/tooltip
        if (sparepartStok) {
            const stockInfo = `Stok tersedia: ${sparepartStok} unit`;
            const vendorInfo = sparepartVendor ? ` - Vendor: ${sparepartVendor}` : '';
            $('#search_sparepart').attr('title', stockInfo + vendorInfo);
        }
    } else {
        // Reset jika tidak ada yang cocok
        $('#hargaSparepart').val('0');
        $('#hargaSparepartView').val('');
        $('#nama_sparepart').val('');
        $('#search_sparepart').removeAttr('title');
    }
    
    // Hitung ulang total
    calculateTotal();
}

// Update pelanggan info
function updatePelangganInfo() {
    const selectedValue = $('#search_pelanggan').val();
    console.log('Selected pelanggan name:', selectedValue);
    
    if (!selectedValue) {
        $('#info_alamat').val('');
        $('#info_no_telp').val('');
        $('#id_pelanggan').val('');
        return;
    }
    
    // Cari option yang sesuai di datalist
    const selectedOption = $('#pelanggan_list option').filter(function() {
        return $(this).val() === selectedValue;
    });
    
    if (selectedOption.length > 0) {
        const pelangganId = selectedOption.attr('data-id');
        const alamat = selectedOption.attr('data-alamat') || '';
        const noTelp = selectedOption.attr('data-no-telp') || '';
        
        console.log('Updating pelanggan info:');
        console.log('- ID:', pelangganId);
        console.log('- Alamat:', alamat);
        console.log('- No Telp:', noTelp);
        
        $('#id_pelanggan').val(pelangganId);
        $('#info_alamat').val(alamat);
        $('#info_no_telp').val(noTelp);
        
        // Trigger change event untuk memastikan update
        $('#info_alamat').trigger('change');
        $('#info_no_telp').trigger('change');
    } else {
        // Reset jika tidak ada yang cocok
        $('#id_pelanggan').val('');
        $('#info_alamat').val('');
        $('#info_no_telp').val('');
    }
}

// Reset form ke kondisi default
function resetForm() {
    // Reset form utama
    $('form')[0].reset();
    
    // Reset nilai input harga tersembunyi
    $('#hargaPerbaikan, #hargaSparepart').val('');
    
    // Reset tampilan harga dan info
    $('#hargaPerbaikanView, #hargaSparepartView, #total_harga').val('');
    $('#info_alamat, #info_no_telp').val('');
    
    // Reset search input pelanggan
    $('#search_pelanggan').val('');
    $('#id_pelanggan').val('');
    
    // Reset search input sparepart
    $('#search_sparepart').val('').removeAttr('title');
    $('#nama_sparepart').val('');
    
    // Set nilai default
    $('#tanggal').val('<?= date('Y-m-d'); ?>');
    $('#id_karyawan').val('<?= $_SESSION['id'] ?>');
    
    // Reset status modal dan button visibility
    $('#perbaikanModal .modal-title').html('Tambah Reparasi');
    $('#ubah-perbaikan').hide();
    $('[name="ubah"]').hide();
    $('[name="tambah"]').show();
    
    // Reset placeholder dan state
    $('#merk_seri_hp').val('');
    $('#status_perbaikan').val('belum');
}

function submit(x) {
    if (x == 'add') {
        resetForm();
        // Re-attach event handlers setelah reset
        attachEventHandlers();
        
        // Tampilkan button tambah, sembunyikan button ubah
        $('[name="tambah"]').show();
        $('[name="ubah"]').hide();
        $('#ubah-perbaikan').hide();
    } else {
        $('#perbaikanModal .modal-title').html('Edit Reparasi');
        
        // Tampilkan button ubah, sembunyikan button tambah  
        $('[name="tambah"]').hide();
        $('[name="ubah"]').show();
        $('#ubah-perbaikan').show();

        $.ajax({
            url: '<?= base_url(); ?>process/view_perbaikan.php',
            type: 'POST',
            data: { id: x },
            dataType: 'json',
            success: function(data) {
                if (data.error) {
                    alert(data.error);
                    return;
                }

                // Isi data form
                $('[name="id"]').val(data.id_perbaikan);
                $('#tanggal').val(data.tanggal);
                $('#merk_seri_hp').val(data.merk_seri_hp);
                
                // Set nama sparepart - isi search input dan hidden input
                if (data.nama_sparepart) {
                    $('#search_sparepart').val(data.nama_sparepart);
                    $('#nama_sparepart').val(data.nama_sparepart);
                }
                
                $('#status_perbaikan').val(data.status_perbaikan);
                $('#id_karyawan').val(data.id_karyawan);

                // Isi nilai hidden dan tampilan harga
                $('#hargaPerbaikan').val(data.harga_perbaikan);
                $('#hargaPerbaikanView').val(formatRupiah(data.harga_perbaikan));
                $('#hargaSparepart').val(data.harga_sparepart);
                $('#hargaSparepartView').val(formatRupiah(data.harga_sparepart));

                // Set data pelanggan - cari nama berdasarkan ID
                $('#id_pelanggan').val(data.id_pelanggan);
                var pelangganOption = $('#pelanggan_list option').filter(function() {
                    return $(this).attr('data-id') === data.id_pelanggan;
                });
                
                if (pelangganOption.length > 0) {
                    $('#search_pelanggan').val(pelangganOption.val());
                    updatePelangganInfo();
                }

                // Hitung total
                calculateTotal();
                
                // Update sparepart info jika ada sparepart yang dipilih
                if (data.nama_sparepart) {
                    updateSparepartInfo();
                }
                
                // PENTING: Re-attach event handlers setelah load data
                attachEventHandlers();
            },
            error: function() {
                alert('Gagal memuat data perbaikan');
            }
        });
    }
}

$(document).ready(function() {
    // Attach initial event handlers
    attachEventHandlers();

    // Modal reset
    $('#perbaikanModal').on('hidden.bs.modal', function() {
        resetForm();
        // Re-attach event handlers setelah reset modal
        setTimeout(function() {
            attachEventHandlers();
        }, 100);
    });
    
    // Modal shown - pastikan event handlers aktif
    $('#perbaikanModal').on('shown.bs.modal', function() {
        attachEventHandlers();
        
        // Focus pada search pelanggan untuk tambah data baru
        setTimeout(function() {
            if (!$('[name="id"]').val()) {
                $('#search_pelanggan').focus();
            }
        }, 100);
    });
    
    // Init values
    $('#tanggal').val('<?= date('Y-m-d'); ?>');
    $('#id_karyawan').val('<?= $_SESSION['id'] ?>');
    
    console.log('Document ready - All event handlers initialized');
});
</script>

<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Reparasi / Perbaikan</h1>
    </div>

    <!-- Statistik Perbaikan -->
    <div class="row mb-4">
        <?php
        $stats_query = mysqli_query($con, "
            SELECT 
                COUNT(*) as total_perbaikan,
                SUM(CASE WHEN status_perbaikan = 'belum' THEN 1 ELSE 0 END) as belum_selesai,
                SUM(CASE WHEN status_perbaikan = 'selesai' THEN 1 ELSE 0 END) as selesai,
                SUM(CASE WHEN status_perbaikan = 'dibatalkan' THEN 1 ELSE 0 END) as dibatalkan,
                SUM(harga_perbaikan + harga_sparepart) as total_pendapatan
            FROM tb_perbaikan
        ");
        $stats = mysqli_fetch_array($stats_query);
        
        $today_stats_query = mysqli_query($con, "
            SELECT 
                COUNT(*) as perbaikan_hari_ini,
                SUM(harga_perbaikan + harga_sparepart) as pendapatan_hari_ini
            FROM tb_perbaikan
            WHERE DATE(tanggal) = CURDATE()
        ");
        $today_stats = mysqli_fetch_array($today_stats_query);
        ?>
        
        <div class="col-lg-3">
            <div class="card border-left-primary shadow">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Perbaikan</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($stats['total_perbaikan'], 0, ',', '.'); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-tools fa-2x text-gray-300"></i>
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
                                Dalam Proses</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($stats['belum_selesai'], 0, ',', '.'); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clock fa-2x text-gray-300"></i>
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
                                Total Pendapatan</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                Rp. <?= number_format($stats['total_pendapatan'], 0, ',', '.'); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-money-bill fa-2x text-gray-300"></i>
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
                                <?= number_format($today_stats['perbaikan_hari_ini'], 0, ',', '.'); ?> perbaikan
                            </div>
                            <!-- <div class="text-xs text-muted">
                                Rp. <?= number_format($today_stats['pendapatan_hari_ini'], 0, ',', '.'); ?>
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

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <?php if ($_SESSION['role'] == 'kasir'): ?>
                <a href="#perbaikanModal" class="btn btn-success btn-icon-split btn-sm" data-toggle="modal"
                    onclick="submit('add')">
                    <span class="icon text-white-50">
                        <i class="fas fa-plus"></i>
                    </span>
                    <span class="text">Tambah</span>
                </a>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="dataTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th width="5">NO</th>
                            <th>TANGGAL</th>
                            <th>MERK</th>
                            <th>BARANG</th>
                            <th>HARGA PERBAIKAN</th>
                            <th>HARGA BARANG</th>
                            <th>TOTAL HARGA</th>
                            <th>PEMILIK</th>
                            <th>ALAMAT</th>
                            <th>HP</th>
                            <th>STATUS</th>
                            <th>KASIR</th>
                            <th>AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $n = 1;
                        $query = mysqli_query($con, "
                            SELECT 
                                p.id_perbaikan,
                                p.tanggal,
                                p.merk_seri_hp,
                                p.nama_sparepart,
                                p.harga_sparepart,
                                p.harga_perbaikan,
                                (p.harga_perbaikan + p.harga_sparepart) AS total_harga,
                                p.status_perbaikan,
                                k.nama AS nama_kasir,
                                pel.nama AS nama_pelanggan,
                                pel.alamat,
                                pel.no_telp
                            FROM tb_perbaikan p 
                            JOIN tb_karyawan k ON p.id_karyawan = k.id_karyawan 
                            JOIN tb_pelanggan pel ON p.id_pelanggan = pel.id_pelanggan
                            ORDER BY p.status_perbaikan ASC, p.tanggal DESC, p.id_perbaikan DESC
                        ") or die(mysqli_error($con));

                        while ($row = mysqli_fetch_array($query)):
                        ?>
                            <tr>
                                <td><?= $n++; ?></td>
                                <td><?= date('d-m-Y', strtotime($row['tanggal'])); ?></td>
                                <td><?= $row['merk_seri_hp']; ?></td>
                                <td><?= $row['nama_sparepart'] ?: 'Tidak ada sparepart'; ?></td>
                                <td>Rp. <?= number_format($row['harga_perbaikan'], 0, ',', '.'); ?></td>
                                <td>Rp. <?= number_format($row['harga_sparepart'], 0, ',', '.'); ?></td>
                                <td><b>Rp. <?= number_format($row['total_harga'], 0, ',', '.'); ?></b></td>
                                <td><?= $row['nama_pelanggan']; ?></td>
                                <td><?= $row['alamat']; ?></td>
                                <td><?= $row['no_telp']; ?></td>
                                <td>
                                    <?php
                                    $st = $row['status_perbaikan'];
                                    $cls = $st === 'sudah_diambil' ? 'success' : ($st === 'dibatalkan' ? 'secondary' : ($st === 'siap_diambil' ? 'info' : 'warning'));
                                    ?>
                                    <span class="badge badge-<?= $cls; ?>"><?= htmlspecialchars(ucwords(str_replace('_', ' ', $st))); ?></span>
                                </td>
                                <td><?= $row['nama_kasir']; ?></td>
                                <td>
                                    <div class="d-inline-flex">
                                        <a href="?servis_detail&id=<?= (int)$row['id_perbaikan']; ?>" class="btn btn-sm btn-primary mr-1" title="Update Progress">
                                            <i class="fas fa-tasks"></i> Progress
                                        </a>
                                        <?php if ($_SESSION['role'] == 'kasir'): ?>
                                            <a href="#perbaikanModal" data-toggle="modal"
                                                onclick="submit(<?= $row['id_perbaikan']; ?>)"
                                                class="btn btn-sm btn-circle btn-info mr-1" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>

                                            <?php if ($row['status_perbaikan'] == 'belum'): ?>
                                                <a href="<?= base_url(); ?>process/process_perbaikan.php?act=<?= encrypt('selesai'); ?>&id=<?= encrypt($row['id_perbaikan']); ?>"
                                                    class="btn btn-sm btn-circle btn-success mr-1 selesai" title="Selesaikan"
                                                    onclick="return confirm('Yakin ingin menyelesaikan perbaikan ini?')">
                                                    <i class="fas fa-check"></i>
                                                </a>
                                            <?php endif; ?>
                                        <?php endif; ?>

                                        <a href="<?= base_url(); ?>process/struk_perbaikan.php?id_perbaikan=<?= $row['id_perbaikan']; ?>" target="_blank"
                                            class="btn btn-sm btn-circle btn-primary mr-1" title="Cetak Struk">
                                            <i class="fas fa-print"></i>
                                        </a>

                                        <?php if ($_SESSION['role'] == 'admin'): ?>
                                            <a href="<?= base_url(); ?>process/process_perbaikan.php?act=<?= encrypt('delete'); ?>&id=<?= encrypt($row['id_perbaikan']); ?>"
                                                class="btn btn-sm btn-circle btn-danger btn-hapus" title="Hapus"
                                                onclick="return confirm('Yakin ingin menghapus data perbaikan ini?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        <?php endif; ?>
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

<div class="modal fade" id="perbaikanModal" tabindex="-1" role="dialog" aria-labelledby="perbaikanModalLabel"
    aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form action="<?= base_url(); ?>process/process_perbaikan.php" method="post">
                <div class="modal-header">
                    <h5 class="modal-title" id="perbaikanModalLabel">Tambah Reparasi</h5>
                    <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="tanggal" class="required-field">Tanggal</label>
                                <input type="hidden" name="id">
                                <input type="date" class="form-control" id="tanggal" name="tanggal"
                                    value="<?= date('Y-m-d'); ?>" required>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="id_karyawan">Kasir</label>
                                <select name="id_karyawan" id="id_karyawan" class="form-control"
                                    <?= $_SESSION['role'] != 'admin' ? 'disabled' : ''; ?> required>
                                    <option value="">-- Pilih Kasir --</option>
                                    <?= list_kasir(); ?>
                                </select>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="merk_seri_hp" class="required-field">Merk/Seri HP</label>
                                <input type="text" class="form-control" id="merk_seri_hp" name="merk_seri_hp"
                                    placeholder="Contoh: iPhone 14 Pro, Samsung Galaxy S23" required>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="nama_sparepart">Nama Sparepart <small class="text-muted">(Opsional)</small></label>
                                
                                <!-- Search input dengan datalist -->
                                <input type="text" 
                                       class="form-control" 
                                       id="search_sparepart" 
                                       name="search_sparepart"
                                       placeholder="Ketik untuk mencari sparepart..."
                                       list="sparepart_list"
                                       autocomplete="off">
                                
                                <!-- Datalist untuk options -->
                                <datalist id="sparepart_list">
                                    <?php
                                    // Query yang menggabungkan stok berdasarkan nama barang (tidak peduli vendor)
                                    $sparepart = mysqli_query($con, "
                                        SELECT 
                                            MIN(b.id_barang) as id_barang,
                                            b.nama_barang,
                                            SUM(b.stok_barang) as total_stok,
                                            AVG(b.harga_jual) as avg_harga_jual
                                        FROM tb_barang b
                                        WHERE b.id_jenis = 1 
                                        AND b.stok_barang > 0
                                        GROUP BY b.nama_barang
                                        HAVING total_stok > 0
                                        ORDER BY b.nama_barang ASC
                                    ");
                                    while ($s = mysqli_fetch_array($sparepart)):
                                        $stok_info = $s['total_stok'] . ' unit';
                                        $harga_info = 'Rp. ' . number_format($s['avg_harga_jual'], 0, ',', '.');
                                        
                                        // Untuk kasir: hanya tampilkan nama, stok, dan harga (tanpa vendor)
                                        if ($_SESSION['role'] == 'kasir') {
                                            $display_text = $s['nama_barang'] . ' (' . $stok_info . ' - ' . $harga_info . ')';
                                        } else {
                                            // Untuk admin: tampilkan info vendor juga
                                            $vendor_query = mysqli_query($con, "
                                                SELECT DISTINCT v.nama_vendor 
                                                FROM tb_barang b2
                                                LEFT JOIN tb_vendor_barang vb ON b2.id_barang = vb.id_barang 
                                                LEFT JOIN tb_vendor v ON vb.id_vendor = v.id_vendor
                                                WHERE b2.nama_barang = '" . mysqli_real_escape_string($con, $s['nama_barang']) . "'
                                                AND v.nama_vendor IS NOT NULL
                                                ORDER BY v.nama_vendor
                                            ");
                                            $vendors = [];
                                            while ($v = mysqli_fetch_array($vendor_query)) {
                                                $vendors[] = $v['nama_vendor'];
                                            }
                                            $vendor_info = !empty($vendors) ? ' - ' . implode(', ', $vendors) : '';
                                            $display_text = $s['nama_barang'] . ' (' . $stok_info . ' - ' . $harga_info . ')' . $vendor_info;
                                        }
                                    ?>
                                        <option value="<?= htmlspecialchars($s['nama_barang']); ?>" 
                                                data-id="<?= $s['id_barang']; ?>"
                                                data-stok="<?= $s['total_stok']; ?>"
                                                data-harga="<?= $s['avg_harga_jual']; ?>"
                                                data-vendor="<?= $_SESSION['role'] == 'admin' ? htmlspecialchars(implode(', ', $vendors)) : ''; ?>">
                                            <?= htmlspecialchars($display_text); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </datalist>
                                
                                <!-- Hidden input untuk menyimpan nama sparepart yang dipilih -->
                                <input type="hidden" name="nama_sparepart" id="nama_sparepart">
                                
                                <small class="form-text text-muted">Ketik untuk mencari sparepart, harga akan otomatis terisi</small>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="hargaSparepartView">Harga Sparepart</label>
                                <input type="text" id="hargaSparepartView" class="form-control currency-input"
                                    placeholder="Masukkan harga sparepart (0 jika tidak ada)">
                                <input type="hidden" id="hargaSparepart" name="harga_sparepart" value="0">
                                <small class="form-text text-muted">Harga sparepart yang digunakan</small>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="hargaPerbaikanView" class="required-field">Harga Perbaikan/Jasa</label>
                                <input type="text" id="hargaPerbaikanView" class="form-control currency-input"
                                    placeholder="Masukkan biaya jasa perbaikan" required>
                                <input type="hidden" id="hargaPerbaikan" name="harga_perbaikan">
                                <small class="form-text text-muted">Biaya jasa service/perbaikan (tanpa sparepart)</small>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="total_harga">Total Harga</label>
                                <input type="text" class="form-control currency-input" id="total_harga" name="total_harga" readonly>
                                <small class="form-text text-muted">Harga Perbaikan + Harga Sparepart (otomatis)</small>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="id_pelanggan" class="required-field">Pelanggan</label>
                                
                                <!-- Search input dengan datalist -->
                                <input type="text" 
                                       class="form-control" 
                                       id="search_pelanggan" 
                                       name="search_pelanggan"
                                       placeholder="Ketik untuk mencari pelanggan..."
                                       list="pelanggan_list"
                                       autocomplete="off" 
                                       required>
                                
                                <!-- Datalist untuk options -->
                                <datalist id="pelanggan_list">
                                    <?php
                                    $pelanggan = mysqli_query($con, "SELECT id_pelanggan, nama, alamat, no_telp FROM tb_pelanggan ORDER BY nama ASC");
                                    while ($p = mysqli_fetch_array($pelanggan)):
                                    ?>
                                        <option value="<?= htmlspecialchars($p['nama']); ?>" 
                                                data-id="<?= $p['id_pelanggan']; ?>"
                                                data-alamat="<?= htmlspecialchars($p['alamat']); ?>"
                                                data-no-telp="<?= htmlspecialchars($p['no_telp']); ?>">
                                        </option>
                                    <?php endwhile; ?>
                                </datalist>
                                
                                <!-- Hidden input untuk menyimpan id yang dipilih -->
                                <input type="hidden" name="id_pelanggan" id="id_pelanggan" required>
                                
                                <small class="form-text text-muted">Data akan otomatis mengisi alamat dan no HP</small>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Alamat Pelanggan</label>
                                <textarea class="form-control" id="info_alamat" rows="2" readonly></textarea>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label>No HP Pelanggan</label>
                                <input type="text" class="form-control" id="info_no_telp" readonly>
                            </div>
                        </div>

                        <div id="ubah-perbaikan" class="col-md-6" style="display: none;">
                            <div class="form-group">
                                <label for="status_perbaikan">Status Perbaikan</label>
                                <select name="status_perbaikan" id="status_perbaikan" class="form-control">
                                    <option value='belum'>Belum Selesai</option>
                                    <option value='selesai'>Selesai</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <hr class="sidebar-divider">
                    <button class="btn btn-secondary" type="button" data-dismiss="modal">
                        <i class="fas fa-times"></i> Batal
                    </button>
                    <button class="btn btn-primary float-right" type="submit" name="tambah">
                        <i class="fas fa-save"></i> Tambah
                    </button>
                    <button class="btn btn-primary float-right" type="submit" name="ubah" style="display: none;">
                        <i class="fas fa-save"></i> Ubah
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Data untuk JavaScript -->
<script>
    // Data pelanggan dari PHP
    var pelangganData = [
        <?php
        $pelanggan = mysqli_query($con, "SELECT id_pelanggan, nama, alamat, no_telp FROM tb_pelanggan ORDER BY nama ASC") or die(mysqli_error($con));
        $items = [];
        while ($p = mysqli_fetch_array($pelanggan)) {
            $items[] = json_encode([
                'id' => $p['id_pelanggan'],
                'nama' => htmlspecialchars($p['nama']),
                'alamat' => htmlspecialchars($p['alamat']),
                'no_telp' => htmlspecialchars($p['no_telp'])
            ]);
        }
        echo implode(',', $items);
        ?>
    ];

    // Data sparepart dari PHP
    var sparepartData = [
        <?php
        // Query yang sama untuk JavaScript - menggabungkan stok berdasarkan nama barang
        $sparepart = mysqli_query($con, "
            SELECT 
                MIN(b.id_barang) as id_barang,
                b.nama_barang,
                SUM(b.stok_barang) as total_stok,
                AVG(b.harga_jual) as avg_harga_jual
            FROM tb_barang b
            WHERE b.id_jenis = 1 
            AND b.stok_barang > 0
            GROUP BY b.nama_barang
            HAVING total_stok > 0
            ORDER BY b.nama_barang ASC
        ") or die(mysqli_error($con));
        
        $sparepart_items = [];
        while ($s = mysqli_fetch_array($sparepart)) {
            // Untuk kasir: tidak perlu info vendor
            $vendor_info = '';
            if ($_SESSION['role'] == 'admin') {
                $vendor_query = mysqli_query($con, "
                    SELECT DISTINCT v.nama_vendor 
                    FROM tb_barang b2
                    LEFT JOIN tb_vendor_barang vb ON b2.id_barang = vb.id_barang 
                    LEFT JOIN tb_vendor v ON vb.id_vendor = v.id_vendor
                    WHERE b2.nama_barang = '" . mysqli_real_escape_string($con, $s['nama_barang']) . "'
                    AND v.nama_vendor IS NOT NULL
                    ORDER BY v.nama_vendor
                ");
                $vendors = [];
                while ($v = mysqli_fetch_array($vendor_query)) {
                    $vendors[] = $v['nama_vendor'];
                }
                $vendor_info = implode(', ', $vendors);
            }
            
            $sparepart_items[] = json_encode([
                'id' => $s['id_barang'],
                'nama' => htmlspecialchars($s['nama_barang']),
                'stok' => $s['total_stok'],
                'harga' => $s['avg_harga_jual'],
                'vendor' => htmlspecialchars($vendor_info)
            ]);
        }
        echo implode(',', $sparepart_items);
        ?>
    ];

    // Debug: Log data ke console
    console.log('Pelanggan Data:', pelangganData);
    console.log('Sparepart Data:', sparepartData);
</script>

<!-- Custom CSS untuk Search Input dan Form -->
<style>
    /* Style untuk search input - mirip halaman penjualan */
    #search_pelanggan, #search_sparepart {
        border: 1px solid #d1d3e2;
        border-radius: 0.35rem;
        font-size: 14px;
        color: #6e707e;
    }
    
    #search_pelanggan:focus, #search_sparepart:focus {
        border-color: #4e73df;
        outline: none;
        box-shadow: 0 0 0 0.2rem rgba(78, 115, 223, 0.25);
    }

    /* Style untuk placeholder search sparepart */
    #search_sparepart::placeholder {
        color: #a6a6a6;
        font-style: italic;
    }

    /* Style khusus untuk search sparepart */
    #search_sparepart[title] {
        border-color: #28a745;
        background-color: #f8fff9;
    }

    /* Style untuk sparepart select dengan info */
    #nama_sparepart {
        border: 1px solid #d1d3e2;
        border-radius: 0.35rem;
        font-size: 14px;
        color: #6e707e;
        background-color: #fff;
        background-image: none;
        transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
    }

    #nama_sparepart:focus {
        border-color: #4e73df;
        outline: 0;
        box-shadow: 0 0 0 0.2rem rgba(78, 115, 223, 0.25);
    }

    #nama_sparepart option {
        padding: 10px;
        background-color: #fff;
        color: #5a5c69;
    }

    #nama_sparepart option:hover {
        background-color: #f8f9fc;
    }
    
    /* Styling untuk option yang menunjukkan stok */
    #nama_sparepart option[data-stok="0"] {
        color: #e74a3b;
        font-style: italic;
    }
    
    #nama_sparepart option[data-stok]:not([data-stok=""]):not([data-stok="0"]) {
        color: #28a745;
    }

    /* Style untuk form input - konsisten dengan halaman penjualan */
    .form-control {
        border: 1px solid #d1d3e2;
        border-radius: 0.35rem;
        font-size: 14px;
        color: #6e707e;
        transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
    }

    .form-control:focus {
        border-color: #4e73df;
        outline: 0;
        box-shadow: 0 0 0 0.2rem rgba(78, 115, 223, 0.25);
    }

    /* Style untuk currency input */
    .currency-input {
        font-family: 'Nunito', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
        text-align: right;
        font-weight: 600;
    }

    /* Style untuk total harga - lebih menonjol */
    #total_harga {
        background-color: #f8f9fc;
        font-weight: bold;
        color: #5a5c69;
        border: 2px solid #e3e6f0;
        font-size: 1.1em;
    }

    /* Style untuk info pelanggan */
    #info_alamat, #info_no_telp {
        background-color: #f8f9fc;
        border-color: #e3e6f0;
        font-style: italic;
        color: #6c757d;
    }

    /* Style untuk badge status */
    .badge {
        font-size: 0.75em;
        padding: 0.375rem 0.75rem;
    }

    /* Style untuk button circles */
    .btn-circle {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    /* Style untuk table */
    .table td {
        vertical-align: middle;
    }

    /* Style untuk modal */
    .modal-lg {
        max-width: 900px;
    }

    /* Style untuk form text */
    .form-text.text-muted {
        font-size: 0.8em;
    }

    /* Style untuk required field indicator */
    .required-field::after {
        content: " *";
        color: #e74a3b;
        font-weight: bold;
    }

    /* Style untuk form group */
    .form-group {
        margin-bottom: 1rem;
    }

    .form-group label {
        font-weight: 700;
        color: #5a5c69;
        margin-bottom: 0.5rem;
    }

    /* Hover effect untuk input */
    .form-control:hover:not(:focus) {
        border-color: #a6b9f3;
    }

    /* Style untuk readonly input */
    .form-control[readonly] {
        background-color: #f8f9fc;
        opacity: 1;
    }

    /* Responsive adjustments */
    @media (max-width: 576px) {
        .modal-lg {
            max-width: 95%;
        }
        
        .currency-input {
            text-align: left;
        }
    }
    
    /* Animation untuk form elements */
    .form-control, .btn {
        transition: all 0.2s ease-in-out;
    }
    
    /* Button styles yang konsisten */
    .btn-primary {
        background-color: #4e73df;
        border-color: #4e73df;
    }
    
    .btn-primary:hover {
        background-color: #2e59d9;
        border-color: #2653d4;
    }
    
    .btn-secondary {
        background-color: #6c757d;
        border-color: #6c757d;
    }
    
    .btn-secondary:hover {
        background-color: #5a6268;
        border-color: #545b62;
    }
    
    /* Loading state untuk form */
    .form-control:disabled {
        background-color: #e9ecef;
        opacity: 1;
    }
    
    /* Custom placeholder styles */
    .form-control::placeholder {
        color: #a6a6a6;
        opacity: 1;
    }
    
    /* Focus ring untuk accessibility */
    .form-control:focus, .btn:focus {
        outline: none;
        box-shadow: 0 0 0 0.2rem rgba(78, 115, 223, 0.25);
    }
</style>