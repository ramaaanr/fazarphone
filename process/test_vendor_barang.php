<?php
session_start();
include('../config/conn.php');

// Test query untuk memastikan data vendor-barang ada
echo "<h3>Test Data Vendor-Barang</h3>";

$vendors = mysqli_query($con, "SELECT * FROM tb_vendor ORDER BY nama_vendor");
while($vendor = mysqli_fetch_assoc($vendors)) {
    echo "<h4>Vendor: {$vendor['nama_vendor']} (ID: {$vendor['id_vendor']})</h4>";
    
    $barangs = mysqli_query($con, "
        SELECT b.id_barang, b.nama_barang, b.stok_barang, b.kode_barang
        FROM tb_barang b 
        INNER JOIN tb_vendor_barang vb ON b.id_barang = vb.id_barang 
        WHERE vb.id_vendor = {$vendor['id_vendor']} AND b.stok_barang > 0
        ORDER BY b.nama_barang ASC
    ");
    
    if(mysqli_num_rows($barangs) > 0) {
        echo "<ul>";
        while($barang = mysqli_fetch_assoc($barangs)) {
            echo "<li>{$barang['kode_barang']} - {$barang['nama_barang']} (Stok: {$barang['stok_barang']})</li>";
        }
        echo "</ul>";
    } else {
        echo "<p>Tidak ada barang dengan stok > 0</p>";
    }
    echo "<hr>";
}
?>
