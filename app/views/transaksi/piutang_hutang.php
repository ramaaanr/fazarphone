<?php
hakAkses(['admin', 'kasir']);
include_once(__DIR__ . '/../../config/tagihan.php');

$csrf_token = tagihan_csrf_token();
$tab = ($_GET['tab'] ?? 'piutang') === 'hutang' ? 'hutang' : 'piutang';
$aging_p = aging($con, 'piutang', date('Y-m-d'));

$piutangs = $con->query(
    "SELECT p.id_penjualan, p.kode_transaksi, p.tanggal, p.jatuh_tempo, CAST(p.total_bayar AS DECIMAL(15,2)) AS total,
            COALESCE((SELECT SUM(jumlah) FROM tb_pembayaran WHERE jenis='piutang' AND id_sumber=p.id_penjualan), 0) AS dibayar,
            pl.nama AS nama_pelanggan, pl.no_telp
     FROM tb_penjualan p
     LEFT JOIN tb_pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
     WHERE p.metode_bayar = 'tempo'
     ORDER BY p.jatuh_tempo ASC"
)->fetch_all(MYSQLI_ASSOC);

$hutangs = $con->query(
    "SELECT bm.id_barang_masuk, bm.bm_kode, bm.tanggal, bm.jatuh_tempo, CAST(bm.total_harga AS DECIMAL(15,2)) AS total,
            COALESCE((SELECT SUM(jumlah) FROM tb_pembayaran WHERE jenis='hutang' AND id_sumber=bm.id_barang_masuk), 0) AS dibayar,
            v.nama_vendor
     FROM tb_barang_masuk bm
     LEFT JOIN tb_vendor v ON v.id_vendor = bm.id_vendor
     WHERE bm.metode_bayar = 'tempo'
     ORDER BY bm.jatuh_tempo ASC"
)->fetch_all(MYSQLI_ASSOC);

$payments_p = $con->query(
    "SELECT pb.id_pembayaran, pb.tanggal, pb.jumlah, pb.catatan, pb.ref_retur_id,
            p.kode_transaksi AS kode_sumber, k.nama AS nama_kasir
     FROM tb_pembayaran pb
     JOIN tb_penjualan p ON p.id_penjualan = pb.id_sumber
     LEFT JOIN tb_karyawan k ON k.id_karyawan = pb.id_karyawan
     WHERE pb.jenis = 'piutang' AND p.metode_bayar = 'tempo'
     ORDER BY pb.tanggal DESC, pb.id_pembayaran DESC LIMIT 100"
)->fetch_all(MYSQLI_ASSOC);

$payments_h = $con->query(
    "SELECT pb.id_pembayaran, pb.tanggal, pb.jumlah, pb.catatan, pb.ref_retur_id,
            bm.bm_kode AS kode_sumber, k.nama AS nama_kasir
     FROM tb_pembayaran pb
     JOIN tb_barang_masuk bm ON bm.id_barang_masuk = pb.id_sumber
     LEFT JOIN tb_karyawan k ON k.id_karyawan = pb.id_karyawan
     WHERE pb.jenis = 'hutang'
     ORDER BY pb.tanggal DESC, pb.id_pembayaran DESC LIMIT 100"
)->fetch_all(MYSQLI_ASSOC);

