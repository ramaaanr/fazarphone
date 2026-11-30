<?php
// Cegah akses langsung ke file ini
if (!defined('MAIN_ACCESS')) {
    // Include koneksi database
    include '../config/conn.php';
}

/**
 * Fungsi untuk mengambil daftar sparepart yang tersedia
 * @return string HTML options untuk select sparepart
 */
function get_sparepart_options() {
    global $con;
    
    $query = mysqli_query($con, "
        SELECT 
            b.id_barang,
            b.nama_barang,
            b.stok_barang,
            b.harga_jual,
            v.nama_vendor
        FROM tb_barang b
        LEFT JOIN tb_vendor_barang vb ON b.id_barang = vb.id_barang 
        LEFT JOIN tb_vendor v ON vb.id_vendor = v.id_vendor
        WHERE b.id_jenis = 1 
        AND b.stok_barang > 0
        ORDER BY b.nama_barang ASC
    ") or die(mysqli_error($con));
    
    $options = '<option value="">-- Pilih Sparepart (Opsional) --</option>';
    
    while ($row = mysqli_fetch_array($query)) {
        $stok_info = $row['stok_barang'] . ' unit tersedia';
        $harga_info = 'Rp. ' . number_format($row['harga_jual'], 0, ',', '.');
        $vendor_info = $row['nama_vendor'] ? ' - ' . $row['nama_vendor'] : '';
        
        $options .= '<option value="' . htmlspecialchars($row['nama_barang']) . '" 
                            data-id="' . $row['id_barang'] . '"
                            data-stok="' . $row['stok_barang'] . '"
                            data-harga="' . $row['harga_jual'] . '"
                            data-vendor="' . htmlspecialchars($row['nama_vendor']) . '">
                        ' . htmlspecialchars($row['nama_barang']) . ' 
                        (' . $stok_info . ' - ' . $harga_info . ')' . $vendor_info . '
                    </option>';
    }
    
    return $options;
}

/**
 * Fungsi untuk mengambil data sparepart dalam format JSON (untuk AJAX)
 */
function get_sparepart_json() {
    global $con;
    
    $query = mysqli_query($con, "
        SELECT 
            b.id_barang,
            b.nama_barang,
            b.stok_barang,
            b.harga_jual,
            v.nama_vendor
        FROM tb_barang b
        LEFT JOIN tb_vendor_barang vb ON b.id_barang = vb.id_barang 
        LEFT JOIN tb_vendor v ON vb.id_vendor = v.id_vendor
        WHERE b.id_jenis = 1 
        AND b.stok_barang > 0
        ORDER BY b.nama_barang ASC
    ") or die(mysqli_error($con));
    
    $spareparts = [];
    
    while ($row = mysqli_fetch_array($query)) {
        $spareparts[] = [
            'id_barang' => $row['id_barang'],
            'nama_barang' => $row['nama_barang'],
            'stok_barang' => $row['stok_barang'],
            'harga_jual' => $row['harga_jual'],
            'nama_vendor' => $row['nama_vendor']
        ];
    }
    
    return json_encode($spareparts);
}

// Jika dipanggil langsung via AJAX
if (isset($_GET['action']) && $_GET['action'] == 'get_sparepart_json') {
    header('Content-Type: application/json');
    echo get_sparepart_json();
    exit();
}
?>
