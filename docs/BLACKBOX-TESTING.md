# Blackbox Testing End-to-End — Fazar Phone

Dokumen hidup untuk pengujian blackbox per milestone (**M1–M6**). Setiap milestone yang selesai ditambahkan kasus ujinya di bawah ini.

## Pra-Syarat Pengujian
1. Rebuild container setiap selesai milestone baru:
   ```bash
   docker compose up -d --build web
   ```
2. Akses `http://localhost:8080`, login sesuai role yang diuji (`admin` / `kasir` / `pelanggan`).

---

## M1 — Keuangan & Jurnal Otomatis (AR-01)

| ID | Fitur / Menu | Input & Langkah Uji | Output yang Diharapkan | Status | Actual |
|---|---|---|---|---|---|
| **BB-M1-01** | Pengaturan Keuangan (`?pengaturan_keuangan`) | Login `admin`, isi `Tanggal Saldo Awal = 2026-01-01`, `Saldo Awal Kas = 20000000`, `Saldo Awal Persediaan = 0`, klik **Simpan**. | Tersimpan & tampil saat refresh. Login `kasir` ditolak aksesnya. | [DONE] | |
| **BB-M1-02** | Jurnal Umum (`?jurnal_umum`) | Filter periode mencakup `2026-01-01`, cek baris `SALDO-AWAL` dan klik **Cetak Jurnal**. | Muncul `Dr 1-1100` / `Cr 3-1000`, Total **Debit = Kredit** (**I1**), halaman cetak terbuka tanpa error. | [DONE] |
| **BB-M1-03** | Jurnal Otomatis Transaksi | Buat **1 Penjualan** & **1 Pengeluaran** (`LOGISTIK`), lalu buka **Jurnal Umum**. | Kedua transaksi langsung muncul otomatis dengan akun Dr/Kr yang benar tanpa input manual. | [DONE] | |
| **BB-M1-04** | Kas & Arus Kas (`?kas_arus_kas`) | Filter periode bulan berjalan, bandingkan **Ringkasan Arus Kas** (atas) vs **Buku Kas** (bawah). | Saldo Akhir ringkasan **sama persis** dengan saldo baris terakhir Buku Kas (**I2**). | [DONE] |
| **BB-M1-05** | Laba Rugi (`?lap_keuntungan`) & Dashboard | Buka **Laba Rugi** dan **Dashboard** (`home.php`). | Laba Bersih = Penjualan − Retur + Servis − HPP − Beban Garansi − Beban; grafik dashboard selaras. | [DONE] |
| **BB-M1-06** | Form Pengeluaran (`?pengeluaran`) | Buka form tambah pengeluaran, cek dropdown **Keperluan**. | Opsi `RESTOK` tidak ada di dropdown. | [DONE] |

---

## M2 — Fondasi Stok Multi-Gudang (AR-03)

| ID | Fitur / Menu | Input & Langkah Uji | Output yang Diharapkan | Status | Actual |
|---|---|---|---|---|---|
| **BB-M2-01** | Master Gudang (`?gudang`) | Tambah gudang baru (`CAB1` — `Cabang 1`), klik **Nonaktifkan** lalu **Aktifkan**. | Gudang tersimpan dan status berganti `Aktif`/`Nonaktif`. | [DONE] |
| **BB-M2-02** | Barang Masuk | Input **Barang Masuk** baru sebanyak `5` unit. | Stok barang baru tercatat `5` di `tb_stok_gudang` (`GDG`) dan tercatat di `tb_mutasi_stok`. | [DONE] |  |
| **BB-M2-03** | Penjualan & Guard Stok Minus | Coba jual `999` unit (melebihi stok), lalu jual `2` unit. | Penjualan `999` unit **ditolak**; penjualan `2` unit berhasil dan stok berkurang menjadi `3`. | [DONE] |
| **BB-M2-04** | Hapus Barang Masuk Terpakai | Hapus transaksi **Barang Masuk** dari `BB-M2-02` (yang sudah terjual `2` unit). | Penghapusan **ditolak** (rollback) karena akan membuat stok `< 0`. | [DONE] |
| **BB-M2-05** | Hapus Penjualan (Pembalikan) | Hapus transaksi **Penjualan** `2` unit dari `BB-M2-03`. | Stok kembali menjadi `5` unit. | [DONE] |
| **BB-M2-06** | Konsistensi Stok | Bandingkan angka stok di `?stok_barang`, `?lap_stok`, dan **Cetak Stok**. | Angka total stok tersisa sama di ketiga halaman (**I7**). | [DONE] |

---

## M3 — IMEI, Transfer, Stok Minimum & Laporan Stok (AR-03)

