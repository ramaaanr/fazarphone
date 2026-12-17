<?php
hakAkses(['admin', 'kasir']);
require_once __DIR__ . '/../../config/servis.php';
$id = (int) ($_GET['id'] ?? 0);
if ($id < 1) {
    echo '<div class="alert alert-danger m-4">ID tiket tidak valid.</div>';
    return;
}

$st = $con->prepare(
    'SELECT p.*, pl.nama AS nama_pelanggan, pl.no_telp
     FROM tb_perbaikan p
     LEFT JOIN tb_pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
     WHERE p.id_perbaikan = ?'
);
$st->bind_param('i', $id);
$st->execute();
$t = $st->get_result()->fetch_assoc();
$st->close();
if (!$t) {
    echo '<div class="alert alert-danger m-4">Tiket tidak ditemukan.</div>';
    return;
}

$st = $con->prepare('SELECT * FROM tb_perbaikan_sparepart WHERE id_perbaikan = ? ORDER BY id ASC');
$st->bind_param('i', $id);
$st->execute();
$spareparts = $st->get_result()->fetch_all(MYSQLI_ASSOC);
$st->close();

$st = $con->prepare(
    'SELECT l.*, k.nama AS nama_karyawan
     FROM tb_perbaikan_status_log l
     LEFT JOIN tb_karyawan k ON k.id_karyawan = l.id_karyawan
     WHERE l.id_perbaikan = ? ORDER BY l.id ASC'
);
$st->bind_param('i', $id);
$st->execute();
$statusLogs = $st->get_result()->fetch_all(MYSQLI_ASSOC);
$st->close();

$st = $con->prepare(
    'SELECT a.*, k.nama AS nama_karyawan
     FROM tb_perbaikan_activity_log a
     LEFT JOIN tb_karyawan k ON k.id_karyawan = a.id_karyawan
     WHERE a.id_perbaikan = ? ORDER BY a.id DESC LIMIT 100'
);
$st->bind_param('i', $id);
$st->execute();
$activities = $st->get_result()->fetch_all(MYSQLI_ASSOC);
$st->close();

