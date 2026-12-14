<?php
// Cegah akses langsung ke file ini - hanya boleh melalui index.php
if (!defined('MAIN_ACCESS')) {
    header('Location: ../../index.php');
    exit();
}

hakAkses(['admin', 'kasir']);
include_once(__DIR__ . '/../../config/tagihan.php');
$tagihan_csrf = tagihan_csrf_token();
?>
<script>
    function submit(x) {
        if (x == 'add') {
            $('#penjualanModal .modal-title').html('Tambah Penjualan');

            // Generate kode transaksi baru
            $.ajax({
                type: "POST",
                url: "<?= base_url(); ?>process/get_kode_transaksi.php",
                dataType: "json",
                success: function(response) {
                    $('[name="kode_transaksi"]').val(response.kode_transaksi);
                }
            });

            // Set tanggal default ke hari ini
            $('[name="tanggal"]').val('<?= date('Y-m-d'); ?>');

            // Show/hide button yang tepat
            $('[name="ubah"]').hide();
            $('[name="tambah"]').show();
        } else {
            $('#penjualanModal .modal-title').html('Edit Penjualan');

            // Show/hide button yang tepat
            $('[name="tambah"]').hide();
            $('[name="ubah"]').show();

            $.ajax({
                type: "POST",
                data: {
                    id: x
                },
                url: '<?= base_url(); ?>process/view_penjualan.php',
                dataType: 'json',
                success: function(data) {
                    $('[name="id"]').val(data.id_penjualan);
                    $('[name="kode_transaksi"]').val(data.kode_transaksi);
                    $('[name="tanggal"]').val(data.tanggal);
                    $('[name="nama_barang"]').val(data.nama_barang);

                    // Set nilai untuk dropdown barang
                    $('[name="id_barang"]').val(data.id_barang);
                    // Cari display text dari datalist berdasarkan id
                    var barangOption = $('#barang_list option[data-id="' + data.id_barang + '"]');
                    if (barangOption.length > 0) {
                        $('#search_barang').val(barangOption.val());
                        $('#search_barang').data('harga', barangOption.attr('data-harga'));
                        $('#search_barang').data('stok', barangOption.attr('data-stok'));
                        $('#sisa_stok').text('Sisa Stok: ' + barangOption.attr('data-stok'));
                    }

                    // Set nilai untuk dropdown pelanggan
                    $('[name="id_pelanggan"]').val(data.id_pelanggan);
                    var pelangganOption = $('#pelanggan_list option[data-id="' + data.id_pelanggan + '"]');
                    if (pelangganOption.length > 0) {
                        $('#search_pelanggan').val(pelangganOption.val());
                    }

                    $('[name="stok_dijual"]').val(data.stok_dijual);

                    // Hitung total bayar dan total point berdasarkan sistem baru
                    var totalHarga = parseInt(data.harga_jual) * parseInt(data.stok_dijual);
                    var totalPoint = Math.floor(totalHarga / 100000);
                    $('[name="total_bayar"]').val(`Rp. ${new Intl.NumberFormat('id-ID').format(totalHarga)}`);
                    $('[name="point_total"]').val(`${new Intl.NumberFormat('id-ID').format(totalPoint)}`);
                }
            });
        }

        // Setup ulang event handlers setelah modal dibuka/diisi data
        setTimeout(function() {
            setupEventHandlers();
            // Trigger calculatePrice untuk mode edit agar total bayar dan poin update
            if (x !== 'add') {
                calculatePrice();
            }
        }, 100);
    }
