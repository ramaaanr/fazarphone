<?php
hakAkses(['admin', 'kasir']);
$id = (int)($_GET['id'] ?? 0);
$st = $con->prepare(
    "SELECT p.*, pl.nama AS nama_pelanggan, pl.no_telp
     FROM tb_perbaikan p
     LEFT JOIN tb_pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
     WHERE p.id_perbaikan = ?"
);
$st->bind_param('i', $id);
$st->execute();
$t = $st->get_result()->fetch_assoc();
$st->close();
if (!$t) { echo '<div class="alert alert-danger m-4">Tiket tidak ditemukan.</div>'; return; }

$spareparts = $con->query("SELECT * FROM tb_perbaikan_sparepart WHERE id_perbaikan = $id ORDER BY id ASC")->fetch_all(MYSQLI_ASSOC);
$logs = $con->query("SELECT l.*, k.nama AS nama_karyawan FROM tb_perbaikan_status_log l LEFT JOIN tb_karyawan k ON k.id_karyawan = l.id_karyawan WHERE l.id_perbaikan = $id ORDER BY l.id ASC")->fetch_all(MYSQLI_ASSOC);
$barangs = $con->query("SELECT id_barang, kode_barang, nama_barang, harga_jual FROM tb_barang ORDER BY nama_barang ASC")->fetch_all(MYSQLI_ASSOC);
$total_est = (float)$t['estimasi_jasa'] + (float)$t['harga_sparepart'];
?>
<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Tiket Servis: <code><?= htmlspecialchars($t['no_tiket']); ?></code></h1>
        <div>
            <?php if ($t['status_perbaikan'] === 'siap_diambil' && !empty($t['no_telp'])): ?>
                <a target="_blank" href="<?= htmlspecialchars(wa_link($t['no_telp'], "Halo {$t['nama_pelanggan']}, perangkat {$t['merk_seri_hp']} dengan nomor tiket {$t['no_tiket']} sudah SIAP DIAMBIL di Fazar Phone.")); ?>" class="btn btn-success btn-sm">
                    <i class="fab fa-whatsapp"></i> Kirim WhatsApp
                </a>
            <?php endif; ?>
            <a href="?perbaikan" class="btn btn-secondary btn-sm">Kembali</a>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="card shadow mb-4">
                <div class="card-header"><strong>Info Perangkat &amp; Diagnosis</strong></div>
                <div class="card-body">
                    <p><strong>Pelanggan:</strong> <?= htmlspecialchars($t['nama_pelanggan'] ?? '-'); ?> (<?= htmlspecialchars($t['no_telp'] ?? '-'); ?>)</p>
                    <p><strong>Perangkat:</strong> <?= htmlspecialchars($t['merk_seri_hp']); ?> | <strong>IMEI:</strong> <?= htmlspecialchars($t['imei'] ?? '-'); ?></p>
                    <p><strong>Keluhan:</strong> <?= htmlspecialchars($t['keluhan'] ?? '-'); ?></p>
                    <p><strong>Status:</strong> <span class="badge badge-primary"><?= htmlspecialchars($t['status_perbaikan']); ?></span>
                       | <strong>Persetujuan:</strong> <span class="badge badge-info"><?= htmlspecialchars($t['keputusan_estimasi']); ?></span></p>
                    <form action="<?= base_url(); ?>process/process_servis_tiket.php" method="POST">
                        <input type="hidden" name="id_perbaikan" value="<?= $id; ?>">
                        <div class="form-group">
                            <label>Diagnosis</label>
                            <textarea name="diagnosis" class="form-control" rows="2"><?= htmlspecialchars($t['diagnosis'] ?? ''); ?></textarea>
                        </div>
                        <div class="form-group">
                            <label>Estimasi Jasa (Rp)</label>
                            <input type="number" step="0.01" name="estimasi_jasa" class="form-control" value="<?= (float)$t['estimasi_jasa']; ?>">
                        </div>
                        <p><strong>Total Estimasi:</strong> Rp <?= number_format($total_est, 0, ',', '.'); ?></p>
                        <button type="submit" name="simpan_estimasi" class="btn btn-primary btn-sm">Simpan Diagnosis &amp; Estimasi</button>
                        <a href="<?= base_url(); ?>process/process_servis_tiket.php?id=<?= $id; ?>&keputusan=disetujui" class="btn btn-success btn-sm">Setuju</a>
                        <a href="<?= base_url(); ?>process/process_servis_tiket.php?id=<?= $id; ?>&keputusan=ditolak" class="btn btn-danger btn-sm">Tolak</a>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card shadow mb-4">
                <div class="card-header"><strong>Ubah Status &amp; Timeline</strong></div>
                <div class="card-body">
                    <form action="<?= base_url(); ?>process/process_servis_tiket.php" method="POST" class="form-inline mb-3">
                        <input type="hidden" name="id_perbaikan" value="<?= $id; ?>">
                        <select name="status_baru" class="form-control mr-2" required>
                            <?php foreach (['diagnosis','menunggu_persetujuan','proses','siap_diambil','sudah_diambil','dibatalkan'] as $stOpt): ?>
                                <option value="<?= $stOpt; ?>"><?= $stOpt; ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="text" name="catatan" class="form-control mr-2" placeholder="Catatan">
                        <button type="submit" name="ubah_status" class="btn btn-warning btn-sm">Ubah Status</button>
                    </form>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($logs as $l): ?>
                            <li class="list-group-item py-1">
                                <strong><?= htmlspecialchars($l['status']); ?></strong> — <?= htmlspecialchars($l['waktu']); ?>
                                (<?= htmlspecialchars($l['nama_karyawan'] ?? 'Sistem'); ?>) <?= htmlspecialchars($l['catatan'] ?? ''); ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header"><strong>Sparepart</strong></div>
        <div class="card-body">
            <form action="<?= base_url(); ?>process/process_servis_tiket.php" method="POST" class="form-inline mb-3">
                <input type="hidden" name="id_perbaikan" value="<?= $id; ?>">
                <select name="id_barang" class="form-control mr-2">
                    <option value="">-- Sparepart Luar --</option>
                    <?php foreach ($barangs as $b): ?>
                        <option value="<?= (int)$b['id_barang']; ?>"><?= htmlspecialchars($b['kode_barang'] . ' - ' . $b['nama_barang']); ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="text" name="nama_sparepart" class="form-control mr-2" placeholder="Nama (jika luar)">
                <input type="number" name="jumlah" class="form-control mr-2" min="1" value="1" style="width:80px;">
                <input type="number" name="harga_satuan" class="form-control mr-2" placeholder="Harga (Rp)" value="0">
                <button type="submit" name="tambah_sparepart" class="btn btn-primary btn-sm">Tambah Sparepart</button>
            </form>
            <table class="table table-sm table-bordered">
                <thead><tr><th>Sparepart</th><th>Qty</th><th class="text-right">Harga</th><th class="text-right">Subtotal</th></tr></thead>
                <tbody>
                    <?php foreach ($spareparts as $sp): ?>
                    <tr>
                        <td><?= htmlspecialchars($sp['nama_sparepart']); ?></td>
                        <td><?= (int)$sp['jumlah']; ?></td>
                        <td class="text-right"><?= number_format((float)$sp['harga_satuan'], 0, ',', '.'); ?></td>
                        <td class="text-right"><?= number_format((float)$sp['subtotal'], 0, ',', '.'); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