$badge_status = function (float $sisa, ?string $jt): string {
    if ($sisa <= 0.01) return '<span class="badge badge-success">Lunas</span>';
    if ($jt === null) return '<span class="badge badge-secondary">Tempo</span>';
    $today = date('Y-m-d');
    if ($jt < $today) return '<span class="badge badge-danger">Terlambat</span>';
    if ($jt === $today) return '<span class="badge badge-warning">Hari Ini</span>';
    return '<span class="badge badge-info">Belum Jatuh Tempo</span>';
};
?>
<div class="container-fluid">
    <h1 class="h3 mb-4 text-gray-800">Piutang &amp; Hutang</h1>

    <ul class="nav nav-tabs mb-3">
        <li class="nav-item"><a class="nav-link <?= $tab === 'piutang' ? 'active' : ''; ?>" href="?piutang_hutang&amp;tab=piutang">Piutang Usaha</a></li>
        <li class="nav-item"><a class="nav-link <?= $tab === 'hutang' ? 'active' : ''; ?>" href="?piutang_hutang&amp;tab=hutang">Hutang Usaha</a></li>
    </ul>

    <?php if ($tab === 'piutang'): ?>
        <div class="row mb-3">
            <div class="col-md-4"><div class="card border-left-info shadow-sm p-2">Umur 0–7 hari: <strong>Rp <?= number_format((float)$aging_p['b0_7'], 0, ',', '.'); ?></strong></div></div>
            <div class="col-md-4"><div class="card border-left-warning shadow-sm p-2">Umur 8–30 hari: <strong>Rp <?= number_format((float)$aging_p['b8_30'], 0, ',', '.'); ?></strong></div></div>
            <div class="col-md-4"><div class="card border-left-danger shadow-sm p-2">Umur &gt;30 hari: <strong>Rp <?= number_format((float)$aging_p['b30_plus'], 0, ',', '.'); ?></strong></div></div>
        </div>
        <div class="card shadow mb-4"><div class="card-body table-responsive">
            <h6 class="font-weight-bold text-primary">Daftar Piutang Pelanggan</h6>
            <table class="table table-bordered table-sm" id="dataTable">
                <thead class="thead-light">
                    <tr><th>Kode</th><th>Pelanggan</th><th>Jatuh Tempo</th><th class="text-right">Total</th><th class="text-right">Dibayar</th><th class="text-right">Sisa</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($piutangs as $r): $sisa = max(0, (float)$r['total'] - (float)$r['dibayar']); ?>
                    <tr>
                        <td><code><?= htmlspecialchars($r['kode_transaksi']); ?></code></td>
                        <td><?= htmlspecialchars($r['nama_pelanggan'] ?? '-'); ?></td>
                        <td><?= htmlspecialchars($r['jatuh_tempo'] ?? '-'); ?></td>
                        <td class="text-right"><?= number_format((float)$r['total'], 0, ',', '.'); ?></td>
                        <td class="text-right"><?= number_format((float)$r['dibayar'], 0, ',', '.'); ?></td>
                        <td class="text-right font-weight-bold"><?= number_format($sisa, 0, ',', '.'); ?></td>
                        <td><?= $badge_status($sisa, $r['jatuh_tempo']); ?></td>
                        <td>
                            <?php if ($sisa > 0): ?>
                                <form action="<?= base_url(); ?>process/process_pembayaran.php" method="POST" class="form-inline">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token); ?>">
                                    <input type="hidden" name="jenis" value="piutang">
                                    <input type="hidden" name="id_sumber" value="<?= (int)$r['id_penjualan']; ?>">
                                    <input type="number" name="jumlah" class="form-control form-control-sm mb-1 mr-1" style="width:110px;" max="<?= htmlspecialchars((string)$sisa); ?>" min="1" step="1" placeholder="Nominal" required>
                                    <input type="text" name="catatan" class="form-control form-control-sm mb-1 mr-1" style="width:110px;" value="Cicilan" maxlength="255" aria-label="Catatan pembayaran">
                                    <button type="submit" name="bayar" value="1" class="btn btn-primary btn-sm mb-1">Bayar</button>
                                </form>
                                <?php if (!empty($r['no_telp'])): ?>
                                    <a target="_blank" rel="noopener noreferrer" href="<?= htmlspecialchars(wa_link($r['no_telp'], "Halo {$r['nama_pelanggan']}, mengingatkan tagihan {$r['kode_transaksi']} sisa Rp " . number_format($sisa, 0, ',', '.') . " jatuh tempo {$r['jatuh_tempo']}.")); ?>" class="btn btn-success btn-sm">WA</a>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-success">Tidak ada sisa</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (!$piutangs): ?><tr><td colspan="8" class="text-center text-muted">Belum ada transaksi penjualan tempo.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div></div>

        <div class="card shadow mb-4">
            <div class="card-header"><strong>Riwayat Pembayaran Piutang (100 terakhir)</strong></div>
            <div class="card-body table-responsive">
                <table class="table table-bordered table-sm">
                    <thead class="thead-light"><tr><th>Tanggal</th><th>Kode Transaksi</th><th>Catatan</th><th>Kasir</th><th class="text-right">Nominal</th><th>Aksi</th></tr></thead>
                    <tbody>
                    <?php foreach ($payments_p as $pb): ?>
                        <tr>
                            <td><?= htmlspecialchars($pb['tanggal']); ?></td>
                            <td><code><?= htmlspecialchars($pb['kode_sumber']); ?></code></td>
                            <td><?= htmlspecialchars($pb['catatan'] ?? '-'); ?><?= $pb['ref_retur_id'] !== null ? ' (retur)' : ''; ?></td>
                            <td><?= htmlspecialchars($pb['nama_kasir'] ?? '-'); ?></td>
                            <td class="text-right"><?= number_format((float)$pb['jumlah'], 0, ',', '.'); ?></td>
                            <td>
                                <?php if ($_SESSION['role'] === 'admin' && $pb['ref_retur_id'] === null): ?>
                                    <form action="<?= base_url(); ?>process/process_pembayaran.php" method="POST" onsubmit="return confirm('Batalkan pencatatan pembayaran ini? Sisa piutang akan bertambah kembali.');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token); ?>">
                                        <input type="hidden" name="jenis" value="piutang">
                                        <input type="hidden" name="id_pembayaran" value="<?= (int)$pb['id_pembayaran']; ?>">
                                        <button type="submit" name="hapus" value="1" class="btn btn-outline-danger btn-sm">Batalkan</button>
                                    </form>
                                <?php elseif ($pb['ref_retur_id'] !== null): ?>
                                    <span class="text-muted">Terikat retur</span>
                                <?php else: ?>
                                    <span class="text-muted">Admin</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$payments_p): ?><tr><td colspan="6" class="text-center text-muted">Belum ada riwayat pembayaran.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php else: ?>
        <div class="card shadow mb-4"><div class="card-body table-responsive">
            <h6 class="font-weight-bold text-primary">Daftar Hutang Vendor</h6>
            <table class="table table-bordered table-sm" id="dataTable">
                <thead class="thead-light">
                    <tr><th>Kode BM</th><th>Vendor</th><th>Jatuh Tempo</th><th class="text-right">Total</th><th class="text-right">Dibayar</th><th class="text-right">Sisa</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($hutangs as $r): $sisa = max(0, (float)$r['total'] - (float)$r['dibayar']); ?>
                    <tr>
                        <td><code><?= htmlspecialchars($r['bm_kode']); ?></code></td>
                        <td><?= htmlspecialchars($r['nama_vendor'] ?? '-'); ?></td>
                        <td><?= htmlspecialchars($r['jatuh_tempo'] ?? '-'); ?></td>
                        <td class="text-right"><?= number_format((float)$r['total'], 0, ',', '.'); ?></td>
                        <td class="text-right"><?= number_format((float)$r['dibayar'], 0, ',', '.'); ?></td>
                        <td class="text-right font-weight-bold"><?= number_format($sisa, 0, ',', '.'); ?></td>
                        <td><?= $badge_status($sisa, $r['jatuh_tempo']); ?></td>
                        <td>
                            <?php if ($sisa > 0): ?>
                                <form action="<?= base_url(); ?>process/process_pembayaran.php" method="POST" class="form-inline">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token); ?>">
                                    <input type="hidden" name="jenis" value="hutang">
                                    <input type="hidden" name="id_sumber" value="<?= (int)$r['id_barang_masuk']; ?>">
                                    <input type="number" name="jumlah" class="form-control form-control-sm mb-1 mr-1" style="width:110px;" max="<?= htmlspecialchars((string)$sisa); ?>" min="1" step="1" placeholder="Nominal" required>
                                    <input type="text" name="catatan" class="form-control form-control-sm mb-1 mr-1" style="width:110px;" value="Cicilan" maxlength="255" aria-label="Catatan pembayaran">
                                    <button type="submit" name="bayar" value="1" class="btn btn-primary btn-sm mb-1">Bayar</button>
                                </form>
                            <?php else: ?>
                                <span class="text-success">Tidak ada sisa</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (!$hutangs): ?><tr><td colspan="8" class="text-center text-muted">Belum ada transaksi barang masuk tempo.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div></div>

        <div class="card shadow mb-4">
            <div class="card-header"><strong>Riwayat Pembayaran Hutang (100 terakhir)</strong></div>
            <div class="card-body table-responsive">
                <table class="table table-bordered table-sm">
                    <thead class="thead-light"><tr><th>Tanggal</th><th>Kode Pengadaan</th><th>Catatan</th><th>Kasir</th><th class="text-right">Nominal</th><th>Aksi</th></tr></thead>
                    <tbody>
                    <?php foreach ($payments_h as $pb): ?>
                        <tr>
                            <td><?= htmlspecialchars($pb['tanggal']); ?></td>
                            <td><code><?= htmlspecialchars($pb['kode_sumber']); ?></code></td>
                            <td><?= htmlspecialchars($pb['catatan'] ?? '-'); ?></td>
                            <td><?= htmlspecialchars($pb['nama_kasir'] ?? '-'); ?></td>
                            <td class="text-right"><?= number_format((float)$pb['jumlah'], 0, ',', '.'); ?></td>
                            <td>
                                <?php if ($_SESSION['role'] === 'admin' && $pb['ref_retur_id'] === null): ?>
                                    <form action="<?= base_url(); ?>process/process_pembayaran.php" method="POST" onsubmit="return confirm('Batalkan pencatatan pembayaran ini? Sisa hutang akan bertambah kembali.');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token); ?>">
                                        <input type="hidden" name="jenis" value="hutang">
                                        <input type="hidden" name="id_pembayaran" value="<?= (int)$pb['id_pembayaran']; ?>">
                                        <button type="submit" name="hapus" value="1" class="btn btn-outline-danger btn-sm">Batalkan</button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted">Admin</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$payments_h): ?><tr><td colspan="6" class="text-center text-muted">Belum ada riwayat pembayaran.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>
