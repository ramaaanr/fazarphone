<?php
session_start();
include('../config/conn.php');
header('Content-Type: application/json');

try {
    if (isset($_POST['id_vendor']) && !empty($_POST['id_vendor'])) {
        $id_vendor = mysqli_real_escape_string($con, $_POST['id_vendor']);

        // Cek apakah vendor ada
        $vendor_check = mysqli_query($con, "SELECT 1 FROM tb_vendor WHERE id_vendor = '$id_vendor' LIMIT 1");
        if (!$vendor_check || mysqli_num_rows($vendor_check) === 0) {
            echo json_encode(['error' => 'Vendor tidak ditemukan']);
            exit;
        }

        // Ambil barang dari vendor, hanya yang stok > 0
        $query = "
            SELECT 
                b.id_barang, 
                b.nama_barang, 
                b.stok_barang, 
                b.kode_barang
            FROM tb_barang b
            INNER JOIN tb_vendor_barang vb ON b.id_barang = vb.id_barang
            WHERE vb.id_vendor = '$id_vendor' AND b.stok_barang > 0
            ORDER BY b.nama_barang ASC
        ";

        $result = mysqli_query($con, $query);
        if (!$result) {
            echo json_encode(['error' => 'Query error: ' . mysqli_error($con)]);
            exit;
        }

        $barangList = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $barangList[] = [
                'id_barang'   => $row['id_barang'],
                'nama_barang' => $row['nama_barang'],
                'stok_barang' => (int)$row['stok_barang'],
                'kode_barang' => $row['kode_barang']
            ];
        }

        echo json_encode($barangList);
        exit;
    } else {
        echo json_encode(['error' => 'ID vendor tidak terkirim']);
        exit;
    }
} catch (Exception $e) {
    echo json_encode(['error' => 'System error: ' . $e->getMessage()]);
    exit;
}
