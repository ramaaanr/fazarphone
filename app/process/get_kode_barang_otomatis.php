<?php
// File: get_kode_barang_otomatis.php
require_once '../config/conn.php';

header('Content-Type: application/json');

$jenis = isset($_POST['jenis']) ? $_POST['jenis'] : '';
$timestamp = isset($_POST['timestamp']) ? $_POST['timestamp'] : time();

$prefixes = [
    'Aksesoris' => 'AKS',
    'Handphone' => 'HDP', 
    'Laptop' => 'LPT',
    'Sparepart' => 'SPT',
];

if (!$jenis || !isset($prefixes[$jenis])) {
    echo json_encode(['success' => false, 'message' => 'Jenis barang tidak valid']);
    exit;
}

$prefix = $prefixes[$jenis];

// Gunakan kombinasi timestamp dan random untuk memastikan unique
$unique_id = substr($timestamp, -4) . rand(10, 99);
$kode_baru = $prefix . '-' . $unique_id;

// Pastikan kode benar-benar unik dengan pengecekan database
$attempts = 0;
do {
    $check_sql = "SELECT COUNT(*) as count FROM tb_barang WHERE kode_barang = '{$kode_baru}'";
    $check_res = mysqli_query($con, $check_sql);
    $check_data = mysqli_fetch_assoc($check_res);
    
    if ($check_data['count'] == 0) {
        break; // Kode unik ditemukan
    }
    
    // Generate kode baru jika sudah ada
    $unique_id = substr(time(), -4) . rand(10, 99);
    $kode_baru = $prefix . '-' . $unique_id;
    $attempts++;
} while ($attempts < 10); // Max 10 attempts

echo json_encode(['success' => true, 'kode' => $kode_baru]);