| ID | Fitur / Menu | Input & Langkah Uji | Output yang Diharapkan | Status | Actual |
|---|---|---|---|---|---|
| **BB-M3-01** | Validasi IMEI Barang Masuk | Input Barang Masuk `pakai_imei=1`, qty `2`, isi 1 IMEI salah Luhn atau duplikat. | Transaksi **ditolak** (rollback) dengan pesan error Luhn/duplikat. | [DONE] |
| **BB-M3-02** | IMEI Tersedia di Penjualan | Input 2 IMEI valid di Barang Masuk, lalu jual 1 unit dengan memilih 1 IMEI. | Unit terpilih berstatus `terjual` dan tidak bisa dipilih lagi di penjualan berikutnya. | [DONE] |
| **BB-M3-03** | Transfer Gudang (`?transfer_gudang`) | Transfer `1` unit dari `GDG` ke `TOKO`. Coba transfer `999` unit. | Transfer `1` unit berhasil (stok `GDG -1`, `TOKO +1`, total tetap); `999` unit **ditolak**. | [DONE] |
| **BB-M3-04** | Batalkan Transfer & Cetak | Klik **Cetak** pada transfer, lalu klik **Batalkan**. | Halaman cetak tampil; **Batalkan** mengembalikan stok ke `GDG`. | [DONE] |
| **BB-M3-05** | Widget Stok Minimum (`home.php`) | Pastikan ada barang dengan stok `< 5` (minimum default), buka **Dashboard**. | Barang muncul di widget **Stok di Bawah Minimum**. | [DONE] |
| **BB-M3-06** | Laporan Stok 3 Tab (`?lap_stok`) | Buka `?lap_stok`, uji tab **Per Gudang** (filter), **Daftar IMEI**, dan **Kartu Stok**. | Ketiga tab menampilkan data real-time sesuai mutasi terakhir (**I5**). | [DONE] |

## M4 — Layanan Servis (AR-04)

| ID | Fitur / Menu | Input & Langkah Uji | Output yang Diharapkan | Status |
|---|---|---|---|---|
| **BB-M4-01** | Tiket & Estimasi (`?servis_detail&id=...`) | Buat tiket baru, isi diagnosis & estimasi jasa, coba ubah status ke `proses` sebelum disetujui. | Transisi ke `proses` **ditolak** sebelum klik **Setuju**. | [DONE] |
| **BB-M4-02** | Multi-Sparepart & Potong Stok | Tambah sparepart dari inventori, setujui estimasi, ubah status ke `siap_diambil`. | Stok sparepart terpotong **tepat sekali** (`stok_terpotong=1`); tombol **Kirim WhatsApp** muncul. | [DONE] |
| **BB-M4-03** | Pengakuan Pendapatan Servis | Ubah status dari `siap_diambil` ke `sudah_diambil`, cek **Jurnal Umum**. | Pendapatan servis (`4-2000`) baru muncul di `vw_jurnal` setelah status `sudah_diambil`. | [DONE] |

## M5 — Pelanggan, Piutang/Hutang, Garansi & Retur (AR-02)

| ID | Fitur / Menu | Input & Langkah Uji | Output yang Diharapkan | Status |
|---|---|---|---|---|
| **BB-M5-01** | Piutang & Hutang (`?piutang_hutang`) | Buka tab Piutang/Hutang, coba bayar melebihi sisa tagihan, lalu bayar sesuai sisa. | Bayar melebihi sisa **ditolak**; bayar valid memperbarui sisa & tercatat di `vw_jurnal`. | [ ] |
| **BB-M5-02** | Cek & Klaim Garansi (`?garansi`) | Cari kode transaksi/telp/IMEI, ajukan klaim pada garansi aktif, proses resolusi `servis` / `ganti_unit`. | Klaim di luar masa garansi **ditolak**; resolusi `servis` membuat tiket Rp0, `ganti_unit` memotong stok. | [ ] |
| **BB-M5-03** | Retur Penjualan (`?retur_penjualan`) | Proses retur penjualan (layak jual = Ya) dalam batas hari, cek stok & `vw_jurnal`. | Stok bertambah, piutang terpotong (jika tempo), dan jurnal retur (`4-1100`) tercatat. | [ ] |
| **BB-M5-04** | Portal Pelanggan (`?tagihan_garansi`) | Login sebagai pelanggan, buka `?tagihan_garansi`. | Hanya menampilkan tagihan dan garansi milik pelanggan yang sedang login. | [ ] |

## M6 — Finalisasi & Skenario Penerimaan

| ID | Fitur / Menu | Input & Langkah Uji | Output yang Diharapkan | Status |
|---|---|---|---|---|
| **BB-M6-01** | Invariant Keuangan & Stok | Cek `SUM(debit) = SUM(kredit)` di `?jurnal_umum` dan saldo di `?kas_arus_kas` & `?lap_stok`. | Seluruh invariant **I1, I2, I5** bernilai seimbang (`selisih = 0`). | [ ] |
