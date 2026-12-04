<?php
session_start();
include('../config/conn.php');
include('../config/function.php');
include('../config/stok.php');

// Function untuk generate kode transaksi otomatis berurutan
function generateKodeTransaksi($con)
{
    $query = mysqli_query($con, "SELECT kode_transaksi FROM tb_penjualan ORDER BY id_penjualan DESC LIMIT 1");
    $row = mysqli_fetch_array($query);

    if ($row) {
        $lastNumber = intval(substr($row['kode_transaksi'], 4)); // Ambil angka dari kode terakhir
        $newNumber = $lastNumber + 1;
    } else {
        $newNumber = 1; // Jika belum ada transaksi, mulai dari TRX-00001
    }

    return 'TRX-' . str_pad($newNumber, 5, '0', STR_PAD_LEFT);
}

// Proses tambah penjualan
if (isset($_POST['tambah'])) {
    $id_barang    = $_POST['id_barang'];
    $id_karyawan     = $_SESSION['id'];
    $id_pelanggan = $_POST['id_pelanggan'];
    $stok_dijual  = $_POST['stok_dijual'];
    $total_bayar  = preg_replace('/\D/', '', $_POST['total_bayar']); // pastikan hanya angka
    $tanggal      = $_POST['tanggal'];
    $kode_transaksi = generateKodeTransaksi($con); // Generate kode transaksi otomatis berurutan
    // Hitung poin berdasarkan kelipatan 100 ribu dari total harga
    $point_total  = floor($total_bayar / 100000);

    // Validasi stok tersedia sebelum melakukan penjualan
    $id_gudang = (int)($_POST['id_gudang'] ?? 1);
    $stok_tersisa = stok_tersedia($con, (int)$id_barang, $id_gudang);

    if ($stok_dijual > $stok_tersisa) {
        $_SESSION['error'] = "Stok tidak mencukupi! Stok tersisa: $stok_tersisa, diminta: $stok_dijual";
        header('Location:../?penjualan');
        exit;
    }

    mysqli_autocommit($con, false);
    $query_success = true;
    $pesan_error = null; // alasan gagal yang spesifik, supaya tidak tertimpa pesan umum di bawah

    // Insert data penjualan dengan kode transaksi
    $insert = mysqli_query($con, "INSERT INTO tb_penjualan (kode_transaksi, id_barang, id_gudang, id_karyawan, stok_dijual, total_bayar, tanggal, point_total, id_pelanggan) 
                                  VALUES ('$kode_transaksi', '$id_barang', '$id_gudang', '$id_karyawan', '$stok_dijual', '$total_bayar', '$tanggal', '$point_total', '$id_pelanggan')");

    if (!$insert) {
        $query_success = false;
    } else {
        $id_penjualan_baru = mysqli_insert_id($con);
        try {
            stok_ubah($con, (int)$id_barang, $id_gudang, -(int)$stok_dijual, 'penjualan', (int)$id_penjualan_baru, "Penjualan $kode_transaksi", (int)$id_karyawan);

            // Barang dianggap berserial bila punya unit IMEI di gudang ini (tb_barang.pakai_imei tidak diisi dari Barang Masuk)
            $stCek = $con->prepare("SELECT COUNT(*) FROM tb_unit_serial WHERE id_barang = ? AND id_gudang = ?");
            $stCek->bind_param('ii', $id_barang, $id_gudang);
            $stCek->execute();
            $stCek->bind_result($ada_unit);
            $stCek->fetch();
            $stCek->close();

            $unit_ids = array_unique(array_map('intval', $_POST['id_unit'] ?? []));
            if ($ada_unit > 0 || !empty($unit_ids)) {
                if (count($unit_ids) !== (int)$stok_dijual) {
                    throw new Exception('Barang berserial: pilih ' . (int)$stok_dijual . ' unit IMEI (terpilih ' . count($unit_ids) . ').');
                }
                $stU = $con->prepare("UPDATE tb_unit_serial SET status = 'terjual', id_penjualan = ? WHERE id_unit = ? AND id_barang = ? AND id_gudang = ? AND status = 'tersedia'");
                foreach ($unit_ids as $uid) {
                    $stU->bind_param('iiii', $id_penjualan_baru, $uid, $id_barang, $id_gudang);
                    $stU->execute();
                    if ($stU->affected_rows !== 1) {
                        throw new Exception("Unit IMEI #$uid tidak tersedia di gudang ini.");
                    }
                }
                $stU->close();
            }
        } catch (Exception $e) {
            $pesan_error = $e->getMessage();
            $query_success = false;
        }
    }

    // Tambahkan poin ke pelanggan
    if ($query_success && $point_total > 0) {
        $update_poin = mysqli_query($con, "UPDATE tb_pelanggan SET point_pelanggan = point_pelanggan + $point_total WHERE id_pelanggan = '$id_pelanggan'");
        if (!$update_poin) {
            $query_success = false;
        }
    }

    if ($query_success) {
        mysqli_commit($con);
        mysqli_autocommit($con, true);
        $_SESSION['success'] = 'Berhasil menambahkan data penjualan';
    } else {
        mysqli_rollback($con);
        mysqli_autocommit($con, true);
        $_SESSION['error'] = $pesan_error ?? 'Gagal menambahkan data penjualan';
    }
    header('Location:../?penjualan');
}

// Proses ubah data penjualan
if (isset($_POST['ubah'])) {
    $id                = $_POST['id'];
    $id_barang         = $_POST['id_barang'];
    $id_karyawan          = $_SESSION['role'] == 'admin' ? $_POST['id_karyawan'] : $_SESSION['id'];
    $id_pelanggan      = $_POST['id_pelanggan'];
    $stok_dijual       = $_POST['stok_dijual'];
    $total_bayar       = preg_replace('/\D/', '', $_POST['total_bayar']);
    $tanggal           = $_POST['tanggal'];
    // Hitung poin berdasarkan kelipatan 100 ribu dari total harga
    $point_total       = floor($total_bayar / 100000);

    // Ambil data penjualan lama (termasuk id_gudang agar stok lama kembali ke gudang yang benar)
    $old_data = mysqli_query($con, "SELECT stok_dijual, id_barang, id_gudang, point_total, id_pelanggan FROM tb_penjualan WHERE id_penjualan='$id'");
    $old_row = mysqli_fetch_array($old_data);
    $old_stok_dijual = $old_row['stok_dijual'];
    $old_id_barang = $old_row['id_barang'];
    $old_point = $old_row['point_total'];
    $old_pelanggan = $old_row['id_pelanggan'];

    // Form tidak punya pilihan gudang: pakai gudang penjualan lama
    $id_gudang = (int)($_POST['id_gudang'] ?? ($old_row['id_gudang'] ?? 1));
    $stok_tersisa = stok_tersedia($con, (int)$id_barang, $id_gudang);

    // Penjualan berserial: barang/jumlah tidak boleh diubah (unit IMEI tidak ikut dipindah)
    $stSer = $con->prepare("SELECT COUNT(*) FROM tb_unit_serial WHERE id_penjualan = ?");
    $stSer->bind_param('i', $id);
    $stSer->execute();
    $stSer->bind_result($n_unit);
    $stSer->fetch();
    $stSer->close();
    if ($n_unit > 0 && ($id_barang != $old_id_barang || (int)$stok_dijual !== (int)$old_stok_dijual)) {
        $_SESSION['error'] = 'Penjualan berserial: barang/jumlah tidak bisa diubah. Hapus lalu input ulang.';
        header('Location:../?penjualan');
        exit;
    }

    // Jika barang berubah atau jumlah dijual bertambah, cek stok
    if ($id_barang != $old_id_barang || $stok_dijual > $old_stok_dijual) {
        $selisih_stok = ($id_barang == $old_id_barang) ? ($stok_dijual - $old_stok_dijual) : $stok_dijual;

        if ($selisih_stok > $stok_tersisa) {
            $_SESSION['error'] = "Stok tidak mencukupi! Stok tersisa: $stok_tersisa, diperlukan tambahan: $selisih_stok";
            header('Location:../?penjualan');
            exit;
        }
    }

    mysqli_autocommit($con, false);
    $query_success = true;
    $pesan_error = null;

    // Update data penjualan tanpa mengubah kode_transaksi
    $update = mysqli_query($con, "UPDATE tb_penjualan 
                                  SET id_barang='$id_barang', id_gudang='$id_gudang', id_karyawan='$id_karyawan', 
                                      stok_dijual='$stok_dijual', total_bayar='$total_bayar', tanggal='$tanggal', point_total='$point_total', id_pelanggan='$id_pelanggan'
                                  WHERE id_penjualan='$id'");

    if (!$update) {
        $query_success = false;
    } else {
        try {
            $old_gudang = (int)($old_row['id_gudang'] ?? 1);
            stok_ubah($con, (int)$old_id_barang, $old_gudang, (int)$old_stok_dijual, 'penjualan', (int)$id, 'Edit Penjualan (balik stok lama)', (int)$id_karyawan);
            stok_ubah($con, (int)$id_barang, $id_gudang, -(int)$stok_dijual, 'penjualan', (int)$id, 'Edit Penjualan (potong stok baru)', (int)$id_karyawan);
        } catch (Exception $e) {
            $pesan_error = $e->getMessage();
            $query_success = false;
        }
    }

    // Update poin pelanggan jika ada perubahan
    if ($query_success) {
        // Kurangi poin lama dari pelanggan lama
        if ($old_point > 0) {
            $update_old_poin = mysqli_query($con, "UPDATE tb_pelanggan SET point_pelanggan = point_pelanggan - $old_point WHERE id_pelanggan = '$old_pelanggan'");
            if (!$update_old_poin) {
                $query_success = false;
            }
        }

        // Tambahkan poin baru ke pelanggan baru
        if ($query_success && $point_total > 0) {
            $update_new_poin = mysqli_query($con, "UPDATE tb_pelanggan SET point_pelanggan = point_pelanggan + $point_total WHERE id_pelanggan = '$id_pelanggan'");
            if (!$update_new_poin) {
                $query_success = false;
            }
        }
    }

    if ($query_success) {
        mysqli_commit($con);
        mysqli_autocommit($con, true);
        $_SESSION['success'] = 'Berhasil mengubah data penjualan';
    } else {
        mysqli_rollback($con);
        mysqli_autocommit($con, true);
        $_SESSION['error'] = $pesan_error ?? 'Gagal mengubah data penjualan';
    }
    header('Location:../?penjualan');
}

// Proses hapus data penjualan
if (decrypt($_GET['act']) == 'delete' && isset($_GET['id']) != "") {
    if ($_SESSION['role'] != 'admin') {
        $_SESSION['error'] = 'Kasir tidak dapat menghapus data!';
        header('Location:../?penjualan');
        exit; // tanpa exit, kode di bawah tetap menghapus data
    }

    $id = decrypt($_GET['id']);

    mysqli_autocommit($con, false);
    $query_success = true;

    // Ambil data penjualan untuk mengembalikan poin & stok
    $data = mysqli_query($con, "SELECT point_total, id_pelanggan, id_barang, id_gudang, stok_dijual, kode_transaksi FROM tb_penjualan WHERE id_penjualan='$id'");
    $row = mysqli_fetch_array($data);
    if ($row) {
        try {
            stok_ubah($con, (int)$row['id_barang'], (int)($row['id_gudang'] ?? 1), (int)$row['stok_dijual'], 'penjualan', (int)$id, 'Hapus Penjualan ' . $row['kode_transaksi'], (int)$_SESSION['id']);
            $stRev = $con->prepare("UPDATE tb_unit_serial SET status = 'tersedia', id_penjualan = NULL WHERE id_penjualan = ?");
            $stRev->bind_param('i', $id);
            $stRev->execute();
            $stRev->close();
        } catch (Exception $e) {
            $query_success = false;
        }
    }

    // Hapus data penjualan
    $query = $query_success ? mysqli_query($con, "DELETE FROM tb_penjualan WHERE id_penjualan='$id'") : false;

    if (!$query) {
        $query_success = false;
    }

    // Kurangi poin dari pelanggan
    if ($query_success && $row['point_total'] > 0) {
        $update_poin = mysqli_query($con, "UPDATE tb_pelanggan SET point_pelanggan = point_pelanggan - " . $row['point_total'] . " WHERE id_pelanggan = '" . $row['id_pelanggan'] . "'");
        if (!$update_poin) {
            $query_success = false;
        }
    }

    if ($query_success) {
        mysqli_commit($con);
        mysqli_autocommit($con, true);
        $_SESSION['success'] = 'Berhasil menghapus data penjualan';
    } else {
        mysqli_rollback($con);
        mysqli_autocommit($con, true);
        $_SESSION['error'] = 'Gagal menghapus data penjualan';
    }
    header('Location:../?penjualan');
}
