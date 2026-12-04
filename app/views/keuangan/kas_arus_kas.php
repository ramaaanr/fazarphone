<?php
hakAkses(['admin']);

$tgl_awal = $_GET['tgl_awal'] ?? date('Y-m-01');
$tgl_akhir = $_GET['tgl_akhir'] ?? date('Y-m-d');

// Saldo sebelum tanggal awal
$stmt0 = $con->prepare("SELECT COALESCE(SUM(debit - kredit), 0) AS saldo_sebelum FROM vw_jurnal WHERE kode_akun = '1-1100' AND tanggal < ?");
$stmt0->bind_param('s', $tgl_awal);
$stmt0->execute();
$saldo_awal = (float)$stmt0->get_result()->fetch_assoc()['saldo_sebelum'];
$stmt0->close();

// Baris buku kas dalam periode
$stmt = $con->prepare("SELECT tanggal, bukti, keterangan, debit, kredit, kategori_arus FROM vw_jurnal WHERE kode_akun = '1-1100' AND tanggal BETWEEN ? AND ? ORDER BY tanggal ASC, bukti ASC");
$stmt->bind_param('ss', $tgl_awal, $tgl_akhir);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$arus = [
    'saldo_awal' => 0.0,
    'penerimaan_pelanggan' => 0.0,
    'pembayaran_vendor' => 0.0,
    'pembayaran_beban' => 0.0,
    'refund_pelanggan' => 0.0,
];
$saldo_berjalan = $saldo_awal;
foreach ($rows as &$r) {
    $masuk = (float)$r['debit'];
    $keluar = (float)$r['kredit'];
    $saldo_berjalan += ($masuk - $keluar);
    $r['saldo'] = $saldo_berjalan;
    $kat = $r['kategori_arus'] ?? '';
    if (isset($arus[$kat])) {
        $arus[$kat] += ($masuk > 0 ? $masuk : $keluar);
    }
}
unset($r);

$kas_masuk = $arus['penerimaan_pelanggan'] + $arus['saldo_awal'];
$kas_keluar = $arus['pembayaran_vendor'] + $arus['pembayaran_beban'] + $arus['refund_pelanggan'];
$saldo_akhir_ringkasan = $saldo_awal + $kas_masuk - $kas_keluar;
?>
<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Kas &amp; Arus Kas</h1>
        <a target="_blank" href="<?= base_url(); ?>process/cetak_kas_arus_kas.php?tgl_awal=<?= urlencode($tgl_awal); ?>&tgl_akhir=<?= urlencode($tgl_akhir); ?>" class="btn btn-sm btn-primary shadow-sm">
            <i class="fas fa-print fa-sm text-white-50"></i> Cetak Kas &amp; Arus Kas
        </a>
    </div>

    <div class="card shadow mb-4">
        <div class="card-body">
            <form method="GET" class="form-inline mb-4">
                <input type="hidden" name="kas_arus_kas" value="1">
                <label class="mr-2">Dari:</label>
                <input type="date" name="tgl_awal" class="form-control mr-3" value="<?= htmlspecialchars($tgl_awal); ?>">
                <label class="mr-2">Sampai:</label>
                <input type="date" name="tgl_akhir" class="form-control mr-3" value="<?= htmlspecialchars($tgl_akhir); ?>">
                <button type="submit" class="btn btn-primary">Filter</button>
            </form>

            <h5 class="font-weight-bold text-primary mb-2">Ringkasan Arus Kas</h5>
            <table class="table table-bordered table-sm mb-4" style="max-width: 560px;">
                <tr><td>Saldo Awal Periode</td><td class="text-right">Rp <?= number_format($saldo_awal, 0, ',', '.'); ?></td></tr>
                <?php if ($arus['saldo_awal'] > 0): ?>
                <tr><td>Setoran Saldo Awal (dalam periode)</td><td class="text-right text-success">+ Rp <?= number_format($arus['saldo_awal'], 0, ',', '.'); ?></td></tr>
                <?php endif; ?>
                <tr><td>Kas Masuk — Penerimaan Pelanggan</td><td class="text-right text-success">+ Rp <?= number_format($arus['penerimaan_pelanggan'], 0, ',', '.'); ?></td></tr>
                <tr><td>Kas Keluar — Pembayaran Vendor</td><td class="text-right text-danger">- Rp <?= number_format($arus['pembayaran_vendor'], 0, ',', '.'); ?></td></tr>
                <tr><td>Kas Keluar — Pembayaran Beban</td><td class="text-right text-danger">- Rp <?= number_format($arus['pembayaran_beban'], 0, ',', '.'); ?></td></tr>
                <tr><td>Kas Keluar — Refund Pelanggan</td><td class="text-right text-danger">- Rp <?= number_format($arus['refund_pelanggan'], 0, ',', '.'); ?></td></tr>
                <tr class="font-weight-bold bg-light">
                    <td>Saldo Akhir Kas</td>
                    <td class="text-right">Rp <?= number_format($saldo_akhir_ringkasan, 0, ',', '.'); ?></td>
                </tr>
            </table>

            <h5 class="font-weight-bold text-primary mb-2">Buku Kas</h5>
            <div class="table-responsive">
                <table class="table table-bordered table-sm">
                    <thead class="thead-light">
                        <tr>
                            <th>Tanggal</th>
                            <th>Bukti</th>
                            <th>Keterangan</th>
                            <th class="text-right">Masuk (Rp)</th>
                            <th class="text-right">Keluar (Rp)</th>
                            <th class="text-right">Saldo (Rp)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="table-secondary">
                            <td colspan="5" class="font-weight-bold">Saldo Awal</td>
                            <td class="text-right font-weight-bold"><?= number_format($saldo_awal, 0, ',', '.'); ?></td>
                        </tr>
                        <?php if (empty($rows)): ?>
                            <tr><td colspan="6" class="text-center text-muted">Tidak ada mutasi kas pada periode ini.</td></tr>
                        <?php else: ?>
                            <?php foreach ($rows as $r): ?>
                                <tr>
                                    <td><?= htmlspecialchars($r['tanggal']); ?></td>
                                    <td><?= htmlspecialchars($r['bukti']); ?></td>
                                    <td><?= htmlspecialchars($r['keterangan']); ?></td>
                                    <td class="text-right"><?= $r['debit'] > 0 ? number_format((float)$r['debit'], 0, ',', '.') : '-'; ?></td>
                                    <td class="text-right"><?= $r['kredit'] > 0 ? number_format((float)$r['kredit'], 0, ',', '.') : '-'; ?></td>
                                    <td class="text-right font-weight-bold"><?= number_format($r['saldo'], 0, ',', '.'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
