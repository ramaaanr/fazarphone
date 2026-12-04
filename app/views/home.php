<?php
// Redirect ke index.php jika diakses langsung
if (!defined('MAIN_ACCESS')) {
    header("Location: ../index.php");
    exit();
}

hakAkses(['admin', 'kasir']);

// Ambil tahun yang dipilih dari GET parameter, default tahun sekarang
$selectedYear = isset($_GET['year']) ? (int)$_GET['year'] : 2025;

// Ambil daftar tahun yang tersedia dari database
$queryTahun = "SELECT DISTINCT YEAR(tanggal) as tahun FROM (
    SELECT tanggal FROM tb_penjualan 
    UNION SELECT tanggal FROM tb_perbaikan 
    UNION SELECT tanggal FROM tb_pengeluaran 
    UNION SELECT tanggal FROM tb_barang_masuk
) AS all_dates ORDER BY tahun DESC";
$resultTahun = mysqli_query($con, $queryTahun);
$availableYears = [];
while ($row = mysqli_fetch_assoc($resultTahun)) {
    $availableYears[] = (int)$row['tahun'];
}

// 1. Data penjualan dan perbaikan per bulan dengan filter tahun
$queryPenjualan = "SELECT MONTH(tanggal) AS bulan, COUNT(*) AS total FROM tb_penjualan WHERE YEAR(tanggal) = $selectedYear GROUP BY MONTH(tanggal)";
$resultPenjualan = mysqli_query($con, $queryPenjualan);
$dataPenjualan = [];
while ($row = mysqli_fetch_assoc($resultPenjualan)) {
    $dataPenjualan[(int)$row['bulan']] = $row['total'];
}

$queryPerbaikan = "SELECT MONTH(tanggal) AS bulan, COUNT(*) AS total FROM tb_perbaikan WHERE YEAR(tanggal) = $selectedYear GROUP BY MONTH(tanggal)";
$resultPerbaikan = mysqli_query($con, $queryPerbaikan);
$dataPerbaikan = [];
while ($row = mysqli_fetch_assoc($resultPerbaikan)) {
    $dataPerbaikan[(int)$row['bulan']] = $row['total'];
}

// Siapkan data untuk chart (12 bulan)
$dataPenjualanLengkap = [];
$dataPerbaikanLengkap = [];
for ($i = 1; $i <= 12; $i++) {
    $dataPenjualanLengkap[] = $dataPenjualan[$i] ?? 0;
    $dataPerbaikanLengkap[] = $dataPerbaikan[$i] ?? 0;
}

// 2. Data pengeluaran per bulan dengan filter tahun
$queryPengeluaran = "SELECT MONTH(tanggal) AS bulan, SUM(CAST(total_pengeluaran AS DECIMAL)) AS total FROM tb_pengeluaran WHERE YEAR(tanggal) = $selectedYear GROUP BY MONTH(tanggal)";
$resultPengeluaran = mysqli_query($con, $queryPengeluaran);
$dataPengeluaran = [];
while ($row = mysqli_fetch_assoc($resultPengeluaran)) {
    $dataPengeluaran[(int)$row['bulan']] = (float)$row['total'];
}

$dataPengeluaranLengkap = [];
for ($i = 1; $i <= 12; $i++) {
    $dataPengeluaranLengkap[] = $dataPengeluaran[$i] ?? 0;
}

// 3. Data distribusi barang per kategori (tidak terpengaruh tahun karena stok current)
$queryKategori = "SELECT jb.nama_jenis, COUNT(b.id_barang) as total FROM tb_barang b 
                 JOIN tb_jenis_barang jb ON b.id_jenis = jb.id GROUP BY jb.nama_jenis";
$resultKategori = mysqli_query($con, $queryKategori);
$dataKategori = [];
$labelKategori = [];
while ($row = mysqli_fetch_assoc($resultKategori)) {
    $labelKategori[] = $row['nama_jenis'];
    $dataKategori[] = (int)$row['total'];
}

