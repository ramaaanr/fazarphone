<?php
hakAkses(['admin']);

$keys = ['saldo_awal_kas', 'saldo_awal_persediaan', 'tanggal_saldo_awal'];
$cfg = array_fill_keys($keys, '');
$stmt = $con->prepare("SELECT kunci, nilai FROM tb_pengaturan WHERE kunci IN ('saldo_awal_kas', 'saldo_awal_persediaan', 'tanggal_saldo_awal')");
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $cfg[$row['kunci']] = $row['nilai'];
}
$stmt->close();
?>
<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Pengaturan Keuangan</h1>
    </div>

    <div class="card shadow mb-4" style="max-width: 600px;">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Saldo Awal & Tanggal Cutover</h6>
        </div>
        <div class="card-body">
            <form action="<?= base_url(); ?>process/process_pengaturan_keuangan.php" method="POST">
                <div class="form-group">
                    <label for="tanggal_saldo_awal">Tanggal Saldo Awal</label>
                    <input type="date" class="form-control" id="tanggal_saldo_awal" name="tanggal_saldo_awal"
                        value="<?= htmlspecialchars($cfg['tanggal_saldo_awal'] ?: '2026-01-01'); ?>" required>
                </div>
                <div class="form-group">
                    <label for="saldo_awal_kas">Saldo Awal Kas (Rp)</label>
                    <input type="number" step="0.01" min="0" class="form-control" id="saldo_awal_kas" name="saldo_awal_kas"
                        value="<?= htmlspecialchars($cfg['saldo_awal_kas'] ?: '0'); ?>" required>
                </div>
                <div class="form-group">
                    <label for="saldo_awal_persediaan">Saldo Awal Persediaan (Rp)</label>
                    <input type="number" step="0.01" min="0" class="form-control" id="saldo_awal_persediaan" name="saldo_awal_persediaan"
                        value="<?= htmlspecialchars($cfg['saldo_awal_persediaan'] ?: '0'); ?>" required>
                </div>
                <button type="submit" name="simpan" class="btn btn-primary">
                    <i class="fas fa-save"></i> Simpan Pengaturan
                </button>
            </form>
        </div>
    </div>
</div>
