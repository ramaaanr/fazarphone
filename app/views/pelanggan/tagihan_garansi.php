<?php
hakAkses(['pelanggan']);
$id_pel = (int)($_SESSION['id'] ?? 0);

$tagihans = $con->query(
    "SELECT p.kode_transaksi, p.tanggal, p.jatuh_tempo, CAST(p.total_bayar AS DECIMAL(15,2)) AS total,
            COALESCE((SELECT SUM(jumlah) FROM tb_pembayaran WHERE jenis='piutang' AND id_sumber=p.id_penjualan), 0) AS dibayar
     FROM tb_penjualan p
     WHERE p.id_pelanggan = $id_pel AND p.metode_bayar = 'tempo'
     ORDER BY p.jatuh_tempo ASC"
)->fetch_all(MYSQLI_ASSOC);

$cicilans = $con->query(
    "SELECT pb.tanggal, pb.jumlah, pb.catatan, p.kode_transaksi
     FROM tb_pembayaran pb
     JOIN tb_penjualan p ON p.id_penjualan = pb.id_sumber
     WHERE pb.jenis = 'piutang' AND p.id_pelanggan = $id_pel
     ORDER BY pb.tanggal DESC, pb.id_pembayaran DESC"
)->fetch_all(MYSQLI_ASSOC);

$garansis = $con->query(
    "SELECT p.kode_transaksi, p.tanggal, b.nama_barang, b.masa_garansi_bulan,
            DATE_ADD(p.tanggal, INTERVAL b.masa_garansi_bulan MONTH) AS sampai
     FROM tb_penjualan p
     JOIN tb_barang b ON b.id_barang = p.id_barang
     WHERE p.id_pelanggan = $id_pel AND b.masa_garansi_bulan > 0
     ORDER BY p.id_penjualan DESC"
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
    <h1 class="h3 mb-4 text-gray-800">Tagihan &amp; Garansi Saya</h1>
    <div class="card shadow mb-4">
        <div class="card-header"><strong>Tagihan Tempo</strong></div>
        <div class="card-body table-responsive">
            <table class="table table-bordered table-sm">
                <thead><tr><th>Kode</th><th>Tanggal</th><th>Jatuh Tempo</th><th class="text-right">Total</th><th class="text-right">Dibayar</th><th class="text-right">Sisa</th><th>Status</th></tr></thead>
                <tbody>
                    <?php if (empty($tagihans)): ?>
                        <tr><td colspan="7" class="text-center text-muted">Tidak ada tagihan tempo.</td></tr>
                    <?php else: foreach ($tagihans as $t): $sisa = max(0, (float)$t['total'] - (float)$t['dibayar']); ?>
                    <tr>
                        <td><code><?= htmlspecialchars($t['kode_transaksi']); ?></code></td>
                        <td><?= htmlspecialchars($t['tanggal']); ?></td>
                        <td><?= htmlspecialchars($t['jatuh_tempo'] ?? '-'); ?></td>
                        <td class="text-right"><?= number_format((float)$t['total'], 0, ',', '.'); ?></td>
                        <td class="text-right"><?= number_format((float)$t['dibayar'], 0, ',', '.'); ?></td>
                        <td class="text-right font-weight-bold"><?= number_format($sisa, 0, ',', '.'); ?></td>
                        <td><?= $badge_status($sisa, $t['jatuh_tempo']); ?></td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header"><strong>Riwayat Pembayaran / Cicilan</strong></div>
        <div class="card-body table-responsive">
            <table class="table table-bordered table-sm">
                <thead><tr><th>Tanggal</th><th>Kode Transaksi</th><th>Catatan</th><th class="text-right">Jumlah Dibayar</th></tr></thead>
                <tbody>
                    <?php if (empty($cicilans)): ?>
                        <tr><td colspan="4" class="text-center text-muted">Belum ada riwayat pembayaran.</td></tr>
                    <?php else: foreach ($cicilans as $c): ?>
                    <tr>
                        <td><?= htmlspecialchars($c['tanggal']); ?></td>
                        <td><code><?= htmlspecialchars($c['kode_transaksi']); ?></code></td>
                        <td><?= htmlspecialchars($c['catatan'] ?? '-'); ?></td>
                        <td class="text-right">Rp <?= number_format((float)$c['jumlah'], 0, ',', '.'); ?></td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header"><strong>Garansi Produk</strong></div>
        <div class="card-body table-responsive">
            <table class="table table-bordered table-sm">
                <thead><tr><th>Kode</th><th>Barang</th><th>Tgl Beli</th><th>Berlaku s/d</th></tr></thead>
                <tbody>
                    <?php foreach ($garansis as $g): ?>
                    <tr>
                        <td><code><?= htmlspecialchars($g['kode_transaksi']); ?></code></td>
                        <td><?= htmlspecialchars($g['nama_barang']); ?></td>
                        <td><?= htmlspecialchars($g['tanggal']); ?></td>
                        <td><?= htmlspecialchars($g['sampai']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
