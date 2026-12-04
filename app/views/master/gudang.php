<?php
hakAkses(['admin']);
$res = $con->query("SELECT * FROM tb_gudang ORDER BY id_gudang ASC");
$gudangs = $res->fetch_all(MYSQLI_ASSOC);
?>
<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Master Gudang</h1>
        <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#modalTambahGudang">
            <i class="fas fa-plus"></i> Tambah Gudang
        </button>
    </div>

    <div class="card shadow mb-4">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-sm" id="dataTable">
                    <thead class="thead-light">
                        <tr>
                            <th>Kode</th><th>Nama Gudang</th><th>Alamat</th><th>Status</th><th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($gudangs as $g): ?>
                        <tr>
                            <td><code><?= htmlspecialchars($g['kode']); ?></code></td>
                            <td><?= htmlspecialchars($g['nama']); ?></td>
                            <td><?= htmlspecialchars($g['alamat'] ?? '-'); ?></td>
                            <td>
                                <span class="badge badge-<?= $g['aktif'] ? 'success' : 'secondary'; ?>">
                                    <?= $g['aktif'] ? 'Aktif' : 'Nonaktif'; ?>
                                </span>
                            </td>
                            <td>
                                <a href="<?= base_url(); ?>process/process_gudang.php?toggle=<?= (int)$g['id_gudang']; ?>" class="btn btn-sm btn-warning">
                                    <?= $g['aktif'] ? 'Nonaktifkan' : 'Aktifkan'; ?>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalTambahGudang" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?= base_url(); ?>process/process_gudang.php" method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tambah Gudang</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Kode Gudang</label>
                    <input type="text" name="kode" class="form-control" maxlength="20" required placeholder="Mis. CAB1">
                </div>
                <div class="form-group">
                    <label>Nama Gudang</label>
                    <input type="text" name="nama" class="form-control" maxlength="100" required>
                </div>
                <div class="form-group">
                    <label>Alamat</label>
                    <input type="text" name="alamat" class="form-control" maxlength="255">
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" name="tambah" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>
