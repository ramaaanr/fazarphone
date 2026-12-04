<?php
/**
 * Helper Piutang & Hutang (D11): sisa = total - SUM(tb_pembayaran).
 */
function sisa_piutang(mysqli $con, int $id_penjualan): float {
    $st = $con->prepare(
        "SELECT CAST(p.total_bayar AS DECIMAL(15,2)) - COALESCE((SELECT SUM(jumlah) FROM tb_pembayaran WHERE jenis='piutang' AND id_sumber=?), 0) AS sisa
         FROM tb_penjualan p WHERE p.id_penjualan = ?"
    );
    $st->bind_param('ii', $id_penjualan, $id_penjualan);
    $st->execute();
    $r = $st->get_result()->fetch_assoc();
    $st->close();
    return max(0.0, (float)($r['sisa'] ?? 0));
}

function sisa_hutang(mysqli $con, int $id_bm): float {
    $st = $con->prepare(
        "SELECT CAST(bm.total_harga AS DECIMAL(15,2)) - COALESCE((SELECT SUM(jumlah) FROM tb_pembayaran WHERE jenis='hutang' AND id_sumber=?), 0) AS sisa
         FROM tb_barang_masuk bm WHERE bm.id_barang_masuk = ?"
    );
    $st->bind_param('ii', $id_bm, $id_bm);
    $st->execute();
    $r = $st->get_result()->fetch_assoc();
    $st->close();
    return max(0.0, (float)($r['sisa'] ?? 0));
}

function bayar(
    mysqli $con,
    string $jenis,
    int $id_sumber,
    string $tanggal,
    float $jumlah,
    string $catatan,
    int $id_karyawan,
    ?int $ref_retur = null
): int {
    if ($jumlah <= 0) {
        throw new Exception('Jumlah pembayaran harus > 0.');
    }
    $sisa = $jenis === 'piutang' ? sisa_piutang($con, $id_sumber) : sisa_hutang($con, $id_sumber);
    if ($jumlah > $sisa + 0.01) {
        throw new Exception("Pembayaran (Rp " . number_format($jumlah, 0, ',', '.') . ") melebihi sisa tagihan (Rp " . number_format($sisa, 0, ',', '.') . ").");
    }
    $st = $con->prepare("INSERT INTO tb_pembayaran (jenis, id_sumber, tanggal, jumlah, catatan, ref_retur_id, id_karyawan) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $st->bind_param('sisdsii', $jenis, $id_sumber, $tanggal, $jumlah, $catatan, $ref_retur, $id_karyawan);
    if (!$st->execute()) {
        throw new Exception('Gagal menyimpan pembayaran: ' . $st->error);
    }
    $id_pb = $con->insert_id;
    $st->close();
    return $id_pb;
}

function daftar_jatuh_tempo(mysqli $con, string $jenis, int $hari_sebelum = 3): array {
    $tbl = $jenis === 'piutang' ? 'tb_penjualan' : 'tb_barang_masuk';
    $pk  = $jenis === 'piutang' ? 'id_penjualan' : 'id_barang_masuk';
    $col_tot = $jenis === 'piutang' ? 'total_bayar' : 'total_harga';
    $col_kd  = $jenis === 'piutang' ? 'kode_transaksi' : 'bm_kode';

    $sql = "SELECT t.$pk AS id_sumber, t.$col_kd AS kode, t.jatuh_tempo,
                   CAST(t.$col_tot AS DECIMAL(15,2)) AS total,
                   COALESCE((SELECT SUM(pb.jumlah) FROM tb_pembayaran pb WHERE pb.jenis=? AND pb.id_sumber=t.$pk), 0) AS dibayar
            FROM $tbl t
            WHERE t.metode_bayar = 'tempo' AND t.jatuh_tempo IS NOT NULL
            HAVING (total - dibayar) > 0 AND t.jatuh_tempo <= DATE_ADD(CURDATE(), INTERVAL ? DAY)
            ORDER BY t.jatuh_tempo ASC";
    $st = $con->prepare($sql);
    $st->bind_param('si', $jenis, $hari_sebelum);
    $st->execute();
    $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
    $st->close();
    return $rows;
}

function aging(mysqli $con, string $jenis, string $tanggal): array {
    $tbl = $jenis === 'piutang' ? 'tb_penjualan' : 'tb_barang_masuk';
    $pk  = $jenis === 'piutang' ? 'id_penjualan' : 'id_barang_masuk';
    $col_tot = $jenis === 'piutang' ? 'total_bayar' : 'total_harga';

    $sql = "SELECT
              SUM(CASE WHEN DATEDIFF(?, t.jatuh_tempo) BETWEEN 0 AND 7 THEN (CAST(t.$col_tot AS DECIMAL(15,2)) - COALESCE(pb.dibayar,0)) ELSE 0 END) AS b0_7,
              SUM(CASE WHEN DATEDIFF(?, t.jatuh_tempo) BETWEEN 8 AND 30 THEN (CAST(t.$col_tot AS DECIMAL(15,2)) - COALESCE(pb.dibayar,0)) ELSE 0 END) AS b8_30,
              SUM(CASE WHEN DATEDIFF(?, t.jatuh_tempo) > 30 THEN (CAST(t.$col_tot AS DECIMAL(15,2)) - COALESCE(pb.dibayar,0)) ELSE 0 END) AS b30_plus
            FROM $tbl t
            LEFT JOIN (SELECT id_sumber, SUM(jumlah) AS dibayar FROM tb_pembayaran WHERE jenis=? GROUP BY id_sumber) pb ON pb.id_sumber = t.$pk
            WHERE t.metode_bayar = 'tempo' AND t.jatuh_tempo IS NOT NULL AND t.jatuh_tempo <= ?
              AND (CAST(t.$col_tot AS DECIMAL(15,2)) - COALESCE(pb.dibayar,0)) > 0";
    $st = $con->prepare($sql);
    $st->bind_param('sssss', $tanggal, $tanggal, $tanggal, $jenis, $tanggal);
    $st->execute();
    $res = $st->get_result()->fetch_assoc();
    $st->close();
    return $res ?: ['b0_7' => 0, 'b8_30' => 0, 'b30_plus' => 0];
}
