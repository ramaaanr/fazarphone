<?php
require_once __DIR__ . '/../app/config/tagihan.php';

$passed = 0;
$check = static function (bool $condition, string $message) use (&$passed): void {
    if (!$condition) throw new RuntimeException($message);
    $passed++;
};
$throws = static function (callable $fn, string $message) use (&$passed): void {
    try {
        $fn();
    } catch (Throwable $e) {
        $passed++;
        return;
    }
    throw new RuntimeException($message);
};

$cash = tagihan_validasi_tempo('tunai', null, 0, '2026-12-14', 1500000, 0);
$check($cash['metode_bayar'] === 'tunai' && $cash['jatuh_tempo'] === null && $cash['dp'] === 0.0, 'Tunai harus tanpa jatuh tempo dan DP.');

$tempo = tagihan_validasi_tempo('tempo', '2026-12-30', 17, '2026-12-14', 1500000, 500000);
$check($tempo['metode_bayar'] === 'tempo' && $tempo['jatuh_tempo'] === '2026-12-30' && $tempo['dp'] === 500000.0, 'Termin tempo valid harus dipertahankan.');

$throws(static fn() => tagihan_validasi_tempo('tempo', '2026-12-30', 0, '2026-12-14', 1500000, 0), 'Tempo tanpa pelanggan terdaftar harus ditolak.');
$throws(static fn() => tagihan_validasi_tempo('tempo', null, 17, '2026-12-14', 1500000, 0), 'Tempo tanpa jatuh tempo harus ditolak.');
$throws(static fn() => tagihan_validasi_tempo('tempo', '2026-12-13', 17, '2026-12-14', 1500000, 0), 'Jatuh tempo sebelum tanggal transaksi harus ditolak.');
$throws(static fn() => tagihan_validasi_tempo('tempo', '2026-12-30', 17, '2026-12-14', 1500000, 1500001), 'DP di atas total transaksi harus ditolak.');
$throws(static fn() => tagihan_validasi_tempo('tempo', '2026-02-30', 17, '2026-02-14', 1500000, 0), 'Tanggal kalender yang tidak valid harus ditolak.');
$throws(static fn() => tagihan_validasi_tempo('kredit', '2026-12-30', 17, '2026-12-14', 1500000, 0), 'Metode pembayaran tak dikenal harus ditolak.');

tagihan_validasi_nominal(250000, 1000000);
$passed++;
$throws(static fn() => tagihan_validasi_nominal(1000001, 1000000), 'Pembayaran melebihi saldo harus ditolak.');
$throws(static fn() => tagihan_validasi_nominal(0, 1000000), 'Pembayaran nol harus ditolak.');

echo "OK: $passed tagihan rule assertions passed.\n";
