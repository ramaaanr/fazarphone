<?php
require_once '../config/conn.php';

$id = $_POST['id'] ?? '';

$query = mysqli_query($con, "SELECT * FROM tb_vendor WHERE id_vendor = '$id'") or die(mysqli_error($con));
$data = mysqli_fetch_assoc($query);

echo json_encode($data);
?>
