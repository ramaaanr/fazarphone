<?php
// Cegah akses langsung ke file ini - hanya boleh melalui index.php
if (!defined('MAIN_ACCESS')) {
    header('Location: ../../index.php');
    exit();
}

hakAkses(['admin', 'kasir']);
?>
<script>
    function submit(x, id_karyawan) {
        if (x == 'add') {
            $('#pengeluaranModal .modal-title').html('Tambah pengeluaran');
            $('[name="id_barang"]').val("").trigger('change');
            $('[name="tanggal"]').val("").trigger('change');
            $('[name="keperluan"]').val("").trigger('change');
            $('[name="tambah_stok"]').val("").trigger('change');
            $('[name="total_pengeluaran"]').val("").trigger('change');
            $('[name="bukti"]').val("").trigger('change');
            $('[name="deskripsi"]').val("").trigger('change');
            $('[name="id_karyawan"]').val(id_karyawan);
            $('[name="ubah"]').hide();
            $('[name="tambah"]').show();
        }

        function checkRestok() {
            let selectedOption = $('#keperluan').val();
            if (selectedOption !== 'RESTOK') {
                $('.restok').addClass('d-none');
                $('.deskripsi-pengeluaran').removeClass('d-none');
                return;
            }

            $('.restok').removeClass('d-none');
            $('.deskripsi-pengeluaran').addClass('d-none');
        }

        function updateFromBarangMasuk() {
            let selectedOption = $('#id_barang_masuk').find("option:selected");
            let kode = selectedOption.data("kode");
            let total = selectedOption.data("total");
            let vendor = selectedOption.data("vendor");

            if (kode && total && vendor) {
                $('[name="total_pengeluaran"]').val(total);
                $('[name="total_pengeluaran"]').prop('readonly', true);

                // Update deskripsi otomatis
                let deskripsi = `Pembelian barang dari vendor ${vendor} - Kode: ${kode}`;
                $('[name="deskripsi"]').val(deskripsi);

                // Tampilkan tombol detail
                if ($('#id_barang_masuk').val()) {
                    $('#btnDetailBarangMasuk').show();
                } else {
                    $('#btnDetailBarangMasuk').hide();
                }
            } else {
                $('[name="total_pengeluaran"]').val("");
                $('[name="total_pengeluaran"]').prop('readonly', false);
                $('[name="deskripsi"]').val("");
                $('#btnDetailBarangMasuk').hide();
            }
        }

        function showDetailBarangMasuk() {
            let id_barang_masuk = $('#id_barang_masuk').val();
            if (!id_barang_masuk) return;

            $.ajax({
                type: "POST",
                data: {
                    id_barang_masuk: id_barang_masuk
                },
                url: '<?= base_url(); ?>process/view_barang_masuk_detail.php',
                dataType: 'json',
                success: function(data) {
                    let html = `
                        <div class="row">
                            <div class="col-md-6">
                                <strong>Kode:</strong> ${data.barang_masuk.bm_kode}<br>
                                <strong>Vendor:</strong> ${data.barang_masuk.nama_vendor}<br>
                                <strong>Tanggal:</strong> ${data.barang_masuk.tanggal}
                            </div>
                            <div class="col-md-6">
                                <strong>Total Harga:</strong> Rp. ${parseInt(data.barang_masuk.total_harga).toLocaleString('id-ID')}
                            </div>
                        </div>
                        <hr>
                        <h6>Detail Barang:</h6>
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Nama Barang</th>
                                    <th>Jumlah</th>
                                    <th>Harga Total</th>
                                </tr>
                            </thead>
                            <tbody>
                    `;

                    data.detail_barang.forEach(function(item) {
                        html += `
                            <tr>
                                <td>${item.nama_barang}</td>
                                <td>${item.jumlah}</td>
                                <td>Rp. ${parseInt(item.harga_total).toLocaleString('id-ID')}</td>
                            </tr>
                        `;
                    });

                    html += `
                            </tbody>
                        </table>
                    `;

                    $('#detailBarangMasukContent').html(html);
                    $('#detailBarangMasukModal').modal('show');
                }
            });
        }

        $(document).ready(function() {
            $("#keperluan").on("change", checkRestok);
            $("#id_barang, #tambah_stok").on("change keyup input", calculatePrice);
            $("#id_barang_masuk").on("change", updateFromBarangMasuk);
        });
    }

    function calculatePrice() {
        let selectedOption = $('#id_barang').find("option:selected");
        let hargaJual = selectedOption.data("harga-barang"); // Perbaikan: Menggunakan data-harga-barang
        let jumlah = $('[name="tambah_stok"]').val();
        let keperluan = $('[name="keperluan"]').val();

        if (!hargaJual || isNaN(hargaJual) || !jumlah || isNaN(jumlah) || jumlah <= 0) {
            $('[name="total_pengeluaran"]').val(0);
            return;
        }

        let total = parseInt(jumlah) * parseInt(hargaJual);

        if (keperluan === 'RESTOK') {
            $('[name="total_pengeluaran"]').val(total);
            $('[name="total_pengeluaran"]').prop('readonly', true);
        } else {
            $('[name="total_pengeluaran"]').val("");
            $('[name="total_pengeluaran"]').prop('readonly', false);
        }
    }

    function setBuktiModalImg(src) {
        $('#buktiModal-img').html(`<img class="img-fluid" src='${src}'/>`);
    }
