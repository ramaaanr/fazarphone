<?php
if (!defined('MAIN_ACCESS')) {
    header('Location: ../../index.php');
    exit;
}

hakAkses(['admin', 'kasir']);
require_once __DIR__ . '/../../config/servis.php';
$csrfToken = servis_csrf_token();
$search = trim((string) ($_GET['q'] ?? ''));

$stats = $con->query(
    "SELECT COUNT(*) AS total_perbaikan,
            SUM(status_perbaikan IN ('diterima','diagnosis','menunggu_persetujuan','proses')) AS aktif,
            SUM(status_perbaikan = 'siap_diambil') AS siap_diambil,
            SUM(status_perbaikan = 'sudah_diambil') AS sudah_diambil
     FROM tb_perbaikan"
)->fetch_assoc();

$sql = "SELECT p.id_perbaikan, p.no_tiket, p.tanggal, p.merk_seri_hp,
               p.harga_perbaikan, p.harga_sparepart, p.status_perbaikan,
               k.nama AS nama_kasir, pl.nama AS nama_pelanggan, pl.no_telp
        FROM tb_perbaikan p
        JOIN tb_karyawan k ON k.id_karyawan = p.id_karyawan
        JOIN tb_pelanggan pl ON pl.id_pelanggan = p.id_pelanggan";
