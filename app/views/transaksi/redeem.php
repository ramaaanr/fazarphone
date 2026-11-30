<?php
// Cegah akses langsung ke file ini - hanya boleh melalui index.php
if (!defined('MAIN_ACCESS')) {
    header('Location: ../../index.php');
    exit();
}

hakAkses(['admin', 'kasir']);
?>

<script>
    function prosesRedeem(id_redeem, nama_pelanggan, nama_hadiah) {
        Swal.fire({
            title: 'Proses Redeem',
            html: `
                <div class="text-left mb-3">
                    <p><strong>Pelanggan:</strong> ${nama_pelanggan}</p>
                    <p><strong>Hadiah:</strong> ${nama_hadiah}</p>
                </div>
                <div class="form-group text-left">
                    <label for="status_redeem">Pilih Status:</label>
                    <select id="status_redeem" class="form-control">
                        <option value="selesai">Selesaikan Redeem</option>
                        <option value="dibatalkan">Batalkan Redeem</option>
                    </select>
                </div>
                <div class="form-group text-left">
                    <label for="catatan">Catatan (opsional):</label>
                    <textarea id="catatan" class="form-control" rows="3" placeholder="Masukkan catatan jika diperlukan..."></textarea>
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: 'Proses',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#6c757d',
            preConfirm: () => {
                const status = document.getElementById('status_redeem').value;
                const catatan = document.getElementById('catatan').value;
                
                if (!status) {
                    Swal.showValidationMessage('Pilih status redeem');
                    return false;
                }
                
                return { status: status, catatan: catatan };
            }
        }).then((result) => {
            if (result.isConfirmed) {
                // Submit form
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '<?= base_url(); ?>process/process_redeem.php';
                
                const inputRedeem = document.createElement('input');
                inputRedeem.type = 'hidden';
                inputRedeem.name = 'id_redeem';
                inputRedeem.value = id_redeem;
                
                const inputStatus = document.createElement('input');
                inputStatus.type = 'hidden';
                inputStatus.name = 'status_redeem';
                inputStatus.value = result.value.status;
                
                const inputCatatan = document.createElement('input');
                inputCatatan.type = 'hidden';
                inputCatatan.name = 'catatan';
                inputCatatan.value = result.value.catatan;
                
                const inputAction = document.createElement('input');
                inputAction.type = 'hidden';
                inputAction.name = 'kelola_redeem';
                inputAction.value = '1';
                
                form.appendChild(inputRedeem);
                form.appendChild(inputStatus);
                form.appendChild(inputCatatan);
                form.appendChild(inputAction);
                document.body.appendChild(form);
                form.submit();
            }
        });
    }
</script>

<!-- Begin Page Content -->
<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Kelola Redeem Point</h1>
    </div>

    <!-- Statistik -->
    <div class="row mb-4">
        <?php
        $stats_query = mysqli_query($con, "
            SELECT 
                COUNT(*) as total_redeem,
                SUM(CASE WHEN status_redeem = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status_redeem = 'selesai' THEN 1 ELSE 0 END) as selesai,
                SUM(CASE WHEN status_redeem = 'dibatalkan' THEN 1 ELSE 0 END) as dibatalkan
            FROM tb_redeem
        ");
        $stats = mysqli_fetch_array($stats_query);
        ?>
        
        <div class="col-lg-3">
            <div class="card border-left-primary shadow">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Redeem</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= $stats['total_redeem']; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-exchange-alt fa-2x text-gray-300"></i>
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
                                Menunggu Proses</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= $stats['pending']; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clock fa-2x text-gray-300"></i>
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
                                Selesai</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= $stats['selesai']; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check fa-2x text-gray-300"></i>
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
                                Dibatalkan</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= $stats['dibatalkan']; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-times fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Redeem -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Daftar Redeem Point</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="dataTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>NO</th>
                            <th>TANGGAL</th>
                            <th>PELANGGAN</th>
                            <th>HADIAH</th>
                            <th>POIN DIGUNAKAN</th>
                            <th>STATUS</th>
                            <th>DIPROSES OLEH</th>
                            <th>CATATAN</th>
                            <th>AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $n = 1;
                        $query = mysqli_query($con, "
                            SELECT 
                                r.*,
                                p.nama as nama_pelanggan,
                                p.no_telp,
                                h.nama_hadiah,
                                h.gambar_hadiah,
                                k.nama as nama_karyawan
                            FROM tb_redeem r
                            LEFT JOIN tb_pelanggan p ON r.id_pelanggan = p.id_pelanggan
                            LEFT JOIN tb_hadiah h ON r.id_hadiah = h.id_hadiah
                            LEFT JOIN tb_karyawan k ON r.id_karyawan = k.id_karyawan
                            ORDER BY 
                                CASE r.status_redeem 
                                    WHEN 'pending' THEN 1 
                                    WHEN 'selesai' THEN 2 
                                    WHEN 'dibatalkan' THEN 3 
                                END,
                                r.tanggal_redeem DESC
                        ");
                        while ($row = mysqli_fetch_array($query)):
                            // Tentukan badge status
                            $status_badge = '';
                            $status_class = '';
                            switch($row['status_redeem']) {
                                case 'pending':
                                    $status_badge = 'Menunggu';
                                    $status_class = 'badge-warning';
                                    break;
                                case 'selesai':
                                    $status_badge = 'Selesai';
                                    $status_class = 'badge-success';
                                    break;
                                case 'dibatalkan':
                                    $status_badge = 'Dibatalkan';
                                    $status_class = 'badge-danger';
                                    break;
                            }
                        ?>
                            <tr>
                                <td><?= $n++; ?></td>
                                <td><?= date('d/m/Y H:i', strtotime($row['tanggal_redeem'])); ?></td>
                                <td>
                                    <div>
                                        <strong><?= $row['nama_pelanggan']; ?></strong><br>
                                        <small class="text-muted"><?= $row['no_telp']; ?></small>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <?php if ($row['gambar_hadiah']): ?>
                                            <img src="<?= base_url(); ?>assets/img/hadiah/<?= $row['gambar_hadiah']; ?>" 
                                                 class="img-thumbnail mr-2" style="width: 50px; height: 50px; object-fit: cover;">
                                        <?php else: ?>
                                            <div class="bg-light mr-2 d-flex align-items-center justify-content-center" 
                                                 style="width: 50px; height: 50px;">
                                                <i class="fas fa-gift text-muted"></i>
                                            </div>
                                        <?php endif; ?>
                                        <span><?= $row['nama_hadiah']; ?></span>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge badge-primary">
                                        <?= number_format($row['poin_digunakan'], 0, ',', '.'); ?> poin
                                    </span>
                                </td>
                                <td>
                                    <span class="badge <?= $status_class; ?>">
                                        <?= $status_badge; ?>
                                    </span>
                                </td>
                                <td><?= $row['nama_karyawan'] ?: '-'; ?></td>
                                <td><?= $row['catatan'] ?: '-'; ?></td>
                                <td>
                                    <?php if ($row['status_redeem'] == 'pending'): ?>
                                        <button class="btn btn-sm btn-primary" 
                                                onclick="prosesRedeem(<?= $row['id_redeem']; ?>, '<?= addslashes($row['nama_pelanggan']); ?>', '<?= addslashes($row['nama_hadiah']); ?>')">
                                            <i class="fas fa-edit"></i> Proses
                                        </button>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