$barangs = $con->query('SELECT id_barang, kode_barang, nama_barang, harga_jual FROM tb_barang WHERE id_jenis = 1 ORDER BY nama_barang ASC')->fetch_all(MYSQLI_ASSOC);
$warehouses = $con->query('SELECT id_gudang, kode, nama FROM tb_gudang WHERE aktif = 1 ORDER BY id_gudang ASC')->fetch_all(MYSQLI_ASSOC);
$customers = $con->query('SELECT id_pelanggan, nama, no_telp FROM tb_pelanggan ORDER BY nama ASC')->fetch_all(MYSQLI_ASSOC);
$totalEstimate = (float) $t['estimasi_jasa'] + (float) $t['harga_sparepart'];
$canEdit = servis_sparepart_boleh_diubah((string) $t['status_perbaikan'], (int) $t['stok_terpotong']);
$csrfToken = servis_csrf_token();
$transitions = servis_transisi_status()[$t['status_perbaikan']] ?? [];
$e = static fn($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
?>
<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <div>
            <h1 class="h3 mb-0 text-gray-800">Tiket Servis: <code><?= $e($t['no_tiket']); ?></code></h1>
            <small class="text-muted">Status: <?= $e(ucwords(str_replace('_', ' ', $t['status_perbaikan']))); ?> · Persetujuan: <span id="decisionValue" aria-live="polite"><?= $e($t['keputusan_estimasi']); ?></span></small>
        </div>
        <div>
            <?php if ($t['status_perbaikan'] === 'siap_diambil' && !empty($t['no_telp'])): ?>
                <a target="_blank" rel="noopener" href="<?= $e(wa_link($t['no_telp'], "Halo {$t['nama_pelanggan']}, perangkat {$t['merk_seri_hp']} dengan nomor tiket {$t['no_tiket']} sudah SIAP DIAMBIL di Fazar Phone.")); ?>" class="btn btn-success btn-sm"><i class="fab fa-whatsapp"></i> Kirim WhatsApp</a>
            <?php endif; ?>
            <a href="?perbaikan" class="btn btn-secondary btn-sm">Kembali</a>
        </div>
    </div>

    <?php if (!$canEdit): ?>
        <div class="alert alert-warning">Data penerimaan, diagnosis, dan sparepart terkunci karena servis sudah dimulai atau stok telah dipotong. Untuk mengembalikan stok setelah pemotongan, gunakan transisi <strong>Dibatalkan</strong>; pengembalian stok dan pencatatan mutasi dilakukan dalam satu transaksi.</div>
    <?php endif; ?>

    <div class="row">
        <div class="col-lg-6">
            <div class="card shadow mb-4">
                <div class="card-header"><strong>Data Penerimaan</strong></div>
                <div class="card-body">
                    <p><strong>Pelanggan:</strong> <?= $e($t['nama_pelanggan']); ?> (<?= $e($t['no_telp']); ?>)</p>
                    <p><strong>Nomor Tiket:</strong> <code><?= $e($t['no_tiket']); ?></code></p>
                    <form action="<?= base_url(); ?>process/process_servis_tiket.php" method="post">
                        <input type="hidden" name="_csrf" value="<?= $e($csrfToken); ?>">
                        <input type="hidden" name="id_perbaikan" value="<?= $id; ?>">
                        <input type="hidden" name="ubah_data_tiket" value="1">
                        <div class="form-group">
                            <label for="edit_customer">Pelanggan</label>
                            <select class="form-control" id="edit_customer" name="id_pelanggan" required <?= !$canEdit ? 'disabled' : ''; ?>>
                                <?php foreach ($customers as $customer): ?>
                                    <option value="<?= (int) $customer['id_pelanggan']; ?>" <?= (int) $customer['id_pelanggan'] === (int) $t['id_pelanggan'] ? 'selected' : ''; ?>><?= $e($customer['nama'] . ' — ' . $customer['no_telp']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-6"><label>Merek / Seri</label><input class="form-control" name="merk_seri_hp" maxlength="100" value="<?= $e($t['merk_seri_hp']); ?>" required <?= !$canEdit ? 'disabled' : ''; ?>></div>
                            <div class="form-group col-md-6"><label>Tanggal</label><input type="date" class="form-control" name="tanggal" value="<?= $e($t['tanggal']); ?>" required <?= !$canEdit ? 'disabled' : ''; ?>></div>
                            <div class="form-group col-md-6"><label>IMEI</label><input class="form-control" name="imei" maxlength="15" value="<?= $e($t['imei']); ?>" <?= !$canEdit ? 'disabled' : ''; ?>></div>
                            <div class="form-group col-md-6"><label>Serial Number</label><input class="form-control" name="serial_number" maxlength="50" value="<?= $e($t['serial_number']); ?>" <?= !$canEdit ? 'disabled' : ''; ?>></div>
                            <div class="form-group col-md-12"><label>Keluhan</label><textarea class="form-control" name="keluhan" rows="2" required <?= !$canEdit ? 'disabled' : ''; ?>><?= $e($t['keluhan']); ?></textarea></div>
                            <div class="form-group col-md-6"><label>Kondisi Fisik</label><input class="form-control" name="kondisi_fisik" maxlength="255" value="<?= $e($t['kondisi_fisik']); ?>" <?= !$canEdit ? 'disabled' : ''; ?>></div>
                            <div class="form-group col-md-6"><label>Kelengkapan</label><input class="form-control" name="kelengkapan" maxlength="255" value="<?= $e($t['kelengkapan']); ?>" <?= !$canEdit ? 'disabled' : ''; ?>></div>
                        </div>
                        <?php if ($canEdit): ?><button type="submit" class="btn btn-outline-primary btn-sm">Simpan Data Penerimaan</button><?php endif; ?>
                    </form>
                </div>
            </div>

            <div class="card shadow mb-4">
                <div class="card-header"><strong>Diagnosis &amp; Estimasi</strong></div>
                <div class="card-body">
                    <form action="<?= base_url(); ?>process/process_servis_tiket.php" method="post">
                        <input type="hidden" name="_csrf" value="<?= $e($csrfToken); ?>">
                        <input type="hidden" name="id_perbaikan" value="<?= $id; ?>">
                        <input type="hidden" name="simpan_estimasi" value="1">
                        <div class="form-group"><label>Diagnosis Teknisi</label><textarea name="diagnosis" class="form-control" rows="4" <?= !$canEdit ? 'disabled' : ''; ?>><?= $e($t['diagnosis']); ?></textarea></div>
                        <div class="form-group"><label>Estimasi Jasa (Rp)</label><input type="number" min="0" step="0.01" name="estimasi_jasa" class="form-control" value="<?= (float) $t['estimasi_jasa']; ?>" <?= !$canEdit ? 'disabled' : ''; ?>></div>
                        <p><strong>Total Estimasi:</strong> <span id="totalEstimasi">Rp <?= number_format($totalEstimate, 0, ',', '.'); ?></span></p>
                        <?php if ($canEdit): ?><button type="submit" class="btn btn-primary btn-sm">Simpan Diagnosis &amp; Estimasi</button><?php endif; ?>
                    </form>
                    <?php if ($t['status_perbaikan'] === 'menunggu_persetujuan'): ?>
                        <div class="mt-3 d-flex">
                            <?php foreach (['disetujui' => 'success', 'ditolak' => 'danger'] as $decision => $color): ?>
                                <form action="<?= base_url(); ?>process/process_servis_tiket.php" method="post" class="mr-2">
                                    <input type="hidden" name="_csrf" value="<?= $e($csrfToken); ?>">
                                    <input type="hidden" name="id_perbaikan" value="<?= $id; ?>">
                                    <input type="hidden" name="keputusan_estimasi" value="<?= $decision; ?>">
                                    <button type="submit" class="btn btn-<?= $color; ?> btn-sm"><?= ucfirst($decision); ?></button>
                                </form>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card shadow mb-4">
                <div class="card-header"><strong>Ubah Status &amp; Timeline</strong></div>
                <div class="card-body">
                    <?php if ($transitions): ?>
                        <form action="<?= base_url(); ?>process/process_servis_tiket.php" method="post" class="mb-3">
                            <input type="hidden" name="_csrf" value="<?= $e($csrfToken); ?>">
                            <input type="hidden" name="id_perbaikan" value="<?= $id; ?>">
                            <input type="hidden" name="ubah_status" value="1">
                            <div class="form-row">
                                <div class="form-group col-md-5"><label>Status berikutnya</label><select name="status_baru" class="form-control" required><option value="">-- Pilih --</option><?php foreach ($transitions as $next): ?><option value="<?= $e($next); ?>"><?= $e(ucwords(str_replace('_', ' ', $next))); ?></option><?php endforeach; ?></select></div>
                                <div class="form-group col-md-7"><label>Catatan</label><input name="catatan" maxlength="255" class="form-control" placeholder="Catatan perubahan status"></div>
                            </div>
                            <button type="submit" class="btn btn-warning btn-sm">Simpan Status</button>
                        </form>
                    <?php else: ?><p class="text-muted">Tiket sudah berada pada status akhir.</p><?php endif; ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($statusLogs as $log): ?>
                            <li class="list-group-item py-2">
                                <strong><?= $e($log['status']); ?></strong> — <?= $e($log['waktu']); ?>
                                <br><small class="text-muted"><?= $e($log['nama_karyawan'] ?? ''); ?></small>
                                <?php
                                $cat_raw = $log['catatan'] ?? '';
                                $cat_json = json_decode($cat_raw, true);
                                if (is_array($cat_json)): ?>
                                    <div class="mt-1">
                                        <?php foreach ($cat_json as $ck => $cv): ?>
                                            <span class="badge badge-light border mr-1"><?= $e(ucwords(str_replace('_', ' ', (string)$ck))); ?>: <strong><?= $e(is_scalar($cv) ? (string)$cv : json_encode($cv)); ?></strong></span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php elseif ($cat_raw !== ''): ?>
                                    <div><small><?= $e($cat_raw); ?></small></div>
                                <?php endif; ?>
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
            <?php if ($canEdit): ?>
                <form id="sparepartForm" action="<?= base_url(); ?>process/process_servis_tiket.php" method="post" class="form-row align-items-end mb-3">
                    <input type="hidden" name="_csrf" value="<?= $e($csrfToken); ?>">
                    <input type="hidden" name="id_perbaikan" value="<?= $id; ?>">
                    <input type="hidden" name="tambah_sparepart" value="1">
                    <div class="form-group col-md-3"><label>Barang Inventori</label><select name="id_barang" id="partItem" class="form-control"><option value="">-- Sparepart Luar --</option><?php foreach ($barangs as $item): ?><option value="<?= (int) $item['id_barang']; ?>" data-price="<?= (float) $item['harga_jual']; ?>"><?= $e($item['kode_barang'] . ' — ' . $item['nama_barang']); ?></option><?php endforeach; ?></select></div>
                    <div class="form-group col-md-2"><label>Gudang</label><select name="id_gudang" id="partWarehouse" class="form-control"><option value="">-- Pilih --</option><?php foreach ($warehouses as $warehouse): ?><option value="<?= (int) $warehouse['id_gudang']; ?>"><?= $e($warehouse['kode'] . ' — ' . $warehouse['nama']); ?></option><?php endforeach; ?></select></div>
                    <div class="form-group col-md-2"><label>Nama Sparepart Luar</label><input name="nama_sparepart" id="partName" class="form-control" maxlength="100" placeholder="Nama manual"></div>
                    <div class="form-group col-md-1"><label>Qty</label><input type="number" name="jumlah" class="form-control" min="1" value="1" required></div>
                    <div class="form-group col-md-2"><label>Harga Satuan</label><input type="number" name="harga_satuan" id="partPrice" class="form-control" min="0" step="0.01" value="0" required></div>
                    <div class="form-group col-md-2"><button type="submit" class="btn btn-primary btn-sm btn-block">Tambah</button></div>
                </form>
            <?php endif; ?>
            <div id="sparepartFeedback" aria-live="polite"></div>
            <div class="table-responsive">
                <table class="table table-sm table-bordered">
                    <thead><tr><th>Sparepart</th><th>Qty</th><th class="text-right">Harga</th><th class="text-right">Subtotal</th><?php if ($canEdit): ?><th>Aksi</th><?php endif; ?></tr></thead>
                    <tbody id="sparepartRows">
                        <?php foreach ($spareparts as $part): ?>
                            <tr data-part-id="<?= (int) $part['id']; ?>">
                                <td><?= $e($part['nama_sparepart']); ?></td>
                                <td><?= (int) $part['jumlah']; ?></td>
                                <td class="text-right"><?= number_format((float) $part['harga_satuan'], 0, ',', '.'); ?></td>
                                <td class="text-right"><?= number_format((float) $part['subtotal'], 0, ',', '.'); ?></td>
                                <?php if ($canEdit): ?><td><button type="button" class="btn btn-danger btn-sm" data-delete-part="<?= (int) $part['id']; ?>">Hapus</button></td><?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$spareparts): ?><tr id="emptyParts"><td colspan="<?= $canEdit ? 5 : 4; ?>" class="text-center text-muted">Belum ada sparepart.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
            <p class="mb-0"><strong>Total Sparepart:</strong> <span id="totalSparepart">Rp <?= number_format((float) $t['harga_sparepart'], 0, ',', '.'); ?></span></p>
            <small class="text-muted">Penambahan dan penghapusan dilakukan tanpa reload halaman; diagnosis yang sedang diketik tetap berada di form.</small>
        </div>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header"><strong>Activity Log Servis</strong></div>
        <div class="card-body">
            <div class="table-responsive"><table class="table table-sm table-striped"><thead><tr><th>Waktu</th><th>Aktivitas</th><th>Actor</th><th>Detail</th></tr></thead><tbody>
                <?php foreach ($activities as $activity): ?>
                    <tr>
                        <td><?= $e($activity['waktu']); ?></td>
                        <td><span class="badge badge-secondary"><?= $e($activity['aksi']); ?></span></td>
                        <td><?= $e($activity['nama_karyawan'] ?? ''); ?></td>
                        <td>
                            <?php
                            $det_raw = $activity['detail'] ?? '';
                            $det_json = json_decode($det_raw, true);
                            if (is_array($det_json)):
                                foreach ($det_json as $dk => $dv): ?>
                                    <span class="badge badge-light border mr-1"><?= $e(ucwords(str_replace('_', ' ', (string)$dk))); ?>: <strong><?= $e(is_scalar($dv) ? (string)$dv : json_encode($dv)); ?></strong></span>
                                <?php endforeach;
                            else: ?>
                                <code><?= $e($det_raw); ?></code>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$activities): ?><tr><td colspan="4" class="text-center text-muted">Belum ada aktivitas yang tercatat.</td></tr><?php endif; ?>
            </tbody></table></div>
        </div>
    </div>
