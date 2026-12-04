<?php
hakAkses(['admin', 'kasir']);
$tab = $_GET['tab'] ?? 'gudang';
$id_gudang = (int)($_GET['id_gudang'] ?? 0);
$id_jenis = (int)($_GET['id_jenis'] ?? 0);
$warna = trim($_GET['warna'] ?? '');
$kapasitas = trim($_GET['kapasitas'] ?? '');
$di_bawah_min = isset($_GET['di_bawah_min']) ? 1 : 0;

$gudangs = $con->query("SELECT id_gudang, nama FROM tb_gudang WHERE aktif = 1 ORDER BY id_gudang ASC")->fetch_all(MYSQLI_ASSOC);
$jenis_list = $con->query("SELECT id, nama_jenis FROM tb_jenis_barang ORDER BY nama_jenis ASC")->fetch_all(MYSQLI_ASSOC);
?>
<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Laporan Stok Real-Time</h1>
        <a target="_blank" href="<?= base_url(); ?>process/cetak_stok.php" class="btn btn-sm btn-primary shadow-sm">
            <i class="fas fa-print fa-sm text-white-50"></i> Cetak Stok
        </a>
    </div>

    <ul class="nav nav-tabs mb-3">
        <li class="nav-item"><a class="nav-link <?= $tab === 'gudang' ? 'active' : ''; ?>" href="?lap_stok&tab=gudang">Per Gudang</a></li>
        <li class="nav-item"><a class="nav-link <?= $tab === 'imei' ? 'active' : ''; ?>" href="?lap_stok&tab=imei">Daftar IMEI</a></li>
        <li class="nav-item"><a class="nav-link <?= $tab === 'kartu' ? 'active' : ''; ?>" href="?lap_stok&tab=kartu">Kartu Stok</a></li>
    </ul>

    <div class="card shadow mb-4">
        <div class="card-body">
            <?php if ($tab === 'gudang'): ?>
                <form method="GET" class="form-inline mb-3">
                    <input type="hidden" name="lap_stok" value="1">
                    <input type="hidden" name="tab" value="gudang">
                    <select name="id_gudang" class="form-control mr-2">
                        <option value="0">Semua Gudang</option>
                        <?php foreach ($gudangs as $g): ?>
                            <option value="<?= (int)$g['id_gudang']; ?>" <?= $id_gudang === (int)$g['id_gudang'] ? 'selected' : ''; ?>><?= htmlspecialchars($g['nama']); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="id_jenis" class="form-control mr-2">
                        <option value="0">Semua Jenis</option>
                        <?php foreach ($jenis_list as $j): ?>
                            <option value="<?= (int)$j['id']; ?>" <?= $id_jenis === (int)$j['id'] ? 'selected' : ''; ?>><?= htmlspecialchars($j['nama_jenis']); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="text" name="warna" class="form-control mr-2" placeholder="Warna" value="<?= htmlspecialchars($warna); ?>">
                    <input type="text" name="kapasitas" class="form-control mr-2" placeholder="Kapasitas" value="<?= htmlspecialchars($kapasitas); ?>">
                    <label class="mr-2"><input type="checkbox" name="di_bawah_min" value="1" <?= $di_bawah_min ? 'checked' : ''; ?>> Di bawah minimum</label>
                    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                </form>
                <?php
                $sql = "SELECT b.kode_barang, b.nama_barang, j.nama_jenis, b.warna, b.kapasitas, g.nama AS nama_gudang, sg.stok,
                               COALESCE(sg.stok_minimum, CAST(p.nilai AS UNSIGNED), 5) AS minimum
                        FROM tb_stok_gudang sg
                        JOIN tb_barang b ON b.id_barang = sg.id_barang
                        JOIN tb_gudang g ON g.id_gudang = sg.id_gudang
                        LEFT JOIN tb_jenis_barang j ON j.id = b.id_jenis
                        LEFT JOIN tb_pengaturan p ON p.kunci = 'stok_minimum_default'
                        WHERE 1=1";
                $types = ''; $params = [];
                if ($id_gudang > 0) { $sql .= " AND sg.id_gudang = ?"; $types .= 'i'; $params[] = $id_gudang; }
                if ($id_jenis > 0)  { $sql .= " AND b.id_jenis = ?";  $types .= 'i'; $params[] = $id_jenis; }
                if ($warna !== '')  { $sql .= " AND b.warna LIKE ?";  $types .= 's'; $params[] = "%$warna%"; }
                if ($kapasitas !== '') { $sql .= " AND b.kapasitas LIKE ?"; $types .= 's'; $params[] = "%$kapasitas%"; }
                if ($di_bawah_min)  { $sql .= " AND sg.stok < COALESCE(sg.stok_minimum, CAST(p.nilai AS UNSIGNED), 5)"; }
                $sql .= " ORDER BY b.nama_barang ASC, g.id_gudang ASC";
                $st = $con->prepare($sql);
                if ($types !== '') $st->bind_param($types, ...$params);
                $st->execute();
                $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
                $st->close();
                ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm" id="dataTable">
                        <thead class="thead-light">
                            <tr><th>Kode</th><th>Barang</th><th>Jenis</th><th>Warna</th><th>Kapasitas</th><th>Gudang</th><th class="text-right">Stok</th><th class="text-right">Min</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $r): ?>
                            <tr class="<?= $r['stok'] < $r['minimum'] ? 'table-danger' : ''; ?>">
                                <td><code><?= htmlspecialchars($r['kode_barang']); ?></code></td>
                                <td><?= htmlspecialchars($r['nama_barang']); ?></td>
                                <td><?= htmlspecialchars($r['nama_jenis'] ?? '-'); ?></td>
                                <td><?= htmlspecialchars($r['warna'] ?? '-'); ?></td>
                                <td><?= htmlspecialchars($r['kapasitas'] ?? '-'); ?></td>
                                <td><?= htmlspecialchars($r['nama_gudang']); ?></td>
                                <td class="text-right font-weight-bold"><?= (int)$r['stok']; ?></td>
                                <td class="text-right"><?= (int)$r['minimum']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php elseif ($tab === 'imei'): ?>
                <?php
                $imeis = $con->query(
                    "SELECT u.*, b.kode_barang, b.nama_barang, g.nama AS nama_gudang
                     FROM tb_unit_serial u
                     JOIN tb_barang b ON b.id_barang = u.id_barang
                     JOIN tb_gudang g ON g.id_gudang = u.id_gudang
                     ORDER BY u.id_unit DESC LIMIT 500"
                )->fetch_all(MYSQLI_ASSOC);
                ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm" id="dataTable">
                        <thead class="thead-light"><tr><th>IMEI 1</th><th>IMEI 2</th><th>Serial</th><th>Barang</th><th>Gudang</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php foreach ($imeis as $u): ?>
                            <tr>
                                <td><code><?= htmlspecialchars($u['imei'] ?? '-'); ?></code></td>
                                <td><code><?= htmlspecialchars($u['imei2'] ?? '-'); ?></code></td>
                                <td><?= htmlspecialchars($u['serial_number'] ?? '-'); ?></td>
                                <td><?= htmlspecialchars($u['kode_barang'] . ' - ' . $u['nama_barang']); ?></td>
                                <td><?= htmlspecialchars($u['nama_gudang']); ?></td>
                                <td><span class="badge badge-info"><?= htmlspecialchars($u['status']); ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <?php
                $id_barang_k = (int)($_GET['id_barang'] ?? 0);
                $barangs_k = $con->query("SELECT id_barang, kode_barang, nama_barang FROM tb_barang ORDER BY nama_barang ASC")->fetch_all(MYSQLI_ASSOC);
                ?>
                <form method="GET" class="form-inline mb-3">
                    <input type="hidden" name="lap_stok" value="1">
                    <input type="hidden" name="tab" value="kartu">
                    <select name="id_barang" class="form-control mr-2" required>
                        <option value="">-- Pilih Barang --</option>
                        <?php foreach ($barangs_k as $bk): ?>
                            <option value="<?= (int)$bk['id_barang']; ?>" <?= $id_barang_k === (int)$bk['id_barang'] ? 'selected' : ''; ?>><?= htmlspecialchars($bk['kode_barang'] . ' - ' . $bk['nama_barang']); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-primary btn-sm">Tampilkan Kartu Stok</button>
                </form>
                <?php if ($id_barang_k > 0):
                    $stK = $con->prepare("SELECT m.*, g.nama AS nama_gudang FROM tb_mutasi_stok m JOIN tb_gudang g ON g.id_gudang = m.id_gudang WHERE m.id_barang = ? ORDER BY m.id_mutasi ASC");
                    $stK->bind_param('i', $id_barang_k);
                    $stK->execute();
                    $muts = $stK->get_result()->fetch_all(MYSQLI_ASSOC);
                    $stK->close();
                    $saldo = 0;
                ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm">
                        <thead class="thead-light"><tr><th>Tanggal</th><th>Gudang</th><th>Tipe</th><th>Keterangan</th><th class="text-right">Jumlah</th><th class="text-right">Saldo</th></tr></thead>
                        <tbody>
                            <?php foreach ($muts as $m): $saldo += (int)$m['jumlah']; ?>
                            <tr>
                                <td><?= htmlspecialchars($m['tanggal']); ?></td>
                                <td><?= htmlspecialchars($m['nama_gudang']); ?></td>
                                <td><code><?= htmlspecialchars($m['ref_tipe']); ?></code></td>
                                <td><?= htmlspecialchars($m['keterangan'] ?? ''); ?></td>
                                <td class="text-right <?= $m['jumlah'] >= 0 ? 'text-success' : 'text-danger'; ?>"><?= (int)$m['jumlah']; ?></td>
                                <td class="text-right font-weight-bold"><?= $saldo; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
