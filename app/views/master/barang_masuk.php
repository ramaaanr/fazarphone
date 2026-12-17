<?php
// Cegah akses langsung ke file ini - hanya boleh melalui index.php
if (!defined('MAIN_ACCESS')) {
    header('Location: ../../index.php');
    exit();
}

hakAkses(['admin']);
include_once(__DIR__ . '/../../config/tagihan.php');
$tagihan_csrf = tagihan_csrf_token();

// Get current year for default kode pengadaan
$current_year = date('y'); // Last two digits of the year
// Query to count existing purchases for the current year
$purchase_count_query = mysqli_query($con, "SELECT COUNT(*) as total FROM tb_barang_masuk WHERE YEAR(tanggal) = '" . date('Y') . "'");
$purchase_count = mysqli_fetch_assoc($purchase_count_query)['total'] + 1; // Increment for the next purchase
$next_purchase_code = sprintf("%02d", $purchase_count); // Format as two digits
$default_bm_kode = "FZRPHONE-{$current_year}{$next_purchase_code}";
?>

<script>
    function submit(x) {
        if (x === 'add') {
            $('#barangMasukModal .modal-title').html('Tambah Pengadaan Barang');
            $('[name="id"]').val("");
            $('[name="id_vendor"]').val("");
            $('[name="tanggal"]').val("");

            // Generate kode pengadaan dynamically
            let selectedDate = $('[name="tanggal"]').val() || new Date().toISOString().split('T')[0];
            let year = selectedDate.slice(2, 4); // Get last two digits of year from selected date

            // Fetch purchase count for the selected year
            $.ajax({
                url: '<?= base_url(); ?>process/get_purchase_count.php',
                method: 'POST',
                data: {
                    year: selectedDate.slice(0, 4)
                },
                dataType: 'json',
                async: false,
                success: function(response) {
                    let purchaseCount = parseInt(response.count) + 1; // Increment for new purchase
                    let purchaseCode = purchaseCount.toString().padStart(2, '0'); // Format as two digits
                    $('[name="bm_kode"]').val(`FZRPHONE-${year}${purchaseCode}`);
                }
            });

            $('#listBarang').html('');
            $('[name="tambah"]').show();
            $('[name="ubah"]').hide();
            $('.tambah-barang-btn').show();

            // Reset semua input untuk mode add
            $('[name="bm_kode"]').attr('readonly', true); // Tetap readonly karena auto generate
            $('[name="id_vendor"]').attr('disabled', false);
            $('[name="tanggal"]').attr('readonly', false);

            // Tambahkan 1 baris input barang awal
            tambahBarang();

            // Update kode pengadaan when tanggal changes
            $('[name="tanggal"]').on('change', function() {
                let selectedDate = $(this).val();
                if (selectedDate) {
                    let year = selectedDate.slice(2, 4);
                    $.ajax({
                        url: '<?= base_url(); ?>process/get_purchase_count.php',
                        method: 'POST',
                        data: {
                            year: selectedDate.slice(0, 4)
                        },
                        dataType: 'json',
                        async: false,
                        success: function(response) {
                            let purchaseCount = parseInt(response.count) + 1;
                            let purchaseCode = purchaseCount.toString().padStart(2, '0');
                            $('[name="bm_kode"]').val(`FZRPHONE-${year}${purchaseCode}`);
                        }
                    });
                }
            });
        } else {
            $('#barangMasukModal .modal-title').html('Lihat Detail Pengadaan');
            $('[name="tambah"]').hide();
            $('[name="ubah"]').hide();
            $('.tambah-barang-btn').hide();

            $.ajax({
                type: "POST",
                data: {
                    id: x
                },
                url: '<?= base_url(); ?>process/view_barang_masuk.php',
                dataType: 'json',
                success: function(data) {
                    $('[name="id"]').val(data.id_barang_masuk);
                    $('[name="id_vendor"]').val(data.id_vendor);
                    $('[name="tanggal"]').val(data.tanggal);
                    $('[name="bm_kode"]').val(data.bm_kode);

                    // Disable semua input di header untuk mode view
                    $('[name="bm_kode"]').attr('readonly', true);
                    $('[name="id_vendor"]').attr('disabled', true);
                    $('[name="tanggal"]').attr('readonly', true);

                    // Tampilkan detail barang menggunakan format tambahBarang
                    $('#listBarang').html('');
                    data.detail.forEach(function(item) {
                        tambahBarang(
                            item.kode_barang || '',
                            item.nama_barang || '',
                            item.jumlah || '',
                            item.harga_beli || '',
                            item.harga_jual || '',
                            item.id_jenis || '',
                            item.point_barang || '',
                            item.deskripsi_barang || '',
                            true // Mode view
                        );
                    });
                }
            });
        }
    }

    function tambahBarang(kode_barang = '', nama_barang = '', jumlah = '', harga_beli = '', harga_jual = '', id_jenis = '', point = '', deskripsi = '', isViewMode = false) {
        let jenisOptions = '';
        let jenisSelected = id_jenis;
        // Dapatkan data jenis barang
        $.ajax({
            url: '<?= base_url(); ?>process/get_jenis_list.php',
            method: 'GET',
            async: false,
            success: function(response) {
                let jenisData = JSON.parse(response);
                jenisOptions = '<option value="">Pilih Jenis</option>';
                jenisData.forEach(function(jenis) {
                    jenisOptions += `<option value="${jenis.id}" data-nama="${jenis.nama_jenis}" ${jenis.id == jenisSelected ? 'selected' : ''}>${jenis.nama_jenis}</option>`;
                });
            }
        });

        let idx = $('#listBarang .card').length;
        let cardId = 'card-' + Date.now() + '-' + Math.random().toString(36).substr(2, 9); // Unique ID
        let kodeBarangValue = kode_barang;
        let kodeBarangReadonly = 'readonly';
        if (!isViewMode && !kode_barang) kodeBarangValue = '';

        $('#listBarang').append(`
        <div class="card mb-3" id="${cardId}">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0">Barang #${idx + 1}</h6>
                ${!isViewMode ? '<button type="button" class="btn btn-danger btn-sm" onclick="$(this).closest(\'.card\').remove(); updateBarangNumbers();"><i class="fas fa-trash"></i></button>' : ''}
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Kode Barang</label>
                            <input type="text" class="form-control kode-barang-input" name="kode_barang[]" value="${kodeBarangValue}" placeholder="Kode Barang" ${kodeBarangReadonly}>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Nama Barang</label>
                            <input type="text" class="form-control" name="nama_barang[]" value="${nama_barang}" placeholder="Nama Barang" ${isViewMode ? 'readonly' : 'required'}>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Jenis Barang</label>
                            <select class="form-control jenis-barang-select" name="id_jenis[]" ${isViewMode ? 'disabled' : 'required'}>${jenisOptions}</select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Jumlah Masuk</label>
                            <input type="number" class="form-control" name="jumlah[]" value="${jumlah}" placeholder="Jumlah" ${isViewMode ? 'readonly' : 'required'}>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Point per Item</label>
                            <input type="number" class="form-control point-input" name="point_barang[]" value="${point}" placeholder="Point" readonly>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Harga Beli per Item</label>
                            <input type="text" class="form-control harga-input" data-target="harga_beli" value="${harga_beli ? 'Rp. ' + new Intl.NumberFormat('id-ID').format(harga_beli) : ''}" placeholder="Harga Beli" ${isViewMode ? 'readonly' : 'required'}>
                            <input type="hidden" name="harga_beli[]" value="${harga_beli}">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Harga Jual per Item</label>
                            <input type="text" class="form-control harga-input" data-target="harga_jual" value="${harga_jual ? 'Rp. ' + new Intl.NumberFormat('id-ID').format(harga_jual) : ''}" placeholder="Harga Jual" ${isViewMode ? 'readonly' : 'required'}>
                            <input type="hidden" name="harga_jual[]" value="${harga_jual}">
                        </div>
                    </div>
                    ${!isViewMode ? `
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Masa Garansi (Bulan)</label>
                            <input type="number" class="form-control" name="masa_garansi_bulan[]" min="0" value="0" placeholder="0 = tanpa garansi">
                        </div>
                    </div>` : ''}
                    <div class="col-md-12">
                        <div class="form-group">
                            <label>Deskripsi Barang</label>
                            <textarea class="form-control" name="deskripsi_barang[]" rows="2" placeholder="Deskripsi barang" ${isViewMode ? 'readonly' : 'required'}>${deskripsi}</textarea>
                        </div>
                    </div>
                    ${!isViewMode ? `
                    <div class="col-md-12">
                        <div class="form-check mb-2">
                            <input type="checkbox" class="form-check-input imei-toggle" id="imei_chk_${cardId}">
                            <label class="form-check-label" for="imei_chk_${cardId}">Barang berserial / HP (isi IMEI &amp; serial per unit)</label>
                        </div>
                        <div class="imei-section" id="imei_section_${cardId}" style="display:none">
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered align-middle imei-grid">
                                    <thead>
                                        <tr>
                                            <th style="width:2.5rem">#</th>
                                            <th>IMEI 1 <span class="text-danger">*</span></th>
                                            <th>IMEI 2 <small class="text-muted">(opsional)</small></th>
                                            <th>Serial Number <small class="text-muted">(opsional)</small></th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                            <div class="small imei-feedback"></div>
                        </div>
                        <input type="hidden" class="imei-count-input" name="imei_count[]" value="0">
                    </div>` : ''}
                </div>
            </div>
        </div>
    `);

        // Event: generate kode barang otomatis saat jenis barang dipilih (hanya add mode)
        if (!isViewMode) {
            let $currentCard = $('#' + cardId);
            let $jenisSelect = $currentCard.find('.jenis-barang-select');
            let $kodeInput = $currentCard.find('.kode-barang-input');

            // Hapus event listener yang ada sebelumnya untuk menghindari duplikasi
            $jenisSelect.off('change.generateKode');

            $jenisSelect.on('change.generateKode', function() {
                let $thisCard = $(this).closest('.card');
                let $thisKodeInput = $thisCard.find('.kode-barang-input');
                let jenisNama = $(this).find('option:selected').data('nama');

                if (jenisNama) {
                    // Tambahkan timestamp untuk memastikan kode unik
                    $.ajax({
                        url: '<?= base_url(); ?>process/get_kode_barang_otomatis.php',
                        method: 'POST',
                        data: {
                            jenis: jenisNama,
                            timestamp: Date.now() // Untuk memastikan request unik
                        },
                        dataType: 'json',
                        success: function(res) {
                            if (res.success) {
                                $thisKodeInput.val(res.kode);
                            } else {
                                // Fallback: generate kode manual jika AJAX gagal
                                let randomSuffix = Math.floor(Math.random() * 9999).toString().padStart(4, '0');
                                let prefix = jenisNama === 'Handphone' ? 'HDP' :
                                    jenisNama === 'Laptop' ? 'LPT' :
                                    jenisNama === 'Aksesoris' ? 'AKS' : 'SPT';
                                $thisKodeInput.val(prefix + '-' + randomSuffix);
                            }
                        },
                        error: function() {
                            // Fallback: generate kode manual jika AJAX error
                            let randomSuffix = Math.floor(Math.random() * 9999).toString().padStart(4, '0');
                            let prefix = jenisNama === 'Handphone' ? 'HDP' :
                                jenisNama === 'Laptop' ? 'LPT' :
                                jenisNama === 'Aksesoris' ? 'AKS' : 'SPT';
                            $thisKodeInput.val(prefix + '-' + randomSuffix);
                        }
                    });
                } else {
                    $thisKodeInput.val('');
                }
            });

            // Event: grid IMEI reaktif terhadap toggle berserial & perubahan qty
            $currentCard.find('.imei-toggle').on('change', function() {
                let $sec = $currentCard.find('.imei-section');
                if ($(this).is(':checked')) {
                    $sec.show();
                } else {
                    $sec.hide();
                }
                syncImeiRows($currentCard);
            });
            $currentCard.find('input[name="jumlah[]"]').on('input change', function() {
                syncImeiRows($currentCard);
            });
        }
        // Re-attach currency formatter dan point calculator
        if (!isViewMode) {
            attachCurrencyFormatter();
        }
    }

    // ===== Helper grid IMEI =====
    function luhnValid(s) {
        if (!/^\d{15}$/.test(s)) return false;
        let t = 0;
        for (let i = 0; i < 14; i++) {
            let d = parseInt(s[i], 10);
            if (i % 2 === 1) {
                d *= 2;
                if (d > 9) d -= 9;
            }
            t += d;
        }
        return (10 - t % 10) % 10 === parseInt(s[14], 10);
    }

    function imeiRowHtml(no) {
        return `<tr>
            <td class="text-center imei-no">${no + 1}</td>
            <td><input type="text" name="imei1[]" class="form-control form-control-sm imei-1" maxlength="15" inputmode="numeric" placeholder="15 digit" autocomplete="off"></td>
            <td><input type="text" name="imei2[]" class="form-control form-control-sm imei-2" maxlength="15" inputmode="numeric" placeholder="opsional" autocomplete="off"></td>
            <td><input type="text" name="serial[]" class="form-control form-control-sm serial-input" placeholder="opsional" autocomplete="off"></td>
        </tr>`;
    }

    function syncImeiRows($card) {
        let $sec = $card.find('.imei-section');
        let $count = $card.find('.imei-count-input');
        if ($sec.length === 0 || !$sec.is(':visible')) {
            $count.val(0);
            return;
        }
        let qty = parseInt($card.find('input[name="jumlah[]"]').val(), 10) || 0;
        let $tbody = $card.find('.imei-grid tbody');
        let rows = $tbody.find('tr').length;
        if (qty > rows) {
            for (let r = rows; r < qty; r++) $tbody.append(imeiRowHtml(r));
        } else if (qty < rows) {
            $tbody.find('tr').slice(qty).remove();
        }
        $tbody.find('tr').each(function(i) {
            $(this).find('.imei-no').text(i + 1);
        });
        $count.val(qty);
        updateImeiFeedback($card);
    }

    function updateImeiFeedback($card) {
        let $fb = $card.find('.imei-feedback');
        if ($fb.length === 0 || !$card.find('.imei-section').is(':visible')) return;
        let invalid = 0,
            filled = 0,
            total = 0;
        $card.find('.imei-grid tbody tr').each(function() {
            total++;
            let v1 = $(this).find('.imei-1').val() || '';
            let v2 = $(this).find('.imei-2').val() || '';
            if (v1) filled++;
            if (!luhnValid(v1)) invalid++;
            if (v2 && !luhnValid(v2)) invalid++;
        });
        if (total === 0) {
            $fb.text('');
            return;
        }
        if (invalid > 0) {
            $fb.html('<span class="text-danger"><i class="fas fa-exclamation-circle"></i> ' + invalid + ' IMEI belum valid (wajib 15 digit & checksum Luhn benar).</span>');
        } else {
            $fb.html('<span class="text-success"><i class="fas fa-check-circle"></i> Semua IMEI (' + filled + '/' + total + ' terisi) lolos checksum Luhn.</span>');
        }
    }

    // Validasi live (oninput): bersihkan non-digit & cek Luhn untuk IMEI 1/2.
    // Delegasi di document agar tetap aktif untuk baris yang dibuat dinamis.
    $(document).on('input', '.imei-1, .imei-2', function() {
        let $el = $(this);
        let v = this.value.replace(/\D/g, '');
        this.value = v;
        let optional = $el.hasClass('imei-2');
        let ok = (v === '' && optional) || luhnValid(v);
        $el.toggleClass('is-invalid', !ok);
        $el.toggleClass('is-valid', ok && v !== '');
        updateImeiFeedback($el.closest('.card'));
    });

    function updateBarangNumbers() {
        $('#listBarang .card').each(function(index) {
            $(this).find('.card-header h6').text('Barang #' + (index + 1));
        });
    }

    function attachCurrencyFormatter() {
        // Hapus event listener yang ada sebelumnya untuk menghindari duplikasi
        $('.harga-input:not([data-listener-attached])').each(function() {
            $(this).attr('data-listener-attached', 'true');

            $(this).on('input', function() {
                let value = this.value.replace(/[^0-9]/g, '');
                let hiddenInput = $(this).siblings('input[type="hidden"]');
                let card = $(this).closest('.card');
                let pointInput = card.find('.point-input');

                if (value && $(this).data('target') === 'harga_jual') {
                    // Calculate points: 1 point per 100,000 IDR based on harga_jual
                    let points = Math.floor(value / 100000);
                    pointInput.val(points);
                } else if ($(this).data('target') === 'harga_jual') {
                    pointInput.val('');
                }

                if (value) {
                    this.value = `Rp. ${new Intl.NumberFormat('id-ID').format(value)}`;
                    hiddenInput.val(value);
                } else {
                    this.value = '';
                    hiddenInput.val('');
                }
            }).on('focus', function() {
                let hiddenInput = $(this).siblings('input[type="hidden"]');
                this.value = hiddenInput.val();
            }).on('blur', function() {
                let hiddenInput = $(this).siblings('input[type="hidden"]');
                let value = hiddenInput.val();
                if (value) {
                    this.value = `Rp. ${new Intl.NumberFormat('id-ID').format(value)}`;
                }
            });
        });
    }
