<?php
hakAkses(['pelanggan']);
$id_pel = (int)($_SESSION['id_pelanggan'] ?? 0);

$tagihans = $con->query(
    "SELECT p.kode_transaksi, p.tanggal, p.jatuh_tempo, CAST(p.total_bayar AS DECIMAL(15,2)) AS total,
            COALESCE((SELECT SUM(jumlah) FROM tb_pembayaran WHERE jenis='piutang' AND id_sumber=p.id_penjualan), 0) AS dibayar
     FROM tb_penjualan p
     WHERE p.id_pelanggan = $id_pel AND p.metode_bayar = 'tempo'
     ORDER BY p.jatuh_tempo ASC"
)->fetch_all(MYSQLI_ASSOC);

$garansis = $con->query(
    "SELECT p.kode_transaksi, p.tanggal, b.nama_barang, b.masa_garansi_bulan,
            DATE_ADD(p.tanggal, INTERVAL b.masa_garansi_bulan MONTH) AS sampai
     FROM tb_penjualan p
     JOIN tb_barang b ON b.id_barang = p.id_barang
     WHERE p.id_pelanggan = $id_pel AND b.masa_garansi_bulan > 0
     ORDER BY p.id_penjualan DESC"
)->fetch_all(MYSQLI_ASSOC);
?>
<div class="container-fluid">
    <h1 class="h3 mb-4 text-gray-800">Tagihan &amp; Garansi Saya</h1>
    <div class="card shadow mb-4">
        <div class="card-header"><strong>Tagihan Tempo</strong></div>
        <div class="card-body table-responsive">
            <table class="table table-bordered table-sm">
                <thead><tr><th>Kode</th><th>Tanggal</th><th>Jatuh Tempo</th><th class="text-right">Total</th><th class="text-right">Sisa</th></tr></thead>
                <tbody>
                    <?php foreach ($tagihans as $t): $sisa = max(0, (float)$t['total'] - (float)$t['dibayar']); ?>
                    <tr>
                        <td><code><?= htmlspecialchars($t['kode_transaksi']); ?></code></td>
                        <td><?= htmlspecialchars($t['tanggal']); ?></td>
                        <td><?= htmlspecialchars($t['jatuh_tempo'] ?? '-'); ?></td>
                        <td class="text-right"><?= number_format((float)$t['total'], 0, ',', '.'); ?></td>
                        <td class="text-right font-weight-bold"><?= number_format($sisa, 0, ',', '.'); ?></td>
                    </tr>
                    <?php endforeach; ?>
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
