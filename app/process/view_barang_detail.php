<?php
session_start();
include('../config/conn.php');

if(isset($_POST['id'])){
    $id = $_POST['id'];
    
    // Ambil data barang dengan jenis
    $query = mysqli_query($con, "
        SELECT b.*, j.nama_jenis,
               COALESCE((SELECT SUM(sg.stok) FROM tb_stok_gudang sg WHERE sg.id_barang = b.id_barang), 0) AS stok_barang
        FROM tb_barang b
        LEFT JOIN tb_jenis_barang j ON b.id_jenis = j.id
        WHERE b.id_barang='$id'
    ");
    $data = mysqli_fetch_array($query);
    
    // Ambil vendors yang menjual barang ini (jika tabel ada)
    $check_table = mysqli_query($con, "SHOW TABLES LIKE 'tb_vendor_barang'");
    $vendors = array();
    
    if (mysqli_num_rows($check_table) > 0) {
        $vendor_query = mysqli_query($con, "
            SELECT v.nama_vendor, vb.harga_vendor, vb.tanggal_update
            FROM tb_vendor_barang vb
            LEFT JOIN tb_vendor v ON vb.id_vendor = v.id_vendor
            WHERE vb.id_barang='$id'
            ORDER BY v.nama_vendor
        ");
        
        while ($row = mysqli_fetch_array($vendor_query)) {
            $vendors[] = $row;
        }
    }
    
    $data['vendors'] = $vendors;

    $stG = $con->prepare(
        "SELECT g.nama AS nama_gudang, sg.stok
         FROM tb_stok_gudang sg
         JOIN tb_gudang g ON g.id_gudang = sg.id_gudang
         WHERE sg.id_barang = ? AND g.aktif = 1
         ORDER BY g.id_gudang ASC"
    );
    $stG->bind_param('i', $id);
    $stG->execute();
    $data['gudang_stok'] = $stG->get_result()->fetch_all(MYSQLI_ASSOC);
    $stG->close();

    $stU = $con->prepare(
        "SELECT u.imei, u.imei2, u.serial_number, u.status, g.nama AS nama_gudang
         FROM tb_unit_serial u
         JOIN tb_gudang g ON g.id_gudang = u.id_gudang
         WHERE u.id_barang = ?
         ORDER BY u.id_unit ASC"
    );
    $stU->bind_param('i', $id);
    $stU->execute();
    $data['unit_serial'] = $stU->get_result()->fetch_all(MYSQLI_ASSOC);
    $stU->close();

    echo json_encode($data);
}
?>