</script>
?>
<script>
    function submit(x) {
        if (x == 'add') {
            $('#penjualanModal .modal-title').html('Tambah Penjualan');

            $.ajax({
                type: "POST",
                url: "<?= base_url(); ?>process/get_kode_transaksi.php",
                dataType: "json",
                success: function(response) {
                    $('[name="kode_transaksi"]').val(response.kode_transaksi);
                }
            });

            $('#search_barang').val("");
            $('#search_pelanggan').val("");
            $('[name="id_barang"]').val("");
            $('[name="id_pelanggan"]').val("");
            $('[name="tanggal"]').val("");
            $('[name="stok_dijual"]').val("");
            $('[name="harga_jual"]').val("");
            $('[name="total_bayar"]').val("");
            $('[name="point_total"]').val("");
            $("#sisa_stok").text("");
            $('[name="ubah"]').hide();
            $('[name="tambah"]').show();
        } else {
            $('#penjualanModal .modal-title').html('Edit Penjualan');
            $('[name="kode_transaksi"]').val("").trigger('change');
            $('[name="id_barang"]').val("").trigger('change');
            $('[name="tanggal"]').val("").trigger('change');
            $('[name="id_pelanggan"]').val("").trigger('change');
            $('[name="stok_dijual"]').val("").trigger('change');
            $('[name="harga_jual"]').val("").trigger('change');
            $('[name="tambah"]').hide();
            $('[name="ubah"]').show();

            $.ajax({
                type: "POST",
                data: {
                    id: x
                },
                url: '<?= base_url(); ?>process/view_penjualan.php',
                dataType: 'json',
                success: function(data) {
                    $('[name="id"]').val(data.id_penjualan);
                    $('[name="kode_transaksi"]').val(data.kode_transaksi);
                    $('[name="tanggal"]').val(data.tanggal);
                    $('[name="nama_barang"]').val(data.nama_barang);

                    // Set nilai untuk dropdown barang
                    $('[name="id_barang"]').val(data.id_barang);
                    // Cari display text dari datalist berdasarkan id
                    var barangOption = $('#barang_list option[data-id="' + data.id_barang + '"]');
                    if (barangOption.length > 0) {
                        $('#search_barang').val(barangOption.val());
                        $('#search_barang').data('harga', barangOption.attr('data-harga'));
                        $('#search_barang').data('stok', barangOption.attr('data-stok'));
                        $('#sisa_stok').text('Sisa Stok: ' + barangOption.attr('data-stok'));
                    }

                    // Set nilai untuk dropdown pelanggan
                    $('[name="id_pelanggan"]').val(data.id_pelanggan);
                    var pelangganOption = $('#pelanggan_list option[data-id="' + data.id_pelanggan + '"]');
                    if (pelangganOption.length > 0) {
                        $('#search_pelanggan').val(pelangganOption.val());
                    }
                    $('[name="stok_dijual"]').val(data.stok_dijual);

                    $('[name="total_bayar"]').val(`Rp. ${new Intl.NumberFormat('id-ID').format(parseInt(data.harga_jual) * parseInt(data.stok_dijual))}`);
                    // Hitung poin berdasarkan kelipatan 100 ribu dari total harga
                    var totalHarga = parseInt(data.harga_jual) * parseInt(data.stok_dijual);
                    var totalPoint = Math.floor(totalHarga / 100000);
                    $('[name="point_total"]').val(`${new Intl.NumberFormat('id-ID').format(totalPoint)}`);
                }
            });
        }

        $(document).ready(function() {
            $("#id_barang").on("change", calculatePrice);
            $("#id_barang").on("change", function() {
                var idb = $(this).val();
                if (!idb) {
                    $('#wrap_unit_imei').hide();
                    $('#id_unit_select').empty();
                    return;
                }
                $.getJSON('process/get_unit_serial.php', {
                    id_barang: idb,
                    id_gudang: 1
                }, function(units) {
                    var $sel = $('#id_unit_select').empty();
                    if (units && units.length > 0) {
                        units.forEach(function(u) {
                            $sel.append('<option value="' + u.id_unit + '">' + (u.imei || u.serial_number) + '</option>');
                        });
                        $('#wrap_unit_imei').show();
                    } else {
                        $('#wrap_unit_imei').hide();
                    }
                });
            });
            $('[name="stok_dijual"]').on("change keyup", calculatePrice);

            // Setup event handlers setelah modal dibuka
            setTimeout(function() {
                setupEventHandlers();
            }, 100);
        });
    }
</script>

