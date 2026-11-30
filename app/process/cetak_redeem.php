<?php
// session_start();
include('../config/conn.php');
include('../config/function.php');
?>
<html>

<head>
    <style>
        h2 {
            padding: 0px;
            margin: 0px;
            font-size: 14pt;
        }

        h4 {
            font-size: 12pt;
        }

        text {
            padding: 0px;
        }

        table {
            border-collapse: collapse;
            border: 1px solid #000;
            font-size: 11pt;
        }

        th,
        td {
            border: 1px solid #000;
            padding: 5px;
        }

        table.tab {
            table-layout: auto;
            width: 100%;
        }

        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }

        .status-selesai {
            background-color: #d4edda;
            color: #155724;
        }

        .status-dibatalkan {
            background-color: #f8d7da;
            color: #721c24;
        }
    </style>
    <title>Cetak Laporan Redeem Point</title>
</head>

<body>
    <?php
    $tanggal_awal  = $_POST['tanggal_awal'] ?? date('Y-m-01');
    $tanggal_akhir = $_POST['tanggal_akhir'] ?? date('Y-m-d');
    $status_redeem = $_POST['status_redeem'] ?? '';

    // Build query dengan filter
    $where_conditions = array();
    
    // Selalu terapkan filter tanggal
    $where_conditions[] = "DATE(r.tanggal_redeem) >= '$tanggal_awal'";
    $where_conditions[] = "DATE(r.tanggal_redeem) <= '$tanggal_akhir'";

    // Tambahkan filter status jika dipilih
    if (!empty($status_redeem)) {
        $where_conditions[] = "r.status_redeem = '$status_redeem'";
    }

    $where_clause = "";
    if (!empty($where_conditions)) {
        $where_clause = "WHERE " . implode(" AND ", $where_conditions);
    }

    $query = mysqli_query($con, "
        SELECT 
            r.*,
            p.nama as nama_pelanggan,
            p.no_telp,
            h.nama_hadiah,
            k.nama as nama_karyawan
        FROM tb_redeem r
        LEFT JOIN tb_pelanggan p ON r.id_pelanggan = p.id_pelanggan
        LEFT JOIN tb_hadiah h ON r.id_hadiah = h.id_hadiah
        LEFT JOIN tb_karyawan k ON r.id_karyawan = k.id_karyawan
        $where_clause
        ORDER BY r.tanggal_redeem ASC
    ") or die(mysqli_error($con));
    ?>

    <div style="page-break-after:always;text-align:center;margin-top:5%;">
        <div style="line-height:5px;">
            <h2>LAPORAN REDEEM POINT FAZAR PHONE</h2>
            <h4><?= date('d-m-Y', strtotime($tanggal_awal)); ?> - <?= date('d-m-Y', strtotime($tanggal_akhir)); ?></h4>
            <?php if (!empty($status_redeem)): ?>
                <h4>Status: <?= ucfirst($status_redeem); ?></h4>
            <?php endif; ?>
        </div>
        <hr style="border-color:black;">
        
        <?php
        // Hitung statistik terlebih dahulu
        $n = 1;
        $total_poin = 0;
        $count_pending = 0;
        $count_selesai = 0;
        $count_dibatalkan = 0;
        
        // Reset query untuk menghitung statistik
        $query_stats = mysqli_query($con, "
            SELECT 
                r.*,
                p.nama as nama_pelanggan,
                p.no_telp,
                h.nama_hadiah,
                k.nama as nama_karyawan
            FROM tb_redeem r
            LEFT JOIN tb_pelanggan p ON r.id_pelanggan = p.id_pelanggan
            LEFT JOIN tb_hadiah h ON r.id_hadiah = h.id_hadiah
            LEFT JOIN tb_karyawan k ON r.id_karyawan = k.id_karyawan
            $where_clause
            ORDER BY r.tanggal_redeem ASC
        ") or die(mysqli_error($con));
        
        while ($row_stats = mysqli_fetch_array($query_stats)) {
            $total_poin += $row_stats['poin_digunakan'];
            
            switch ($row_stats['status_redeem']) {
                case 'pending':
                    $count_pending++;
                    break;
                case 'selesai':
                    $count_selesai++;
                    break;
                case 'dibatalkan':
                    $count_dibatalkan++;
                    break;
            }
        }
        ?>
        
        <!-- Summary Statistics - Dipindah ke atas -->
        <table style="width: 100%; margin-bottom: 20px;">
            <tr>
                <th colspan="2" style="text-align: center; background-color: #f8f9fa; font-size: 12pt;">RINGKASAN LAPORAN</th>
            </tr>
            <tr>
                <td style="width: 60%;"><b>Total Redeem</b></td>
                <td align="right" style="width: 40%;"><?= ($count_pending + $count_selesai + $count_dibatalkan); ?> transaksi</td>
            </tr>
            <tr>
                <td>Menunggu Proses</td>
                <td align="right"><?= $count_pending; ?> transaksi</td>
            </tr>
            <tr>
                <td>Selesai</td>
                <td align="right"><?= $count_selesai; ?> transaksi</td>
            </tr>
            <tr>
                <td>Dibatalkan</td>
                <td align="right"><?= $count_dibatalkan; ?> transaksi</td>
            </tr>
            <tr>
                <td><b>Total Poin Terpakai</b></td>
                <td align="right"><b><?= number_format($total_poin, 0, ',', '.'); ?> poin</b></td>
            </tr>
        </table>
        
        <table class="tab">
            <tr>
                <th width="20">NO</th>
                <th>TANGGAL</th>
                <th>PELANGGAN</th>
                <th>NO TELP</th>
                <th>HADIAH</th>
                <th>POIN</th>
                <th>STATUS</th>
                <th>DIPROSES OLEH</th>
                <th>CATATAN</th>
            </tr>
            <?php
            // Reset query untuk menampilkan data detail
            $query_detail = mysqli_query($con, "
                SELECT 
                    r.*,
                    p.nama as nama_pelanggan,
                    p.no_telp,
                    h.nama_hadiah,
                    k.nama as nama_karyawan
                FROM tb_redeem r
                LEFT JOIN tb_pelanggan p ON r.id_pelanggan = p.id_pelanggan
                LEFT JOIN tb_hadiah h ON r.id_hadiah = h.id_hadiah
                LEFT JOIN tb_karyawan k ON r.id_karyawan = k.id_karyawan
                $where_clause
                ORDER BY r.tanggal_redeem ASC
            ") or die(mysqli_error($con));
            
            $n = 1;
            while ($row = mysqli_fetch_array($query_detail)):
                // Tentukan status
                switch ($row['status_redeem']) {
                    case 'pending':
                        $status_class = 'status-pending';
                        $status_text = 'Menunggu';
                        break;
                    case 'selesai':
                        $status_class = 'status-selesai';
                        $status_text = 'Selesai';
                        break;
                    case 'dibatalkan':
                        $status_class = 'status-dibatalkan';
                        $status_text = 'Dibatalkan';
                        break;
                    default:
                        $status_class = '';
                        $status_text = $row['status_redeem'];
                }
            ?>
                <tr>
                    <td align="center"><?= $n++ . '.'; ?></td>
                    <td><?= date('d-m-Y H:i', strtotime($row['tanggal_redeem'])); ?></td>
                    <td><?= $row['nama_pelanggan']; ?></td>
                    <td><?= $row['no_telp']; ?></td>
                    <td><?= $row['nama_hadiah']; ?></td>
                    <td align="right"><?= number_format($row['poin_digunakan'], 0, ',', '.'); ?></td>
                    <td align="center" class="<?= $status_class; ?>"><?= $status_text; ?></td>
                    <td><?= $row['nama_karyawan'] ?: '-'; ?></td>
                    <td><?= $row['catatan'] ?: '-'; ?></td>
                </tr>
            <?php endwhile; ?>
            <tr>
                <td colspan="5" align="center"><b>TOTAL POIN DIREDEEM</b></td>
                <td align="right"><b><?= number_format($total_poin, 0, ',', '.'); ?></b></td>
                <td colspan="3"></td>
            </tr>
        </table>

        <br><br>
        <div style="text-align: right; margin-right: 10%;">
            <p>Dicetak pada: <?= date('d-m-Y H:i:s'); ?></p>
            <br><br><br>
            <p>_________________________</p>
            <p>( Manager / Admin )</p>
        </div>
    </div>
</body>

</html>

<script>
    window.print();
</script>