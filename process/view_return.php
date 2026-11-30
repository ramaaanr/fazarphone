<?php
session_start();
include('../config/conn.php');

if (isset($_POST['id']) && !empty($_POST['id'])) {
    $id = mysqli_real_escape_string($con, $_POST['id']);
    $query = mysqli_query($con, "SELECT * FROM tb_return WHERE id_return='$id'") or die(mysqli_error($con));
    
    if ($data = mysqli_fetch_assoc($query)) {
        header('Content-Type: application/json');
        echo json_encode($data);
    } else {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Data not found']);
    }
} else {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Invalid request']);
}
?>
