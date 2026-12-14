<?php
require_once __DIR__ . '/../app/config/servis.php';

$cases = [
    ['diterima', 0, true],
    ['diagnosis', 0, true],
    ['menunggu_persetujuan', 0, true],
    ['proses', 0, false],
    ['siap_diambil', 0, false],
    ['sudah_diambil', 0, false],
    ['dibatalkan', 0, false],
    ['diterima', 1, false],
    ['menunggu_persetujuan', 1, false],
];

foreach ($cases as [$status, $stockCut, $expected]) {
    $actual = servis_sparepart_boleh_diubah($status, $stockCut);
    if ($actual !== $expected) {
        throw new RuntimeException("Lifecycle rule failed for {$status}/{$stockCut}: expected " . ($expected ? 'true' : 'false'));
    }
}

$transitions = servis_transisi_status();
if (!in_array('diagnosis', $transitions['diterima'], true)
    || in_array('sudah_diambil', $transitions['diterima'], true)
    || $transitions['sudah_diambil'] !== []) {
    throw new RuntimeException('Service status transition rules are inconsistent.');
}

if (!servis_tanggal_valid('2026-12-14') || servis_tanggal_valid('2026-02-30')) {
    throw new RuntimeException('Service date validation is inconsistent.');
}

$token = servis_csrf_token();
if (!servis_csrf_valid($token) || servis_csrf_valid('invalid-token')) {
    throw new RuntimeException('CSRF token validation is inconsistent.');
}

echo "Servis lifecycle checks passed (" . count($cases) . " cases + transitions + date and CSRF validation).\n";
