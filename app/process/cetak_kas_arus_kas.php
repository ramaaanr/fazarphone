<?php
session_start();
include('../config/conn.php');
include('../config/function.php');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die('Akses ditolak');
}

$tgl_awal = $_GET['tgl_awal'] ?? date('Y-m-01');
$tgl_akhir = $_GET['tgl_akhir'] ?? date('Y-m-d');

$stmt0 = $con->prepare("SELECT COALESCE(SUM(debit - kredit), 0) AS saldo_sebelum FROM vw_jurnal WHERE kode_akun = '1-1100' AND tanggal < ?");
$stmt0->bind_param('s', $tgl_awal);
$stmt0->execute();
$saldo_awal = (float)$stmt0->get_result()->fetch_assoc()['saldo_sebelum'];
$stmt0->close();

$stmt = $con->prepare("SELECT tanggal, bukti, keterangan, debit, kredit FROM vw_jurnal WHERE kode_akun = '1-1100' AND tanggal BETWEEN ? AND ? ORDER BY tanggal ASC, bukti ASC");
$stmt->bind_param('ss', $tgl_awal, $tgl_akhir);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$saldo = $saldo_awal;
?>
<!DOCTYPE html>
<html>
<head>
    <title>Cetak Kas &amp; Arus Kas</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #333; padding: 5px 8px; }
        th { background: #f2f2f2; }
        .text-right { text-align: right; }
        h2, p { margin: 2px 0; text-align: center; }
    </style>
</head>
<body onload="window.print()">
    <h2>FAZAR PHONE — BUKU KAS</h2>
    <p>Periode: <?= htmlspecialchars($tgl_awal); ?> s/d <?= htmlspecialchars($tgl_akhir); ?></p>
    <table>
        <thead>
            <tr><th>Tanggal</th><th>Bukti</th><th>Keterangan</th><th class="text-right">Masuk</th><th class="text-right">Keluar</th><th class="text-right">Saldo</th></tr>
        </thead>
        <tbody>
            <tr><td colspan="5"><strong>Saldo Awal</strong></td><td class="text-right"><strong><?= number_format($saldo_awal, 0, ',', '.'); ?></strong></td></tr>
            <?php foreach ($rows as $r): $saldo += ((float)$r['debit'] - (float)$r['kredit']); ?>
            <tr>
                <td><?= htmlspecialchars($r['tanggal']); ?></td>
                <td><?= htmlspecialchars($r['bukti']); ?></td>
                <td><?= htmlspecialchars($r['keterangan']); ?></td>
                <td class="text-right"><?= number_format((float)$r['debit'], 0, ',', '.'); ?></td>
                <td class="text-right"><?= number_format((float)$r['kredit'], 0, ',', '.'); ?></td>
                <td class="text-right"><?= number_format($saldo, 0, ',', '.'); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
