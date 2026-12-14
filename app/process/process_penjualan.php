<?php
session_start();
include('../config/conn.php');
include('../config/function.php');
include('../config/stok.php');
include('../config/tagihan.php');

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'kasir'], true)) {
    $_SESSION['error'] = 'Akses ditolak.';
    header('Location: ../');
    exit;
}
$id_karyawan = (int) ($_SESSION['id'] ?? 0);

function generateKodeTransaksi($con)
{
    $query = mysqli_query($con, "SELECT kode_transaksi FROM tb_penjualan ORDER BY id_penjualan DESC LIMIT 1");
    $row = mysqli_fetch_array($query);
    $newNumber = $row ? intval(substr($row['kode_transaksi'], 4)) + 1 : 1;
    return 'TRX-' . str_pad($newNumber, 5, '0', STR_PAD_LEFT);
}

function nilai_form_rupiah($value): float
{
    $amount = filter_var($value, FILTER_VALIDATE_FLOAT);
    return $amount === false ? -1.0 : (float) $amount;
}

function validasi_form_penjualan(array $data): array
{
    $id_barang = (int) ($data['id_barang'] ?? 0);
    $id_pelanggan = (int) ($data['id_pelanggan'] ?? 0);
    $qty = (int) ($data['stok_dijual'] ?? 0);
    $tanggal = trim((string) ($data['tanggal'] ?? ''));
    $metode = (string) ($data['metode_bayar'] ?? 'tunai');
    $jatuh_tempo = trim((string) ($data['jatuh_tempo'] ?? ''));
    $dp = nilai_form_rupiah($data['dp'] ?? 0);
    if ($id_barang <= 0 || $id_pelanggan <= 0 || $qty <= 0) {
        throw new Exception('Pilih barang, pelanggan terdaftar, dan jumlah yang valid.');
    }
    if (!tagihan_tanggal_valid($tanggal)) throw new Exception('Tanggal transaksi tidak valid.');
    return [$id_barang, $id_pelanggan, $qty, $tanggal, $metode, $jatuh_tempo !== '' ? $jatuh_tempo : null, $dp];
}