</script>

<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Pengadaan Barang</h1>
    </div>

    <!-- Statistik Pengadaan Barang -->
    <div class="row mb-4">
        <?php
        $stats_query = mysqli_query($con, "
            SELECT 
                COUNT(*) as total_pengadaan,
                SUM(total_harga) as total_nilai_pengadaan,
                COUNT(DISTINCT id_vendor) as vendor_terlibat,
                AVG(total_harga) as rata_rata_nilai_pengadaan
            FROM tb_barang_masuk
        ");
        $stats = mysqli_fetch_array($stats_query);

        $monthly_query = mysqli_query($con, "
            SELECT 
                COUNT(*) as pengadaan_bulan_ini,
                SUM(total_harga) as nilai_bulan_ini
            FROM tb_barang_masuk
            WHERE MONTH(tanggal) = MONTH(CURDATE()) AND YEAR(tanggal) = YEAR(CURDATE())
        ");
        $monthly = mysqli_fetch_array($monthly_query);

        $latest_query = mysqli_query($con, "
            SELECT bm.*, v.nama_vendor
            FROM tb_barang_masuk bm
            JOIN tb_vendor v ON bm.id_vendor = v.id_vendor
            ORDER BY bm.tanggal DESC
            LIMIT 1
        ");
        $latest = mysqli_fetch_array($latest_query);
        ?>

        <div class="col-lg-3">
            <div class="card border-left-primary shadow">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Pengadaan</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($stats['total_pengadaan'], 0, ',', '.'); ?>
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
            <div class="card border-left-success shadow">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Total Nilai Pengadaan</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                Rp. <?= number_format($stats['total_nilai_pengadaan'], 0, ',', '.'); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-dollar-sign fa-2x text-gray-300"></i>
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
                                Bulan Ini</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($monthly['pengadaan_bulan_ini'], 0, ',', '.'); ?> pengadaan
                            </div>
                            <!-- <div class="text-xs text-muted">
                                Rp. <?= number_format($monthly['nilai_bulan_ini'], 0, ',', '.'); ?>
                            </div> -->
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-calendar-day fa-2x text-gray-300"></i>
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
                                Pengadaan Terakhir</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= $latest['nama_vendor'] ?: 'Belum ada'; ?>
                            </div>
                            <!-- <div class="text-xs text-muted">
                                <?= $latest ? date('d/m/Y', strtotime($latest['tanggal'])) : 'Belum ada'; ?>
                            </div> -->
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clock fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Info Alert -->
    <div class="alert alert-info alert-dismissible fade show">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        <h6><i class="fas fa-info-circle"></i> Flow Pengadaan Barang</h6>
        <p class="mb-0">Halaman ini digunakan untuk mencatat pengadaan barang baru dari vendor. Setiap pengadaan akan otomatis:</p>
        <ul class="mb-1 mt-2">
            <li>Menambahkan barang baru ke sistem inventory</li>
            <li>Mencatat hubungan vendor-barang</li>
            <li>Membuat record pengeluaran otomatis</li>
        </ul>
        <div class="alert alert-warning mt-2 mb-0" style="background-color: #fff3cd; border-color: #ffeaa7;">
            <strong><i class="fas fa-exclamation-triangle"></i> Peringatan Hapus Pengadaan:</strong><br>
            <small>Menghapus pengadaan akan menghapus <strong>semua barang terkait dari sistem inventory</strong>. Pengadaan hanya dapat dihapus jika barang belum pernah terjual.</small>
        </div>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <a href="#" class="btn btn-success btn-sm" data-toggle="modal" data-target="#barangMasukModal" onclick="submit('add')">
                <i class="fas fa-plus"></i> Pengadaan Baru
            </a>
        </div>
        <div class="card-body">
            <table class="table table-bordered table-hover">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode Pengadaan</th>
                        <th>Vendor</th>
                        <th>Total Barang</th>
                        <th>Total Harga</th>
                        <th>Tanggal</th>
                        <th>Metode</th>
                        <th>Jatuh Tempo</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $no = 1;
                    $query = mysqli_query($con, "SELECT bm.*, v.nama_vendor 
                        FROM tb_barang_masuk bm
                        LEFT JOIN tb_vendor v ON v.id_vendor = bm.id_vendor
                        ORDER BY bm.id_barang_masuk DESC");

                    while ($row = mysqli_fetch_assoc($query)):
                        $barangCount = mysqli_fetch_assoc(mysqli_query($con, "SELECT COUNT(*) as total FROM tb_bm_detail WHERE id_barang_masuk = {$row['id_barang_masuk']}"))['total'];
                    ?>
                        <tr>
                            <td><?= $no++; ?></td>
                            <td><?= $row['bm_kode']; ?></td>
                            <td><?= $row['nama_vendor']; ?></td>
                            <td><?= $barangCount; ?> item</td>
                            <td>Rp. <?= number_format($row['total_harga'], 0, ',', '.'); ?></td>
                            <td><?= date('d/m/Y', strtotime($row['tanggal'])); ?></td>
                            <td><?= htmlspecialchars($row['metode_bayar'] ?? 'tunai'); ?></td>
                            <td><?= htmlspecialchars($row['jatuh_tempo'] ?? '-'); ?></td>
                            <td>
                                <a href="#barangMasukModal" data-toggle="modal" onclick="submit(<?= $row['id_barang_masuk']; ?>)" class="btn btn-sm btn-info" title="Lihat Detail"><i class="fas fa-eye"></i></a>
                                <a href="<?= base_url(); ?>process/process_barang_masuk.php?act=<?= encrypt('delete'); ?>&id=<?= encrypt($row['id_barang_masuk']); ?>" class="btn btn-sm btn-danger btn-hapus" title="Hapus Pengadaan"><i class="fas fa-trash"></i></a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Pengadaan -->
<div class="modal fade" id="barangMasukModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-xl">
        <form method="post" action="<?= base_url(); ?>process/process_barang_masuk.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($tagihan_csrf); ?>">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"></h5>
                    <button type="button" class="close" data-dismiss="modal"><span>×</span></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id">

                    <!-- Info Pengadaan -->
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Kode Pengadaan</label>
                                <input type="text" name="bm_kode" class="form-control" value="<?= $default_bm_kode; ?>" readonly>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Vendor</label>
                                <select name="id_vendor" class="form-control" required>
                                    <option value="">Pilih Vendor</option>
                                    <?php $vnd = mysqli_query($con, "SELECT * FROM tb_vendor ORDER BY nama_vendor");
                                    while ($v = mysqli_fetch_assoc($vnd)): ?>
                                        <option value="<?= $v['id_vendor']; ?>"><?= $v['nama_vendor']; ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Tanggal Pengadaan</label>
                                <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d'); ?>" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Metode Pembayaran Vendor</label>
                                <select name="metode_bayar" id="metode_bayar_bm" class="form-control" required>
                                    <option value="tunai">Tunai</option>
                                    <option value="tempo">Tempo / Hutang</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4" id="wrap_jatuh_tempo_bm" style="display:none;">
                            <div class="form-group">
                                <label>Jatuh Tempo</label>
                                <input type="date" name="jatuh_tempo" id="jatuh_tempo_bm" class="form-control">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Gudang Tujuan</label>
                                <select name="id_gudang" class="form-control" required>
                                    <?php $gdg = mysqli_query($con, "SELECT id_gudang, nama FROM tb_gudang WHERE aktif = 1 ORDER BY id_gudang ASC");
                                    while ($g = mysqli_fetch_assoc($gdg)): ?>
                                        <option value="<?= (int)$g['id_gudang']; ?>" <?= (int)$g['id_gudang'] === 1 ? 'selected' : ''; ?>><?= htmlspecialchars($g['nama']); ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <hr>

                    <!-- Daftar Barang -->
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <label class="mb-0"><strong>Daftar Barang yang Diadakan</strong></label>
                        <button type="button" onclick="tambahBarang()" class="btn btn-sm btn-secondary tambah-barang-btn"><i class="fas fa-plus"></i> Tambah Barang</button>
                    </div>

                    <div id="listBarang"></div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" type="button" data-dismiss="modal">Tutup</button>
                    <button class="btn btn-primary" type="submit" name="tambah">Simpan Pengadaan</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    $(document).ready(function() {
        // Override submit function untuk menampilkan detail view
        window.originalSubmit = window.submit;
        window.submit = function(x) {
            if (x !== 'add') {
                // Mode view - tampilkan detail di listBarang
                $('#listBarang').show();
                $('.modal-footer button[name="tambah"]').hide();
                $('.tambah-barang-btn').hide();
            } else {
                // Mode add - tampilkan form dan reset semua field
                $('#listBarang').show();
                $('.modal-footer button[name="tambah"]').show();
                $('.tambah-barang-btn').show();

                // Reset form fields untuk mode add
                $('#barangMasukModal').on('shown.bs.modal', function() {
                    if (x === 'add') {
                        $('[name="bm_kode"]').attr('readonly', true);
                        $('[name="id_vendor"]').attr('disabled', false);
                        $('[name="tanggal"]').attr('readonly', false);
                    }
                });
            }

            // Panggil fungsi submit asli
            window.originalSubmit(x);
        };

        // Reset form ketika modal ditutup
        $('#barangMasukModal').on('hidden.bs.modal', function() {
            // Reset readonly/disabled attributes
            $('[name="bm_kode"]').attr('readonly', true);
            $('[name="id_vendor"]').attr('disabled', false);
            $('[name="tanggal"]').attr('readonly', false);

            // Clear all form fields
            $(this).find('form')[0].reset();

            // Clear list barang
            $('#listBarang').html('');

            // Remove all event listeners untuk mencegah duplikasi
            $('[name="tanggal"]').off('change');
        });

        // Validasi form sebelum submit
        $('form').on('submit', function(e) {
            let kodeBarang = [];
            let hasEmpty = false;

            $('input[name="kode_barang[]"]').each(function() {
                let kode = $(this).val().trim();
                if (!kode) {
                    hasEmpty = true;
                    return false;
                }
                kodeBarang.push(kode);
            });

            if (hasEmpty) {
                e.preventDefault();
                alert('Ada kode barang yang kosong. Pastikan semua jenis barang sudah dipilih.');
                return false;
            }

            // Check duplicates
            let duplicates = kodeBarang.filter((item, index) => kodeBarang.indexOf(item) !== index);
            if (duplicates.length > 0) {
                e.preventDefault();
                alert('Ada kode barang yang duplikat: ' + duplicates.join(', ') + '\nSilakan refresh halaman dan input ulang.');
                return false;
            }

            // Validasi IMEI sebelum submit (server tetap memvalidasi ulang)
            let imeiInvalid = 0,
                imeiEmpty = 0;
            $('.imei-section:visible').each(function() {
                $(this).find('tbody tr').each(function() {
                    let v1 = $(this).find('.imei-1').val() || '';
                    let v2 = $(this).find('.imei-2').val() || '';
                    if (!v1) imeiEmpty++;
                    else if (!luhnValid(v1)) imeiInvalid++;
                    if (v2 && !luhnValid(v2)) imeiInvalid++;
                });
            });
            if (imeiEmpty > 0 || imeiInvalid > 0) {
                e.preventDefault();
                alert('Periksa kolom IMEI: ' + (imeiEmpty > 0 ? imeiEmpty + ' IMEI 1 masih kosong. ' : '') + (imeiInvalid > 0 ? imeiInvalid + ' IMEI tidak valid (harus 15 digit & checksum Luhn benar).' : ''));
                return false;
            }
        });

        // Konfirmasi hapus pengadaan
        $('.btn-hapus').click(function(e) {
            e.preventDefault();
            var href = $(this).attr('href');

            Swal.fire({
                title: 'Konfirmasi Hapus Pengadaan',
                text: 'Apakah Anda yakin ingin menghapus data pengadaan ini? Semua barang yang terkait juga akan dihapus dari sistem inventory. Aksi ini tidak dapat dibatalkan!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = href;
                }
            });
        });
    });
</script>
<script>
    $(function() {
        function updateHutangFields() {
            var tempo = $('#metode_bayar_bm').val() === 'tempo';
            $('#wrap_jatuh_tempo_bm').toggle(tempo);
            $('#jatuh_tempo_bm').prop('required', tempo);
            if (!tempo) $('#jatuh_tempo_bm').val('');
        }
        $(document).on('change', '#metode_bayar_bm', updateHutangFields);
        $('#barangMasukModal').on('show.bs.modal', updateHutangFields);
        $('#barangMasukModal').on('hidden.bs.modal', function() {
            $('#metode_bayar_bm').val('tunai');
            $('#jatuh_tempo_bm').val('').prop('required', false);
            updateHutangFields();
        });
    });
</script>
