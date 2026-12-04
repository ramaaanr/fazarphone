# M5 — Pelanggan, Piutang/Hutang, Garansi & Retur (AR-02)

- **Tujuan:** Mengelola CRM pelanggan, transaksi tempo & pengingat jatuh tempo, garansi turunan + klaim, dan retur penjualan.
- **Dependensi:** M1 (`vw_jurnal`), M2 (`stok_ubah`), M4 (untuk integrasi garansi servis pada `T5.5`)
- **Referensi:** [TASK.md Bagian 3 (D10–D12), 4.1, 4.3, 5, 6, 7.2](../TASK.md)

---

## T5.1 — Normalisasi Telepon & Detail Pelanggan

- **Lingkup:**
  - Tambah `normalisasi_telp(string)` di `config/function.php`; terapkan di form pelanggan, **login pelanggan**, pencarian, dan migrasi data lama; tambah `UNIQUE KEY uq_pelanggan_telp (no_telp)`.
  - Buat halaman **Detail Pelanggan** satu layar: ringkasan (total belanja, poin, sisa piutang) + daftar transaksi, servis, tagihan, garansi, dan retur.
- **Definition of Done:**
  - [x] Login pelanggan dengan `0812…` maupun `+62812…` berhasil ke akun yang sama.
  - [x] Duplikat `no_telp` setelah normalisasi ditolak oleh DB.
  - [x] Halaman Detail Pelanggan menampilkan seluruh ringkasan dan riwayat pelanggan terkait.

## T5.2 — Penjualan & Barang Masuk Tempo + `config/tagihan.php`

- **Lingkup:**
  - Migrasi skema 4.1 untuk `metode_bayar` & `jatuh_tempo` pada `tb_penjualan` & `tb_barang_masuk`, serta tabel `tb_pembayaran`.
  - Buat `config/tagihan.php`: `sisa_piutang()`, `sisa_hutang()`, `bayar()` (tolak jika `jumlah > sisa`), `daftar_jatuh_tempo()`, `aging()`.
  - Update Penjualan: pilih `tunai`/`tempo`; jika `tempo`, wajib pelanggan terdaftar, input **DP** (simpan ke `tb_pembayaran` dengan `catatan='DP'`) & `jatuh_tempo`; cetak masa garansi di struk.
  - Update Barang Masuk: tambah `metode_bayar` & `jatuh_tempo`, serta input `masa_garansi_bulan` per item.
- **Definition of Done:**
  - [x] Pembayaran melebihi sisa tagihan ditolak oleh `bayar()`.
  - [x] Penjualan tempo tanpa pelanggan terdaftar ditolak; DP tercatat sebagai pembayaran pertama.

## T5.3 — Halaman Piutang & Hutang + `vw_jurnal` Pembayaran

- **Lingkup:**
  - Halaman **Transaksi → Piutang & Hutang** (2 tab): daftar (*Total | Dibayar | Sisa | Jatuh tempo | Status*), form bayar/cicil, hapus pembayaran, dan bagian **umur piutang** (0–7, 8–30, >30 hari).
  - Tambah cabang `vw_jurnal` untuk pembayaran piutang (kecualikan `ref_retur_id`) dan pembayaran hutang.
- **Definition of Done:**
  - [x] Verifikasi invariant **I4**: saldo `1-1400` di `vw_jurnal` = `SUM(sisa_piutang)` dan saldo `2-1000` = `SUM(sisa_hutang)`.
  - [x] Pelunasan otomatis mengubah status menjadi `lunas` dan saldo akun terkait menjadi `0`.

## T5.4 — Pengingat Jatuh Tempo

- **Lingkup:**
  - Lonceng di `config/topbar.php` (badge jumlah + dropdown 5 tagihan teratas).
  - Widget dashboard (*Terlambat / Hari ini / ≤ `pengingat_hari_sebelum` hari*) untuk piutang dan hutang.
  - Tombol **Ingatkan via WhatsApp** pada tab piutang.
- **Definition of Done:**
  - [x] Tagihan H-3 muncul di lonceng & widget; tagihan lewat tanggal otomatis berstatus `terlambat`.
  - [x] Tombol WhatsApp mengarah ke `wa.me` dengan nomor ternormalisasi.

## T5.5 — Cek Garansi & Klaim Garansi

- **Lingkup:**
  - Migrasi `tb_klaim_garansi`.
  - Halaman **Garansi → Cek Garansi**: cari kode transaksi / no. telp / IMEI → tampilkan status turunan (*aktif / berakhir / dibatalkan*) + sisa hari (termasuk garansi servis `sudah_diambil`).
  - Halaman **Garansi → Klaim Garansi**: buat klaim (tolak jika non-aktif), ubah status, pilih resolusi (*servis* → buat tiket servis tertaut Rp0, *ganti unit* → potong stok `garansi_ganti`, *refund* → buka form Retur Penjualan terisi, *ditolak*).
  - Tambah cabang `vw_jurnal` untuk klaim *ganti unit* (`5-3000` / `1-1300`).
- **Definition of Done:**
  - [x] Klaim di luar masa garansi atau yang sudah dibatalkan ditolak.
  - [x] Servis garansi mencatat pendapatan Rp0 dan HPP sparepart ke Beban Garansi (`5-3000`).
  - [x] Resolusi *ganti unit* mengurangi stok barang pengganti dan menjurnal `5-3000`.

## T5.6 — Retur Penjualan + `vw_jurnal` Retur

- **Lingkup:**
  - Migrasi `tb_retur_penjualan`.
  - Halaman **Transaksi → Retur Penjualan**: pilih transaksi, validasi `qty ≤ terjual − sudah_diretur` dan batas `retur_maks_hari` (kecuali dari klaim garansi).
  - Hitung `potong_piutang = MIN(nilai_retur, sisa_piutang)` (catat `tb_pembayaran` dengan `ref_retur_id`, tanpa kas) dan sisanya refund tunai; kurangi poin proporsional (min 0); retur penuh membatalkan garansi.
  - Jika `layak_jual=1`, tambah stok via `stok_ubah()` dan kembalikan IMEI ke `tersedia` (jika tidak layak → `rusak`).
  - Tambah cabang `vw_jurnal` Retur Penjualan & HPP Retur (bila layak jual).
- **Definition of Done:**
  - [x] Retur melewati `retur_maks_hari` (non-klaim) ditolak.
  - [x] Penjualan tempo yang diretur memotong piutang terlebih dahulu sebelum refund kas.
  - [x] Stok, poin, status IMEI, dan `vw_jurnal` (Retur `4-1100` & HPP `5-1000`) ter-update akurat.

## T5.7 — Portal Pelanggan: Tagihan & Garansi Saya

- **Lingkup:**
  - Buat halaman **Tagihan & Garansi Saya** di portal pelanggan (filter ketat by `$_SESSION` pelanggan).
  - Tambah banner pengingat tagihan di `home_pelanggan.php`.
- **Definition of Done:**
  - [x] Pelanggan hanya bisa melihat tagihan dan garansi miliknya sendiri.
  - [x] Banner tagihan tampil saat pelanggan memiliki piutang belum lunas.
