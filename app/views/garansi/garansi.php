<?php
hakAkses(['admin', 'kasir']);
require_once __DIR__ . '/../../config/servis.php';
$csrfToken = servis_csrf_token();
$q = trim($_GET['q'] ?? '');
$hasil = [];
if ($q !== '') {
    $like = "%$q%";
    $st = $con->prepare(
        "SELECT p.id_penjualan, p.kode_transaksi, p.tanggal, b.nama_barang, b.masa_garansi_bulan,
                pl.nama AS nama_pelanggan, pl.no_telp,
                DATE_ADD(p.tanggal, INTERVAL b.masa_garansi_bulan MONTH) AS garansi_sampai,
                DATEDIFF(DATE_ADD(p.tanggal, INTERVAL b.masa_garansi_bulan MONTH), CURDATE()) AS sisa_hari,
                (SELECT COALESCE(SUM(jumlah),0) FROM tb_retur_penjualan r WHERE r.id_penjualan = p.id_penjualan) AS qty_retur,
                p.stok_dijual
         FROM tb_penjualan p
         JOIN tb_barang b ON b.id_barang = p.id_barang
         LEFT JOIN tb_pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
         LEFT JOIN tb_unit_serial u ON u.id_penjualan = p.id_penjualan
         WHERE p.kode_transaksi LIKE ? OR pl.no_telp LIKE ? OR u.imei LIKE ?
         GROUP BY p.id_penjualan
         ORDER BY p.id_penjualan DESC LIMIT 20"
    );
    $st->bind_param('sss', $like, $like, $like);
    $st->execute();
    $hasil = $st->get_result()->fetch_all(MYSQLI_ASSOC);
    $st->close();
}

$klaims = $con->query(
    "SELECT k.*, p.kode_transaksi, pl.nama AS nama_pelanggan
     FROM tb_klaim_garansi k
     JOIN tb_penjualan p ON p.id_penjualan = k.id_penjualan
     LEFT JOIN tb_pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
     ORDER BY k.id_klaim DESC LIMIT 50"
)->fetch_all(MYSQLI_ASSOC);
?>
<div class="container-fluid">
    <h1 class="h3 mb-4 text-gray-800">Cek &amp; Klaim Garansi</h1>

    <div class="card shadow mb-4">
        <div class="card-header"><strong>Cek Garansi</strong></div>
        <div class="card-body">
            <form method="GET" class="form-inline mb-3">
                <input type="hidden" name="garansi" value="1">
                <input type="text" name="q" class="form-control mr-2" style="width:300px;" placeholder="Kode TRX / No. Telp / IMEI" value="<?= htmlspecialchars($q); ?>" required>
                <button type="submit" class="btn btn-primary btn-sm">Cek Garansi</button>
            </form>
            <?php if (!empty($hasil)): ?>
            <table class="table table-bordered table-sm">
                <thead class="thead-light"><tr><th>Kode TRX</th><th>Barang</th><th>Pelanggan</th><th>Garansi s/d</th><th>Status</th><th>Ajukan Klaim</th></tr></thead>
                <tbody>
                    <?php foreach ($hasil as $h):
                        $batal = (int)$h['qty_retur'] >= (int)$h['stok_dijual'];
                        $aktif = !$batal && (int)$h['masa_garansi_bulan'] > 0 && (int)$h['sisa_hari'] >= 0;
                    ?>
                    <tr>
                        <td><code><?= htmlspecialchars($h['kode_transaksi']); ?></code></td>
                        <td><?= htmlspecialchars($h['nama_barang']); ?></td>
                        <td><?= htmlspecialchars($h['nama_pelanggan'] ?? '-'); ?></td>
                        <td><?= (int)$h['masa_garansi_bulan'] > 0 ? htmlspecialchars($h['garansi_sampai']) : 'Tanpa Garansi'; ?></td>
                        <td>
                            <?php if ($batal): ?><span class="badge badge-secondary">Dibatalkan</span>
                            <?php elseif ($aktif): ?><span class="badge badge-success">Aktif (<?= (int)$h['sisa_hari']; ?> hari)</span>
                            <?php else: ?><span class="badge badge-danger">Berakhir</span><?php endif; ?>
                        </td>
                        <td>
                            <?php if ($aktif): ?>
                            <form action="<?= base_url(); ?>process/process_garansi.php" method="POST" class="form-inline">
                                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                                <input type="hidden" name="id_penjualan" value="<?= (int)$h['id_penjualan']; ?>">
                                <input type="text" name="keluhan" class="form-control form-control-sm mr-1" placeholder="Keluhan" required>
                                <button type="submit" name="buat_klaim" class="btn btn-warning btn-sm">Klaim</button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header"><strong>Daftar Klaim Garansi</strong></div>
        <div class="card-body table-responsive">
            <table class="table table-bordered table-sm" id="dataTable">
                <thead class="thead-light"><tr><th>Kode</th><th>TRX</th><th>Pelanggan</th><th>Keluhan</th><th>Status</th><th>Resolusi</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php foreach ($klaims as $k): ?>
                    <tr>
                        <td><code><?= htmlspecialchars($k['kode']); ?></code></td>
                        <td><?= htmlspecialchars($k['kode_transaksi']); ?></td>
                        <td><?= htmlspecialchars($k['nama_pelanggan'] ?? '-'); ?></td>
                        <td><?= htmlspecialchars($k['keluhan']); ?></td>
                        <td><span class="badge badge-info"><?= htmlspecialchars($k['status']); ?></span></td>
                        <td><?= htmlspecialchars($k['resolusi'] ?? '-'); ?></td>
                        <td>
                            <?php if ($k['status'] !== 'selesai' && $k['status'] !== 'ditolak'): ?>
                            <form action="<?= base_url(); ?>process/process_garansi.php" method="POST" class="form-inline">
                                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                                <input type="hidden" name="id_klaim" value="<?= (int)$k['id_klaim']; ?>">
                                <select name="resolusi" class="form-control form-control-sm mr-1">
                                    <option value="servis">Servis (Rp0)</option>
                                    <option value="ganti_unit">Ganti Unit</option>
                                    <option value="refund">Refund</option>
                                    <option value="ditolak">Ditolak</option>
                                </select>
                                <button type="submit" name="selesaikan" class="btn btn-primary btn-sm">Proses</button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
