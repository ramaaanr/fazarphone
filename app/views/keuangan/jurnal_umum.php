<?php
hakAkses(['admin']);
include_once(__DIR__ . '/../../config/akun.php');

$tgl_awal = $_GET['tgl_awal'] ?? date('Y-m-01');
$tgl_akhir = $_GET['tgl_akhir'] ?? date('Y-m-d');
$sumber = $_GET['sumber'] ?? '';

$sql = "SELECT tanggal, bukti, sumber_tipe, keterangan, kode_akun, debit, kredit
        FROM vw_jurnal
        WHERE tanggal BETWEEN ? AND ?";
$types = 'ss';
$params = [$tgl_awal, $tgl_akhir];

if ($sumber !== '') {
    $sql .= " AND sumber_tipe = ?";
    $types .= 's';
    $params[] = $sumber;
}
$sql .= " ORDER BY tanggal ASC, bukti ASC, debit DESC";

$stmt = $con->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();

$grouped = [];
$total_debit = 0.0;
$total_kredit = 0.0;
while ($r = $res->fetch_assoc()) {
    $key = $r['tanggal'] . '|' . $r['bukti'];
    $grouped[$key]['tanggal'] = $r['tanggal'];
    $grouped[$key]['bukti'] = $r['bukti'];
    $grouped[$key]['sumber_tipe'] = $r['sumber_tipe'];
    $grouped[$key]['rows'][] = $r;
    $total_debit += (float)$r['debit'];
    $total_kredit += (float)$r['kredit'];
}
$stmt->close();

$sumber_list = ['saldo_awal' => 'Saldo Awal', 'penjualan' => 'Penjualan', 'barang_masuk' => 'Barang Masuk', 'pengeluaran' => 'Pengeluaran', 'servis' => 'Servis'];
?>
<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Jurnal Umum</h1>
        <a target="_blank" href="<?= base_url(); ?>process/cetak_jurnal.php?tgl_awal=<?= urlencode($tgl_awal); ?>&tgl_akhir=<?= urlencode($tgl_akhir); ?>&sumber=<?= urlencode($sumber); ?>" class="btn btn-sm btn-primary shadow-sm">
            <i class="fas fa-print fa-sm text-white-50"></i> Cetak Jurnal
        </a>
    </div>

    <div class="card shadow mb-4">
        <div class="card-body">
            <form method="GET" class="form-inline mb-3">
                <input type="hidden" name="jurnal_umum" value="1">
                <label class="mr-2">Dari:</label>
                <input type="date" name="tgl_awal" class="form-control mr-3" value="<?= htmlspecialchars($tgl_awal); ?>">
                <label class="mr-2">Sampai:</label>
                <input type="date" name="tgl_akhir" class="form-control mr-3" value="<?= htmlspecialchars($tgl_akhir); ?>">
                <label class="mr-2">Sumber:</label>
                <select name="sumber" class="form-control mr-3">
                    <option value="">Semua Sumber</option>
                    <?php foreach ($sumber_list as $k => $v): ?>
                        <option value="<?= $k; ?>" <?= $sumber === $k ? 'selected' : ''; ?>><?= $v; ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-primary">Filter</button>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-sm">
                    <thead class="thead-light">
                        <tr>
                            <th>Tanggal</th>
                            <th>Bukti</th>
                            <th>Akun</th>
                            <th>Keterangan</th>
                            <th class="text-right">Debit (Rp)</th>
                            <th class="text-right">Kredit (Rp)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($grouped)): ?>
                            <tr><td colspan="6" class="text-center text-muted">Tidak ada data jurnal pada periode ini.</td></tr>
                        <?php else: ?>
                            <?php foreach ($grouped as $g): ?>
                                <?php foreach ($g['rows'] as $idx => $r): ?>
                                    <tr>
                                        <td><?= $idx === 0 ? htmlspecialchars($g['tanggal']) : ''; ?></td>
                                        <td><?= $idx === 0 ? htmlspecialchars($g['bukti']) : ''; ?></td>
                                        <td>
                                            <?= $r['kredit'] > 0 ? '&nbsp;&nbsp;&nbsp;&nbsp;' : ''; ?>
                                            <code><?= htmlspecialchars($r['kode_akun']); ?></code> <?= htmlspecialchars(nama_akun($r['kode_akun'])); ?>
                                        </td>
                                        <td><?= htmlspecialchars($r['keterangan']); ?></td>
                                        <td class="text-right"><?= $r['debit'] > 0 ? number_format((float)$r['debit'], 0, ',', '.') : '-'; ?></td>
                                        <td class="text-right"><?= $r['kredit'] > 0 ? number_format((float)$r['kredit'], 0, ',', '.') : '-'; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                    <tfoot>
                        <tr class="font-weight-bold bg-light">
                            <td colspan="4" class="text-right">Total</td>
                            <td class="text-right"><?= number_format($total_debit, 0, ',', '.'); ?></td>
                            <td class="text-right"><?= number_format($total_kredit, 0, ',', '.'); ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>