<!-- Begin Page Content -->
<div class="container-fluid">

    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Penjualan</h1>
    </div>

    <!-- Statistik Penjualan -->
    <div class="row mb-4">
        <?php
        $stats_query = mysqli_query($con, "
            SELECT 
                COUNT(*) as total_transaksi,
                SUM(stok_dijual * harga_jual) as total_pendapatan,
                SUM(stok_dijual) as total_barang_terjual,
                SUM(point_total) as total_point_diberikan,
                DATE(MAX(tanggal)) as transaksi_terakhir
            FROM tb_penjualan p
            JOIN tb_barang b ON p.id_barang = b.id_barang
        ");
        $stats = mysqli_fetch_array($stats_query);

        $today_stats_query = mysqli_query($con, "
            SELECT 
                COUNT(*) as transaksi_hari_ini,
                SUM(stok_dijual * harga_jual) as pendapatan_hari_ini
            FROM tb_penjualan p
            JOIN tb_barang b ON p.id_barang = b.id_barang
            WHERE DATE(p.tanggal) = CURDATE()
        ");
        $today_stats = mysqli_fetch_array($today_stats_query);
        ?>

        <div class="col-lg-3">
            <div class="card border-left-primary shadow">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Transaksi</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($stats['total_transaksi'], 0, ',', '.'); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-shopping-cart fa-2x text-gray-300"></i>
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
                            <i class="fas fa-dollar-sign fa-2x text-gray-300"></i>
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
                                <?= number_format($today_stats['transaksi_hari_ini'], 0, ',', '.'); ?> transaksi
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

        <div class="col-lg-3">
            <div class="card border-left-warning shadow">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Total Point Diberikan</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($stats['total_point_diberikan'], 0, ',', '.'); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-star fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- DataTales Example -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'kasir'): ?>
                <a href="#" class="btn btn-success btn-icon-split btn-sm" data-toggle="modal" data-target="#penjualanModal"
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
                            <th>KODE TRANSAKSI</th>
                            <th>TANGGAL</th>
                            <th>BARANG</th>
                            <th>JML</th>
                            <th>PEMBELI</th>
                            <th>KASIR</th>
                            <th>HARGA JUAL</th>
                            <th>TOTAL HARGA</th>
                            <th>TOTAL POINT</th>
                            <th>AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $n = 1;
                        $query = mysqli_query($con, "
        SELECT 
            x.*, 
            x1.nama_barang, 
            x1.harga_jual, 
            x2.nama AS nama_kasir,
            x3.nama AS nama_pembeli
        FROM tb_penjualan x 
        JOIN tb_barang x1 ON x1.id_barang = x.id_barang 
        JOIN tb_karyawan x2 ON x2.id_karyawan = x.id_karyawan 
        LEFT JOIN tb_pelanggan x3 ON x3.id_pelanggan = x.id_pelanggan 
        ORDER BY x.tanggal ASC
    ") or die(mysqli_error($con));

                        while ($row = mysqli_fetch_array($query)):
                        ?>
                            <tr>
                                <td><?= $n++; ?></td>
                                <td><?= $row['kode_transaksi']; ?></td>
                                <td><?= date('d-m-Y', strtotime($row['tanggal'])); ?></td>
                                <td><?= $row['nama_barang']; ?></td>
                                <td><?= $row['stok_dijual']; ?></td>
                                <td><?= $row['nama_pembeli'] ?? 'Umum'; ?></td>
                                <td><?= $row['nama_kasir']; ?></td>
                                <td>Rp. <?= number_format($row['harga_jual'], 0, ',', '.'); ?></td>
                                <td>Rp. <?= number_format($row['stok_dijual'] * $row['harga_jual'], 0, ',', '.'); ?></td>
                                <td><?= $row['point_total']; ?></td>
                                <td>
                                    <div class="d-inline-flex p-2">
                                        <!-- Button Edit -->
                                        <a href="#penjualanModal" data-toggle="modal"
                                            onclick="submit(<?= $row['id_penjualan']; ?>)"
                                            class="btn btn-sm btn-circle btn-info mr-2"><i class="fas fa-edit"></i></a>

                                        <!-- Button Hapus -->
                                        <?php if ($_SESSION['role'] == 'admin'): ?>
                                            <a href="<?= base_url(); ?>/process/process_penjualan.php?act=<?= encrypt('delete'); ?>&id=<?= encrypt($row['id_penjualan']); ?>"
                                                class="btn btn-sm btn-circle btn-danger btn-hapus mr-2"><i class="fas fa-trash"></i></a>
                                        <?php endif; ?>

                                        <!-- Button Print Struk -->
                                        <a href="<?= base_url(); ?>/process/struk_penjualan.php?id_penjualan=<?= $row['id_penjualan']; ?>" target="_blank"
                                            class="btn btn-sm btn-circle btn-primary"><i class="fas fa-print"></i></a>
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

<!-- Modal Tambah Penjualan -->
<div class="modal fade" id="penjualanModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel"
    aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form action="<?= base_url(); ?>process/process_penjualan.php" method="post">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($tagihan_csrf); ?>">
                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLabel">Tambah Penjualan</h5>
                    <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="kode_transaksi">Kode Transaksi<span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="kode_transaksi" name="kode_transaksi" readonly>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="tanggal">Tanggal<span class="text-danger">*</span></label>
                                <input type="hidden" name="id" class="form-control">
                                <input type="hidden" name="stok_dijual_lawas" class="form-control">
                                <input type="date" class="form-control" id="tanggal" name="tanggal"
                                    value="<?= date('Y-m-d'); ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="nama">Kasir</label>
                                <?php
                                // Ambil nama kasir yang sedang login dari database
                                $current_kasir = mysqli_query($con, "SELECT nama FROM tb_karyawan WHERE id_karyawan = '" . $_SESSION['id'] . "'");
                                $kasir_data = mysqli_fetch_array($current_kasir);
                                $nama_kasir = $kasir_data['nama'] ?? $_SESSION['name'];
                                ?>
                                <input type="text" class="form-control" value="<?= $nama_kasir; ?>" readonly>
                                <input type="hidden" name="id_karyawan" value="<?= $_SESSION['id']; ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="id_barang">Nama Barang <span class="text-danger">*</span></label>

                                <!-- Search input dengan datalist -->
                                <input type="text"
                                    class="form-control"
                                    id="search_barang"
                                    name="search_barang"
                                    placeholder="Ketik untuk mencari barang..."
                                    list="barang_list"
                                    autocomplete="off">

                                <!-- Datalist untuk options -->
                                <datalist id="barang_list">
                                    <?php
                                    $barang = mysqli_query(
                                        $con,
                                        "SELECT 
                                            tb_barang.id_barang, 
                                            tb_barang.nama_barang, 
                                            tb_barang.harga_jual, 
                                            COALESCE((SELECT SUM(sg.stok) FROM tb_stok_gudang sg WHERE sg.id_barang = tb_barang.id_barang), 0) AS stok_awal,
                                            tb_barang.point_barang,
                                            COALESCE(stok_keluar, 0) AS stok_keluar,
                                            COALESCE((SELECT SUM(sg.stok) FROM tb_stok_gudang sg WHERE sg.id_barang = tb_barang.id_barang), 0) AS stok_tersisa
                                        FROM tb_barang
                                        LEFT JOIN (
                                            SELECT id_barang, SUM(stok_dijual) AS stok_keluar 
                                            FROM tb_penjualan 
                                            GROUP BY id_barang
                                        ) sub_stok_keluar ON tb_barang.id_barang = sub_stok_keluar.id_barang
                                        ORDER BY tb_barang.nama_barang ASC"
                                    ) or die(mysqli_error($con));

                                    while ($b = mysqli_fetch_array($barang)):
                                        $stok_tersisa = max(0, $b['stok_tersisa']);
                                        $display_text = $b['nama_barang'] . ' (Rp. ' . number_format($b['harga_jual'], 0, ',', '.') . ') | Sisa: ' . $stok_tersisa;
                                    ?>
                                        <option value="<?= $display_text; ?>"
                                            data-id="<?= $b['id_barang']; ?>"
                                            data-harga="<?= $b['harga_jual']; ?>"
                                            data-point="<?= $b['point_barang']; ?>"
                                            data-stok="<?= $stok_tersisa; ?>"
                                            data-nama="<?= $b['nama_barang']; ?>">
                                        </option>
                                    <?php endwhile; ?>
                                </datalist>

                                <!-- Hidden input untuk menyimpan id yang dipilih -->
                                <input type="hidden" name="id_barang" id="id_barang" required>

                                <small id="sisa_stok" class="form-text text-muted"></small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="id_pelanggan">Nama Pelanggan <span class="text-danger">*</span></label>

                                <!-- Search input dengan datalist -->
                                <input type="text"
                                    class="form-control"
                                    id="search_pelanggan"
                                    name="search_pelanggan"
                                    placeholder="Ketik untuk mencari pelanggan..."
                                    list="pelanggan_list"
                                    autocomplete="off">

                                <!-- Datalist untuk options -->
                                <datalist id="pelanggan_list">
                                    <?php
                                    $pelanggan = mysqli_query($con, "SELECT id_pelanggan, nama FROM tb_pelanggan ORDER BY nama ASC") or die(mysqli_error($con));
                                    while ($p = mysqli_fetch_array($pelanggan)):
                                    ?>
                                        <option value="<?= $p['nama']; ?>" data-id="<?= $p['id_pelanggan']; ?>">
                                        <?php endwhile; ?>
                                </datalist>

                                <!-- Hidden input untuk menyimpan id yang dipilih -->
                                <input type="hidden" name="id_pelanggan" id="id_pelanggan" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="stok_dijual">Jumlah beli<span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="stok_dijual" name="stok_dijual" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="total_bayar">Total Bayar</label>
                                <input type="text" class="form-control" id="total_bayar" name="total_bayar" readonly>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="point_total">Total Point</label>
                                <input type="text" class="form-control" id="point_total" name="point_total" readonly>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="metode_bayar">Metode Pembayaran</label>
                                <select class="form-control" id="metode_bayar" name="metode_bayar" required>
                                    <option value="tunai">Tunai</option>
                                    <option value="tempo">Tempo / Kredit</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-8" id="wrap_tempo_fields">
                            <div class="row">
                                <div class="col-12 mb-2">
                                    <small class="text-muted">Khusus Tempo/Kredit: tentukan tanggal jatuh tempo dan DP. Saldo piutang awal dihitung otomatis dari total transaksi dikurangi DP.</small>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="jatuh_tempo">Tanggal Jatuh Tempo</label>
                                        <input type="date" class="form-control" id="jatuh_tempo" name="jatuh_tempo">
                                    </div>
                                </div>
                                <div class="col-md-6" id="wrap_dp_field">
                                    <div class="form-group">
                                        <label for="dp">DP / Pembayaran Awal (Rp)</label>
                                        <input type="number" class="form-control" id="dp" name="dp" min="0" step="1" value="0">
                                        <small class="form-text text-muted">DP langsung dicatat sebagai pembayaran pertama.</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="saldo_awal_piutang">Saldo Awal Piutang (otomatis)</label>
                                        <input type="text" class="form-control" id="saldo_awal_piutang" value="Rp. 0" readonly>
                                        <small class="form-text text-muted">Total transaksi dikurangi DP.</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-12" id="wrap_unit_imei" style="display:none;">
                            <div class="form-group">
                                <label>Pilih Unit IMEI <span class="badge badge-info" id="imei_sel_count">Dipilih: 0</span> <small class="text-muted">(jumlah harus sama dengan Qty)</small></label>
                                <div id="id_unit_list" class="border rounded p-2" style="max-height:160px;overflow-y:auto;"></div>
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

<!-- Custom CSS untuk Search Input -->
<style>
    /* Style untuk search input */
    #search_barang,
    #search_pelanggan {
        border: 1px solid #d1d3e2;
        border-radius: 0.35rem;
        font-size: 14px;
        color: #6e707e;
    }

    #search_barang:focus,
    #search_pelanggan:focus {
        border-color: #4e73df;
        outline: none;
        box-shadow: 0 0 0 0.2rem rgba(78, 115, 223, 0.25);
    }

    /* Style untuk sisa stok */
    #sisa_stok {
        font-weight: bold;
        color: #28a745;
    }
