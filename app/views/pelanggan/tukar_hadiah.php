<?php
// Cegah akses langsung ke file ini - hanya boleh melalui index.php
if (!defined('MAIN_ACCESS')) {
    header('Location: ../../index.php');
    exit();
}

hakAkses(['pelanggan']);

// Ambil data pelanggan yang sedang login
$id_pelanggan = $_SESSION['id'];

// Hitung poin real-time
$poin_terkumpul_query = mysqli_query($con, "SELECT COALESCE(SUM(point_total), 0) as total_poin FROM tb_penjualan WHERE id_pelanggan = '$id_pelanggan'");
$poin_terkumpul = mysqli_fetch_array($poin_terkumpul_query)['total_poin'];

$poin_terpakai_query = mysqli_query($con, "SELECT COALESCE(SUM(poin_digunakan), 0) as poin_terpakai FROM tb_redeem WHERE id_pelanggan = '$id_pelanggan' AND status_redeem = 'selesai'");
$poin_terpakai = mysqli_fetch_array($poin_terpakai_query)['poin_terpakai'];

$poin_saya = $poin_terkumpul - $poin_terpakai;
?>

<script>
    function filterHadiah() {
        const filter = document.getElementById('filter_hadiah').value;
        const cards = document.querySelectorAll('.hadiah-card');
        
        cards.forEach(card => {
            const poinDibutuhkan = parseInt(card.dataset.poin);
            const poinSaya = <?= $poin_saya; ?>;
            
            let show = true;
            
            if (filter === 'bisa_redeem' && poinDibutuhkan > poinSaya) {
                show = false;
            } else if (filter === 'tidak_bisa_redeem' && poinDibutuhkan <= poinSaya) {
                show = false;
            }
            
            card.style.display = show ? 'block' : 'none';
        });
    }

    function konfirmasiRedeem(id_hadiah, nama_hadiah, poin_dibutuhkan) {
        const poinSaya = <?= $poin_saya; ?>;
        
        if (poin_dibutuhkan > poinSaya) {
            Swal.fire({
                icon: 'error',
                title: 'Poin Tidak Cukup',
                text: 'Poin Anda tidak mencukupi untuk menukar hadiah ini.',
                confirmButtonColor: '#d33'
            });
            return;
        }
        
        Swal.fire({
            title: 'Konfirmasi Redeem',
            html: `
                <div class="text-left">
                    <p><strong>Hadiah:</strong> ${nama_hadiah}</p>
                    <p><strong>Poin yang dibutuhkan:</strong> ${poin_dibutuhkan.toLocaleString()} poin</p>
                    <p><strong>Poin Anda saat ini:</strong> ${poinSaya.toLocaleString()} poin</p>
                    <p><strong>Sisa poin setelah redeem:</strong> ${(poinSaya - poin_dibutuhkan).toLocaleString()} poin</p>
                </div>
                <hr>
                <p class="text-danger"><small>Pastikan data sudah benar. Proses redeem tidak dapat dibatalkan.</small></p>
            `,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Tukar Sekarang!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                // Submit form redeem
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '<?= base_url(); ?>process/process_redeem.php';
                
                const inputHadiah = document.createElement('input');
                inputHadiah.type = 'hidden';
                inputHadiah.name = 'id_hadiah';
                inputHadiah.value = id_hadiah;
                
                const inputAction = document.createElement('input');
                inputAction.type = 'hidden';
                inputAction.name = 'redeem_hadiah';
                inputAction.value = '1';
                
                form.appendChild(inputHadiah);
                form.appendChild(inputAction);
                document.body.appendChild(form);
                form.submit();
            }
        });
    }
</script>

<style>
    /* Pastikan topbar navbar memiliki z-index yang tinggi */
    .navbar {
        z-index: 1050 !important;
        position: relative !important;
    }
    
    /* Pastikan dropdown topbar bisa diklik */
    .navbar .dropdown-menu {
        z-index: 1060 !important;
    }
    
    /* Pastikan tidak ada elemen yang menghalangi topbar */
    .topbar {
        z-index: 1050 !important;
    }
    
    /* Pastikan card tidak mengganggu topbar */
    .card {
        z-index: auto !important;
    }
</style>

<script>
    // Pastikan jQuery ready dan tidak ada konflik
    $(document).ready(function() {
        // Debug: pastikan jQuery berfungsi
        console.log('jQuery loaded on tukar hadiah page');
        
        // Pastikan dropdown topbar bisa diklik
        $('#userDropdown').on('click', function(e) {
            console.log('User dropdown clicked');
        });
        
        // Pastikan tidak ada event yang menghalangi
        $(document).on('click', '.navbar .dropdown-toggle', function(e) {
            console.log('Dropdown toggle clicked');
        });
    });
</script>

