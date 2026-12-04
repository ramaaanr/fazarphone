# M2 — Fondasi Stok Multi-Gudang (AR-03)

- **Tujuan:** Menyatukan seluruh mutasi stok ke satu fungsi `stok_ubah()` dan tabel `tb_stok_gudang`, serta membekukan kolom legacy `tb_barang.stok_barang`.
- **Dependensi:** M0
- **Referensi:** [TASK.md Bagian 3 (D7–D8), 4.2, 5, 7.3](../TASK.md)

---

## T2.1 — Skema Stok Multi-Gudang & Migrasi Saldo Awal

- **Lingkup:**
  - Migrasi skema 4.2: `tb_gudang` (seed `GDG` & `TOKO`), `tb_stok_gudang`, `tb_mutasi_stok`, `ALTER TABLE tb_barang` (`warna`, `kapasitas`, `pakai_imei`, `masa_garansi_bulan`), serta `id_gudang` (default `1` + FK) pada `tb_penjualan`, `tb_barang_masuk`, `tb_return`.
  - Migrasi saldo awal (`opening`) ke `tb_stok_gudang` & `tb_mutasi_stok` per rumus `A3`, disertai laporan selisih.
- **Definition of Done:**
  - [x] Migrasi 4.2 idempoten dan sukses pada DB berisi data.
  - [x] Seluruh stok barang eksisting masuk ke `GDG` dengan log `opening` di `tb_mutasi_stok`.
  - [x] Laporan selisih stok (jika ada) tercatat untuk konfirmasi owner.

## T2.2 — Helper `config/stok.php` + Self-Check

- **Lingkup:**
  - Buat `config/stok.php` berisi `stok_ubah()`, `stok_tersedia()`, `stok_total()`, `stok_di_bawah_minimum()`.
  - `stok_ubah()` melakukan `INSERT/UPDATE tb_stok_gudang` secara atomik, menolak jika stok akhir `< 0` (`Exception`), dan mencatat `tb_mutasi_stok`.
- **Definition of Done:**
  - [x] Semua fungsi memakai prepared statement dan melempar `Exception` saat gagal.
  - [x] Uji assert/skrip verifikasi memastikan mutasi negatif yang membuat stok `< 0` ditolak dan `SUM(tb_stok_gudang.stok) = SUM(tb_mutasi_stok.jumlah)`.

## T2.3 — Refactor Jalur Stok: Barang Masuk & Master Barang

- **Lingkup:**
  - Ubah handler Barang Masuk agar menambah stok via `stok_ubah(..., 'barang_masuk', ...)` ke gudang tujuan dan mengisi `tb_barang.stok_barang = 0`.
  - Hapus/ubah Barang Masuk wajib membalik mutasi stok (tolak jika hasil `< 0`).
- **Definition of Done:**
  - [x] Barang Masuk baru menambah `tb_stok_gudang` dan `tb_mutasi_stok` tanpa menyentuh `tb_barang.stok_barang`.
  - [x] Hapus Barang Masuk yang stoknya sudah terpakai ditolak dengan pesan jelas.

## T2.4 — Refactor Jalur Stok: Penjualan, Retur Vendor & Servis

- **Lingkup:**
  - Ubah handler Penjualan, Retur Vendor, dan Servis agar memotong stok via `stok_ubah()` setelah cek `stok_tersedia()`.
  - Hapus/ubah transaksi wajib membalik mutasi stok dalam transaksi DB.
- **Definition of Done:**
  - [x] Penjualan melebihi `stok_tersedia()` di gudang asal ditolak.
  - [x] Tidak ada pengurangan stok ganda antara Servis dan halaman stok.
  - [x] Hapus transaksi membalik mutasi stok secara akurat.

## T2.5 — Sinkronisasi Tampilan Stok & Verifikasi Legacy

- **Lingkup:**
  - Update `app/views/master/stok_barang.php`, `lap_stok.php`, `cetak_stok.php`, dan dashboard agar membaca `tb_stok_gudang`.
- **Definition of Done:**
  - [x] Angka stok identik di halaman stok, laporan stok, dan dashboard (**I7**).
  - [ ] Verifikasi invariant **I6**: hasil `grep` di seluruh `app/` menunjukkan nol kode aktif yang membaca/menulis `tb_barang.stok_barang`.

## T2.6 — Master Gudang & Atribut Baru Barang

- **Lingkup:**
  - Buat CRUD sederhana **Master → Gudang**.
  - Tambah field `warna`, `kapasitas`, `pakai_imei`, `masa_garansi_bulan`, dan `stok_minimum` per gudang pada form & daftar Barang, plus filter warna & kapasitas.
- **Definition of Done:**
  - [x] Master Gudang bisa tambah/ubah/nonaktifkan gudang.
  - [ ] Form & daftar Barang menyimpan dan memfilter `warna` serta `kapasitas` dengan benar.
