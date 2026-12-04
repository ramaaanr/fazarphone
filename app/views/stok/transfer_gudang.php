<?php
hakAkses(['admin', 'kasir']);

$gudangs = $con->query("SELECT id_gudang, kode, nama FROM tb_gudang WHERE aktif = 1 ORDER BY id_gudang ASC")->fetch_all(MYSQLI_ASSOC);
$barangs = $con->query("SELECT id_barang, kode_barang, nama_barang, pakai_imei FROM tb_barang ORDER BY nama_barang ASC")->fetch_all(MYSQLI_ASSOC);
$transfers = $con->query(
    "SELECT t.*, ga.nama AS gudang_asal, gt.nama AS gudang_tujuan, b.nama_barang, td.jumlah
     FROM tb_transfer t
     JOIN tb_gudang ga ON ga.id_gudang = t.id_gudang_asal
     JOIN tb_gudang gt ON gt.id_gudang = t.id_gudang_tujuan
     JOIN tb_transfer_detail td ON td.id_transfer = t.id_transfer
     JOIN tb_barang b ON b.id_barang = td.id_barang
     ORDER BY t.id_transfer DESC LIMIT 100"
)->fetch_all(MYSQLI_ASSOC);
?>
<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Transfer Gudang</h1>
        <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#modalTransfer">
            <i class="fas fa-exchange-alt"></i> Buat Transfer
        </button>
    </div>

    <div class="card shadow mb-4">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-sm" id="dataTable">
                    <thead class="thead-light">
                        <tr>
                            <th>Kode</th><th>Tanggal</th><th>Asal</th><th>Tujuan</th><th>Barang</th><th>Qty</th><th>Status</th><th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transfers as $t): ?>
                        <tr>
                            <td><code><?= htmlspecialchars($t['kode']); ?></code></td>
                            <td><?= htmlspecialchars($t['tanggal']); ?></td>
                            <td><?= htmlspecialchars($t['gudang_asal']); ?></td>
                            <td><?= htmlspecialchars($t['gudang_tujuan']); ?></td>
                            <td><?= htmlspecialchars($t['nama_barang']); ?></td>
                            <td><?= (int)$t['jumlah']; ?></td>
                            <td>
                                <span class="badge badge-<?= $t['status'] === 'selesai' ? 'success' : 'secondary'; ?>">
                                    <?= htmlspecialchars($t['status']); ?>
                                </span>
                            </td>
                            <td>
                                <a target="_blank" href="<?= base_url(); ?>process/cetak_transfer.php?id=<?= (int)$t['id_transfer']; ?>" class="btn btn-sm btn-info">Cetak</a>
                                <?php if ($t['status'] === 'selesai'): ?>
                                    <a href="<?= base_url(); ?>process/process_transfer.php?batal=<?= (int)$t['id_transfer']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Batalkan transfer ini?')">Batalkan</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalTransfer" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?= base_url(); ?>process/process_transfer.php" method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Transfer Antar-Gudang</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Tanggal</label>
                    <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d'); ?>" required>
                </div>
                <div class="form-group">
                    <label>Gudang Asal</label>
                    <select name="id_gudang_asal" class="form-control" required>
                        <?php foreach ($gudangs as $g): ?>
                            <option value="<?= (int)$g['id_gudang']; ?>"><?= htmlspecialchars($g['nama']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Gudang Tujuan</label>
                    <select name="id_gudang_tujuan" class="form-control" required>
                        <?php foreach ($gudangs as $g): ?>
                            <option value="<?= (int)$g['id_gudang']; ?>" <?= $g['kode'] === 'TOKO' ? 'selected' : ''; ?>><?= htmlspecialchars($g['nama']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Barang</label>
                    <select name="id_barang" class="form-control" required>
                        <?php foreach ($barangs as $b): ?>
                            <option value="<?= (int)$b['id_barang']; ?>"><?= htmlspecialchars($b['kode_barang'] . ' - ' . $b['nama_barang']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Jumlah</label>
                    <input type="number" name="jumlah" class="form-control" min="1" value="1" required>
                </div>
                <div class="form-group">
                    <label>Catatan</label>
                    <input type="text" name="catatan" class="form-control" maxlength="255">
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" name="simpan" class="btn btn-primary">Simpan Transfer</button>
            </div>
        </form>
    </div>
</div>
