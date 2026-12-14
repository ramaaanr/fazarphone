<?php
if (!defined('MAIN_ACCESS')) {
    header('Location: ../../index.php');
    exit;
}

hakAkses(['pelanggan']);
$customerId = filter_var($_SESSION['id'] ?? null, FILTER_VALIDATE_INT);
if (!$customerId || $customerId < 1) {
    echo '<div class="alert alert-danger m-4">Sesi pelanggan tidak valid. Silakan login kembali.</div>';
    return;
}

$st = $con->prepare(
    "SELECT COUNT(*) AS total,
            SUM(status_perbaikan IN ('diterima','diagnosis','menunggu_persetujuan','proses','siap_diambil')) AS aktif,
            SUM(status_perbaikan = 'sudah_diambil') AS sudah_diambil,
            SUM(CASE WHEN status_perbaikan = 'sudah_diambil' THEN estimasi_jasa + harga_sparepart ELSE 0 END) AS biaya_dibayar
     FROM tb_perbaikan WHERE id_pelanggan = ?"
);
$st->bind_param('i', $customerId);
$st->execute();
$stats = $st->get_result()->fetch_assoc();
$st->close();

$st = $con->prepare(
    "SELECT p.id_perbaikan, p.no_tiket, p.tanggal, p.merk_seri_hp,
            p.estimasi_jasa, p.harga_sparepart, p.status_perbaikan, p.keputusan_estimasi,
            k.nama AS nama_teknisi,
            COALESCE(GROUP_CONCAT(sp.nama_sparepart ORDER BY sp.id SEPARATOR ', '), p.nama_sparepart) AS daftar_sparepart
     FROM tb_perbaikan p
     LEFT JOIN tb_karyawan k ON k.id_karyawan = p.id_karyawan
     LEFT JOIN tb_perbaikan_sparepart sp ON sp.id_perbaikan = p.id_perbaikan
     WHERE p.id_pelanggan = ?
     GROUP BY p.id_perbaikan
     ORDER BY p.tanggal DESC, p.id_perbaikan DESC"
);
$st->bind_param('i', $customerId);
$st->execute();
$tickets = $st->get_result()->fetch_all(MYSQLI_ASSOC);
$st->close();
$e = static fn($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$statusLabels = [
    'diterima' => 'Diterima',
    'diagnosis' => 'Diagnosis',
    'menunggu_persetujuan' => 'Menunggu Persetujuan',
    'proses' => 'Dalam Proses',
    'siap_diambil' => 'Siap Diambil',
    'sudah_diambil' => 'Sudah Diambil',
    'dibatalkan' => 'Dibatalkan',
];
?>
<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Riwayat Perbaikan</h1>
        <a href="?page=home" class="btn btn-primary btn-sm"><i class="fas fa-tools"></i> Service Lagi</a>
    </div>

    <div class="row mb-4">
        <?php foreach ([
            ['Total Tiket', (int) ($stats['total'] ?? 0), 'primary'],
            ['Aktif', (int) ($stats['aktif'] ?? 0), 'warning'],
            ['Sudah Diambil', (int) ($stats['sudah_diambil'] ?? 0), 'success'],
            ['Biaya Dibayar', (float) ($stats['biaya_dibayar'] ?? 0), 'info'],
        ] as [$label, $value, $color]): ?>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="card border-left-<?= $color; ?> shadow h-100 py-2">
                    <div class="card-body py-2">
                        <div class="text-xs font-weight-bold text-<?= $color; ?> text-uppercase mb-1"><?= $e($label); ?></div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            <?= $label === 'Biaya Dibayar' ? 'Rp ' . number_format((float) $value, 0, ',', '.') : number_format((int) $value, 0, ',', '.'); ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header py-3"><strong>Daftar Tiket Servis</strong></div>
        <div class="card-body">
            <?php if ($tickets): ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-sm" width="100%">
                        <thead><tr><th>No. Tiket</th><th>Tanggal</th><th>Perangkat</th><th>Sparepart</th><th>Total Estimasi</th><th>Status</th><th>Teknisi</th></tr></thead>
                        <tbody>
                            <?php foreach ($tickets as $ticket):
                                $status = (string) $ticket['status_perbaikan'];
                                $badge = $status === 'sudah_diambil' ? 'success' : ($status === 'dibatalkan' ? 'secondary' : ($status === 'siap_diambil' ? 'info' : 'warning'));
                                $total = (float) $ticket['estimasi_jasa'] + (float) $ticket['harga_sparepart'];
                            ?>
                                <tr>
                                    <td><code><?= $e($ticket['no_tiket']); ?></code></td>
                                    <td><?= $e(date('d/m/Y', strtotime($ticket['tanggal']))); ?></td>
                                    <td><?= $e($ticket['merk_seri_hp']); ?></td>
                                    <td><?= $e($ticket['daftar_sparepart'] ?: 'Service Umum'); ?></td>
                                    <td class="text-right">Rp <?= number_format($total, 0, ',', '.'); ?></td>
                                    <td><span class="badge badge-<?= $badge; ?>"><?= $e($statusLabels[$status] ?? $status); ?></span></td>
                                    <td><?= $e($ticket['nama_teknisi']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-tools fa-4x text-muted mb-3"></i>
                    <h5 class="text-muted">Belum Ada Riwayat Perbaikan</h5>
                    <p class="text-muted">Anda belum pernah melakukan servis di Fazar Phone.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
