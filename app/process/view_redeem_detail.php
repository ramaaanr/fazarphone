<?php
session_start();
include ('../config/conn.php');
include ('../config/function.php');

if(isset($_POST['id_hadiah'])){
    $id_hadiah = $_POST['id_hadiah'];
    
    // Ambil data hadiah lengkap
    $hadiah_query = mysqli_query($con, "SELECT * FROM tb_hadiah WHERE id_hadiah='$id_hadiah'");
    $hadiah = mysqli_fetch_array($hadiah_query);
    
    // Statistik redeem untuk hadiah ini
    $stats_query = mysqli_query($con, "
        SELECT 
            COUNT(*) as total_redeem,
            SUM(CASE WHEN status_redeem = 'selesai' THEN 1 ELSE 0 END) as redeem_selesai,
            SUM(CASE WHEN status_redeem = 'pending' THEN 1 ELSE 0 END) as redeem_pending,
            SUM(CASE WHEN status_redeem = 'dibatalkan' THEN 1 ELSE 0 END) as redeem_dibatalkan
        FROM tb_redeem WHERE id_hadiah = '$id_hadiah'
    ");
    $stats = mysqli_fetch_array($stats_query);
    
    // Pastikan semua nilai statistik tidak null
    $stats['total_redeem'] = $stats['total_redeem'] ?: 0;
    $stats['redeem_selesai'] = $stats['redeem_selesai'] ?: 0;
    $stats['redeem_pending'] = $stats['redeem_pending'] ?: 0;
    $stats['redeem_dibatalkan'] = $stats['redeem_dibatalkan'] ?: 0;
    
    // Informasi detail hadiah
    ?>
    <div class="row mb-4">
        <div class="col-md-4">
            <?php if($hadiah['gambar_hadiah']): ?>
                <img src="/fazarphone/assets/img/hadiah/<?= htmlspecialchars($hadiah['gambar_hadiah']); ?>" 
                     class="img-fluid rounded shadow" 
                     alt="<?= htmlspecialchars($hadiah['nama_hadiah']); ?>" 
                     style="max-height: 250px;">
            <?php else: ?>
                <div class="bg-light rounded d-flex align-items-center justify-content-center shadow" style="height: 200px;">
                    <div class="text-center text-muted">
                        <i class="fas fa-gift fa-3x mb-2"></i>
                        <p class="mb-0">Tidak ada gambar</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <div class="col-md-8">
            <h5 class="font-weight-bold text-primary"><?= $hadiah['nama_hadiah']; ?></h5>
            <div class="row">
                <div class="col-sm-6">
                    <p class="mb-2"><strong>Poin Dibutuhkan:</strong><br><span class="text-success h5"><?= number_format($hadiah['poin_dibutuhkan'], 0, ',', '.'); ?> poin</span></p>
                    <p class="mb-2"><strong>Stok Tersedia:</strong><br><?= $hadiah['jumlah_tersedia']; ?> item</p>
                </div>
                <div class="col-sm-6">
                    <p class="mb-2"><strong>Masa Berlaku:</strong><br><?= date('d/m/Y', strtotime($hadiah['masa_berlaku'])); ?></p>
                    <?php $status_class = $hadiah['status_hadiah'] == 'aktif' ? 'success' : 'secondary'; ?>
                    <p class="mb-2"><strong>Status:</strong><br><span class="badge badge-<?= $status_class; ?>"><?= ucfirst($hadiah['status_hadiah'] == 'aktif' ? 'Aktif' : 'Tidak Aktif'); ?></span></p>
                </div>
            </div>
        </div>
    </div>
    <?php
    
    // Statistik redeem
    echo '<div class="row mb-3">';
    echo '<div class="col-md-3"><div class="card bg-primary text-white"><div class="card-body text-center"><h6 class="card-title">Total Redeem</h6><h4>' . $stats['total_redeem'] . '</h4></div></div></div>';
    echo '<div class="col-md-3"><div class="card bg-success text-white"><div class="card-body text-center"><h6 class="card-title">Selesai</h6><h4>' . $stats['redeem_selesai'] . '</h4></div></div></div>';
    echo '<div class="col-md-3"><div class="card bg-warning text-white"><div class="card-body text-center"><h6 class="card-title">Pending</h6><h4>' . $stats['redeem_pending'] . '</h4></div></div></div>';
    echo '<div class="col-md-3"><div class="card bg-danger text-white"><div class="card-body text-center"><h6 class="card-title">Dibatalkan</h6><h4>' . $stats['redeem_dibatalkan'] . '</h4></div></div></div>';
    echo '</div>';
    
    // Riwayat redeem
    $query = mysqli_query($con, "
        SELECT 
            r.*,
            p.nama as nama_pelanggan,
            p.no_telp,
            k.nama as nama_karyawan
        FROM tb_redeem r
        LEFT JOIN tb_pelanggan p ON r.id_pelanggan = p.id_pelanggan
        LEFT JOIN tb_karyawan k ON r.id_karyawan = k.id_karyawan
        WHERE r.id_hadiah = '$id_hadiah'
        ORDER BY r.tanggal_redeem DESC
    ");
    
    echo '<h6 class="mb-3"><i class="fas fa-history"></i> Riwayat Redeem</h6>';
    
    if(mysqli_num_rows($query) > 0) {
        echo '<div class="table-responsive">';
        echo '<table class="table table-bordered table-sm">';
        echo '<thead class="thead-light">';
        echo '<tr>';
        echo '<th>Tanggal</th>';
        echo '<th>Pelanggan</th>';
        echo '<th>No. Telp</th>';
        echo '<th>Poin Digunakan</th>';
        echo '<th>Status</th>';
        echo '<th>Diproses Oleh</th>';
        echo '<th>Catatan</th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody>';
        
        while($row = mysqli_fetch_array($query)) {
            $status_badge = '';
            switch($row['status_redeem']) {
                case 'pending':
                    $status_badge = '<span class="badge badge-warning">Pending</span>';
                    break;
                case 'selesai':
                    $status_badge = '<span class="badge badge-success">Selesai</span>';
                    break;
                case 'dibatalkan':
                    $status_badge = '<span class="badge badge-danger">Dibatalkan</span>';
                    break;
            }
            
            echo '<tr>';
            echo '<td>' . date('d/m/Y H:i', strtotime($row['tanggal_redeem'])) . '</td>';
            echo '<td>' . $row['nama_pelanggan'] . '</td>';
            echo '<td>' . $row['no_telp'] . '</td>';
            echo '<td>' . number_format($row['poin_digunakan'], 0, ',', '.') . '</td>';
            echo '<td>' . $status_badge . '</td>';
            echo '<td>' . ($row['nama_karyawan'] ?: '-') . '</td>';
            echo '<td>' . ($row['catatan'] ?: '-') . '</td>';
            echo '</tr>';
        }
        
        echo '</tbody>';
        echo '</table>';
        echo '</div>';
    } else {
        echo '<div class="alert alert-info"><i class="fas fa-info-circle"></i> Belum ada yang melakukan redeem untuk hadiah ini.</div>';
    }
}
?>
