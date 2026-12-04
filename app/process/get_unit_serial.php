<?php
session_start();
include('../config/conn.php');
header('Content-Type: application/json');

$id_barang = (int)($_GET['id_barang'] ?? 0);
$id_gudang = (int)($_GET['id_gudang'] ?? 1);

$stmt = $con->prepare(
    "SELECT id_unit, imei, imei2, serial_number
     FROM tb_unit_serial
     WHERE id_barang = ? AND id_gudang = ? AND status = 'tersedia'
     ORDER BY id_unit ASC"
);
$stmt->bind_param('ii', $id_barang, $id_gudang);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

echo json_encode($rows);
