<?php
// Konstanta Chart of Accounts (COA) tetap — D2
const AKUN = [
    '1-1100' => 'Kas',
    '1-1300' => 'Persediaan',
    '1-1400' => 'Piutang Usaha',
    '2-1000' => 'Hutang Usaha',
    '3-1000' => 'Modal & Saldo Awal',
    '4-1000' => 'Penjualan',
    '4-1100' => 'Retur Penjualan',
    '4-2000' => 'Pendapatan Servis',
    '5-1000' => 'HPP Penjualan',
    '5-2000' => 'HPP Servis',
    '5-3000' => 'Beban Garansi',
    '6-1000' => 'Beban Logistik',
    '6-2000' => 'Beban Akomodasi',
    '6-3000' => 'Beban Sparepart',
    '6-9000' => 'Beban Lainnya',
];

function nama_akun(string $kode): string {
    return AKUN[$kode] ?? $kode;
}