// 4. Data top vendor berdasarkan total pembelian dengan filter tahun
$queryVendor = "SELECT v.nama_vendor, SUM(CAST(bm.total_harga AS DECIMAL)) as total_pembelian 
               FROM tb_barang_masuk bm 
               JOIN tb_vendor v ON bm.id_vendor = v.id_vendor 
               WHERE YEAR(bm.tanggal) = $selectedYear
               GROUP BY v.id_vendor, v.nama_vendor 
               ORDER BY total_pembelian DESC LIMIT 5";
$resultVendor = mysqli_query($con, $queryVendor);
$dataVendor = [];
$labelVendor = [];
while ($row = mysqli_fetch_assoc($resultVendor)) {
    $labelVendor[] = $row['nama_vendor'];
    $dataVendor[] = (float)$row['total_pembelian'];
}

// 5. Data keuntungan bulanan dari vw_jurnal dengan filter tahun
$stmtKeuntungan = $con->prepare("SELECT MONTH(tanggal) AS bulan,
    COALESCE(SUM(CASE WHEN kode_akun LIKE '4-%' THEN kredit - debit ELSE 0 END), 0)
    - COALESCE(SUM(CASE WHEN kode_akun LIKE '5-%' OR kode_akun LIKE '6-%' THEN debit - kredit ELSE 0 END), 0) AS laba
FROM vw_jurnal
WHERE YEAR(tanggal) = ?
GROUP BY MONTH(tanggal)");
$stmtKeuntungan->bind_param('i', $selectedYear);
$stmtKeuntungan->execute();
$resultKeuntungan = $stmtKeuntungan->get_result();
$dataKeuntungan = [];
while ($row = $resultKeuntungan->fetch_assoc()) {
    $dataKeuntungan[(int)$row['bulan']] = (float)$row['laba'];
}
$stmtKeuntungan->close();

$dataKeuntunganLengkap = [];
$hasNegativeProfit = false;
for ($i = 1; $i <= 12; $i++) {
    $value = $dataKeuntungan[$i] ?? 0;
    $dataKeuntunganLengkap[] = $value;
    if ($value < 0) {
        $hasNegativeProfit = true;
    }
}

// 6. Data status perbaikan dengan filter tahun
$queryStatusPerbaikan = "SELECT status_perbaikan, COUNT(*) as total FROM tb_perbaikan WHERE YEAR(tanggal) = $selectedYear GROUP BY status_perbaikan";
$resultStatusPerbaikan = mysqli_query($con, $queryStatusPerbaikan);
$dataStatusPerbaikan = [];
$labelStatusPerbaikan = [];
while ($row = mysqli_fetch_assoc($resultStatusPerbaikan)) {
    $labelStatusPerbaikan[] = ucfirst($row['status_perbaikan']);
    $dataStatusPerbaikan[] = (int)$row['total'];
}
?>


<!-- Begin Page Content -->
<div class="container-fluid">

    <!-- Page Heading -->
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">DASHBOARD</h1>

        <!-- Year Filter -->
        <div class="filter-container">
            <div class="d-flex align-items-center bg-white shadow-sm p-3 rounded-pill">
                <i class="fas fa-calendar-alt text-primary custom-gap"></i> <!-- Tambahkan kelas kustom -->
                <label for="yearSelect" class="me-3 mb-0 fw-bold text-gray-700">Tahun:</label>
                <select id="yearSelect" class="form-select-custom" onchange="changeYear()">
                    <?php foreach ($availableYears as $year): ?>
                        <option value="<?= $year ?>" <?= $year == $selectedYear ? 'selected' : '' ?>>
                            <?= $year ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <style>
                .custom-gap {
                    margin-right: 10px;
                    /* Atur jarak sesuai kebutuhan, misalnya 20px */
                }
            </style>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header bg-success text-white">
            <marquee class="teks"> SELAMAT DATANG DI FAZAR PHONE, TERPERCAYA SEJAK 2001! </marquee>
        </div>
        <div class="card-body">
            <h5 class="card-title"><?= $_SESSION['name'] ?></h5>
            <p class="card-text">Data-data yang telah diinput silahkan dicek kembali dan jangan sampai ada yang tidak diinput ya</p>
        </div>
    </div>

    <!-- Charts Grid -->
    <div class="row">
        <!-- Chart 1: Penjualan dan Perbaikan Bulanan -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow">
                <div class="card-header bg-primary text-white d-flex align-items-center">
                    <i class="fas fa-chart-line me-2"></i>
                    <span>Statistik Penjualan & Perbaikan</span>
                </div>
                <div class="card-body">
                    <canvas id="lineChart" height="300"></canvas>
                </div>
            </div>
        </div>

        <!-- Chart 2: Pengeluaran Bulanan -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow">
                <div class="card-header bg-danger text-white d-flex align-items-center">
                    <i class="fas fa-chart-bar me-2"></i>
                    <span>Pengeluaran Bulanan</span>
                </div>
                <div class="card-body">
                    <canvas id="pengeluaranChart" height="300"></canvas>
                </div>
            </div>
        </div>

        <!-- Chart 3: Distribusi Barang per Kategori -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow">
                <div class="card-header bg-info text-white d-flex align-items-center">
                    <i class="fas fa-chart-pie me-2"></i>
                    <span>Distribusi Barang per Kategori</span>
                </div>
                <div class="card-body">
                    <canvas id="kategoriChart" height="300"></canvas>
                </div>
            </div>
        </div>

    <!-- Chart 4: Keuntungan Bulanan -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow">
                <div class="card-header bg-success text-white d-flex align-items-center">
                    <i class="fas fa-chart-area me-2"></i>
                    <span>Keuntungan Bulanan</span>
                </div>
                <div class="card-body">
                    <canvas id="keuntunganChart" height="300"></canvas>
                </div>
            </div>
        </div>

    <!-- Chart 5: (dihapus, hanya 4 chart) -->
    </div>

    <?php
    include_once(__DIR__ . '/../config/stok.php');
    $stok_min_list = stok_di_bawah_minimum($con);
    ?>
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-danger">Stok di Bawah Minimum (<?= count($stok_min_list); ?>)</h6>
            <a href="?lap_stok&di_bawah_min=1" class="btn btn-sm btn-outline-danger">Lihat Semua</a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0">
                    <thead class="thead-light">
                        <tr><th>Barang</th><th>Gudang</th><th class="text-right">Stok</th><th class="text-right">Minimum</th></tr>
                    </thead>
                    <tbody>
                        <?php if (empty($stok_min_list)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-2">Semua stok aman di atas minimum.</td></tr>
                        <?php else: ?>
                            <?php foreach (array_slice($stok_min_list, 0, 10) as $sm): ?>
                                <tr>
                                    <td><?= htmlspecialchars($sm['kode_barang'] . ' - ' . $sm['nama_barang']); ?></td>
                                    <td><?= htmlspecialchars($sm['nama_gudang']); ?></td>
                                    <td class="text-right text-danger font-weight-bold"><?= (int)$sm['stok']; ?></td>
                                    <td class="text-right"><?= (int)$sm['minimum']; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
<!-- /.container-fluid -->

<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- Custom CSS untuk chart styling -->
<style>
    .card {
        border: none;
        border-radius: 15px;
        transition: all 0.3s ease;
    }

    .card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1) !important;
    }

    .card-header {
        border-radius: 15px 15px 0 0 !important;
        font-weight: 600;
        border: none;
    }

    .card-body {
        padding: 1.5rem;
    }

    canvas {
        max-height: 300px !important;
    }

    .shadow {
        box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15) !important;
    }

    /* Custom Filter Styling */
    .filter-container {
        position: relative;
    }

    .filter-container .bg-white {
        border: 2px solid #e3e6f0;
        transition: all 0.3s ease;
    }

    .filter-container .bg-white:hover {
        border-color: #4e73df;
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(78, 115, 223, 0.15) !important;
    }

    .form-select-custom {
        border: none;
        background: none;
        outline: none;
        font-weight: 600;
        color: #4e73df;
        cursor: pointer;
        padding: 0.375rem 1.5rem 0.375rem 0.5rem;
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%234e73df' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='m1 6 7 7 7-7'/%3e%3c/svg%3e");
        background-repeat: no-repeat;
        background-position: right 0.75rem center;
        background-size: 16px 12px;
        min-width: 80px;
        -webkit-appearance: none;
        -moz-appearance: none;
        appearance: none;
    }

    .form-select-custom:focus {
        box-shadow: none;
        outline: none;
    }

    .form-select-custom option {
        padding: 0.5rem;
        background-color: #fff;
        color: #4e73df;
    }

    /* Responsive untuk filter */
    @media (max-width: 768px) {
        .d-flex.align-items-center.justify-content-between {
            flex-direction: column;
            align-items: stretch !important;
        }

        .filter-container {
            margin-top: 1rem;
            display: flex;
            justify-content: center;
        }

        .filter-container .bg-white {
            border-radius: 25px !important;
            padding: 0.75rem 1.5rem !important;
        }

        .col-lg-6 {
            margin-bottom: 2rem;
        }

        canvas {
            max-height: 250px !important;
        }
    }

    /* Animasi untuk dropdown */
    .form-select-custom {
        transition: all 0.2s ease;
    }

    .form-select-custom:hover {
        color: #2e59d9;
    }

    /* Icon styling */
    .fa-calendar-alt {
        font-size: 1.1rem;
    }
