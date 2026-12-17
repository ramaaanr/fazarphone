<?php
// Cegah akses langsung ke file ini - hanya boleh melalui index.php
if (!defined('MAIN_ACCESS')) {
    header('Location: ../../index.php');
    exit();
}

hakAkses(['admin', 'kasir']);

// Cek role user untuk menentukan akses fitur
$is_kasir = ($_SESSION['role'] === 'kasir');
?>

<!-- Begin Page Content -->
<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Inventory Barang</h1>
    </div>

    <!-- Statistik Stok Barang -->
    <div class="row mb-4">
        <?php
        $stats_query = mysqli_query($con, "
            SELECT 
                COUNT(DISTINCT b.id_barang) as total_jenis_barang,
                COALESCE(SUM(sg.stok), 0) + COALESCE(SUM(p.stok_terjual), 0) as total_stok_awal,
                COALESCE(SUM(p.stok_terjual), 0) as total_stok_terjual,
                0 as total_stok_perbaikan,
                COALESCE(SUM(sg.stok), 0) as total_stok_tersisa
            FROM tb_barang b
            LEFT JOIN (SELECT id_barang, SUM(stok) as stok FROM tb_stok_gudang GROUP BY id_barang) sg ON b.id_barang = sg.id_barang
            LEFT JOIN (SELECT id_barang, SUM(stok_dijual) as stok_terjual FROM tb_penjualan GROUP BY id_barang) p ON b.id_barang = p.id_barang
        ");
        $stats = mysqli_fetch_array($stats_query);
        
        $stok_status_query = mysqli_query($con, "
            SELECT 
                SUM(CASE WHEN COALESCE(sg.stok, 0) <= 0 THEN 1 ELSE 0 END) as stok_habis,
                SUM(CASE WHEN COALESCE(sg.stok, 0) BETWEEN 1 AND 5 THEN 1 ELSE 0 END) as stok_menipis,
                SUM(CASE WHEN COALESCE(sg.stok, 0) > 5 THEN 1 ELSE 0 END) as stok_aman
            FROM tb_barang b
            LEFT JOIN (SELECT id_barang, SUM(stok) as stok FROM tb_stok_gudang GROUP BY id_barang) sg ON b.id_barang = sg.id_barang
        ");
        $stok_status = mysqli_fetch_array($stok_status_query);
        ?>
        
        <div class="col-lg-3">
            <div class="card border-left-primary shadow">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Jenis Barang</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($stats['total_jenis_barang'], 0, ',', '.'); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-boxes fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3">
            <div class="card border-left-success shadow">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Stok Aman ( >5 unit)</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($stok_status['stok_aman'], 0, ',', '.'); ?> item
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3">
            <div class="card border-left-warning shadow">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Stok Menipis ( <5 unit)</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($stok_status['stok_menipis'], 0, ',', '.'); ?> item
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-exclamation-triangle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3">
            <div class="card border-left-danger shadow">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                Stok Habis</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($stok_status['stok_habis'], 0, ',', '.'); ?> item
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-times-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Row kedua untuk statistik tambahan -->
    <div class="row mb-4">
        <div class="col-lg-4">
            <div class="card border-left-info shadow">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Total Stok Awal</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($stats['total_stok_awal'], 0, ',', '.'); ?> unit
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-warehouse fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <div class="card border-left-secondary shadow">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-secondary text-uppercase mb-1">
                                Digunakan Perbaikan</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($stats['total_stok_perbaikan'], 0, ',', '.'); ?> unit
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-tools fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <div class="card border-left-dark shadow">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-dark text-uppercase mb-1">
                                Stok Tersisa</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($stats['total_stok_tersisa'], 0, ',', '.'); ?> unit
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-cubes fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Info Box -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="alert alert-info alert-dismissible">
                <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
                <h6><i class="icon fas fa-info-circle"></i> Informasi Inventory</h6>
                <div class="row">
                    <?php if ($is_kasir): ?>
                        <div class="col-md-12">
                            <strong><i class="fas fa-search text-info"></i> Untuk Kasir:</strong><br>
                            <small>Halaman ini untuk <strong>melihat stok barang</strong> yang tersedia untuk dijual. Gunakan fitur pencarian untuk menemukan barang dengan cepat.</small>
                        </div>
                    <?php else: ?>
                        <div class="col-md-6">
                            <strong><i class="fas fa-eye text-info"></i> Halaman Read-Only:</strong><br>
                            <small>Halaman ini hanya untuk <strong>melihat data barang</strong> yang sudah diadakan dari vendor</small>
                        </div>
                        <div class="col-md-6">
                            <strong><i class="fas fa-plus text-success"></i> Tambah Barang Baru:</strong><br>
                            <small>Gunakan menu <strong>Pengadaan Barang</strong> untuk menambah barang baru dari vendor</small>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Alert untuk Stok Menipis (hanya untuk admin) -->
    <?php if (!$is_kasir): 
        // Hitung barang yang stoknya menipis
        $stok_menipis_query = mysqli_query($con, "
            SELECT 
                b.nama_barang, 
                (b.stok_barang - COALESCE(SUM(p.stok_dijual), 0)) as stok_tersisa
            FROM tb_barang b
            LEFT JOIN tb_penjualan p ON b.id_barang = p.id_barang
            GROUP BY b.id_barang
            HAVING stok_tersisa <= 5 AND stok_tersisa > 0
            ORDER BY stok_tersisa ASC
        ");
        
        $stok_habis_query = mysqli_query($con, "
            SELECT 
                b.nama_barang, 
                (b.stok_barang - COALESCE(SUM(p.stok_dijual), 0)) as stok_tersisa
            FROM tb_barang b
            LEFT JOIN tb_penjualan p ON b.id_barang = p.id_barang
            GROUP BY b.id_barang
            HAVING stok_tersisa <= 0
            ORDER BY b.nama_barang ASC
        ");
        
        $count_menipis = mysqli_num_rows($stok_menipis_query);
        $count_habis = mysqli_num_rows($stok_habis_query);
    ?>
        <?php if ($count_habis > 0): ?>
            <div class="alert alert-danger alert-dismissible">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                <h6><i class="fas fa-exclamation-triangle"></i> Peringatan Stok Habis (<?= $count_habis; ?> barang)</h6>
                <div class="row">
                    <?php while ($item = mysqli_fetch_array($stok_habis_query)): ?>
                        <div class="col-md-4">
                            <small>• <?= $item['nama_barang']; ?></small>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if ($count_menipis > 0): ?>
            <div class="alert alert-warning alert-dismissible">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                <h6><i class="fas fa-exclamation-circle"></i> Peringatan Stok Menipis (<?= $count_menipis; ?> barang)</h6>
                <div class="row">
                    <?php mysqli_data_seek($stok_menipis_query, 0); // Reset pointer ?>
                    <?php while ($item = mysqli_fetch_array($stok_menipis_query)): ?>
                        <div class="col-md-6">
                            <small>• <?= $item['nama_barang']; ?> (sisa: <?= $item['stok_tersisa']; ?>)</small>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <div class="d-flex justify-content-between align-items-center">
                <h6 class="m-0 font-weight-bold text-primary">Data Inventory Barang</h6>
                <?php if (!$is_kasir): ?>
                    <a href="?barang_masuk" class="btn btn-success btn-sm">
                        <i class="fas fa-plus"></i> Pengadaan Barang Baru
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="dataTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>NO</th>
                            <th>KODE</th>
                            <th>NAMA</th>
                            <th>JENIS</th>
                            <?php if (!$is_kasir): ?>
                                <th>VENDOR</th>
                            <?php endif; ?>
                            <th>POINT</th>
                            <?php if (!$is_kasir): ?>
                                <th>HARGA BELI</th>
                            <?php endif; ?>
                            <th>HARGA JUAL</th>
                            <th>STOK</th>
                            <th>DESKRIPSI</th>
                            <th>AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $n = 1;
                        
                        // Cek apakah tabel tb_vendor_barang ada
                        $check_table = mysqli_query($con, "SHOW TABLES LIKE 'tb_vendor_barang'");
                        $has_vendor_table = mysqli_num_rows($check_table) > 0;
                        
                        if ($has_vendor_table) {
                            $query = mysqli_query($con, "
                                SELECT 
                                    b.*, 
                                    j.nama_jenis,
                                    COALESCE(MAX(penjualan_sum.total_terjual), 0) as total_terjual,
                                    0 as total_digunakan_perbaikan,
                                    COALESCE(MAX(sg.stok), 0) as stok_tersisa,
                                    MAX(sg.stok_per_gudang) as stok_per_gudang,
                                    GROUP_CONCAT(DISTINCT v.nama_vendor ORDER BY v.nama_vendor SEPARATOR ', ') as vendors
                                FROM tb_barang b
                                LEFT JOIN tb_jenis_barang j ON b.id_jenis = j.id
                                LEFT JOIN (
                                    SELECT sg.id_barang, SUM(sg.stok) AS stok,
                                           GROUP_CONCAT(CONCAT(g.nama, ': ', sg.stok) ORDER BY g.id_gudang SEPARATOR ' | ') AS stok_per_gudang
                                    FROM tb_stok_gudang sg
                                    JOIN tb_gudang g ON g.id_gudang = sg.id_gudang
                                    GROUP BY sg.id_barang
                                ) sg ON b.id_barang = sg.id_barang
                                LEFT JOIN (
                                    SELECT id_barang, SUM(stok_dijual) as total_terjual
                                    FROM tb_penjualan 
                                    GROUP BY id_barang
                                ) penjualan_sum ON b.id_barang = penjualan_sum.id_barang
                                LEFT JOIN tb_vendor_barang vb ON b.id_barang = vb.id_barang
                                LEFT JOIN tb_vendor v ON vb.id_vendor = v.id_vendor
                                GROUP BY b.id_barang
                                ORDER BY b.id_barang DESC
                            ");
                        } else {
                            $query = mysqli_query($con, "
                                SELECT 
                                    b.*, 
                                    j.nama_jenis,
                                    COALESCE(SUM(p.stok_dijual), 0) as total_terjual,
                                    0 as total_digunakan_perbaikan,
                                    COALESCE(MAX(sg.stok), 0) as stok_tersisa,
                                    MAX(sg.stok_per_gudang) as stok_per_gudang,
                                    '' as vendors
                                FROM tb_barang b
                                LEFT JOIN tb_jenis_barang j ON b.id_jenis = j.id
                                LEFT JOIN (
                                    SELECT sg.id_barang, SUM(sg.stok) AS stok,
                                           GROUP_CONCAT(CONCAT(g.nama, ': ', sg.stok) ORDER BY g.id_gudang SEPARATOR ' | ') AS stok_per_gudang
                                    FROM tb_stok_gudang sg
                                    JOIN tb_gudang g ON g.id_gudang = sg.id_gudang
                                    GROUP BY sg.id_barang
                                ) sg ON b.id_barang = sg.id_barang
                                LEFT JOIN tb_penjualan p ON b.id_barang = p.id_barang
                                GROUP BY b.id_barang
                                ORDER BY b.id_barang DESC
                            ");
                        }
                        
                        while ($row = mysqli_fetch_array($query)):
                            $stok_awal = $row['stok_barang'];
                            $stok_terjual = $row['total_terjual'];
                            $stok_digunakan_perbaikan = $row['total_digunakan_perbaikan'] ?? 0;
                            $stok_tersisa = $row['stok_tersisa'];
                            $belum_pernah_terjual = ($stok_terjual == 0 && $stok_digunakan_perbaikan == 0);
                            
                            // Cek apakah barang berasal dari pengadaan
                            $cek_pengadaan = mysqli_query($con, "SELECT COUNT(*) as total FROM tb_bm_detail WHERE id_barang = {$row['id_barang']}");
                            $dari_pengadaan = mysqli_fetch_assoc($cek_pengadaan)['total'] > 0;
                            
                            // Status stok untuk styling
                            $stok_status = '';
                            $stok_class = '';
                            if ($stok_tersisa <= 0) {
                                $stok_status = 'Habis';
                                $stok_class = 'text-danger font-weight-bold';
                            } elseif ($stok_tersisa <= 5) {
                                $stok_status = 'Menipis';
                                $stok_class = 'text-warning font-weight-bold';
                            } else {
                                $stok_status = 'Tersedia';
                                $stok_class = 'text-success';
                            }
                        ?>
                            <tr>
                                <td><?= $n++; ?></td>
                                <td><?= $row['kode_barang']; ?></td>
                                <td><?= $row['nama_barang']; ?></td>
                                <td><?= $row['nama_jenis']; ?></td>
                                <?php if (!$is_kasir): ?>
                                    <td>
                                        <?php if ($row['vendors']): ?>
                                            <small class="text-muted"><?= $row['vendors']; ?></small>
                                        <?php else: ?>
                                            <small class="text-danger">Tidak ada vendor</small>
                                        <?php endif; ?>
                                    </td>
                                <?php endif; ?>
                                <td><?= $row['point_barang']; ?></td>
                                <?php if (!$is_kasir): ?>
                                    <td>Rp. <?= number_format($row['harga_beli'], 0, ',', '.'); ?></td>
                                <?php endif; ?>
                                <td>Rp. <?= number_format($row['harga_jual'], 0, ',', '.'); ?></td>
                                <td>
                                    <span class="<?= $stok_class; ?>">
                                        <?= $stok_tersisa; ?> unit
                                    </span>
                                    <br>
                                    <small class="text-muted">
                                        Awal: <?= $stok_awal; ?> | Terjual: <?= $stok_terjual; ?>
                                        <?php if ($stok_digunakan_perbaikan > 0): ?>
                                            | Perbaikan: <?= $stok_digunakan_perbaikan; ?>
                                        <?php endif; ?>
                                        <?php if (!$is_kasir): ?>
                                            | Status: <?= $stok_status; ?>
                                        <?php endif; ?>
                                    </small>
                                    <?php if (!empty($row['stok_per_gudang'])): ?>
                                        <br>
                                        <?php foreach (explode(' | ', $row['stok_per_gudang']) as $pg): ?>
                                            <span class="badge badge-light border mr-1"><?= htmlspecialchars($pg); ?></span>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                    <?php if (!$is_kasir): ?>
                                        <br>
                                        <?php if ($dari_pengadaan): ?>
                                            <small class="badge badge-info">Dari Pengadaan</small>
                                        <?php endif; ?>
                                        <?php if ($row['id_jenis'] == 1 && $stok_digunakan_perbaikan > 0): ?>
                                            <small class="badge badge-primary">Digunakan di Perbaikan</small>
                                        <?php endif; ?>
                                        <?php if (!$belum_pernah_terjual && $stok_tersisa > 0): ?>
                                            <small class="badge badge-warning">Ada Stok Tersisa</small>
                                        <?php elseif (!$belum_pernah_terjual && $stok_tersisa == 0): ?>
                                            <small class="badge badge-success">Stok Sesuai</small>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                                <td><?= $row['deskripsi_barang']; ?></td>
                                <td>
                                    <div class="d-inline-flex">
                                        <a href="#barangModal" data-toggle="modal" onclick="viewBarang(<?= $row['id_barang']; ?>)" class="btn btn-sm btn-circle btn-info mr-2" title="Lihat Detail"><i class="fas fa-eye"></i></a>
                                        
                                        <?php if (!$is_kasir): ?>
                                            <?php if ($dari_pengadaan): ?>
                                                <!-- Barang dari pengadaan -->
                                                <?php if ($belum_pernah_terjual && $stok_tersisa > 0): ?>
                                                    <!-- Belum terjual - bisa kosongkan stok -->
                                                    <a href="<?= base_url(); ?>/process/process_barang.php?act=<?= encrypt('clear_stock'); ?>&id=<?= encrypt($row['id_barang']); ?>&from=stok_barang" 
                                                       class="btn btn-sm btn-circle btn-warning btn-konfirmasi mr-2" 
                                                       title="Kosongkan Stok (Belum Pernah Terjual)"
                                                       data-message="Barang ini belum pernah terjual. Apakah Anda yakin ingin mengosongkan stok barang '<?= $row['nama_barang']; ?>'?">
                                                       <i class="fas fa-minus-circle"></i>
                                                    </a>
                                                <?php elseif (!$belum_pernah_terjual && $stok_tersisa > 0): ?>
                                                    <!-- Sudah terjual dan masih ada stok - hapus stok tersisa -->
                                                    <a href="<?= base_url(); ?>/process/process_barang.php?act=<?= encrypt('clear_remaining_stock'); ?>&id=<?= encrypt($row['id_barang']); ?>&from=stok_barang" 
                                                       class="btn btn-sm btn-circle btn-danger btn-konfirmasi mr-2" 
                                                       title="Hapus Stok Tersisa (Tidak Laku)"
                                                       data-message="Barang ini sudah pernah terjual tapi masih ada stok tersisa. Apakah Anda yakin ingin menghapus stok yang tidak laku dari '<?= $row['nama_barang']; ?>'? Stok akan disesuaikan dengan jumlah yang sudah terjual.">
                                                       <i class="fas fa-trash-alt"></i>
                                                    </a>
                                                <?php else: ?>
                                                    <!-- Tidak ada stok atau sudah sesuai -->
                                                    <span class="btn btn-sm btn-circle btn-secondary disabled" title="Stok Sudah Sesuai">
                                                        <i class="fas fa-check"></i>
                                                    </span>
                                                <?php endif; ?>
                                            <?php elseif ($belum_pernah_terjual): ?>
                                                <!-- Barang manual/bukan dari pengadaan dan belum terjual -->
                                                <a href="<?= base_url(); ?>/process/process_barang.php?act=<?= encrypt('delete'); ?>&id=<?= encrypt($row['id_barang']); ?>&from=stok_barang" 
                                                   class="btn btn-sm btn-circle btn-danger btn-hapus mr-2" 
                                                   title="Hapus Barang (Belum Pernah Terjual)">
                                                   <i class="fas fa-trash"></i>
                                                </a>
                                                <?php if ($stok_tersisa > 0): ?>
                                                    <a href="<?= base_url(); ?>/process/process_barang.php?act=<?= encrypt('clear_stock'); ?>&id=<?= encrypt($row['id_barang']); ?>&from=stok_barang" 
                                                       class="btn btn-sm btn-circle btn-warning btn-konfirmasi mr-2" 
                                                       title="Kosongkan Stok (Belum Pernah Terjual)"
                                                       data-message="Apakah Anda yakin ingin mengosongkan stok barang '<?= $row['nama_barang']; ?>'?">
                                                       <i class="fas fa-minus-circle"></i>
                                                    </a>
                                                <?php endif; ?>
                                            <?php elseif ($stok_tersisa > 0): ?>
                                                <!-- Barang sudah terjual tapi masih ada stok tersisa -->
                                                <a href="<?= base_url(); ?>/process/process_barang.php?act=<?= encrypt('clear_remaining_stock'); ?>&id=<?= encrypt($row['id_barang']); ?>&from=stok_barang" 
                                                   class="btn btn-sm btn-circle btn-danger btn-konfirmasi mr-2" 
                                                   title="Hapus Stok Tersisa (Tidak Laku)"
                                                   data-message="Barang ini sudah pernah terjual tapi masih ada stok tersisa. Apakah Anda yakin ingin menghapus stok yang tidak laku dari '<?= $row['nama_barang']; ?>'? Stok akan disesuaikan dengan jumlah yang sudah terjual.">
                                                   <i class="fas fa-trash-alt"></i>
                                                </a>
                                            <?php else: ?>
                                                <!-- Tidak ada aksi - stok sudah sesuai dengan yang terjual -->
                                                <span class="btn btn-sm btn-circle btn-success disabled" title="Stok Sudah Sesuai dengan Penjualan">
                                                    <i class="fas fa-check"></i>
                                                </span>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="barangModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Detail Barang</h5>
                <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label><strong>Kode Barang</strong></label>
                            <p id="view_kode_barang" class="form-control-plaintext border rounded p-2 bg-light"></p>
                        </div>
                    </div>
                    <div class="col-md-12">
                        <div class="form-group">
                            <label><strong>Nama Barang</strong></label>
                            <p id="view_nama_barang" class="form-control-plaintext border rounded p-2 bg-light"></p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label><strong>Jenis Barang</strong></label>
                            <p id="view_jenis_barang" class="form-control-plaintext border rounded p-2 bg-light"></p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label><strong>Point</strong></label>
                            <p id="view_point_barang" class="form-control-plaintext border rounded p-2 bg-light"></p>
                        </div>
                    </div>
                    <?php if (!$is_kasir): ?>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label><strong>Harga Beli</strong></label>
                                <p id="view_harga_beli" class="form-control-plaintext border rounded p-2 bg-light"></p>
                            </div>
                        </div>
                    <?php endif; ?>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label><strong>Harga Jual</strong></label>
                            <p id="view_harga_jual" class="form-control-plaintext border rounded p-2 bg-light"></p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label><strong>Stok Tersedia</strong></label>
                            <p id="view_stok_barang" class="form-control-plaintext border rounded p-2 bg-light"></p>
                        </div>
                    </div>
                    <?php if (!$is_kasir): ?>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label><strong>Vendor</strong></label>
                                <div id="view_vendors" class="form-control-plaintext border rounded p-2 bg-light"></div>
                            </div>
                        </div>
                    <?php endif; ?>
                    <div class="col-md-12">
                        <div class="form-group">
                            <label><strong>Deskripsi Barang</strong></label>
                            <p id="view_deskripsi_barang" class="form-control-plaintext border rounded p-2 bg-light"></p>
                        </div>
                    </div>
                </div>
                <hr class="sidebar-divider">
                <button class="btn btn-secondary" type="button" data-dismiss="modal"><i class="fas fa-times"></i> Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
    function viewBarang(id) {
        $.ajax({
            type: "POST",
            data: { id: id },
            url: '<?= base_url(); ?>process/view_barang_detail.php',
            dataType: 'json',
            success: function(data) {
                $('#view_kode_barang').text(data.kode_barang);
                $('#view_nama_barang').text(data.nama_barang);
                $('#view_jenis_barang').text(data.nama_jenis);
                $('#view_point_barang').text(data.point_barang + ' point');
                
                <?php if (!$is_kasir): ?>
                    $('#view_harga_beli').text('Rp. ' + new Intl.NumberFormat('id-ID').format(data.harga_beli));
                <?php endif; ?>
                
                $('#view_harga_jual').text('Rp. ' + new Intl.NumberFormat('id-ID').format(data.harga_jual));
                let gHtml = data.stok_barang + ' unit';
                if (data.gudang_stok && data.gudang_stok.length > 0) {
                    gHtml += '<table class="table table-sm table-bordered mt-2 mb-0"><thead><tr><th>Gudang</th><th class="text-right">Stok</th></tr></thead><tbody>';
                    data.gudang_stok.forEach(function(g) {
                        gHtml += `<tr><td>${g.nama_gudang}</td><td class="text-right font-weight-bold">${g.stok}</td></tr>`;
                    });
                    gHtml += '</tbody></table>';
                }
                if (data.unit_serial && data.unit_serial.length > 0) {
                    gHtml += '<table class="table table-sm table-bordered mt-2 mb-0"><thead><tr><th>IMEI 1</th><th>IMEI 2</th><th>Serial</th><th>Gudang</th><th>Status</th></tr></thead><tbody>';
                    data.unit_serial.forEach(function(u) {
                        gHtml += `<tr><td><code>${u.imei || '-'}</code></td><td><code>${u.imei2 || '-'}</code></td><td>${u.serial_number || '-'}</td><td>${u.nama_gudang}</td><td><span class="badge badge-info">${u.status}</span></td></tr>`;
                    });
                    gHtml += '</tbody></table>';
                }
                $('#view_stok_barang').html(gHtml);
                $('#view_deskripsi_barang').text(data.deskripsi_barang);
                
                <?php if (!$is_kasir): ?>
                    // Tampilkan vendors
                    if (data.vendors && data.vendors.length > 0) {
                        let vendorHtml = '';
                        data.vendors.forEach(function(vendor) {
                            vendorHtml += `<span class="badge badge-info mr-1">${vendor.nama_vendor}</span>`;
                        });
                        $('#view_vendors').html(vendorHtml);
                    } else {
                        $('#view_vendors').html('<span class="text-muted">Tidak ada vendor</span>');
                    }
                <?php endif; ?>
            }
        });
    }

    // Script untuk konfirmasi dengan pesan khusus
    $(document).ready(function() {
        $('.btn-konfirmasi').click(function(e) {
            e.preventDefault();
            var href = $(this).attr('href');
            var message = $(this).data('message');
            var title = 'Konfirmasi';
            var confirmText = 'Ya, Lakukan!';
            var confirmColor = '#f6c23e';
            
            // Customize berdasarkan jenis aksi
            if (href.includes('clear_remaining_stock')) {
                title = 'Hapus Stok Tersisa';
                confirmText = 'Ya, Hapus Stok Tersisa!';
                confirmColor = '#d33';
            } else if (href.includes('clear_stock')) {
                title = 'Kosongkan Stok';
                confirmText = 'Ya, Kosongkan!';
                confirmColor = '#f6c23e';
            }
            
            Swal.fire({
                title: title,
                text: message,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: confirmColor,
                cancelButtonColor: '#6c757d',
                confirmButtonText: confirmText,
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = href;
                }
            });
        });

        // Konfirmasi hapus barang
        $('.btn-hapus').click(function(e) {
            e.preventDefault();
            var href = $(this).attr('href');
            
            Swal.fire({
                title: 'Konfirmasi Hapus Barang',
                text: 'Apakah Anda yakin ingin menghapus barang ini? Aksi ini tidak dapat dibatalkan!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = href;
                }
            });
        });
    });
</script>