</style>

<!-- Data untuk JavaScript -->
<script>
    // Data barang dari PHP
    var barangData = [
        <?php
        $barang = mysqli_query(
            $con,
            "SELECT 
                tb_barang.id_barang, 
                tb_barang.nama_barang, 
                tb_barang.harga_jual, 
                COALESCE((SELECT SUM(sg.stok) FROM tb_stok_gudang sg WHERE sg.id_barang = tb_barang.id_barang), 0) AS stok_awal,
                tb_barang.point_barang,
                COALESCE(stok_keluar, 0) AS stok_keluar,
                COALESCE((SELECT SUM(sg.stok) FROM tb_stok_gudang sg WHERE sg.id_barang = tb_barang.id_barang), 0) AS stok_tersisa
            FROM tb_barang
            LEFT JOIN (
                SELECT id_barang, SUM(stok_dijual) AS stok_keluar 
                FROM tb_penjualan 
                GROUP BY id_barang
            ) sub_stok_keluar ON tb_barang.id_barang = sub_stok_keluar.id_barang
            ORDER BY tb_barang.nama_barang ASC"
        ) or die(mysqli_error($con));

        $items = [];
        while ($b = mysqli_fetch_array($barang)) {
            $stok_tersisa = max(0, $b['stok_tersisa']);
            $display_text = $b['nama_barang'] . ' (Rp. ' . number_format($b['harga_jual'], 0, ',', '.') . ') | Sisa: ' . $stok_tersisa;
            $items[] = json_encode([
                'id' => $b['id_barang'],
                'nama' => $b['nama_barang'],
                'display' => $display_text,
                'harga_jual' => (int)$b['harga_jual'],
                'point_barang' => (int)$b['point_barang'],
                'stok_tersisa' => $stok_tersisa,
                'disabled' => $stok_tersisa <= 0
            ]);
        }
        echo implode(',', $items);
        ?>
    ];

    // Data pelanggan dari PHP
    var pelangganData = [
        <?php
        $pelanggan = mysqli_query($con, "SELECT id_pelanggan, nama FROM tb_pelanggan ORDER BY nama ASC") or die(mysqli_error($con));
        $items = [];
        while ($p = mysqli_fetch_array($pelanggan)) {
            $items[] = json_encode([
                'id' => $p['id_pelanggan'],
                'nama' => $p['nama']
            ]);
        }
        echo implode(',', $items);
        ?>
    ];

    // Debug: Log data ke console
    console.log('Barang Data:', barangData);
    console.log('Pelanggan Data:', pelangganData);

    // Fungsi untuk menghitung harga (dipindah ke global scope)
    function calculatePrice() {
        var harga = parseInt($('#search_barang').data('harga')) || 0;
        var jumlah = parseInt($('[name="stok_dijual"]').val()) || 0;

        console.log('calculatePrice called - harga:', harga, 'jumlah:', jumlah);

        if (harga > 0) {
            var total = 0;
            var totalPoint = 0;

            if (jumlah > 0) {
                // Jika ada jumlah, hitung total
                total = harga * jumlah;
                totalPoint = Math.floor(total / 100000);

                $('[name="total_bayar"]').val('Rp. ' + new Intl.NumberFormat('id-ID').format(total));
                $('[name="point_total"]').val(new Intl.NumberFormat('id-ID').format(totalPoint));
            } else {
                // Jika jumlah belum diisi, tampilkan harga per unit dengan label
                $('[name="total_bayar"]').val('Rp. ' + new Intl.NumberFormat('id-ID').format(harga) + ' /unit');
                $('[name="point_total"]').val('0');
            }

            console.log('Calculation result - total:', total, 'totalPoint:', totalPoint);
        } else {
            $('[name="total_bayar"]').val('');
            $('[name="point_total"]').val('');
        }

        // Perbarui saldo awal piutang setelah total penjualan berubah.
        if (typeof updateTempoFields === 'function') {
            updateTempoFields();
        }
    }
