<?php
include('../config/conn.php');

$data = [];
$query = mysqli_query($con, "SELECT id_barang, nama_barang FROM tb_barang ORDER BY nama_barang ASC");

while ($row = mysqli_fetch_assoc($query)) {
    $data[] = $row;
}

echo json_encode($data);
