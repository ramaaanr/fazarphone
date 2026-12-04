# M3 — IMEI, Transfer, Stok Minimum & Laporan Stok (AR-03)

- **Tujuan:** Menyediakan pelacakan unit berserial (IMEI/SN), transfer antar-gudang 1 langkah, peringatan stok minimum, dan laporan stok real-time.
- **Dependensi:** M2
- **Referensi:** [TASK.md Bagian 3 (D9), 4.2, 5, 7.3](../TASK.md)

---

## T3.1 — Skema `tb_unit_serial` & Helper `config/imei.php`

- **Lingkup:**
  - Migrasi tabel `tb_unit_serial` (unique key `imei`, `imei2`, `serial_number`).
  - Buat `config/imei.php` berisi `imei_valid(string)` (15 digit + Luhn) dan `imei_cek_unik(mysqli, array $nilai, ?int $kecuali_unit)` yang memeriksa duplikasi lintas kolom (`imei`, `imei2`, `serial_number`) pada unit lain.
- **Definition of Done:**
  - [x] `tb_unit_serial` terbuat dengan constraint dan index.
  - [x] Uji assert memverifikasi: IMEI valid lolos, IMEI tidak 15 digit / gagal Luhn ditolak, dan duplikat antara `imei` unit A vs `imei2` unit B ditolak.

## T3.2 — Input IMEI di Barang Masuk

- **Lingkup:**
  - Pada form Barang Masuk, pilih gudang tujuan; jika barang `pakai_imei=1`, wajib isi IMEI sejumlah `qty` (textarea satu per baris; opsional IMEI 2 & serial).
  - Validasi Luhn & keunikan sebelum simpan; jika gagal, rollback penuh.
- **Definition of Done:**
  - [x] Barang `pakai_imei=1` membuat unit berstatus `tersedia` di `tb_unit_serial` sejumlah `qty`.
  - [x] Jumlah baris ≠ `qty`, IMEI gagal Luhn, atau IMEI duplikat ditolak tanpa menyimpan transaksi.

## T3.3 — Pilih IMEI di Penjualan & Retur Vendor

- **Lingkup:**
  - Penjualan: pilih gudang asal; untuk barang `pakai_imei=1`, wajib pilih unit `tersedia` di gudang tersebut sejumlah `qty` → ubah status menjadi `terjual` & catat `id_penjualan`.
  - Retur Vendor: untuk barang `pakai_imei=1`, pilih unit → ubah status menjadi `diretur_vendor`.
- **Definition of Done:**
  - [x] Unit yang sudah `terjual` atau `diretur_vendor` tidak bisa dipilih/dijual ulang.
  - [x] Hapus penjualan/retur mengembalikan status unit ke `tersedia`.

## T3.4 — Transfer Gudang (1 Langkah)

- **Lingkup:**
  - Migrasi `tb_transfer` & `tb_transfer_detail`.
  - Halaman **Stok → Transfer Gudang**: form transfer (`asal ≠ tujuan`, barang, qty / pilih IMEI), daftar transfer, detail & cetak, serta tombol **Batalkan**.
  - Simpan memanggil `stok_ubah()` keluar/masuk dan memindahkan `id_gudang` pada `tb_unit_serial` dalam satu transaksi.
- **Definition of Done:**
  - [ ] Transfer antar-gudang memindahkan saldo dan lokasi IMEI tanpa mengubah total stok lintas gudang.
  - [ ] Transfer melebihi stok gudang asal ditolak.
  - [ ] **Batalkan** membalik stok & lokasi IMEI (ditolak jika stok gudang tujuan sudah terpakai).

## T3.5 — Peringatan Stok Minimum

- **Lingkup:**
  - Widget dashboard **Stok di Bawah Minimum** (nama barang, gudang, stok, minimum efektif) menggunakan `stok_di_bawah_minimum()`.
  - Penanda visual pada halaman stok untuk baris dengan stok di bawah minimum.
- **Definition of Done:**
  - [x] Barang dengan stok `< COALESCE(tb_stok_gudang.stok_minimum, stok_minimum_default)` otomatis muncul di widget dan tertanda di halaman stok.

## T3.6 — Laporan Stok Real-Time

- **Lingkup:**
  - Halaman **Laporan → Laporan Stok** dengan 3 tab:
    1. *Per Gudang* (filter gudang, jenis, warna, kapasitas, di bawah minimum)
    2. *Daftar IMEI* (IMEI/serial, barang, gudang, status)
    3. *Kartu Stok* (riwayat `tb_mutasi_stok` per barang & gudang dengan saldo berjalan)
  - Tombol cetak.
- **Definition of Done:**
  - [x] Angka stok langsung mencerminkan transaksi terakhir tanpa proses sinkronisasi manual.
  - [x] Verifikasi invariant **I5**: untuk tiap barang, `SUM(tb_stok_gudang.stok) = SUM(tb_mutasi_stok.jumlah)` dan jumlah unit `tersedia` = stok barang `pakai_imei=1`.
