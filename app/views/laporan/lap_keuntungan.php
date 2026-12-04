<?php
hakAkses(['admin']);

$tgl_awal = $_GET['tgl_awal'] ?? date('Y-m-01');
$tgl_akhir = $_GET['tgl_akhir'] ?? date('Y-m-d');

$stmt = $con->prepare("SELECT kode_akun, COALESCE(SUM(debit),0) AS d, COALESCE(SUM(kredit),0) AS k FROM vw_jurnal WHERE tanggal BETWEEN ? AND ? GROUP BY kode_akun");
$stmt->bind_param('ss', $tgl_awal, $tgl_akhir);
$stmt->execute();
$res = $stmt->get_result();
$akun = [];
while ($r = $res->fetch_assoc()) {
    $akun[$r['kode_akun']] = ['d' => (float)$r['d'], 'k' => (float)$r['k']];
}
$stmt->close();

$net_cr = fn($k) => ($akun[$k]['k'] ?? 0) - ($akun[$k]['d'] ?? 0);
$net_dr = fn($k) => ($akun[$k]['d'] ?? 0) - ($akun[$k]['k'] ?? 0);

$penjualan = $net_cr('4-1000');
$retur_penjualan = $net_dr('4-1100');
$penjualan_bersih = $penjualan - $retur_penjualan;
$pendapatan_servis = $net_cr('4-2000');
$total_pendapatan = $penjualan_bersih + $pendapatan_servis;

$hpp_penjualan = $net_dr('5-1000');
$hpp_servis = $net_dr('5-2000');
$beban_garansi = $net_dr('5-3000');
$laba_kotor = $total_pendapatan - $hpp_penjualan - $hpp_servis - $beban_garansi;

$beban_logistik = $net_dr('6-1000');
$beban_akomodasi = $net_dr('6-2000');
$beban_sparepart = $net_dr('6-3000');
$beban_lainnya = $net_dr('6-9000');
$total_beban = $beban_logistik + $beban_akomodasi + $beban_sparepart + $beban_lainnya;
$laba_bersih = $laba_kotor - $total_beban;
?>
<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Laporan Laba Rugi</h1>
    </div>

    <div class="card shadow mb-4" style="max-width: 700px;">
        <div class="card-body">
            <form method="GET" class="form-inline mb-4">
                <input type="hidden" name="lap_keuntungan" value="1">
                <label class="mr-2">Dari:</label>
                <input type="date" name="tgl_awal" class="form-control mr-3" value="<?= htmlspecialchars($tgl_awal); ?>">
                <label class="mr-2">Sampai:</label>
                <input type="date" name="tgl_akhir" class="form-control mr-3" value="<?= htmlspecialchars($tgl_akhir); ?>">
                <button type="submit" class="btn btn-primary">Filter</button>
            </form>

            <table class="table table-sm table-bordered">
                <tr class="table-light"><th colspan="2">Pendapatan</th></tr>
                <tr><td>Penjualan (4-1000)</td><td class="text-right">Rp <?= number_format($penjualan, 0, ',', '.'); ?></td></tr>
                <tr><td>Retur Penjualan (4-1100)</td><td class="text-right text-danger">(Rp <?= number_format($retur_penjualan, 0, ',', '.'); ?>)</td></tr>
                <tr class="font-weight-bold"><td>Penjualan Bersih</td><td class="text-right">Rp <?= number_format($penjualan_bersih, 0, ',', '.'); ?></td></tr>
                <tr><td>Pendapatan Servis (4-2000)</td><td class="text-right">Rp <?= number_format($pendapatan_servis, 0, ',', '.'); ?></td></tr>
                <tr class="font-weight-bold"><td>Total Pendapatan</td><td class="text-right">Rp <?= number_format($total_pendapatan, 0, ',', '.'); ?></td></tr>

                <tr class="table-light"><th colspan="2">Harga Pokok Penjualan &amp; Garansi</th></tr>
                <tr><td>HPP Penjualan (5-1000)</td><td class="text-right text-danger">(Rp <?= number_format($hpp_penjualan, 0, ',', '.'); ?>)</td></tr>
                <tr><td>HPP Servis (5-2000)</td><td class="text-right text-danger">(Rp <?= number_format($hpp_servis, 0, ',', '.'); ?>)</td></tr>
                <tr><td>Beban Garansi (5-3000)</td><td class="text-right text-danger">(Rp <?= number_format($beban_garansi, 0, ',', '.'); ?>)</td></tr>
                <tr class="font-weight-bold bg-light"><td>Laba Kotor</td><td class="text-right">Rp <?= number_format($laba_kotor, 0, ',', '.'); ?></td></tr>

                <tr class="table-light"><th colspan="2">Beban Operasional</th></tr>
                <tr><td>Beban Logistik (6-1000)</td><td class="text-right text-danger">(Rp <?= number_format($beban_logistik, 0, ',', '.'); ?>)</td></tr>
                <tr><td>Beban Akomodasi (6-2000)</td><td class="text-right text-danger">(Rp <?= number_format($beban_akomodasi, 0, ',', '.'); ?>)</td></tr>
                <tr><td>Beban Sparepart (6-3000)</td><td class="text-right text-danger">(Rp <?= number_format($beban_sparepart, 0, ',', '.'); ?>)</td></tr>
                <tr><td>Beban Lainnya (6-9000)</td><td class="text-right text-danger">(Rp <?= number_format($beban_lainnya, 0, ',', '.'); ?>)</td></tr>
                <tr class="font-weight-bold"><td>Total Beban</td><td class="text-right text-danger">(Rp <?= number_format($total_beban, 0, ',', '.'); ?>)</td></tr>

                <tr class="font-weight-bold table-success">
                    <td>Laba Bersih</td>
                    <td class="text-right">Rp <?= number_format($laba_bersih, 0, ',', '.'); ?></td>
                </tr>
            </table>
        </div>
    </div>
</div>
