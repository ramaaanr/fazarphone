<?php
// Cegah akses langsung ke file ini - hanya boleh melalui index.php
if (!defined('MAIN_ACCESS')) {
    header('Location: ../../index.php');
    exit();
}

hakAkses(['admin', 'kasir']);
?>
<?php
// Fungsi ambil detail barang masuk
function getDetailBarang($id) {
    global $con;
    $data = [];
    $q = mysqli_query($con, "SELECT d.*, b.nama_barang FROM tb_bm_detail d 
                             JOIN tb_barang b ON d.id_barang = b.id_barang 
                             WHERE d.id_barang_masuk = '$id'");
    while ($row = mysqli_fetch_assoc($q)) {
        $data[] = $row;
    }
    return $data;
}
?>

<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Laporan Barang Masuk</h1>
    </div>

    <!-- Filter Form -->
    <div class="card shadow mb-4">
        <div class="card-body">
            <form method="post">
                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="id_vendor">Vendor</label>
                            <select name="id_vendor" id="id_vendor" class="form-control">
                                <option value="">-- Semua Vendor --</option>
                                <?php
                                $qv = mysqli_query($con, "SELECT * FROM tb_vendor");
                                while ($v = mysqli_fetch_assoc($qv)):
                                ?>
                                    <option value="<?= $v['id_vendor']; ?>" <?= isset($_POST['id_vendor']) && $_POST['id_vendor'] == $v['id_vendor'] ? 'selected' : '' ?>>
                                        <?= $v['nama_vendor']; ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="tgl_awal">Tanggal Awal</label>
                            <input type="date" name="tgl_awal" id="tgl_awal" value="<?= $_POST['tgl_awal'] ?? '' ?>" class="form-control">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="tgl_akhir">Tanggal Akhir</label>
                            <input type="date" name="tgl_akhir" id="tgl_akhir" value="<?= $_POST['tgl_akhir'] ?? '' ?>" class="form-control">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label>&nbsp;</label>
                        <div class="d-block">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Tampilkan</button>
                        </div>
                    </div>
                </div>
            </form>

            <!-- Tombol Cetak -->
            <div class="mt-3">
                <form action="<?= base_url(); ?>process/cetak_filterbarangmasuk.php" method="post" target="_blank" class="d-inline-block">
                    <input type="hidden" name="id_vendor" value="<?= $_POST['id_vendor'] ?? ''; ?>">
                    <input type="hidden" name="no_vendor" value="<?= $_POST['id_vendor'] ?? ''; ?>">
                    <input type="hidden" name="tgl_awal" value="<?= $_POST['tgl_awal'] ?? ''; ?>">
                    <input type="hidden" name="tgl_akhir" value="<?= $_POST['tgl_akhir'] ?? ''; ?>">
                    <button type="submit" class="btn btn-info"><i class="fas fa-print"></i> Cetak Laporan</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Data Table -->
    <div class="card shadow mb-4">
        <div class="card-body">
            <table class="table table-bordered table-hover">
                <thead class="bg-light">
                    <tr>
                        <th>No</th>
                        <th>Kode</th>
                        <th>Vendor</th>
                        <th>Jumlah Barang</th>
                        <th>Tanggal</th>
                        <th>Total Harga</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $no = 1;
                $id_vendor = $_POST['id_vendor'] ?? '';
                $tgl_awal = $_POST['tgl_awal'] ?? '';
                $tgl_akhir = $_POST['tgl_akhir'] ?? '';
                $where = [];

                if ($id_vendor) $where[] = "bm.id_vendor = '$id_vendor'";
                if ($tgl_awal && $tgl_akhir) $where[] = "bm.tanggal BETWEEN '$tgl_awal' AND '$tgl_akhir'";
                $filter = count($where) ? "WHERE " . implode(" AND ", $where) : "";

                $sql = "SELECT bm.*, v.nama_vendor,
                        (SELECT COUNT(*) FROM tb_bm_detail WHERE id_barang_masuk = bm.id_barang_masuk) AS total_barang,
                        (SELECT SUM(harga_total) FROM tb_bm_detail WHERE id_barang_masuk = bm.id_barang_masuk) AS total_harga
                        FROM tb_barang_masuk bm
                        JOIN tb_vendor v ON bm.id_vendor = v.id_vendor
                        $filter ORDER BY bm.tanggal DESC";
                $q = mysqli_query($con, $sql);
                $grand_total = 0;

                while ($r = mysqli_fetch_assoc($q)):
                    $grand_total += $r['total_harga'];
                    $detailBarang = getDetailBarang($r['id_barang_masuk']);
                ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= $r['bm_kode'] ?></td>
                        <td><?= $r['nama_vendor'] ?></td>
                        <td><?= $r['total_barang'] ?> item</td>
                        <td><?= date('d/m/Y', strtotime($r['tanggal'])) ?></td>
                        <td><?= number_format($r['total_harga'], 0, ',', '.') ?></td>
                        <td>
                            <form action="<?= base_url(); ?>process/cetak_BMperkode.php" method="post" target="_blank" class="d-inline-block">
                                <input type="hidden" name="id_barang_masuk" value="<?= $r['id_barang_masuk']; ?>">
                                <button type="submit" class="btn btn-sm btn-info">
                                    <i class="fas fa-print"></i> Cetak
                                </button>
                            </form>
                            <button class="btn btn-sm btn-secondary" onclick='showDetail(<?= json_encode($detailBarang) ?>)'>
                                <i class="fas fa-eye"></i> Detail
                            </button>
                        </td>
                    </tr>
                <?php endwhile; ?>
                <tr class="bg-light">
                    <td colspan="5" align="center"><b>Total</b></td>
                    <td><b><?= number_format($grand_total, 0, ',', '.') ?></b></td>
                    <td></td>
                </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Detail Barang -->
<div class="modal fade" id="modalDetail" tabindex="-1" role="dialog" aria-labelledby="modalDetailLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Detail Barang Masuk</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body" id="detailContent">
        <!-- diisi oleh JS -->
      </div>
    </div>
  </div>
</div>

<!-- Script JS -->
<script>
function showDetail(data) {
    let html = `<table class="table table-bordered">
        <thead><tr>
            <th>No</th><th>Nama Barang</th><th>Jumlah</th><th>Harga Total</th>
        </tr></thead><tbody>`;
    if (data.length === 0) {
        html += `<tr><td colspan="4" class="text-center">Tidak ada data</td></tr>`;
    } else {
        data.forEach((item, i) => {
            html += `<tr>
                <td>${i+1}</td>
                <td>${item.nama_barang}</td>
                <td>${item.jumlah}</td>
                <td>${parseInt(item.harga_total).toLocaleString('id-ID')}</td>
            </tr>`;
        });
    }
    html += `</tbody></table>`;
    document.getElementById('detailContent').innerHTML = html;
    $('#modalDetail').modal('show');
}
</script>



