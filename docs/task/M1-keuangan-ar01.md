# M1 — Keuangan & Jurnal Otomatis (AR-01)

- **Tujuan:** Menyajikan modul **Keuangan** (Jurnal Umum, Kas & Arus Kas, Laba Rugi, Pengaturan Keuangan) yang langsung bisa didemokan.
- **Dependensi:** M0
- **Referensi:** [TASK.md Bagian 4.1, 5, 6, 7.1](../TASK.md)

---

## T1.1 — Pengaturan Keuangan & COA Konstanta

- **Lingkup:**
  - Migrasi tabel `tb_pengaturan` + seed default (`saldo_awal_kas`, `saldo_awal_persediaan`, `tanggal_saldo_awal`, `retur_maks_hari`, `garansi_servis_hari`, `pengingat_hari_sebelum`, `stok_minimum_default`).
  - Buat `config/akun.php` berisi 15 konstanta akun (`1-1100` s.d. `6-9000`).
  - Buat halaman **Keuangan → Pengaturan Keuangan** (khusus `admin`) untuk mengubah `saldo_awal_kas`, `saldo_awal_persediaan`, `tanggal_saldo_awal`.
- **Definition of Done:**
  - [x] Migrasi `tb_pengaturan` idempoten dan berhasil dijalankan.
  - [x] `config/akun.php` terdefinisi lengkap sesuai tabel COA.
  - [x] Form Pengaturan Keuangan menyimpan nilai via prepared statement dan hanya dapat diakses `admin`.

## T1.2 — SQL VIEW `vw_jurnal` (Cabang Awal)

- **Lingkup:**
  - Buat `CREATE OR REPLACE VIEW vw_jurnal` dengan kolom `tanggal`, `bukti`, `sumber_tipe`, `sumber_id`, `keterangan`, `kode_akun`, `debit`, `kredit`, `kategori_arus`.
  - Cabang awal: Saldo awal, Penjualan + HPP, Barang masuk, Pengeluaran (`LOGISTIK`, `AKOMODASI`, `SPAREPART`, `LAINNYA`; kecualikan `RESTOK`), dan Servis lama (`status='selesai'` / pasca-migrasi).
  - Tangani `CAST(kolom AS DECIMAL(15,2))` dan `COLLATE utf8mb4_unicode_ci` bila perlu.
- **Definition of Done:**
  - [x] `SELECT * FROM vw_jurnal LIMIT 10` berjalan tanpa error collation atau konversi tipe.
  - [x] Verifikasi invariant **I1**: `SUM(debit) = SUM(kredit)` pada `vw_jurnal`.

## T1.3 — Halaman Jurnal Umum

- **Lingkup:**
  - Halaman **Keuangan → Jurnal Umum** membaca `vw_jurnal`.
  - Filter rentang tanggal & `sumber_tipe` (prepared statement), dikelompokkan per `bukti`, tampilkan baris Dr/Kr, total debit = total kredit, dan tombol cetak.
- **Definition of Done:**
  - [x] Transaksi baru (penjualan/barang masuk/pengeluaran) langsung muncul di Jurnal Umum tanpa input manual.
  - [x] Filter tanggal/sumber akurat dan halaman cetak berjalan tanpa error.

## T1.4 — Halaman Kas & Arus Kas (Gabungan)

- **Lingkup:**
  - Halaman **Keuangan → Kas & Arus Kas** dalam satu layar:
    - Atas: Ringkasan Arus Kas (*Saldo Awal → Kas Masuk → Kas Keluar → Saldo Akhir*) berdasarkan `kategori_arus`.
    - Bawah: Tabel Buku Kas (*Tanggal | Bukti | Keterangan | Masuk | Keluar | Saldo berjalan* mulai dari saldo sebelum tanggal awal).
  - Tombol cetak.
- **Definition of Done:**
  - [x] Verifikasi invariant **I2**: Saldo akhir pada ringkasan atas sama persis dengan saldo baris terakhir tabel Buku Kas.
  - [x] Filter tanggal & cetak berjalan akurat.

## T1.5 — Halaman Laba Rugi, Dashboard & Pengeluaran

- **Lingkup:**
  - Ganti isi `lap_keuntungan` menjadi **Laba Rugi** (pertahankan route/menu): Penjualan − Retur Penjualan = Penjualan Bersih; + Pendapatan Servis; − HPP Penjualan − HPP Servis − Beban Garansi = Laba Kotor; − Beban per kategori = Laba Bersih.
  - Update kartu keuntungan di `app/views/home.php` agar dihitung dari `vw_jurnal`.
  - Hapus opsi `RESTOK` dari form Pengeluaran.
- **Definition of Done:**
  - [x] Laba Rugi menampilkan komponen pendapatan, HPP, beban, dan laba bersih sesuai `vw_jurnal`.
  - [x] Kartu keuntungan di dashboard konsisten dengan Laba Rugi.
  - [x] Opsi `RESTOK` tidak lagi tersedia pada form Pengeluaran manual.