</style>

<script>
    // Data dari PHP
    const penjualanData = <?= json_encode($dataPenjualanLengkap); ?>;
    const perbaikanData = <?= json_encode($dataPerbaikanLengkap); ?>;
    const pengeluaranData = <?= json_encode($dataPengeluaranLengkap); ?>;
    const kategoriLabels = <?= json_encode($labelKategori); ?>;
    const kategoriData = <?= json_encode($dataKategori); ?>;
    // const vendorLabels = <?= json_encode($labelVendor); ?>;
    // const vendorData = <?= json_encode($dataVendor); ?>;
    const keuntunganData = <?= json_encode($dataKeuntunganLengkap); ?>;
    const hasNegativeProfit = <?= json_encode($hasNegativeProfit); ?>;
    // const statusPerbaikanLabels = <?= json_encode($labelStatusPerbaikan); ?>;
    // const statusPerbaikanData = <?= json_encode($dataStatusPerbaikan); ?>;
    const labels = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

    // Chart 1: Penjualan dan Perbaikan
    const lineChart = new Chart(document.getElementById('lineChart'), {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                    label: 'Penjualan',
                    data: penjualanData,
                    borderColor: '#4e73df',
                    backgroundColor: 'rgba(78, 115, 223, 0.1)',
                    tension: 0.4,
                    fill: true
                },
                {
                    label: 'Perbaikan',
                    data: perbaikanData,
                    borderColor: '#e74a3b',
                    backgroundColor: 'rgba(231, 74, 59, 0.1)',
                    tension: 0.4,
                    fill: true
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top'
                }
            },
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });

    // Chart 2: Pengeluaran Bulanan
    const pengeluaranChart = new Chart(document.getElementById('pengeluaranChart'), {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Pengeluaran (Rp)',
                data: pengeluaranData,
                backgroundColor: '#e74a3b',
                borderColor: '#c9302c',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return 'Rp ' + value.toLocaleString('id-ID');
                        }
                    }
                }
            }
        }
    });

    // Chart 3: Distribusi Barang per Kategori
    const kategoriChart = new Chart(document.getElementById('kategoriChart'), {
        type: 'doughnut',
        data: {
            labels: kategoriLabels,
            datasets: [{
                data: kategoriData,
                backgroundColor: ['#4e73df', '#1cc88a', '#36b9cc', '#f6c23e'],
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });

    // Chart 4: Keuntungan Bulanan
    const keuntunganChart = new Chart(document.getElementById('keuntunganChart'), {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Keuntungan (Rp)',
                data: keuntunganData,
                borderColor: hasNegativeProfit ? '#e74a3b' : '#1cc88a',
                backgroundColor: hasNegativeProfit ? 'rgba(231, 74, 59, 0.1)' : 'rgba(28, 200, 138, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    ticks: {
                        callback: function(value) {
                            return 'Rp ' + (value / 1000000).toFixed(1) + 'M';
                        }
                    }
                }
            }
        }
    });

    // Chart 5: (dihapus, hanya 4 chart)

    // Function untuk mengganti tahun
    function changeYear() {
        const selectedYear = document.getElementById('yearSelect').value;
        window.location.href = window.location.pathname + '?year=' + selectedYear;
    }
</script>