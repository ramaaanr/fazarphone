<?php
session_start();
include ('../config/conn.php');

if(isset($_POST['id'])){
    $id = $_POST['id'];
    
    // Validasi ID
    if (empty($id) || !is_numeric($id)) {
        http_response_code(400);
        echo json_encode(['error' => 'ID tidak valid']);
        exit();
    }
    
    $query = mysqli_query($con,"SELECT * FROM tb_hadiah WHERE id_hadiah='$id'") or die(mysqli_error($con));
    
    if(mysqli_num_rows($query) == 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Data tidak ditemukan']);
        exit();
    }
    
    $data = mysqli_fetch_array($query);
    
    // Pastikan semua field ada
    $response = [
        'id_hadiah' => $data['id_hadiah'],
        'nama_hadiah' => $data['nama_hadiah'],
        'gambar_hadiah' => $data['gambar_hadiah'],
        'poin_dibutuhkan' => $data['poin_dibutuhkan'],
        'jumlah_tersedia' => $data['jumlah_tersedia'],
        'masa_berlaku' => $data['masa_berlaku'],
        'status_hadiah' => $data['status_hadiah']
    ];
    
    echo json_encode($response);
} else {
    http_response_code(400);
    echo json_encode(['error' => 'Parameter ID tidak ada']);
}
?>