</div>

<?php if ($canEdit): ?>
<script>
(() => {
    const form = document.getElementById('sparepartForm');
    const rows = document.getElementById('sparepartRows');
    const feedback = document.getElementById('sparepartFeedback');
    const currency = value => 'Rp ' + Number(value || 0).toLocaleString('id-ID', {maximumFractionDigits: 0});

    document.getElementById('partItem').addEventListener('change', event => {
        const option = event.target.selectedOptions[0];
        if (event.target.value) {
            document.getElementById('partName').value = option.textContent.split(' — ').slice(1).join(' — ');
            document.getElementById('partPrice').value = option.dataset.price || '0';
            document.getElementById('partWarehouse').required = true;
        } else {
            document.getElementById('partName').value = '';
            document.getElementById('partWarehouse').required = false;
        }
    });

    function renderParts(parts) {
        rows.replaceChildren();
        if (!parts.length) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = 5;
            td.className = 'text-center text-muted';
            td.textContent = 'Belum ada sparepart.';
            tr.appendChild(td);
            rows.appendChild(tr);
            return;
        }
        parts.forEach(part => {
            const tr = document.createElement('tr');
            const values = [part.nama_sparepart, part.jumlah, Number(part.harga_satuan).toLocaleString('id-ID'), Number(part.subtotal).toLocaleString('id-ID')];
            values.forEach((value, index) => {
                const td = document.createElement('td');
                td.textContent = value;
                if (index > 1) td.className = 'text-right';
                tr.appendChild(td);
            });
            const action = document.createElement('td');
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'btn btn-danger btn-sm';
            button.textContent = 'Hapus';
            button.dataset.deletePart = part.id;
            action.appendChild(button);
            tr.appendChild(action);
            rows.appendChild(tr);
        });
    }

    async function send(data) {
        feedback.className = '';
        feedback.textContent = '';
        const response = await fetch(form.action, {
            method: 'POST',
            body: data,
            headers: {'X-Requested-With': 'XMLHttpRequest'}
        });
        const result = await response.json();
        if (!response.ok || !result.ok) throw new Error(result.message || 'Permintaan gagal.');
        renderParts(result.data.spareparts);
        document.getElementById('totalSparepart').textContent = currency(result.data.harga_sparepart);
        document.getElementById('totalEstimasi').textContent = currency(result.data.total_estimasi);
        document.getElementById('decisionValue').textContent = result.data.keputusan_estimasi;
        feedback.className = 'alert alert-success py-2';
        feedback.textContent = result.message;
    }

    form.addEventListener('submit', async event => {
        event.preventDefault();
        const button = form.querySelector('button[type="submit"]');
        button.disabled = true;
        try {
            await send(new FormData(form));
            form.reset();
            document.getElementById('partWarehouse').required = false;
        } catch (error) {
            feedback.className = 'alert alert-danger py-2';
            feedback.textContent = error.message;
        } finally {
            button.disabled = false;
        }
    });

    rows.addEventListener('click', async event => {
        const button = event.target.closest('[data-delete-part]');
        if (!button) return;
        if (!confirm('Hapus sparepart dari tiket ini?')) return;
        button.disabled = true;
        const data = new FormData();
        data.set('_csrf', form.querySelector('[name="_csrf"]').value);
        data.set('id_perbaikan', String(<?= $id; ?>));
        data.set('id_sparepart', button.dataset.deletePart);
        data.set('hapus_sparepart', '1');
        try {
            await send(data);
        } catch (error) {
            feedback.className = 'alert alert-danger py-2';
            feedback.textContent = error.message;
        } finally {
            button.disabled = false;
        }
    });
})();
</script>
<?php endif; ?>
