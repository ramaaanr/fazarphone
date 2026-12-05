<?php
hakAkses(['admin', 'kasir']);
include_once(__DIR__ . '/../../config/tagihan.php');

$tab = $_GET['tab'] ?? 'piutang';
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
        <li class="nav-item"><a class="nav-link <?= $tab === 'piutang' ? 'active' : ''; ?>" href="?piutang_hutang&tab=piutang">Piutang Usaha</a></li>
        <li class="nav-item"><a class="nav-link <?= $tab === 'hutang' ? 'active' : ''; ?>" href="?piutang_hutang&tab=hutang">Hutang Usaha</a></li>
    </ul>

    <?php if ($tab === 'piutang'): ?>
        <div class="row mb-3">
            <div class="col-md-4"><div class="card border-left-info shadow-sm p-2">Umur 0–7 hari: <strong>Rp <?= number_format((float)$aging_p['b0_7'], 0, ',', '.'); ?></strong></div></div>
            <div class="col-md-4"><div class="card border-left-warning shadow-sm p-2">Umur 8–30 hari: <strong>Rp <?= number_format((float)$aging_p['b8_30'], 0, ',', '.'); ?></strong></div></div>
            <div class="col-md-4"><div class="card border-left-danger shadow-sm p-2">Umur &gt;30 hari: <strong>Rp <?= number_format((float)$aging_p['b30_plus'], 0, ',', '.'); ?></strong></div></div>
        </div>
        <div class="card shadow mb-4"><div class="card-body table-responsive">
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
                                <form action="<?= base_url(); ?>process/process_pembayaran.php" method="POST" class="form-inline d-inline">
                                    <input type="hidden" name="jenis" value="piutang">
                                    <input type="hidden" name="id_sumber" value="<?= (int)$r['id_penjualan']; ?>">
                                    <input type="number" name="jumlah" class="form-control form-control-sm" style="width:110px;" max="<?= $sisa; ?>" min="1" placeholder="Nominal" required>
                                    <button type="submit" name="bayar" class="btn btn-primary btn-sm">Bayar</button>
                                </form>
                                <?php if (!empty($r['no_telp'])): ?>
                                    <a target="_blank" href="<?= htmlspecialchars(wa_link($r['no_telp'], "Halo {$r['nama_pelanggan']}, mengingatkan tagihan {$r['kode_transaksi']} sisa Rp " . number_format($sisa, 0, ',', '.') . " jatuh tempo {$r['jatuh_tempo']}.")); ?>" class="btn btn-success btn-sm">WA</a>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div></div>
    <?php else: ?>
        <div class="card shadow mb-4"><div class="card-body table-responsive">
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
                                <form action="<?= base_url(); ?>process/process_pembayaran.php" method="POST" class="form-inline d-inline">
                                    <input type="hidden" name="jenis" value="hutang">
                                    <input type="hidden" name="id_sumber" value="<?= (int)$r['id_barang_masuk']; ?>">
                                    <input type="number" name="jumlah" class="form-control form-control-sm" style="width:110px;" max="<?= $sisa; ?>" min="1" placeholder="Nominal" required>
                                    <button type="submit" name="bayar" class="btn btn-primary btn-sm">Bayar</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div></div>
    <?php endif; ?>
</div>
