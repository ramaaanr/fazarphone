<?php
hakAkses(['admin', 'kasir']);
include_once(__DIR__ . '/../../config/tagihan.php');
$csrf_token = tagihan_csrf_token();
$penjualans = $con->query("SELECT id_penjualan, kode_transaksi, tanggal, stok_dijual, total_bayar FROM tb_penjualan ORDER BY id_penjualan DESC LIMIT 100")->fetch_all(MYSQLI_ASSOC);
$returs = $con->query(
    "SELECT r.*, p.kode_transaksi
     FROM tb_retur_penjualan r
     JOIN tb_penjualan p ON p.id_penjualan = r.id_penjualan
     ORDER BY r.id_retur_penjualan DESC LIMIT 100"
)->fetch_all(MYSQLI_ASSOC);
?>
<div class="container-fluid">
    <h1 class="h3 mb-4 text-gray-800">Retur Penjualan</h1>
    <div class="card shadow mb-4">
        <div class="card-header"><strong>Buat Retur Penjualan</strong></div>
        <div class="card-body">
            <form action="<?= base_url(); ?>process/process_retur_penjualan.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token); ?>">
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label>Transaksi Penjualan</label>
                        <select name="id_penjualan" class="form-control" required>
                            <option value="">-- Pilih Transaksi --</option>
                            <?php foreach ($penjualans as $p): ?>
                                <option value="<?= (int)$p['id_penjualan']; ?>"><?= htmlspecialchars($p['kode_transaksi'] . ' (' . $p['tanggal'] . ' | Qty: ' . $p['stok_dijual'] . ')'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2 form-group">
                        <label>Jumlah Retur</label>
                        <input type="number" name="jumlah" class="form-control" min="1" value="1" required>
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Alasan</label>
                        <select name="alasan" class="form-control">
                            <option value="cacat">Cacat</option>
                            <option value="tidak_sesuai">Tidak Sesuai</option>
                            <option value="salah_beli">Salah Beli</option>
                            <option value="lainnya">Lainnya</option>
                        </select>
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Nilai Retur (Rp, opsional)</label>
                        <input type="number" name="nilai_retur" class="form-control" min="0" placeholder="Otomatis proporsional">
                    </div>
                </div>
                <div class="form-check mb-3">
                    <input type="checkbox" name="layak_jual" value="1" class="form-check-input" id="layakJual" checked>
                    <label class="form-check-label" for="layakJual">Layak jual kembali (kembalikan ke stok gudang)</label>
                </div>
                <button type="submit" name="simpan" class="btn btn-primary btn-sm">Proses Retur</button>
            </form>
        </div>
    </div>

    <div class="card shadow mb-4">
        <div class="card-body table-responsive">
            <table class="table table-bordered table-sm" id="dataTable">
                <thead class="thead-light"><tr><th>Kode</th><th>TRX</th><th>Tanggal</th><th>Qty</th><th>Alasan</th><th>Layak Jual</th><th class="text-right">Nilai Retur</th><th class="text-right">Potong Piutang</th></tr></thead>
                <tbody>
                    <?php foreach ($returs as $r): ?>
                    <tr>
                        <td><code><?= htmlspecialchars($r['kode']); ?></code></td>
                        <td><?= htmlspecialchars($r['kode_transaksi']); ?></td>
                        <td><?= htmlspecialchars($r['tanggal']); ?></td>
                        <td><?= (int)$r['jumlah']; ?></td>
                        <td><?= htmlspecialchars($r['alasan']); ?></td>
                        <td><?= $r['layak_jual'] ? 'Ya' : 'Tidak'; ?></td>
                        <td class="text-right"><?= number_format((float)$r['nilai_retur'], 0, ',', '.'); ?></td>
                        <td class="text-right"><?= number_format((float)$r['potong_piutang'], 0, ',', '.'); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
