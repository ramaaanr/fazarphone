<?php
/**
 * Validasi IMEI (15 digit + checksum Luhn) & keunikan lintas kolom (imei, imei2, serial_number).
 */
function imei_valid(string $imei): bool {
    if (!preg_match('/^\d{15}$/', $imei)) {
        return false;
    }
    $sum = 0;
    for ($i = 0; $i < 14; $i++) {
        $d = (int)$imei[$i];
        if ($i % 2 === 1) {
            $d *= 2;
            if ($d > 9) {
                $d -= 9;
            }
        }
        $sum += $d;
    }
    $check = (10 - ($sum % 10)) % 10;
    return $check === (int)$imei[14];
}

function imei_cek_unik(mysqli $con, array $nilai, ?int $kecuali_unit = null): void {
    $vals = [];
    foreach (['imei', 'imei2', 'serial_number'] as $k) {
        $v = trim((string)($nilai[$k] ?? ''));
        if ($v !== '') {
            if (in_array($v, $vals, true)) {
                throw new Exception("Nilai {$v} duplikat pada input unit yang sama.");
            }
            $vals[] = $v;
        }
    }
    if (empty($vals)) {
        return;
    }

    $placeholders = implode(',', array_fill(0, count($vals), '?'));
    $sql = "SELECT id_unit FROM tb_unit_serial
            WHERE (imei IN ($placeholders) OR imei2 IN ($placeholders) OR serial_number IN ($placeholders))";
    $types = str_repeat('s', count($vals) * 3);
    $params = array_merge($vals, $vals, $vals);
    if ($kecuali_unit !== null) {
        $sql .= " AND id_unit <> ?";
        $types .= 'i';
        $params[] = $kecuali_unit;
    }
    $sql .= " LIMIT 1";

    $stmt = $con->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $dup = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($dup) {
        throw new Exception('IMEI / Serial Number sudah terdaftar pada unit lain.');
    }
}
