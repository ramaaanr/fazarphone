<?php
session_start();
include('../config/conn.php');
include('../config/function.php');
include('../config/stok.php');
include('../config/imei.php');

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'kasir'], true)) {
    $_SESSION['error'] = 'Akses ditolak.';
    header('Location: ../');
    exit;
}

$id_karyawan = (int)($_SESSION['id_karyawan'] ?? 1);

const TRANSISI_SERVIS = [
    'diterima'             => ['diagnosis', 'dibatalkan'],
    'diagnosis'            => ['menunggu_persetujuan', 'dibatalkan'],
    'menunggu_persetujuan' => ['proses', 'dibatalkan'],
    'proses'               => ['siap_diambil', 'dibatalkan'],
    'siap_diambil'         => ['sudah_diambil', 'dibatalkan'],
    'sudah_diambil'        => [],
    'dibatalkan'           => [],
];

function log_status_servis(mysqli $con, int $id_perbaikan, string $status, int $id_karyawan, string $catatan = ''): void {
    $st = $con->prepare("INSERT INTO tb_perbaikan_status_log (id_perbaikan, status, id_karyawan, catatan) VALUES (?, ?, ?, ?)");
    $st->bind_param('isis', $id_perbaikan, $status, $id_karyawan, $catatan);
    $st->execute();
    $st->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['buat_tiket'])) {
    $id_pelanggan = (int)($_POST['id_pelanggan'] ?? 0);
    $merk_seri = trim($_POST['merk_seri_hp'] ?? '');
    $imei = trim($_POST['imei'] ?? '') ?: null;
    $serial = trim($_POST['serial_number'] ?? '') ?: null;
    $keluhan = trim($_POST['keluhan'] ?? '');
    $kondisi = trim($_POST['kondisi_fisik'] ?? '');
    $kelengkapan = trim($_POST['kelengkapan'] ?? '');
    $tanggal = $_POST['tanggal'] ?? date('Y-m-d');

    $con->begin_transaction();
    try {
        if ($imei !== null && !imei_valid($imei)) {
            throw new Exception('IMEI tidak valid (harus 15 digit Luhn).');
        }
        $tahun = (int)date('Y', strtotime($tanggal));
        $seq = nomor_berikut($con, 'servis', $tahun);
        $no_tiket = 'SRV-' . $tahun . '-' . str_pad((string)$seq, 6, '0', STR_PAD_LEFT);

        $st = $con->prepare(
            "INSERT INTO tb_perbaikan (no_tiket, id_pelanggan, id_karyawan, merk_seri_hp, imei, serial_number, keluhan, kondisi_fisik, kelengkapan, tanggal, status_perbaikan, harga_perbaikan, harga_sparepart)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'diterima', '0', '0')"
        );
        $st->bind_param('siisssssss', $no_tiket, $id_pelanggan, $id_karyawan, $merk_seri, $imei, $serial, $keluhan, $kondisi, $kelengkapan, $tanggal);
        if (!$st->execute()) {
            throw new Exception('Gagal membuat tiket: ' . $st->error);
        }
        $id_baru = $con->insert_id;
        $st->close();

        log_status_servis($con, $id_baru, 'diterima', $id_karyawan, 'Tiket diterima');
        $con->commit();
        $_SESSION['success'] = "Tiket servis $no_tiket berhasil dibuat.";
        header('Location: ../?servis_detail&id=' . $id_baru);
        exit;
    } catch (Exception $e) {
        $con->rollback();
        $_SESSION['error'] = $e->getMessage();
        header('Location: ../?perbaikan');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_estimasi'])) {
    $id = (int)($_POST['id_perbaikan'] ?? 0);
    $diagnosis = trim($_POST['diagnosis'] ?? '');
    $estimasi_jasa = (float)($_POST['estimasi_jasa'] ?? 0);

    $con->begin_transaction();
    try {
        $stOld = $con->prepare("SELECT estimasi_jasa, harga_sparepart, keputusan_estimasi FROM tb_perbaikan WHERE id_perbaikan = ? FOR UPDATE");
        $stOld->bind_param('i', $id);
        $stOld->execute();
        $old = $stOld->get_result()->fetch_assoc();
        $stOld->close();
        if (!$old) throw new Exception('Tiket tidak ditemukan.');

        $keputusan = $old['keputusan_estimasi'];
        if ($keputusan === 'disetujui' && (float)$old['estimasi_jasa'] !== $estimasi_jasa) {
            $keputusan = 'menunggu';
        }

        $jasa_str = (string)$estimasi_jasa;
        $st = $con->prepare("UPDATE tb_perbaikan SET diagnosis = ?, estimasi_jasa = ?, harga_perbaikan = ?, keputusan_estimasi = ? WHERE id_perbaikan = ?");
        $st->bind_param('sdssi', $diagnosis, $estimasi_jasa, $jasa_str, $keputusan, $id);
        $st->execute();
        $st->close();

        $con->commit();
        $_SESSION['success'] = 'Diagnosis & estimasi diperbarui.';
    } catch (Exception $e) {
        $con->rollback();
        $_SESSION['error'] = $e->getMessage();
    }
    header('Location: ../?servis_detail&id=' . $id);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_sparepart'])) {
    $id = (int)($_POST['id_perbaikan'] ?? 0);
    $id_barang = ($_POST['id_barang'] ?? '') !== '' ? (int)$_POST['id_barang'] : null;
    $nama_sp = trim($_POST['nama_sparepart'] ?? '');
    $jumlah = max(1, (int)($_POST['jumlah'] ?? 1));
    $harga = (float)($_POST['harga_satuan'] ?? 0);
    $id_gudang = $id_barang ? (int)($_POST['id_gudang'] ?? 1) : null;

    $con->begin_transaction();
    try {
        if ($id_barang && $nama_sp === '') {
            $qb = $con->prepare("SELECT nama_barang, harga_jual FROM tb_barang WHERE id_barang = ?");
            $qb->bind_param('i', $id_barang);
            $qb->execute();
            $brg = $qb->get_result()->fetch_assoc();
            $qb->close();
            if ($brg) {
                $nama_sp = $brg['nama_barang'];
                if ($harga <= 0) $harga = (float)$brg['harga_jual'];
            }
        }
        $sub = $jumlah * $harga;
        $st = $con->prepare("INSERT INTO tb_perbaikan_sparepart (id_perbaikan, id_barang, nama_sparepart, jumlah, harga_satuan, subtotal, id_gudang) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $st->bind_param('iisiddi', $id, $id_barang, $nama_sp, $jumlah, $harga, $sub, $id_gudang);
        $st->execute();
        $st->close();

        $sum = $con->query("SELECT COALESCE(SUM(subtotal),0) AS tot FROM tb_perbaikan_sparepart WHERE id_perbaikan = $id")->fetch_assoc()['tot'];
        $sum_str = (string)$sum;
        $stU = $con->prepare("UPDATE tb_perbaikan SET harga_sparepart = ?, keputusan_estimasi = IF(keputusan_estimasi='disetujui','menunggu',keputusan_estimasi) WHERE id_perbaikan = ?");
        $stU->bind_param('si', $sum_str, $id);
        $stU->execute();
        $stU->close();

        $con->commit();
        $_SESSION['success'] = 'Sparepart ditambahkan.';
    } catch (Exception $e) {
        $con->rollback();
        $_SESSION['error'] = $e->getMessage();
    }
    header('Location: ../?servis_detail&id=' . $id);
    exit;
}

if (isset($_GET['keputusan']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $kep = $_GET['keputusan'] === 'disetujui' ? 'disetujui' : 'ditolak';
    $st = $con->prepare("UPDATE tb_perbaikan SET keputusan_estimasi = ?, tanggal_keputusan = NOW() WHERE id_perbaikan = ?");
    $st->bind_param('si', $kep, $id);
    $st->execute();
    $st->close();
    $_SESSION['success'] = "Estimasi $kep.";
    header('Location: ../?servis_detail&id=' . $id);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ubah_status'])) {
    $id = (int)($_POST['id_perbaikan'] ?? 0);
    $status_baru = $_POST['status_baru'] ?? '';
    $catatan = trim($_POST['catatan'] ?? '');

    $con->begin_transaction();
    try {
        $st = $con->prepare("SELECT * FROM tb_perbaikan WHERE id_perbaikan = ? FOR UPDATE");
        $st->bind_param('i', $id);
        $st->execute();
        $tiket = $st->get_result()->fetch_assoc();
        $st->close();
        if (!$tiket) throw new Exception('Tiket tidak ditemukan.');

        $lama = $tiket['status_perbaikan'];
        if (!in_array($status_baru, TRANSISI_SERVIS[$lama] ?? [], true)) {
            throw new Exception("Transisi status dari '$lama' ke '$status_baru' tidak valid.");
        }
        if ($status_baru === 'proses' && $tiket['keputusan_estimasi'] !== 'disetujui') {
            throw new Exception('Tidak bisa masuk proses sebelum estimasi disetujui pelanggan.');
        }

        if ($status_baru === 'siap_diambil' && (int)$tiket['stok_terpotong'] === 0) {
            $sps = $con->query("SELECT * FROM tb_perbaikan_sparepart WHERE id_perbaikan = $id AND id_barang IS NOT NULL")->fetch_all(MYSQLI_ASSOC);
            foreach ($sps as $sp) {
                stok_ubah($con, (int)$sp['id_barang'], (int)($sp['id_gudang'] ?? 1), -(int)$sp['jumlah'], 'servis', $id, "Servis {$tiket['no_tiket']}", $id_karyawan);
            }
            $con->query("UPDATE tb_perbaikan SET stok_terpotong = 1 WHERE id_perbaikan = $id");
        }

        if ($status_baru === 'dibatalkan' && (int)$tiket['stok_terpotong'] === 1) {
            $sps = $con->query("SELECT * FROM tb_perbaikan_sparepart WHERE id_perbaikan = $id AND id_barang IS NOT NULL")->fetch_all(MYSQLI_ASSOC);
            foreach ($sps as $sp) {
                stok_ubah($con, (int)$sp['id_barang'], (int)($sp['id_gudang'] ?? 1), (int)$sp['jumlah'], 'servis', $id, "Batal Servis {$tiket['no_tiket']}", $id_karyawan);
            }
            $con->query("UPDATE tb_perbaikan SET stok_terpotong = 0 WHERE id_perbaikan = $id");
        }

        $tgl_diambil = $status_baru === 'sudah_diambil' ? date('Y-m-d') : $tiket['tanggal_diambil'];
        $stU = $con->prepare("UPDATE tb_perbaikan SET status_perbaikan = ?, tanggal_diambil = ? WHERE id_perbaikan = ?");
        $stU->bind_param('ssi', $status_baru, $tgl_diambil, $id);
        $stU->execute();
        $stU->close();

        log_status_servis($con, $id, $status_baru, $id_karyawan, $catatan);
        $con->commit();
        $_SESSION['success'] = "Status tiket diperbarui menjadi $status_baru.";
    } catch (Exception $e) {
        $con->rollback();
        $_SESSION['error'] = $e->getMessage();
    }
    header('Location: ../?servis_detail&id=' . $id);
    exit;
}

header('Location: ../?perbaikan');
exit;
