<?php
session_start();
include ('../config/conn.php');

if (isset($_POST['id'])) {
    $id = $_POST['id'];

    // Ambil detail barang dari transaksi tertentu
    $query = mysqli_query($con, "
        SELECT b.nama_barang, d.jumlah
        FROM tb_bm_detail d
        JOIN tb_barang b ON d.id_barang = b.id_barang
        WHERE d.id_barang_masuk = '$id'
    ") or die(mysqli_error($con));

    // Output dalam bentuk <tr><td>Nama Barang</td><td>Jumlah</td></tr>
    while ($row = mysqli_fetch_assoc($query)) {
        echo "<tr>";
        echo "<td>{$row['nama_barang']}</td>";
        echo "<td>{$row['jumlah']}</td>";
        echo "</tr>";
    }
}
?>