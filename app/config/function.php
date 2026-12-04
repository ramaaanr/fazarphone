<?php

function session_timeout()
{
    //lama waktu 30 menit = 1800
    if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY'] > 1800)) {
        session_unset();
        session_destroy();
        header("Location:" . base_url() . "login.php");
        exit();
    }
    $_SESSION['LAST_ACTIVITY'] = time();
}

function hakAkses(array $roles)
{
    if (!isset($_SESSION)) session_start();

    session_timeout();

    if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], $roles)) {
        header("Location: " . base_url() . "login.php?akses=ditolak");
        exit();
    }
}

function delMask($str)
{
    return (int) implode('', explode('.', $str));
}

function bulan($bln)
{
    $bulan = [
        1 => 'Januari',
        'Februari',
        'Maret',
        'April',
        'Mei',
        'Juni',
        'Juli',
        'Agustus',
        'September',
        'Oktober',
        'November',
        'Desember'
    ];

    return $bulan[$bln];
}

function tahun()
{
    return [
        '2020',
        '2021',
        '2022',
        '2023',
        '2024',
        '2025'
    ];
}

function list_barang()
{
    include('conn.php');
    $query = mysqli_query($con, "
        SELECT 
            tb_barang.id_barang, 
            tb_barang.nama_barang, 
            tb_barang.harga_jual, 
            tb_barang.stok_barang AS stok_awal,
            COALESCE(stok_keluar, 0) AS stok_keluar,
            (tb_barang.stok_barang - COALESCE(stok_keluar, 0)) AS stok_sisa
        FROM tb_barang
        LEFT JOIN (
            SELECT id_barang, SUM(stok_dijual) AS stok_keluar 
            FROM tb_penjualan 
            GROUP BY id_barang
        ) sub_stok_keluar ON tb_barang.id_barang = sub_stok_keluar.id_barang
        ORDER BY tb_barang.nama_barang ASC
    ") or die(mysqli_error($con));

    $opt = "";
    while ($row = mysqli_fetch_array($query)) {
        $opt .= "<option data-harga-barang=\"" . $row['harga_jual'] . "\" data-stok-sisa=\"" . $row['stok_sisa'] . "\" value=\"" . $row['id_barang'] . "\">" . $row['nama_barang'] . " (Rp. " . number_format($row['harga_jual'], 0, ',', '.') . ") | Sisa: " . $row['stok_sisa'] . "</option>";
    }
    return $opt;
}

function list_kasir()
{
    include('conn.php');
    $query = mysqli_query($con, "SELECT * FROM tb_karyawan ORDER BY id_karyawan ASC");
    $opt   = "";
    while ($row = mysqli_fetch_array($query)) {
        $opt .= "<option value=\"" . $row['id_karyawan'] . "\">" . $row['nama'] . "</option>";
    }
    return $opt;
}

function list_jenis_kerusakan()
{
    include('conn.php');
    $query = mysqli_query($con, "SELECT * FROM tb_jenis_kerusakan ORDER BY harga_perbaikan ASC");
    $opt   = "";
    while ($row = mysqli_fetch_array($query)) {
        $opt .= "<option data-harga-perbaikan=\"" . $row['harga_perbaikan'] . "\" value=\"" . $row['id_kerusakan'] . "\">" . $row['nama_kerusakan'] . " | (Rp. " . $row['harga_perbaikan'] . ")</option>";
    }
    return $opt;
}

function list_pelanggan()
{
    include('conn.php');
    $query = mysqli_query($con, "SELECT * FROM tb_pelanggan ORDER BY nama ASC");
    $opt   = "";
    while ($row = mysqli_fetch_array($query)) {
        $opt .= "<option value=\"" . $row['id_pelanggan'] . "\" data-nama=\"" . $row['nama'] . "\" data-telp=\"" . $row['no_telp'] . "\" data-alamat=\"" . $row['alamat'] . "\" data-poin=\"" . $row['point_pelanggan'] . "\">" . $row['nama'] . " (" . $row['no_telp'] . ") - Poin: " . number_format($row['point_pelanggan'], 0, ',', '.') . "</option>";
    }
    return $opt;
}

function list_sparepart()
{
    include('conn.php');
    
    // Query yang menggabungkan stok berdasarkan nama barang (tidak peduli vendor)
    $query = mysqli_query($con, "
        SELECT 
            MIN(b.id_barang) as id_barang,
            b.nama_barang,
            SUM(b.stok_barang) as total_stok,
            AVG(b.harga_jual) as avg_harga_jual
        FROM tb_barang b
        WHERE b.id_jenis = 1 
        AND b.stok_barang > 0
        GROUP BY b.nama_barang
        HAVING total_stok > 0
        ORDER BY b.nama_barang ASC
    ") or die(mysqli_error($con));
    
    $opt = "<option value=\"\">-- Pilih Sparepart (Opsional) --</option>";
    
    while ($row = mysqli_fetch_array($query)) {
        $stok_info = $row['total_stok'] . ' unit';
        $harga_info = 'Rp. ' . number_format($row['avg_harga_jual'], 0, ',', '.');
        
        // Untuk kasir: tidak tampilkan vendor info
        if (isset($_SESSION['role']) && $_SESSION['role'] == 'kasir') {
            $display_text = $row['nama_barang'] . ' (' . $stok_info . ' - ' . $harga_info . ')';
        } else {
            // Untuk admin: tampilkan info vendor
            $vendor_query = mysqli_query($con, "
                SELECT DISTINCT v.nama_vendor 
                FROM tb_barang b2
                LEFT JOIN tb_vendor_barang vb ON b2.id_barang = vb.id_barang 
                LEFT JOIN tb_vendor v ON vb.id_vendor = v.id_vendor
                WHERE b2.nama_barang = '" . mysqli_real_escape_string($con, $row['nama_barang']) . "'
                AND v.nama_vendor IS NOT NULL
                ORDER BY v.nama_vendor
            ");
            $vendors = [];
            while ($v = mysqli_fetch_array($vendor_query)) {
                $vendors[] = $v['nama_vendor'];
            }
            $vendor_info = !empty($vendors) ? ' - ' . implode(', ', $vendors) : '';
            $display_text = $row['nama_barang'] . ' (' . $stok_info . ' - ' . $harga_info . ')' . $vendor_info;
        }
        
        $opt .= "<option value=\"" . htmlspecialchars($row['nama_barang']) . "\" 
                        data-id=\"" . $row['id_barang'] . "\"
                        data-stok=\"" . $row['total_stok'] . "\"
                        data-harga=\"" . $row['avg_harga_jual'] . "\"
                        data-vendor=\"" . htmlspecialchars(isset($vendors) ? implode(', ', $vendors) : '') . "\">
                    " . htmlspecialchars($display_text) . "
                </option>";
    }
    
    return $opt;
}

function encrypt($str)
{
    return base64_encode($str);
}

function decrypt($str)
{
    return base64_decode($str);
}

function base_url()
{
    $base_url = ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] == "on") ? "https" : "http");
    $base_url .= "://" . $_SERVER['HTTP_HOST'];
    $base_url .= str_replace(basename($_SERVER['SCRIPT_NAME']), "", $_SERVER['SCRIPT_NAME']);
    return $base_url;
}

