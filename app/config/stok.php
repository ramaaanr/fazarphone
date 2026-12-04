<?php
/**
 * Satu-satunya jalur perubahan stok multi-gudang (D7).
 * Pemanggil wajib membungkus dalam transaksi DB.
 */
function stok_ubah(
    mysqli $con,
    int $id_barang,
    int $id_gudang,
    int $delta,
    string $ref_tipe,
    ?int $ref_id,
    string $ket,
    ?int $id_karyawan
): void {
    if ($delta === 0) {
        return;
    }

    $stmtInit = $con->prepare(
        "INSERT INTO tb_stok_gudang (id_barang, id_gudang, stok) VALUES (?, ?, 0)
         ON DUPLICATE KEY UPDATE id_barang = id_barang"
    );
    $stmtInit->bind_param('ii', $id_barang, $id_gudang);
    if (!$stmtInit->execute()) {
        throw new Exception('Gagal inisialisasi stok gudang: ' . $stmtInit->error);
    }
    $stmtInit->close();

    $stmtLock = $con->prepare(
        "SELECT stok FROM tb_stok_gudang WHERE id_barang = ? AND id_gudang = ? FOR UPDATE"
    );
    $stmtLock->bind_param('ii', $id_barang, $id_gudang);
    $stmtLock->execute();
    $row = $stmtLock->get_result()->fetch_assoc();
    $stmtLock->close();

    $stok_lama = (int)($row['stok'] ?? 0);
    $stok_baru = $stok_lama + $delta;
    if ($stok_baru < 0) {
        throw new Exception("Stok tidak mencukupi (tersedia: {$stok_lama}, diminta: " . abs($delta) . ').');
    }

    $stmtUpd = $con->prepare(
        "UPDATE tb_stok_gudang SET stok = ? WHERE id_barang = ? AND id_gudang = ?"
    );
    $stmtUpd->bind_param('iii', $stok_baru, $id_barang, $id_gudang);
    if (!$stmtUpd->execute()) {
        throw new Exception('Gagal memperbarui stok gudang: ' . $stmtUpd->error);
    }
    $stmtUpd->close();

    $stmtMut = $con->prepare(
        "INSERT INTO tb_mutasi_stok (id_barang, id_gudang, jumlah, ref_tipe, ref_id, keterangan, id_karyawan)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    $stmtMut->bind_param('iiisisi', $id_barang, $id_gudang, $delta, $ref_tipe, $ref_id, $ket, $id_karyawan);
    if (!$stmtMut->execute()) {
        throw new Exception('Gagal mencatat mutasi stok: ' . $stmtMut->error);
    }
    $stmtMut->close();
}

function stok_tersedia(mysqli $con, int $id_barang, int $id_gudang): int {
    $stmt = $con->prepare("SELECT COALESCE(stok, 0) AS s FROM tb_stok_gudang WHERE id_barang = ? AND id_gudang = ?");
    $stmt->bind_param('ii', $id_barang, $id_gudang);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return (int)($row['s'] ?? 0);
}

function stok_total(mysqli $con, int $id_barang): int {
    $stmt = $con->prepare("SELECT COALESCE(SUM(stok), 0) AS s FROM tb_stok_gudang WHERE id_barang = ?");
    $stmt->bind_param('i', $id_barang);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return (int)($row['s'] ?? 0);
}

function stok_di_bawah_minimum(mysqli $con): array {
    $sql = "SELECT sg.id_barang, b.kode_barang, b.nama_barang, sg.id_gudang, g.nama AS nama_gudang,
                   sg.stok, COALESCE(sg.stok_minimum, CAST(p.nilai AS UNSIGNED), 5) AS minimum
            FROM tb_stok_gudang sg
            JOIN tb_barang b ON b.id_barang = sg.id_barang
            JOIN tb_gudang g ON g.id_gudang = sg.id_gudang AND g.aktif = 1
            LEFT JOIN tb_pengaturan p ON p.kunci = 'stok_minimum_default'
            WHERE sg.stok < COALESCE(sg.stok_minimum, CAST(p.nilai AS UNSIGNED), 5)
            ORDER BY sg.stok ASC, b.nama_barang ASC";
    $stmt = $con->prepare($sql);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}