<!-- Begin Page Content -->
<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Tukar Hadiah</h1>
    </div>

    <!-- Info Poin -->
    <div class="row mb-4">
        <div class="col-lg-4">
            <div class="card border-left-primary shadow">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Poin Anda</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($poin_saya, 0, ',', '.'); ?> Poin
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-coins fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h6 class="m-0 font-weight-bold text-primary">Daftar Hadiah Tersedia</h6>
                </div>
                <div class="col-md-6">
                    <select id="filter_hadiah" class="form-control" onchange="filterHadiah()">
                        <option value="semua">Semua Hadiah</option>
                        <option value="bisa_redeem">Bisa Saya Redeem</option>
                        <option value="tidak_bisa_redeem">Tidak Bisa Saya Redeem</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="card-body">
    <?php
    $today = date('Y-m-d');
    $hadiah_query = mysqli_query($con, "
        SELECT h.*
        FROM tb_hadiah h
        WHERE h.status_hadiah = 'aktif' 
          AND h.masa_berlaku >= '$today'
          AND h.jumlah_tersedia > 0
        ORDER BY h.poin_dibutuhkan ASC
    ");

    if (mysqli_num_rows($hadiah_query) > 0):
    ?>
        <div class="row">
            <?php while ($hadiah = mysqli_fetch_array($hadiah_query)): 
                $sisa_hadiah = $hadiah['jumlah_tersedia'];
                $bisa_redeem = ($poin_saya >= $hadiah['poin_dibutuhkan']) && ($sisa_hadiah > 0);
            ?>
                <div class="col-lg-4 col-md-6 mb-4 hadiah-card" data-poin="<?= $hadiah['poin_dibutuhkan']; ?>">
                    <div class="card shadow-sm border-0">
                        <?php if ($hadiah['gambar_hadiah']): ?>
                            <img src="<?= base_url(); ?>assets/img/hadiah/<?= htmlspecialchars($hadiah['gambar_hadiah']); ?>" 
                                 class="card-img-top" style="height: 200px; object-fit: cover; cursor: pointer;" 
                                 data-toggle="modal" data-target="#imageModal<?= $hadiah['id_hadiah']; ?>">
                        <?php else: ?>
                            <div class="card-img-top d-flex align-items-center justify-content-center bg-light" style="height: 200px;">
                                <i class="fas fa-gift fa-4x text-muted"></i>
                            </div>
                        <?php endif; ?>
                        
                        <div class="card-body">
                            <h5 class="card-title"><?= htmlspecialchars($hadiah['nama_hadiah']); ?></h5>
                            
                            <div class="mb-2">
                                <small class="text-muted">Poin Dibutuhkan:</small><br>
                                <span class="badge badge-primary badge-lg">
                                    <?= number_format($hadiah['poin_dibutuhkan'], 0, ',', '.'); ?> Poin
                                </span>
                            </div>
                            
                            <div class="mb-2">
                                <small class="text-muted">Tersisa:</small><br>
                                <span class="badge badge-info">
                                    <?= $sisa_hadiah; ?> unit
                                </span>
                            </div>
                            
                            <div class="mb-3">
                                <small class="text-muted">Berlaku hingga:</small><br>
                                <span class="text-dark">
                                    <?= date('d/m/Y', strtotime($hadiah['masa_berlaku'])); ?>
                                </span>
                            </div>
                            
                            <?php if ($bisa_redeem): ?>
                                <button class="btn btn-success btn-block" 
                                        onclick="konfirmasiRedeem(<?= $hadiah['id_hadiah']; ?>, '<?= addslashes($hadiah['nama_hadiah']); ?>', <?= $hadiah['poin_dibutuhkan']; ?>)">
                                    <i class="fas fa-exchange-alt"></i> Tukar Sekarang
                                </button>
                            <?php elseif ($poin_saya < $hadiah['poin_dibutuhkan']): ?>
                                <button class="btn btn-secondary btn-block" disabled>
                                    <i class="fas fa-times"></i> Poin Tidak Cukup
                                </button>
                                <small class="text-danger">
                                    Butuh <?= number_format($hadiah['poin_dibutuhkan'] - $poin_saya, 0, ',', '.'); ?> poin lagi
                                </small>
                            <?php else: ?>
                                <button class="btn btn-secondary btn-block" disabled>
                                    <i class="fas fa-times"></i> Stok Habis
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Modal for Image Preview -->
                <?php if ($hadiah['gambar_hadiah']): ?>
                    <div class="modal fade" id="imageModal<?= $hadiah['id_hadiah']; ?>" tabindex="-1" role="dialog" aria-labelledby="imageModalLabel<?= $hadiah['id_hadiah']; ?>" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered" style="max-width: 550px;">
                            <div class="modal-content border-0 shadow-sm" style="background: #ffffff;">
                                <div class="modal-header border-0 p-2">
                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="font-size: 1.5rem; color: #333;">
                                        <span aria-hidden="true">&times;</span>
                                    </button>
                                </div>
                                <div class="modal-body p-3">
                                    <img src="<?= base_url(); ?>assets/img/hadiah/<?= htmlspecialchars($hadiah['gambar_hadiah']); ?>" 
                                         class="img-fluid" 
                                         style="max-width: 500px; max-height: 500px; object-fit: contain; display: block; margin: 0 auto;"
                                         alt="<?= htmlspecialchars($hadiah['nama_hadiah']); ?>">
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="text-center py-5">
            <i class="fas fa-gift fa-4x text-muted mb-3"></i>
            <h5 class="text-muted">Belum Ada Hadiah Tersedia</h5>
            <p class="text-muted">Saat ini belum ada hadiah yang bisa ditukar. Silakan cek kembali nanti.</p>
        </div>
    <?php endif; ?>
</div>
    </div>

    <!-- Info Cara Mendapatkan Poin -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-info">
                <i class="fas fa-info-circle"></i> Cara Mendapatkan Poin
            </h6>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-12">
                    <h6><i class="fas fa-shopping-cart text-success"></i> Pembelian Barang</h6>
                    <p class="text-muted">Setiap pembelian barang akan memberikan poin sesuai dengan point barang yang tertera pada produk tersebut.</p>
                    
                    <h6 class="mt-3"><i class="fas fa-star text-warning"></i> Tips Mengumpulkan Poin</h6>
                    <ul class="text-muted">
                        <li>Semakin tinggi nilai barang yang dibeli, semakin banyak poin yang didapat</li>
                        <li>Poin akan otomatis masuk ke akun Anda setelah transaksi selesai</li>
                        <li>Pantau terus hadiah-hadiah menarik yang tersedia</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