</script>

<script>
    $(document).ready(function() {
        console.log('Simple datalist implementation loaded');

        // Setup event handlers
        setupEventHandlers();

        // Event handler global untuk perubahan pada search barang
        $(document).on('input change keyup', '#search_barang', function() {
            var selectedText = $(this).val();
            var selectedOption = $('#barang_list option').filter(function() {
                return $(this).val() === selectedText;
            });

            if (selectedOption.length > 0) {
                var harga = selectedOption.attr('data-harga');
                var stok = selectedOption.attr('data-stok');

                $(this).data('harga', harga);
                $(this).data('stok', stok);

                $('#id_barang').val(selectedOption.attr('data-id'));
                $('#sisa_stok').text('Sisa Stok: ' + stok);

                // Trigger calculatePrice segera
                calculatePrice();
            }
        });

        // Event handler global untuk perubahan jumlah beli
        $(document).on('input change keyup', '[name="stok_dijual"]', function() {
            calculatePrice();
        });

        // Event handler untuk modal dibuka - hanya untuk focus
        $('#penjualanModal').on('shown.bs.modal', function() {
            // Focus pada search barang setelah modal terbuka
            setTimeout(function() {
                $('#search_barang').focus();
            }, 100);
        });

        // Reset form ketika modal ditutup
        $('#penjualanModal').on('hidden.bs.modal', function() {
            console.log('Modal ditutup, mereset form...');

            // Reset semua field
            $('#search_barang').val('');
            $('#search_pelanggan').val('');
            $('#id_barang').val('');
            $('#id_pelanggan').val('');
            $('[name="id"]').val('');
            $('[name="kode_transaksi"]').val('');
            $('[name="tanggal"]').val('<?= date('Y-m-d'); ?>');
            $('[name="stok_dijual"]').val('');
            $('[name="total_bayar"]').val('');
            $('[name="point_total"]').val('');
            $('#sisa_stok').text('');

            // Reset data yang tersimpan di element
            $('#search_barang').removeData();
            $('#search_pelanggan').removeData();

            // Reset visibility button
            $('[name="tambah"]').show();
            $('[name="ubah"]').hide();

            // Reset form validation state jika ada
            $('.form-control').removeClass('is-invalid is-valid');
            $('.invalid-feedback').remove();
        });
    });

    // Function untuk setup event handlers
    function setupEventHandlers() {
        console.log('Setting up event handlers...');

        // Event handler untuk input barang - optimized untuk real-time update
        $('#search_barang').off('input change keyup').on('input change keyup', function() {
            var selectedText = $(this).val();

            // Cari option yang sesuai di datalist
            var selectedOption = $('#barang_list option').filter(function() {
                return $(this).val() === selectedText;
            });

            if (selectedOption.length > 0) {
                var barangId = selectedOption.attr('data-id');
                var harga = parseInt(selectedOption.attr('data-harga'));
                var stok = parseInt(selectedOption.attr('data-stok'));
                var nama = selectedOption.attr('data-nama');

                console.log('Barang selected:', {
                    id: barangId,
                    nama: nama,
                    harga: harga,
                    stok: stok
                });

                // Set hidden input dan data
                $('#id_barang').val(barangId);
                muatUnitImei(barangId);
                $('#sisa_stok').text('Sisa Stok: ' + stok);
                $('#search_barang').data('harga', harga);
                $('#search_barang').data('stok', stok);

                // Trigger calculatePrice untuk update real-time
                calculatePrice();
            } else {
                // Reset semua jika tidak ada yang cocok
                $('#id_barang').val('');
                muatUnitImei('');
                $('#sisa_stok').text('');
                $('#search_barang').removeData('harga stok');
                $('[name="total_bayar"]').val('');
                $('[name="point_total"]').val('');
            }
        });

        // Event handler untuk input pelanggan
        $('#search_pelanggan').off('input change').on('input change', function() {
            var selectedText = $(this).val();
            console.log('Pelanggan input changed:', selectedText);

            // Cari option yang sesuai di datalist
            var selectedOption = $('#pelanggan_list option').filter(function() {
                return $(this).val() === selectedText;
            });

            if (selectedOption.length > 0) {
                var pelangganId = selectedOption.attr('data-id');
                console.log('Pelanggan selected:', {
                    id: pelangganId,
                    nama: selectedText
                });

                // Set hidden input
                $('#id_pelanggan').val(pelangganId);
            } else {
                // Reset jika tidak ada yang cocok
                $('#id_pelanggan').val('');
            }
        });

        // Event handler untuk perubahan jumlah beli - optimized
        $('[name="stok_dijual"]').off('input change keyup').on('input change keyup', function() {
            var jumlah = parseInt($(this).val()) || 0;
            var maxStok = parseInt($('#search_barang').data('stok')) || 0;

            console.log('Stok dijual changed:', jumlah, 'maxStok:', maxStok);

            // Validasi stok
            if (maxStok > 0 && jumlah > maxStok) {
                alert('Stok tidak cukup! Sisa stok hanya ' + maxStok);
                $(this).val(maxStok);
            }

            // Selalu update total bayar dan poin real-time
            calculatePrice();
        });

        $(document).off('change', '.unit-imei-chk').on('change', '.unit-imei-chk', function() {
            var n = $('.unit-imei-chk:checked').length;
            var qty = parseInt($('[name="stok_dijual"]').val()) || 0;
            $('#imei_sel_count').text('Dipilih: ' + n + (qty > 0 ? ' / ' + qty : ''));
        });
    }

    var unitReq = 0;

    function muatUnitImei(idb) {
        console.log('[IMEI] 1. muatUnitImei called, id_barang=', idb, 'id_gudang=', $('[name="id_gudang"]').val() || 1);
        $('#id_unit_list').empty();
        $('#imei_sel_count').text('Dipilih: 0');
        $('#wrap_unit_imei').hide();
        if (!idb) return;
        $.getJSON('process/get_unit_serial.php', {
            id_barang: idb,
            id_gudang: $('[name="id_gudang"]').val() || 1
        }, function(units) {
            console.log('[IMEI] 2. get_unit_serial response:', units);
            if (String(idb) !== String($('#id_barang').val())) return;
            var $list = $('#id_unit_list').empty();
            if (!units || !units.length) return;
            units.forEach(function(u) {
                var label = (u.imei || '-') + (u.imei2 ? ' / ' + u.imei2 : '') + (u.serial_number ? ' (SN ' + u.serial_number + ')' : '');
                var $chk = $('<div class="form-check"><input class="form-check-input unit-imei-chk" type="checkbox" name="id_unit[]" value="' + u.id_unit + '" id="u_' + u.id_unit + '"><label class="form-check-label" for="u_' + u.id_unit + '">' + label + '</label></div>');
                $list.append($chk);
            });
            $('#wrap_unit_imei').show();
            console.log('[IMEI] 3. rendered checkboxes:', $('.unit-imei-chk').length, 'visible:', $('#wrap_unit_imei').is(':visible'));
        });
    }
