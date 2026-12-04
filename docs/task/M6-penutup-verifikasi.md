# M6 — Penutup, Verifikasi & Data Uji

- **Tujuan:** Memastikan seluruh laporan keuangan, invariant sistem, skenario demo dosen, dan tampilan UI siap dipresentasikan.
- **Dependensi:** M1–M5
- **Referensi:** [TASK.md Bagian 9, 10](../TASK.md)

---

## T6.1 — Finalisasi `vw_jurnal` & Uji Invariant (I1–I7)

- **Lingkup:**
  - Pastikan seluruh cabang `vw_jurnal` (Bagian 6) terpasang dan sinkron.
  - Jalankan skenario keuangan bersih (Bagian 9): Saldo awal Kas `20.000.000`, BM tunai `10.000.000`, jual tunai `3.000.000` (HPP `2.500.000`), beban LOGISTIK `200.000`, servis diambil `250.000` (HPP sparepart `60.000`).
  - Jalankan skrip/query pengecekan invariant **I1–I7**.
- **Definition of Done:**
  - [x] Laba Rugi menghasilkan: Pendapatan `3.250.000`, HPP `2.560.000`, Laba Kotor `690.000`, Beban `200.000`, **Laba Bersih `490.000`**.
  - [x] Kas & Arus Kas menghasilkan: Saldo Akhir **`13.050.000`** (= baris terakhir Buku Kas); Saldo Persediaan `7.440.000`.
  - [x] Seluruh invariant **I1–I7** lolos tanpa selisih.

## T6.2 — Data Uji & Verifikasi 8 Skenario Fitur

- **Lingkup:**
  - Siapkan minimal **10 data uji** per form utama agar demo siap pakai.
  - Jalankan seluruh **8 skenario fitur** di [TASK.md Bagian 9](../TASK.md#9-kriteria-penerimaan--skenario-uji) (tempo/DP, hutang BM, garansi/klaim, retur, IMEI Luhn/duplikat, transfer 2 gudang, servis atomik/estimasi/WA, login pelanggan `0812`/`+62812`).
  - Rapikan teks UI Bahasa Indonesia sesuai template header/footer/sidebar/topbar.
- **Definition of Done:**
  - [x] Minimal 10 data uji tersedia per form.
  - [x] Semua 8 skenario fitur lulus tanpa error PHP/SQL maupun pelanggaran hak akses.
  - [x] Tidak ada file `.env` atau file sensitif yang ikut ter-commit.
