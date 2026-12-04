<?php
session_start();
include('../config/conn.php');
include('../config/function.php');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    $_SESSION['error'] = 'Akses ditolak. Hanya admin yang dapat mengubah pengaturan keuangan.';
    header('Location: ../');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan'])) {
    $tanggal = trim($_POST['tanggal_saldo_awal'] ?? '');
    $kas = trim($_POST['saldo_awal_kas'] ?? '0');
    $persediaan = trim($_POST['saldo_awal_persediaan'] ?? '0');

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) || !is_numeric($kas) || !is_numeric($persediaan) || (float)$kas < 0 || (float)$persediaan < 0) {
        $_SESSION['error'] = 'Input tidak valid. Pastikan tanggal dan nominal angka >= 0.';
        header('Location: ../?pengaturan_keuangan');
        exit;
    }

    $con->begin_transaction();
    try {
        $stmt = $con->prepare("INSERT INTO tb_pengaturan (kunci, nilai) VALUES (?, ?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)");
        foreach ([
            'tanggal_saldo_awal' => $tanggal,
            'saldo_awal_kas' => (string)(float)$kas,
            'saldo_awal_persediaan' => (string)(float)$persediaan,
        ] as $k => $v) {
            $stmt->bind_param('ss', $k, $v);
            if (!$stmt->execute()) {
                throw new Exception('Gagal menyimpan pengaturan: ' . $stmt->error);
            }
        }
        $stmt->close();
        $con->commit();
        $_SESSION['success'] = 'Pengaturan keuangan berhasil disimpan.';
    } catch (Exception $e) {
        $con->rollback();
        $_SESSION['error'] = $e->getMessage();
    }
}

header('Location: ../?pengaturan_keuangan');
exit;