function generateUniqueCode()
{
    $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $code       = '';

    // Add current timestamp (UNIX timestamp) to the code
    $timestamp = time();
    $code .= strtoupper(base_convert($timestamp, 10, 36)); // Convert timestamp to base36

    // Generate the remaining characters
    $remainingLength = 4 - strlen($code);
    for ($i = 0; $i < $remainingLength; $i++) {
        $code .= $characters[rand(0, strlen($characters) - 1)];
    }

    return $code;
}

function normalisasi_telp(string $no): string {
    $d = preg_replace('/\D/', '', $no);
    if ($d === '') return '';
    if ($d[0] === '0') {
        $d = '62' . substr($d, 1);
    }
    return $d;
}

function wa_link(string $no, string $pesan): string {
    $n = normalisasi_telp($no);
    return 'https://wa.me/' . $n . '?text=' . rawurlencode($pesan);
}

function nomor_berikut(mysqli $con, string $nama, int $tahun): int {
    $st = $con->prepare("INSERT INTO tb_counter (nama, tahun, nilai) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE nilai = nilai + 1");
    $st->bind_param('si', $nama, $tahun);
    if (!$st->execute()) {
        throw new Exception('Gagal generate nomor: ' . $st->error);
    }
    $st->close();
    $st2 = $con->prepare("SELECT nilai FROM tb_counter WHERE nama = ? AND tahun = ?");
    $st2->bind_param('si', $nama, $tahun);
    $st2->execute();
    $val = (int)$st2->get_result()->fetch_assoc()['nilai'];
    $st2->close();
    return $val;
}