if ($search !== '') {
    $sql .= ' WHERE p.no_tiket LIKE ? OR p.merk_seri_hp LIKE ? OR pl.nama LIKE ? OR pl.no_telp LIKE ?';
}
$sql .= ' ORDER BY p.created_at DESC, p.id_perbaikan DESC';
$st = $con->prepare($sql);
if ($search !== '') {
    $term = '%' . $search . '%';
    $st->bind_param('ssss', $term, $term, $term, $term);
}
$st->execute();
$tickets = $st->get_result()->fetch_all(MYSQLI_ASSOC);
$st->close();
$customers = $con->query('SELECT id_pelanggan, nama, no_telp FROM tb_pelanggan ORDER BY nama ASC')->fetch_all(MYSQLI_ASSOC);
?>
<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Reparasi / Perbaikan</h1>
        <button class="btn btn-success btn-sm" type="button" data-toggle="modal" data-target="#ticketModal">
            <i class="fas fa-plus"></i> Terima Servis
        </button>
    </div>

    <div class="row mb-4">
        <?php foreach ([
            ['Total Tiket', (int) ($stats['total_perbaikan'] ?? 0), 'primary'],
            ['Aktif', (int) ($stats['aktif'] ?? 0), 'warning'],
            ['Siap Diambil', (int) ($stats['siap_diambil'] ?? 0), 'info'],
            ['Sudah Diambil', (int) ($stats['sudah_diambil'] ?? 0), 'success'],
        ] as [$label, $value, $color]): ?>
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="card border-left-<?= $color; ?> shadow h-100 py-2">
                    <div class="card-body py-2">
                        <div class="text-xs font-weight-bold text-<?= $color; ?> text-uppercase mb-1"><?= htmlspecialchars($label); ?></div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= number_format($value, 0, ',', '.'); ?></div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <form method="get" class="form-inline">
                <input type="hidden" name="perbaikan" value="1">
                <input type="search" name="q" class="form-control form-control-sm mr-2" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Cari tiket, perangkat, pelanggan, telepon...">
                <button class="btn btn-primary btn-sm" type="submit">Cari</button>
                <?php if ($search !== ''): ?><a class="btn btn-link btn-sm" href="?perbaikan">Reset</a><?php endif; ?>
            </form>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-sm" width="100%">
                    <thead>
                        <tr>
                            <th>No. Tiket</th><th>Tanggal</th><th>Perangkat</th><th>Pelanggan</th>
                            <th>Telepon</th><th>Total Estimasi</th><th>Status</th><th>Petugas</th><th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$tickets): ?>
                        <tr><td colspan="9" class="text-center text-muted">Belum ada tiket servis.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($tickets as $ticket):
                        $status = (string) $ticket['status_perbaikan'];
                        $badge = $status === 'sudah_diambil' ? 'success' : ($status === 'dibatalkan' ? 'secondary' : ($status === 'siap_diambil' ? 'info' : 'warning'));
                        $total = (float) $ticket['harga_perbaikan'] + (float) $ticket['harga_sparepart'];
                    ?>
                        <tr>
                            <td><code><?= htmlspecialchars($ticket['no_tiket']); ?></code></td>
                            <td><?= htmlspecialchars(date('d-m-Y', strtotime($ticket['tanggal']))); ?></td>
                            <td><?= htmlspecialchars($ticket['merk_seri_hp']); ?></td>
                            <td><?= htmlspecialchars($ticket['nama_pelanggan']); ?></td>
                            <td><?= htmlspecialchars($ticket['no_telp']); ?></td>
                            <td class="text-right">Rp <?= number_format($total, 0, ',', '.'); ?></td>
                            <td><span class="badge badge-<?= $badge; ?>"><?= htmlspecialchars(ucwords(str_replace('_', ' ', $status))); ?></span></td>
                            <td><?= htmlspecialchars($ticket['nama_kasir']); ?></td>
                            <td class="text-nowrap">
                                <a href="?servis_detail&id=<?= (int) $ticket['id_perbaikan']; ?>" class="btn btn-primary btn-sm">Progress</a>
                                <a href="<?= base_url(); ?>process/struk_perbaikan.php?id_perbaikan=<?= (int) $ticket['id_perbaikan']; ?>" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm" title="Cetak struk"><i class="fas fa-print"></i></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="ticketModal" tabindex="-1" role="dialog" aria-labelledby="ticketModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form action="<?= base_url(); ?>process/process_servis_tiket.php" method="post">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="buat_tiket" value="1">
                <div class="modal-header">
                    <h5 class="modal-title" id="ticketModalLabel">Penerimaan Tiket Servis</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="tanggal">Tanggal</label>
                            <input type="date" class="form-control" id="tanggal" name="tanggal" value="<?= date('Y-m-d'); ?>" required>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="id_pelanggan">Pelanggan</label>
                            <select class="form-control" id="id_pelanggan" name="id_pelanggan" required>
                                <option value="">-- Pilih pelanggan --</option>
                                <?php foreach ($customers as $customer): ?>
                                    <option value="<?= (int) $customer['id_pelanggan']; ?>"><?= htmlspecialchars($customer['nama'] . ' — ' . $customer['no_telp']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="merk_seri_hp">Merek / Seri HP</label>
                            <input type="text" class="form-control" id="merk_seri_hp" name="merk_seri_hp" maxlength="100" required>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="imei">IMEI (opsional)</label>
                            <input type="text" class="form-control" id="imei" name="imei" inputmode="numeric" maxlength="15">
                        </div>
                        <div class="form-group col-md-6">
                            <label for="serial_number">Serial Number (opsional)</label>
                            <input type="text" class="form-control" id="serial_number" name="serial_number" maxlength="50">
                        </div>
                        <div class="form-group col-md-6">
                            <label for="kondisi_fisik">Kondisi Fisik</label>
                            <input type="text" class="form-control" id="kondisi_fisik" name="kondisi_fisik" maxlength="255">
                        </div>
                        <div class="form-group col-md-12">
                            <label for="keluhan">Keluhan / Kerusakan</label>
                            <textarea class="form-control" id="keluhan" name="keluhan" rows="3" required></textarea>
                        </div>
                        <div class="form-group col-md-12">
                            <label for="kelengkapan">Kelengkapan yang diserahkan</label>
                            <input type="text" class="form-control" id="kelengkapan" name="kelengkapan" maxlength="255" placeholder="Contoh: unit, SIM tray, charger">
                        </div>
                    </div>
                    <small class="text-muted">Diagnosis, estimasi, dan sparepart dikelola setelah tiket dibuat melalui halaman Progress.</small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Buat Tiket</button>
                </div>
            </form>
        </div>
    </div>
</div>
