<?php
session_start();
include('../config/conn.php');
include('../config/function.php');
include('../config/akun.php');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die('Akses ditolak');
}

$tgl_awal = $_GET['tgl_awal'] ?? date('Y-m-01');
$tgl_akhir = $_GET['tgl_akhir'] ?? date('Y-m-d');
$sumber = $_GET['sumber'] ?? '';

$sql = "SELECT tanggal, bukti, keterangan, kode_akun, debit, kredit FROM vw_jurnal WHERE tanggal BETWEEN ? AND ?";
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
$rows = $res->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$total_debit = array_sum(array_column($rows, 'debit'));
$total_kredit = array_sum(array_column($rows, 'kredit'));
?>
<!DOCTYPE html>
<html>
<head>
    <title>Cetak Jurnal Umum</title>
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
    <h2>FAZAR PHONE — JURNAL UMUM</h2>
    <p>Periode: <?= htmlspecialchars($tgl_awal); ?> s/d <?= htmlspecialchars($tgl_akhir); ?></p>
    <table>
        <thead>
            <tr>
                <th>Tanggal</th><th>Bukti</th><th>Akun</th><th>Keterangan</th><th class="text-right">Debit</th><th class="text-right">Kredit</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= htmlspecialchars($r['tanggal']); ?></td>
                <td><?= htmlspecialchars($r['bukti']); ?></td>
                <td><?= htmlspecialchars($r['kode_akun'] . ' ' . nama_akun($r['kode_akun'])); ?></td>
                <td><?= htmlspecialchars($r['keterangan']); ?></td>
                <td class="text-right"><?= number_format((float)$r['debit'], 0, ',', '.'); ?></td>
                <td class="text-right"><?= number_format((float)$r['kredit'], 0, ',', '.'); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <th colspan="4" class="text-right">Total</th>
                <th class="text-right"><?= number_format($total_debit, 0, ',', '.'); ?></th>
                <th class="text-right"><?= number_format($total_kredit, 0, ',', '.'); ?></th>
            </tr>
        </tfoot>
    </table>
</body>
</html>
