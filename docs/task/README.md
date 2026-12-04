# Daftar Milestone & Task — Fazar Phone

Pecahan dari [docs/TASK.md](../TASK.md) dengan mengacu pada [AGENTS.md](../../AGENTS.md) (perubahan minimal, prepared statement, transaksi DB, wajib ada verifikasi/self-check pada logika non-trivial, tanpa fitur di luar scope).

## Urutan Eksekusi

| Milestone | Fokus | Requirement | File |
|---|---|---|---|
| **M0** | Persiapan, Backup & Audit | Pra-syarat | [M0-persiapan-audit.md](M0-persiapan-audit.md) |
| **M1** | Keuangan & Jurnal Otomatis | AR-01 | [M1-keuangan-ar01.md](M1-keuangan-ar01.md) |
| **M2** | Fondasi Stok Multi-Gudang | AR-03 | [M2-fondasi-stok-ar03.md](M2-fondasi-stok-ar03.md) |
| **M3** | IMEI, Transfer, Stok Minimum & Laporan Stok | AR-03 | [M3-imei-transfer-laporan-ar03.md](M3-imei-transfer-laporan-ar03.md) |
| **M4** | Layanan Servis | AR-04 | [M4-servis-ar04.md](M4-servis-ar04.md) |
| **M5** | Pelanggan, Piutang/Hutang, Garansi & Retur | AR-02 | [M5-pelanggan-piutang-garansi-retur-ar02.md](M5-pelanggan-piutang-garansi-retur-ar02.md) |
| **M6** | Finalisasi, Verifikasi & Data Uji | Semua | [M6-penutup-verifikasi.md](M6-penutup-verifikasi.md) |

## Aturan Baku Tiap Task

1. PHP native + `mysqli`; **tanpa framework/composer/layanan baru**.
2. Query baru wajib **prepared statement**; operasi tulis dalam transaksi DB (`rollback` penuh saat gagal, lempar `Exception`).
3. Tidak ada fitur di luar scope ([TASK.md Bagian 11](../TASK.md#11-di-luar-scope-jangan-dikerjakan)).
4. Satu milestone selesai dan lolos DoD sebelum lanjut ke milestone berikutnya.
5. Jangan commit `.env`; migrasi di `app/migrations/` harus idempoten dan aman dijalankan pada DB berisi data.

## Prioritas Pemangkasan (jika waktu mepet)

Urutan yang boleh dipangkas terakhir-ke-awal:
1. Portal "Tagihan & Garansi Saya" (`T5.7`) & umur piutang (`T5.3` bagian aging).
2. Garansi servis & resolusi *ganti unit* (`T5.5`).
3. Cetak transfer (`T3.4`) & tab Kartu Stok (`T3.6`).
4. IMEI pada Retur vendor (`T3.3`).