if (isset($_POST['tambah']) || isset($_POST['ubah'])) {
    $is_update = isset($_POST['ubah']);
    $redirect = '../?penjualan';
    if ($id_karyawan <= 0 || !tagihan_csrf_valid($_POST['csrf_token'] ?? null)) {
        $_SESSION['error'] = 'Sesi formulir tidak valid. Muat ulang halaman lalu coba kembali.';
        header('Location: ' . $redirect);
        exit;
    }

    $transaction_started = false;
    try {
        [$id_barang, $id_pelanggan, $stok_dijual, $tanggal, $metode, $jatuh_tempo, $dp] = validasi_form_penjualan($_POST);
        $stCustomer = $con->prepare('SELECT id_pelanggan FROM tb_pelanggan WHERE id_pelanggan = ?');
        $stCustomer->bind_param('i', $id_pelanggan);
        $stCustomer->execute();
        $customer_exists = $stCustomer->get_result()->fetch_assoc() !== null;
        $stCustomer->close();
        if (!$customer_exists) throw new Exception('Pelanggan tidak ditemukan. Pilih pelanggan terdaftar.');
        $id_gudang = (int) ($_POST['id_gudang'] ?? 1);
        if ($id_gudang <= 0) throw new Exception('Gudang tidak valid.');

        $stHarga = $con->prepare('SELECT harga_jual FROM tb_barang WHERE id_barang = ?');
        $stHarga->bind_param('i', $id_barang);
        $stHarga->execute();
        $barang = $stHarga->get_result()->fetch_assoc();
        $stHarga->close();
        if (!$barang) throw new Exception('Barang tidak ditemukan.');
        $total_bayar = (float) $barang['harga_jual'] * $stok_dijual;
        $point_total = (int) floor($total_bayar / 100000);
        $tagihan = tagihan_validasi_tempo($metode, $jatuh_tempo, $id_pelanggan, $tanggal, $total_bayar, $dp);

        $con->begin_transaction();
        $transaction_started = true;
        if ($is_update) {
            $id = (int) ($_POST['id'] ?? 0);
            $stOld = $con->prepare('SELECT * FROM tb_penjualan WHERE id_penjualan = ? FOR UPDATE');
            $stOld->bind_param('i', $id);
            $stOld->execute();
            $old_row = $stOld->get_result()->fetch_assoc();
            $stOld->close();
            if (!$old_row) throw new Exception('Transaksi penjualan tidak ditemukan.');

            $stPaid = $con->prepare("SELECT COUNT(*) AS total FROM tb_pembayaran WHERE jenis = 'piutang' AND id_sumber = ?");
            $stPaid->bind_param('i', $id);
            $stPaid->execute();
            $has_payment = (int) $stPaid->get_result()->fetch_assoc()['total'] > 0;
            $stPaid->close();
            if ($has_payment) throw new Exception('Transaksi yang sudah memiliki pembayaran/DP tidak dapat diedit. Batalkan pembayaran melalui admin terlebih dahulu.');

            $stSer = $con->prepare('SELECT COUNT(*) AS total FROM tb_unit_serial WHERE id_penjualan = ?');
            $stSer->bind_param('i', $id);
            $stSer->execute();
            $n_unit = (int) $stSer->get_result()->fetch_assoc()['total'];
            $stSer->close();
            if ($n_unit > 0 && ($id_barang !== (int) $old_row['id_barang'] || $stok_dijual !== (int) $old_row['stok_dijual'])) {
                throw new Exception('Penjualan berserial: barang/jumlah tidak bisa diubah. Hapus lalu input ulang.');
            }

            $available = stok_tersedia($con, $id_barang, $id_gudang);
            if ($id_barang === (int) $old_row['id_barang'] && $id_gudang === (int) ($old_row['id_gudang'] ?? 1)) {
                $available += (int) $old_row['stok_dijual'];
            }
            if ($stok_dijual > $available) throw new Exception("Stok tidak mencukupi. Stok tersedia: $available.");

            $stUpdate = $con->prepare('UPDATE tb_penjualan SET id_barang=?, id_gudang=?, stok_dijual=?, total_bayar=?, tanggal=?, point_total=?, id_pelanggan=?, metode_bayar=?, jatuh_tempo=? WHERE id_penjualan=?');
            $stUpdate->bind_param('iiidsiissi', $id_barang, $id_gudang, $stok_dijual, $total_bayar, $tanggal, $point_total, $id_pelanggan, $tagihan['metode_bayar'], $tagihan['jatuh_tempo'], $id);
            if (!$stUpdate->execute()) throw new Exception('Gagal memperbarui penjualan: ' . $stUpdate->error);
            $stUpdate->close();

            $old_id_barang = (int) $old_row['id_barang'];
            $old_gudang = (int) ($old_row['id_gudang'] ?? 1);
            stok_ubah($con, $old_id_barang, $old_gudang, (int) $old_row['stok_dijual'], 'penjualan', $id, 'Edit Penjualan (balik stok lama)', $id_karyawan);
            stok_ubah($con, $id_barang, $id_gudang, -$stok_dijual, 'penjualan', $id, 'Edit Penjualan (potong stok baru)', $id_karyawan);

            $old_point = (int) $old_row['point_total'];
            $old_customer = (int) ($old_row['id_pelanggan'] ?? 0);
            if ($old_point > 0 && $old_customer > 0) {
                $stPoint = $con->prepare('UPDATE tb_pelanggan SET point_pelanggan = GREATEST(0, point_pelanggan - ?) WHERE id_pelanggan = ?');
                $stPoint->bind_param('ii', $old_point, $old_customer);
                $stPoint->execute();
                $stPoint->close();
            }
            if ($point_total > 0) {
                $stPoint = $con->prepare('UPDATE tb_pelanggan SET point_pelanggan = point_pelanggan + ? WHERE id_pelanggan = ?');
                $stPoint->bind_param('ii', $point_total, $id_pelanggan);
                $stPoint->execute();
                $stPoint->close();
            }
            $con->commit();
            $transaction_started = false;
            $_SESSION['success'] = 'Berhasil mengubah data penjualan.';
        } else {
            $kode_transaksi = generateKodeTransaksi($con);
            $stok_tersisa = stok_tersedia($con, $id_barang, $id_gudang);
            if ($stok_dijual > $stok_tersisa) throw new Exception("Stok tidak mencukupi. Stok tersisa: $stok_tersisa.");

            $stInsert = $con->prepare('INSERT INTO tb_penjualan (kode_transaksi, id_barang, id_gudang, id_karyawan, stok_dijual, total_bayar, tanggal, point_total, id_pelanggan, metode_bayar, jatuh_tempo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stInsert->bind_param('siiiidsiiss', $kode_transaksi, $id_barang, $id_gudang, $id_karyawan, $stok_dijual, $total_bayar, $tanggal, $point_total, $id_pelanggan, $tagihan['metode_bayar'], $tagihan['jatuh_tempo']);
            if (!$stInsert->execute()) throw new Exception('Gagal menyimpan penjualan: ' . $stInsert->error);
            $id_penjualan_baru = $con->insert_id;
            $stInsert->close();

            stok_ubah($con, $id_barang, $id_gudang, -$stok_dijual, 'penjualan', $id_penjualan_baru, "Penjualan $kode_transaksi", $id_karyawan);

            $stCek = $con->prepare('SELECT COUNT(*) AS total FROM tb_unit_serial WHERE id_barang = ? AND id_gudang = ?');
            $stCek->bind_param('ii', $id_barang, $id_gudang);
            $stCek->execute();
            $ada_unit = (int) $stCek->get_result()->fetch_assoc()['total'];
            $stCek->close();

            $unit_ids = array_values(array_unique(array_map('intval', $_POST['id_unit'] ?? [])));
            if ($ada_unit > 0 || !empty($unit_ids)) {
                if (count($unit_ids) !== $stok_dijual) {
                    throw new Exception('Barang berserial: pilih ' . $stok_dijual . ' unit IMEI.');
                }
                $stU = $con->prepare("UPDATE tb_unit_serial SET status = 'terjual', id_penjualan = ? WHERE id_unit = ? AND id_barang = ? AND id_gudang = ? AND status = 'tersedia'");
                foreach ($unit_ids as $uid) {
                    $stU->bind_param('iiii', $id_penjualan_baru, $uid, $id_barang, $id_gudang);
                    $stU->execute();
                    if ($stU->affected_rows !== 1) throw new Exception("Unit IMEI #$uid tidak tersedia di gudang ini.");
                }
                $stU->close();
            }

            if ($point_total > 0) {
                $stPoint = $con->prepare('UPDATE tb_pelanggan SET point_pelanggan = point_pelanggan + ? WHERE id_pelanggan = ?');
                $stPoint->bind_param('ii', $point_total, $id_pelanggan);
                if (!$stPoint->execute()) throw new Exception('Gagal memperbarui poin pelanggan.');
                $stPoint->close();
            }
            if ($tagihan['metode_bayar'] === 'tempo' && $tagihan['dp'] > 0) {
                bayar($con, 'piutang', $id_penjualan_baru, $tanggal, $tagihan['dp'], 'DP', $id_karyawan);
            }
            $con->commit();
            $transaction_started = false;
            $_SESSION['success'] = $tagihan['metode_bayar'] === 'tempo'
                ? 'Penjualan tempo berhasil disimpan. DP tercatat sebagai pembayaran pertama.'
                : 'Berhasil menambahkan data penjualan.';
        }
    } catch (Throwable $e) {
        if ($transaction_started) $con->rollback();
        $_SESSION['error'] = $e->getMessage();
    }
    header('Location: ' . $redirect);
    exit;
}

if (isset($_GET['act'], $_GET['id']) && decrypt($_GET['act']) === 'delete') {
    if ($_SESSION['role'] !== 'admin') {
        $_SESSION['error'] = 'Kasir tidak dapat menghapus data.';
        header('Location: ../?penjualan');
        exit;
    }

    $id = (int) decrypt($_GET['id']);
    $con->begin_transaction();
    try {
        $st = $con->prepare('SELECT point_total, id_pelanggan, id_barang, id_gudang, stok_dijual, kode_transaksi FROM tb_penjualan WHERE id_penjualan = ? FOR UPDATE');
        $st->bind_param('i', $id);
        $st->execute();
        $row = $st->get_result()->fetch_assoc();
        $st->close();
        if (!$row) throw new Exception('Transaksi tidak ditemukan.');

        $stPaid = $con->prepare("SELECT COUNT(*) AS total FROM tb_pembayaran WHERE jenis = 'piutang' AND id_sumber = ?");
        $stPaid->bind_param('i', $id);
        $stPaid->execute();
        $has_payment = (int) $stPaid->get_result()->fetch_assoc()['total'] > 0;
        $stPaid->close();
        if ($has_payment) throw new Exception('Transaksi dengan histori pembayaran tidak dapat dihapus.');

        stok_ubah($con, (int) $row['id_barang'], (int) ($row['id_gudang'] ?? 1), (int) $row['stok_dijual'], 'penjualan', $id, 'Hapus Penjualan ' . $row['kode_transaksi'], $id_karyawan);
        $stRev = $con->prepare("UPDATE tb_unit_serial SET status = 'tersedia', id_penjualan = NULL WHERE id_penjualan = ?");
        $stRev->bind_param('i', $id);
        $stRev->execute();
        $stRev->close();

        $stDel = $con->prepare('DELETE FROM tb_penjualan WHERE id_penjualan = ?');
        $stDel->bind_param('i', $id);
        if (!$stDel->execute()) throw new Exception('Gagal menghapus transaksi.');
        $stDel->close();

        if ((int) $row['point_total'] > 0 && (int) $row['id_pelanggan'] > 0) {
            $stPoint = $con->prepare('UPDATE tb_pelanggan SET point_pelanggan = GREATEST(0, point_pelanggan - ?) WHERE id_pelanggan = ?');
            $stPoint->bind_param('ii', $row['point_total'], $row['id_pelanggan']);
            $stPoint->execute();
            $stPoint->close();
        }
        $con->commit();
        $_SESSION['success'] = 'Berhasil menghapus data penjualan.';
    } catch (Throwable $e) {
        $con->rollback();
        $_SESSION['error'] = $e->getMessage();
    }
    header('Location: ../?penjualan');
    exit;
}

$_SESSION['error'] = 'Aksi penjualan tidak valid.';
header('Location: ../?penjualan');
exit;
