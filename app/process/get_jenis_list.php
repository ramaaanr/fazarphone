<?php
session_start();
include('../config/conn.php');

$query = mysqli_query($con, "SELECT * FROM tb_jenis_barang ORDER BY nama_jenis");
$data = array();

while ($row = mysqli_fetch_assoc($query)) {
    $data[] = $row;
}

echo json_encode($data);
?>
