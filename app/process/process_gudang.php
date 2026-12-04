<?php
session_start();
include('../config/conn.php');
include('../config/function.php');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    $_SESSION['error'] = 'Akses ditolak.';
    header('Location: ../');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah'])) {
    $kode = strtoupper(trim($_POST['kode'] ?? ''));
    $nama = trim($_POST['nama'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');

    if ($kode === '' || $nama === '') {
        $_SESSION['error'] = 'Kode dan nama gudang wajib diisi.';
        header('Location: ../?gudang');
        exit;
    }

    $stmt = $con->prepare("INSERT INTO tb_gudang (kode, nama, alamat) VALUES (?, ?, ?)");
    $stmt->bind_param('sss', $kode, $nama, $alamat);
    if ($stmt->execute()) {
        $_SESSION['success'] = 'Gudang berhasil ditambahkan.';
    } else {
        $_SESSION['error'] = 'Gagal menambah gudang: ' . $stmt->error;
    }
    $stmt->close();
} elseif (isset($_GET['toggle'])) {
    $id = (int)$_GET['toggle'];
    $stmt = $con->prepare("UPDATE tb_gudang SET aktif = 1 - aktif WHERE id_gudang = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
    $_SESSION['success'] = 'Status gudang diperbarui.';
}

header('Location: ../?gudang');
exit;