</script>

<!-- Begin Page Content -->
<div class="container-fluid">

    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Pengeluaran</h1>
    </div>

    <!-- Statistik Pengeluaran -->
    <div class="row mb-4">
        <?php
        $stats_query = mysqli_query($con, "
            SELECT 
                COUNT(*) as total_pengeluaran,
                SUM(total_pengeluaran) as total_nominal,
                SUM(CASE WHEN keperluan = 'RESTOK' THEN 1 ELSE 0 END) as restok_count,
                SUM(CASE WHEN keperluan = 'OPERASIONAL' THEN 1 ELSE 0 END) as operasional_count,
                SUM(CASE WHEN keperluan = 'LAINNYA' THEN 1 ELSE 0 END) as lainnya_count
            FROM tb_pengeluaran
        ");
        $stats = mysqli_fetch_array($stats_query);
        
        $today_stats_query = mysqli_query($con, "
            SELECT 
                COUNT(*) as pengeluaran_hari_ini,
                SUM(total_pengeluaran) as nominal_hari_ini
            FROM tb_pengeluaran
            WHERE DATE(tanggal) = CURDATE()
        ");
        $today_stats = mysqli_fetch_array($today_stats_query);
        ?>
        
        <div class="col-lg-3">
            <div class="card border-left-danger shadow">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                Total Pengeluaran</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($stats['total_pengeluaran'], 0, ',', '.'); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-money-bill-wave fa-2x text-gray-300"></i>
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
                                Total Nominal</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                Rp. <?= number_format($stats['total_nominal'], 0, ',', '.'); ?>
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
            <div class="card border-left-primary shadow">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Restok Barang</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($stats['restok_count'], 0, ',', '.'); ?>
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
            <div class="card border-left-info shadow">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Hari Ini</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($today_stats['pengeluaran_hari_ini'], 0, ',', '.'); ?> transaksi
                            </div>
                            <!-- <div class="text-xs text-muted">
                                Rp. <?= number_format($today_stats['nominal_hari_ini'], 0, ',', '.'); ?>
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

    <!-- DataTales Example -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <a href="#" class="btn btn-success btn-icon-split btn-sm" data-toggle="modal"
                data-target="#pengeluaranModal" onclick="submit('add', '<?= $_SESSION['id'] ?>')">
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
                            <th>TANGGAL</th>
                            <th>KEPERLUAN</th>
                            <th>DESKRIPSI</th>
                            <th>PENGELUARAN</th>
                            <th>BUKTI</th>
                            <th>KASIR</th>
                            <?php if ($_SESSION['role'] == 'admin'): ?>
                                <th>AKSI</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $n = 1;
                        $query = mysqli_query($con, "SELECT p.*, k.nama,
                                                           CASE 
                                                             WHEN p.keperluan = 'RESTOK' AND p.id_opsional > 0 THEN 
                                                               CONCAT('Barang Masuk: ', bm.bm_kode)
                                                             ELSE p.deskripsi
                                                           END as deskripsi_lengkap
                                                    FROM tb_pengeluaran p 
                                                    LEFT JOIN tb_karyawan k ON p.id_karyawan = k.id_karyawan 
                                                    LEFT JOIN tb_barang_masuk bm ON (p.keperluan = 'RESTOK' AND p.id_opsional = bm.id_barang_masuk)
                                                    ORDER BY p.tanggal DESC") or die(mysqli_error($con));
                        while ($row = mysqli_fetch_array($query)):
                        ?>
                            <tr>
                                <td>
                                    <?= $n++; ?>
                                </td>
                                <td>
                                    <?= date('d-m-Y', strtotime($row['tanggal'])); ?>
                                </td>
                                <td>
                                    <?= $row['keperluan']; ?>
                                </td>
                                <td>
                                    <?= $row['deskripsi_lengkap']; ?>
                                </td>
                                <td>
                                    Rp. <?= number_format($row['total_pengeluaran'], 0, ',', '.'); ?>
                                </td>
                                <td>
                                    <a data-toggle="modal" href="#buktiModal"
                                        onclick="setBuktiModalImg('<?= base_url() . 'bukti/' . $row['bukti'] ?>')">Lihat
                                        bukti</a>
                                </td>
                                <td>
                                    <?= $row['nama']; ?>
                                </td>
                                <?php if ($_SESSION['role'] == 'admin'): ?>
                                    <td>
                                        <div class="d-inline-flex p-2">
                                            <a href="<?= base_url(); ?>/process/process_pengeluaran.php?act=<?= encrypt('delete'); ?>&id=<?= encrypt($row['id_pengeluaran']); ?>"
                                                class="btn btn-sm btn-circle btn-danger btn-hapus"><i
                                                    class="fas fa-trash"></i></a>
                                        </div>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
<!-- /.container-fluid -->

<!-- Modal Tambah pengeluaran -->
<div class="modal fade" id="pengeluaranModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel"
    aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form action="<?= base_url(); ?>process/process_pengeluaran.php" method="post"
                enctype="multipart/form-data">
                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLabel">Tambah pengeluaran</h5>
                    <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="tanggal">Tanggal<span class="text-danger">*</span></label>
                                <input type="hidden" name="id" class="form-control">
                                <input type="hidden" name="id_karyawan" value="<?= $_SESSION['id'] ?>"
                                    class="form-control">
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
                                <input type="text" class="form-control" value="<?= htmlspecialchars($nama_kasir); ?>" readonly>
                                <input type="hidden" name="id_karyawan" value="<?= htmlspecialchars($_SESSION['id']); ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="keperluan">Keperluan <span class="text-danger">*</span></label>
                                <select name="keperluan" id="keperluan" class="form-control" style="width:100%;"
                                    required>
                                    <option value="">-- Pilih Keperluan --</option>
                                    <option value="LOGISTIK">Logistik</option>
                                    <option value="AKOMODASI">Akomodasi</option>
                                    <option value="LAINNYA">Lainnya</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6 restok d-none">
                            <div class="form-group">
                                <label for="id_barang_masuk">Referensi Barang Masuk</label>
                                <div class="input-group">
                                    <select name="id_barang_masuk" id="id_barang_masuk" class="form-control" style="width:100%;">
                                        <option value="">-- Pilih Barang Masuk --</option>
                                        <?php
                                        $bm_query = mysqli_query($con, "SELECT bm.id_barang_masuk, bm.bm_kode, bm.tanggal, bm.total_harga, v.nama_vendor 
                                                                       FROM tb_barang_masuk bm 
                                                                       LEFT JOIN tb_vendor v ON bm.id_vendor = v.id_vendor 
                                                                       ORDER BY bm.tanggal DESC");
                                        while ($bm = mysqli_fetch_assoc($bm_query)):
                                        ?>
                                            <option value="<?= $bm['id_barang_masuk']; ?>" data-kode="<?= $bm['bm_kode']; ?>" data-total="<?= $bm['total_harga']; ?>" data-vendor="<?= $bm['nama_vendor']; ?>">
                                                <?= $bm['bm_kode']; ?> - <?= $bm['nama_vendor']; ?> (Rp. <?= number_format($bm['total_harga'], 0, ',', '.'); ?>)
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-info" id="btnDetailBarangMasuk" onclick="showDetailBarangMasuk()" style="display:none;">
                                            <i class="fas fa-eye"></i> Detail
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 restok d-none">
                            <div class="form-group">
                                <label for="id_barang">Nama Barang <span class="text-danger">*</span></label>
                                <select name="id_barang" id="id_barang" class="form-control" style="width:100%;">
                                    <option value="">-- Pilih Barang --</option>
                                    <?= list_barang(); ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6 restok d-none">
                            <div class="form-group">
                                <label for="tambah_stok">Jumlah restok<span class="text-danger">*</span></label>
                                <input type="number" class="form-control uang" id="tambah_stok" name="tambah_stok">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="total_pengeluaran">Total pengeluaran<span
                                        class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="total_pengeluaran"
                                    name="total_pengeluaran">
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="bukti">Bukti<span class="text-danger">*</span></label>
                                <input type="file" accept="image/jpg, image/jpeg, image/png" class="form-control"
                                    id="bukti" name="bukti" required>
                                <small class="text-muted">Upload faktur/nota pembelian atau bukti pengeluaran lainnya</small>
                            </div>
                        </div>
                        <div class="col-md-12 deskripsi-pengeluaran">
                            <div class="form-group">
                                <label>Deskripsi Pengeluaran<span class="text-danger">*</span></label>
                                <textarea name="deskripsi" id="deskripsi" cols="30" rows="3"
                                    class="form-control"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="alert alert-warning" role="alert">
                        Pastikan data yang diinputkan telah benar!
                    </div>
                    <hr class="sidebar-divider">
                    <button class="btn btn-secondary" type="button" data-dismiss="modal"><i class="fas fa-times"></i>
                        Batal</button>
                    <button class="btn btn-primary float-right" type="submit" name="tambah"><i class="fas fa-save"></i>
                        Tambah</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Lihat Gambar -->
<div class="modal fade" id="buktiModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel"
    aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Lihat bukti pengeluaran</h5>
                <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div id="buktiModal-img" class="col-md-12">
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Detail Barang Masuk -->
<div class="modal fade" id="detailBarangMasukModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel"
    aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detail Barang Masuk</h5>
                <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <div class="modal-body">
                <div id="detailBarangMasukContent">
                    <!-- Content akan diisi dengan JavaScript -->
                </div>
            </div>
        </div>
    </div>
</div>