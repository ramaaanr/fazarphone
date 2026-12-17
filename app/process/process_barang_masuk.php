<?php
session_start();
include('../config/conn.php');
include('../config/function.php');
include('../config/stok.php');
include('../config/imei.php');
include('../config/tagihan.php');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    $_SESSION['error'] = 'Akses ditolak.';
    header('Location: ../');
    exit;
}
$id_karyawan = (int) ($_SESSION['id'] ?? 0);
if ($id_karyawan <= 0) {
    $_SESSION['error'] = 'Sesi admin tidak valid.';
    header('Location: ../?barang_masuk');
    exit;
}

if (isset($_POST['tambah'])) {
    if (!tagihan_csrf_valid($_POST['csrf_token'] ?? null)) {
        $_SESSION['error'] = 'Sesi formulir tidak valid. Muat ulang halaman lalu coba kembali.';
        header('Location: ../?barang_masuk');
        exit;
    }
    $bm_kode        = trim((string) ($_POST['bm_kode'] ?? ''));
    $id_vendor      = $_POST['id_vendor'];
    $tanggal        = trim((string) ($_POST['tanggal'] ?? ''));
    $metode_bayar   = (string) ($_POST['metode_bayar'] ?? 'tunai');
    $jatuh_tempo    = trim((string) ($_POST['jatuh_tempo'] ?? ''));
    $id_gudang      = (int)($_POST['id_gudang'] ?? 1);
    if (!tagihan_tanggal_valid($tanggal) || (int) $id_vendor <= 0 || $id_gudang <= 0) {
        $_SESSION['error'] = 'Vendor, tanggal, atau gudang pengadaan tidak valid.';
        header('Location: ../?barang_masuk');
        exit;
    }

    // Data barang baru
    $kode_barang    = $_POST['kode_barang'];
    $nama_barang    = $_POST['nama_barang'];
    $id_jenis       = $_POST['id_jenis'];
    $point_barang   = $_POST['point_barang'];
    $harga_beli     = $_POST['harga_beli'];
    $harga_jual     = $_POST['harga_jual'];
    $deskripsi_barang = $_POST['deskripsi_barang'];
    $jumlah         = $_POST['jumlah'];
    if (!is_array($kode_barang) || count($kode_barang) === 0) {
        $_SESSION['error'] = 'Tambahkan minimal satu barang pada pengadaan.';
        header('Location: ../?barang_masuk');
        exit;
    }

    // Grid IMEI per kartu barang: imei_count[i] = jumlah baris IMEI kartu ke-i,
    // baris imei1/imei2/serial digabung flat dan dipotong per kartu dengan kursor.
    $imei_counts = array_map('intval', $_POST['imei_count'] ?? []);
    $imei1_all   = $_POST['imei1'] ?? [];
    $imei2_all   = $_POST['imei2'] ?? [];
    $serial_all  = $_POST['serial'] ?? [];
    $imei_row_cursor = 0;

    // Start transaction
    mysqli_autocommit($con, false);
    $pesan_error = null;
    $query_success = true;
    $total_harga = 0;
    $total_barang = 0;

    // Hitung total harga dan total barang
    for ($i = 0; $i < count($kode_barang); $i++) {
        $subtotal = $harga_beli[$i] * $jumlah[$i];
        $total_harga += $subtotal;
        $total_barang += $jumlah[$i];
    }

    try {
        $tagihan = tagihan_validasi_tempo($metode_bayar, $jatuh_tempo !== '' ? $jatuh_tempo : null, (int) $id_vendor, $tanggal, (float) $total_harga, 0);
    } catch (Throwable $e) {
        mysqli_rollback($con);
        mysqli_autocommit($con, true);
        $_SESSION['error'] = $e->getMessage();
        header('Location: ../?barang_masuk');
        exit;
    }

    // Simpan termin vendor pada header; jatuh tempo kosong untuk pembelian tunai.
    $stHeader = $con->prepare('INSERT INTO tb_barang_masuk (bm_kode, id_vendor, total_masuk, total_harga, tanggal, metode_bayar, jatuh_tempo) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $stHeader->bind_param('siidsss', $bm_kode, $id_vendor, $total_barang, $total_harga, $tanggal, $tagihan['metode_bayar'], $tagihan['jatuh_tempo']);
    $insert_bm = $stHeader->execute();
    if (!$insert_bm) $pesan_error = $stHeader->error;
    $stHeader->close();

    if ($insert_bm) {
        $id_barang_masuk = mysqli_insert_id($con);

        // Insert setiap barang baru
        for ($i = 0; $i < count($kode_barang); $i++) {
            $kode = mysqli_real_escape_string($con, $kode_barang[$i]);
            $nama = mysqli_real_escape_string($con, $nama_barang[$i]);
            $jenis = mysqli_real_escape_string($con, $id_jenis[$i]);
            $point = mysqli_real_escape_string($con, $point_barang[$i]);
            $h_beli = mysqli_real_escape_string($con, $harga_beli[$i]);
            $h_jual = mysqli_real_escape_string($con, $harga_jual[$i]);
            $deskripsi = mysqli_real_escape_string($con, $deskripsi_barang[$i]);
            $jml = mysqli_real_escape_string($con, $jumlah[$i]);

            // Skip jika data kosong
            if (empty($kode) || empty($nama) || empty($jenis) || empty($h_beli) || empty($h_jual) || empty($jml)) {
                continue;
            }

            // Untuk pengadaan barang, selalu insert sebagai barang baru
            // Tidak mengecek kode barang yang sama karena setiap barang dalam pengadaan adalah item yang berbeda
            $pakai_imei_flag = ((int)($imei_counts[$i] ?? 0) > 0) ? 1 : 0;
            $masa_garansi    = max(0, (int)($_POST['masa_garansi_bulan'][$i] ?? 0));
            $insert_barang = mysqli_query($con, "
                INSERT INTO tb_barang 
                (kode_barang, nama_barang, id_jenis, point_barang, deskripsi_barang, harga_beli, harga_jual, stok_barang, pakai_imei, masa_garansi_bulan) 
                VALUES 
                ('$kode', '$nama', '$jenis', '$point', '$deskripsi', '$h_beli', '$h_jual', '0', '$pakai_imei_flag', '$masa_garansi')
            ");

            if (!$insert_barang) {
                $query_success = false;
                break;
            }

            $id_barang = mysqli_insert_id($con);

            // Insert detail barang masuk
            $subtotal = $h_beli * $jml;
            $insert_detail = mysqli_query($con, "
                INSERT INTO tb_bm_detail (id_barang_masuk, id_barang, jumlah, harga_total) 
                VALUES ('$id_barang_masuk', '$id_barang', '$jml', '$subtotal')
            ");

            if (!$insert_detail) {
                $query_success = false;
                break;
            }

            try {
                stok_ubah($con, (int)$id_barang, $id_gudang, (int)$jml, 'barang_masuk', (int)$id_barang_masuk, "Barang Masuk $bm_kode", $id_karyawan);

                // Unit serial (IMEI): baris grid = qty, kolom IMEI 1 wajib valid Luhn
                $n_rows = (int)($imei_counts[$i] ?? 0);
                if ($n_rows > 0) {
                    $rows1 = array_slice($imei1_all, $imei_row_cursor, $n_rows);
                    $rows2 = array_slice($imei2_all, $imei_row_cursor, $n_rows);
                    $rowsS = array_slice($serial_all, $imei_row_cursor, $n_rows);
                    $imei_row_cursor += $n_rows;
                    if (count($rows1) !== (int)$jml) {
                        throw new Exception("Jumlah IMEI (" . count($rows1) . ") harus sama dengan qty ($jml).");
                    }
                    $stImei = $con->prepare("INSERT INTO tb_unit_serial (id_barang, imei, imei2, serial_number, id_gudang, status, id_barang_masuk) VALUES (?, ?, ?, ?, ?, 'tersedia', ?)");
                    for ($r = 0; $r < $n_rows; $r++) {
                        $im1 = trim((string)$rows1[$r]);
                        $im2v = trim((string)($rows2[$r] ?? ''));
                        $snv = trim((string)($rowsS[$r] ?? ''));
                        $im2 = $im2v !== '' ? $im2v : null;
                        $sn  = $snv !== '' ? $snv : null;
                        if (!imei_valid($im1)) {
                            throw new Exception("IMEI tidak valid (harus 15 digit Luhn): $im1");
                        }
                        if ($im2 !== null && !imei_valid($im2)) {
                            throw new Exception("IMEI 2 tidak valid (harus 15 digit Luhn): $im2");
                        }
                        imei_cek_unik($con, ['imei' => $im1, 'imei2' => $im2, 'serial_number' => $sn]);
                        $stImei->bind_param('isssii', $id_barang, $im1, $im2, $sn, $id_gudang, $id_barang_masuk);
                        if (!$stImei->execute()) {
                            throw new Exception('Gagal menyimpan unit serial: ' . $stImei->error);
                        }
                    }
                    $stImei->close();
                }
            } catch (Exception $e) {
                $pesan_error = $e->getMessage();   // sebelumnya: $_SESSION['error'] = ...
                $query_success = false;
                break;
            }

            // Insert relasi vendor-barang (jika tabel ada)
            $check_table = mysqli_query($con, "SHOW TABLES LIKE 'tb_vendor_barang'");
            if (mysqli_num_rows($check_table) > 0) {
                $check_vendor_barang = mysqli_query($con, "
                    SELECT * FROM tb_vendor_barang 
                    WHERE id_vendor = '$id_vendor' AND id_barang = '$id_barang'
                ");

                if (mysqli_num_rows($check_vendor_barang) == 0) {
                    $insert_vendor_barang = mysqli_query($con, "
                        INSERT INTO tb_vendor_barang (id_vendor, id_barang, harga_vendor, tanggal_update) 
                        VALUES ('$id_vendor', '$id_barang', '$h_beli', '$tanggal')
                    ");
                } else {
                    // Update harga vendor jika sudah ada
                    $update_vendor_barang = mysqli_query($con, "
                        UPDATE tb_vendor_barang 
                        SET harga_vendor = '$h_beli', tanggal_update = '$tanggal'
                        WHERE id_vendor = '$id_vendor' AND id_barang = '$id_barang'
                    ");
                }
            }
        }

        // Auto-create pengeluaran record
        if ($query_success) {
            $vendor_name = mysqli_fetch_assoc(mysqli_query($con, "SELECT nama_vendor FROM tb_vendor WHERE id_vendor = '$id_vendor'"))['nama_vendor'];
            $deskripsi_pengeluaran = "Pengadaan barang dari vendor $vendor_name - Kode: $bm_kode";

            $pengeluaran_insert = mysqli_query($con, "
                INSERT INTO tb_pengeluaran (id_karyawan, keperluan, id_opsional, num_opsional, deskripsi, total_pengeluaran, bukti, tanggal) 
                VALUES ('{$_SESSION['id']}', 'RESTOK', '$id_barang_masuk', '$bm_kode', '$deskripsi_pengeluaran', '$total_harga', 'auto-$bm_kode.txt', '$tanggal')
            ");

            if (!$pengeluaran_insert) {
                $query_success = false;
            }
        }

        if ($query_success) {
            mysqli_commit($con);
            mysqli_autocommit($con, true);
            $_SESSION['success'] = 'Pengadaan barang berhasil disimpan. Total ' . count($kode_barang) . ' jenis barang ditambahkan.';
        } else {
            mysqli_rollback($con);
            mysqli_autocommit($con, true);
            $_SESSION['error'] = $pesan_error ?? 'Gagal menyimpan pengadaan barang';
        }
    } else {
        mysqli_rollback($con);
        mysqli_autocommit($con, true);
        $_SESSION['error'] = 'Gagal menyimpan data pengadaan';
    }

    header('Location:../?barang_masuk');
    exit;
}

// Hapus pengadaan
if (isset($_GET['act']) && decrypt($_GET['act']) == 'delete' && isset($_GET['id'])) {
    $id = decrypt($_GET['id']);

    mysqli_autocommit($con, false);
    $query_success = true;

    // Jangan hapus sumber hutang yang sudah memiliki histori pembayaran.
    $stPaid = $con->prepare("SELECT COUNT(*) AS total FROM tb_pembayaran WHERE jenis = 'hutang' AND id_sumber = ?");
    $stPaid->bind_param('i', $id);
    $stPaid->execute();
    $has_payment = (int) $stPaid->get_result()->fetch_assoc()['total'] > 0;
    $stPaid->close();
    if ($has_payment) {
        mysqli_rollback($con);
        mysqli_autocommit($con, true);
        $_SESSION['error'] = 'Pengadaan dengan histori pembayaran tidak dapat dihapus.';
        header('Location: ../?barang_masuk');
        exit;
    }

    // Ambil daftar id_barang yang akan dihapus dari detail
    $get_barang_ids = mysqli_query($con, "SELECT id_barang FROM tb_bm_detail WHERE id_barang_masuk = '$id'");
    $barang_ids = [];
    while ($row = mysqli_fetch_assoc($get_barang_ids)) {
        $barang_ids[] = $row['id_barang'];
    }

    // Cek apakah ada barang yang sudah terjual
    $barang_terjual = [];
    foreach ($barang_ids as $barang_id) {
        $check_penjualan = mysqli_query($con, "SELECT COUNT(*) as total FROM tb_penjualan WHERE id_barang = '$barang_id'");
        $penjualan_count = mysqli_fetch_assoc($check_penjualan)['total'];

        if ($penjualan_count > 0) {
            $barang_info = mysqli_fetch_assoc(mysqli_query($con, "SELECT nama_barang FROM tb_barang WHERE id_barang = '$barang_id'"));
            $barang_terjual[] = $barang_info['nama_barang'];
        }
    }

    // Jika ada barang yang sudah terjual, batalkan penghapusan
    if (!empty($barang_terjual)) {
        mysqli_rollback($con);
        mysqli_autocommit($con, true);
        $_SESSION['error'] = 'Tidak dapat menghapus pengadaan karena ada barang yang sudah terjual: ' . implode(', ', $barang_terjual);
        header('Location:../?barang_masuk');
        exit;
    }

    // URUTAN PENGHAPUSAN HARUS SESUAI FOREIGN KEY CONSTRAINT
    // 1. Hapus detail barang masuk terlebih dahulu (child table)
    if ($query_success) {
        $delete_detail = mysqli_query($con, "DELETE FROM tb_bm_detail WHERE id_barang_masuk = '$id'");
        if (!$delete_detail) {
            $query_success = false;
        }
    }

    // 2. Hapus relasi vendor-barang (jika ada)
    if ($query_success) {
        foreach ($barang_ids as $barang_id) {
            $check_vendor_table = mysqli_query($con, "SHOW TABLES LIKE 'tb_vendor_barang'");
            if (mysqli_num_rows($check_vendor_table) > 0) {
                $delete_vendor_barang = mysqli_query($con, "DELETE FROM tb_vendor_barang WHERE id_barang = '$barang_id'");
                if (!$delete_vendor_barang) {
                    $query_success = false;
                    break;
                }
            }
        }
    }

    // 3. Hapus data barang dari tb_barang (setelah semua referensi dihapus)
    if ($query_success) {
        foreach ($barang_ids as $barang_id) {
            try {
                $q_bm = $con->prepare("SELECT bm.id_gudang, d.jumlah FROM tb_bm_detail d JOIN tb_barang_masuk bm ON bm.id_barang_masuk = d.id_barang_masuk WHERE d.id_barang_masuk = ? AND d.id_barang = ?");
                $q_bm->bind_param('ii', $id, $barang_id);
                $q_bm->execute();
                if ($rbm = $q_bm->get_result()->fetch_assoc()) {
                    stok_ubah($con, (int)$barang_id, (int)$rbm['id_gudang'], -(int)$rbm['jumlah'], 'barang_masuk', (int)$id, 'Hapus Barang Masuk', $id_karyawan);
                }
                $q_bm->close();
                $del_sg = $con->prepare("DELETE FROM tb_stok_gudang WHERE id_barang = ?");
                $del_sg->bind_param('i', $barang_id);
                $del_sg->execute();
                $del_sg->close();
            } catch (Exception $e) {
                $query_success = false;
                break;
            }
            $delete_barang = mysqli_query($con, "DELETE FROM tb_barang WHERE id_barang = '$barang_id'");
            if (!$delete_barang) {
                $query_success = false;
                break;
            }
        }
    }

    // 4. Hapus pengeluaran terkait
    if ($query_success) {
        $delete_pengeluaran = mysqli_query($con, "DELETE FROM tb_pengeluaran WHERE id_opsional = '$id' AND keperluan = 'RESTOK'");
        if (!$delete_pengeluaran) {
            $query_success = false;
        }
    }

    // 5. Hapus barang masuk (header)
    if ($query_success) {
        $delete_bm = mysqli_query($con, "DELETE FROM tb_barang_masuk WHERE id_barang_masuk = '$id'");
        if (!$delete_bm) {
            $query_success = false;
        }
    }

    if ($query_success) {
        mysqli_commit($con);
        $_SESSION['success'] = 'Data pengadaan dan semua barang terkait berhasil dihapus';
    } else {
        mysqli_rollback($con);
        $_SESSION['error'] = 'Gagal menghapus data pengadaan';
    }

    mysqli_autocommit($con, true);
    header('Location:../?barang_masuk');
    exit;
}