</script>
<script>
    function updateTempoFields() {
        var metode = document.getElementById('metode_bayar');
        var wrapper = document.getElementById('wrap_tempo_fields');
        if (!metode || !wrapper) return;

        var tempo = metode.value === 'tempo';
        // Native DOM API: field tetap bisa dipakai walau binding jQuery gagal.
        wrapper.style.display = tempo ? '' : 'none';

        var tanggal = document.getElementById('jatuh_tempo');
        var dpField = document.getElementById('dp');
        var saldoField = document.getElementById('saldo_awal_piutang');
        var qtyField = document.getElementById('stok_dijual');
        var totalField = document.getElementById('total_bayar');

        if (tanggal) {
            tanggal.required = tempo;
            if (!tempo) tanggal.value = '';
        }
        if (dpField && !tempo) dpField.value = '0';

        var qty = parseInt((qtyField && qtyField.value) || '0', 10) || 0;
        var totalText = (totalField && totalField.value) || '';
        var total = qty > 0 ? (parseInt(totalText.replace(/[^0-9]/g, ''), 10) || 0) : 0;
        var dp = parseInt((dpField && dpField.value) || '0', 10) || 0;
        if (dpField) dpField.max = String(total);

        if (saldoField) {
            var sisa = Math.max(0, total - dp);
            saldoField.value = 'Rp. ' + new Intl.NumberFormat('id-ID').format(sisa);
        }
    }

    $(function() {
        $(document).on('change', '#metode_bayar', updateTempoFields);
        $(document).on('input change', '#total_bayar, #dp', updateTempoFields);

        $('#penjualanModal').on('show.bs.modal', function() {
            if ($('[name="tambah"]').is(':visible')) {
                $('#metode_bayar').val('tunai');
                $('#dp').prop('disabled', false).val('0');
                $('#wrap_dp_field').show();
            }
            updateTempoFields();
        });

        $('#penjualanModal').on('hidden.bs.modal', function() {
            $('#metode_bayar').val('tunai');
            $('#jatuh_tempo').val('').prop('required', false);
            $('#dp').val('0').prop('disabled', false);
            $('#wrap_dp_field').show();
            updateTempoFields();
        });

        // Populate terms after the existing edit modal AJAX request returns.
        $(document).ajaxSuccess(function(event, xhr, settings) {
            if (!settings.url || settings.url.indexOf('view_penjualan.php') === -1) return;
            try {
                var data = JSON.parse(xhr.responseText);
                var editing = $('[name="ubah"]').is(':visible');
                $('#metode_bayar').val(data.metode_bayar || 'tunai');
                $('#jatuh_tempo').val(data.jatuh_tempo || '');
                $('#dp').val('0').prop('disabled', editing);
                $('#wrap_dp_field').toggle(!editing);
                updateTempoFields();
            } catch (e) {
                console.error('Gagal membaca termin penjualan:', e);
            }
        });
    });
</script>
<script>
    // Fallback native listener: perubahan metode tetap membuka field Tempo meski
    // event delegation jQuery pada halaman ini tidak terpasang.
    (function () {
        var method = document.getElementById('metode_bayar');
        if (!method) return;

        method.addEventListener('change', updateTempoFields);
        document.addEventListener('input', function (event) {
            if (event.target && ['total_bayar', 'dp', 'stok_dijual'].includes(event.target.id)) {
                updateTempoFields();
            }
        });
        updateTempoFields();
    })();
</script>

