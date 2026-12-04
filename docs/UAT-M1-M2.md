# Dokumen UAT End-to-End — M1 & M2 (Fazar Phone)

## Pra-Syarat
1. Rebuild & jalankan container agar file baru terbaca:
   ```bash
   docker compose up -d --build web
   ```
2. Buka aplikasi di `http://localhost:8080` dan login sebagai **admin**.

---

## UAT M1 — Keuangan & Jurnal Otomatis (AR-01)

| ID | Skenario | Langkah Pengujian | Hasil yang Diharapkan | Status |
|---|---|---|---|---|
| **UAT-M1-01** | Pengaturan Keuangan | Buka **Keuangan → Pengaturan Keuangan** (`?pengaturan_keuangan`). Isi `Tanggal Saldo Awal = 2026-01-01`, `Saldo Awal Kas = 20000000`, `Saldo Awal Persediaan = 0`, lalu **Simpan**. | Muncul notifikasi sukses; nilai tersimpan saat halaman di-refresh. Akses sebagai `kasir` harus ditolak. | [ ] |
| **UAT-M1-02** | Jurnal Umum & Saldo Awal | Buka **Keuangan → Jurnal Umum** (`?jurnal_umum`), filter periode mencakup `2026-01-01`. | Baris `SALDO-AWAL` muncul (`Dr 1-1100 Kas` / `Cr 3-1000 Modal`). Total **Debit = Total Kredit** (I1). Tombol **Cetak Jurnal** membuka halaman cetak rapi. | [ ] |
| **UAT-M1-03** | Jurnal Otomatis dari Transaksi | Buat **1 Penjualan** baru dan **1 Pengeluaran** (`LOGISTIK`), lalu buka **Jurnal Umum**. | Kedua transaksi langsung muncul otomatis dengan akun Dr/Kr yang sesuai tanpa input jurnal manual. | [ ] |
| **UAT-M1-04** | Kas & Arus Kas (Gabungan) | Buka **Keuangan → Kas & Arus Kas** (`?kas_arus_kas`), filter periode bulan berjalan. | Saldo Akhir pada **Ringkasan Arus Kas** (atas) **sama persis** dengan saldo baris terakhir **Buku Kas** (bawah) (**I2**). Tombol cetak berfungsi. | [ ] |
| **UAT-M1-05** | Laba Rugi & Dashboard | Buka **Keuangan → Laba Rugi** (`?lap_keuntungan`) dan **Dashboard**. | Laba Bersih = Penjualan − Retur + Servis − HPP − Beban Garansi − Beban. Grafik keuntungan di Dashboard selaras dengan `vw_jurnal`. | [ ] |
| **UAT-M1-06** | Form Pengeluaran tanpa RESTOK | Buka **Transaksi → Pengeluaran** (`?pengeluaran`), klik tambah pengeluaran. | Pilihan `RESTOK` tidak tersedia pada dropdown Keperluan. | [ ] |

---

## UAT M2 — Fondasi Stok Multi-Gudang (AR-03)

| ID | Skenario | Langkah Pengujian | Hasil yang Diharapkan | Status |
|---|---|---|---|---|
| **UAT-M2-01** | Master Gudang | Buka **Master → Gudang** (`?gudang`), tambah gudang baru (mis. `CAB1` — `Cabang 1`), lalu klik **Nonaktifkan** dan **Aktifkan**. | Gudang baru tersimpan di `tb_gudang`; status berubah antara `Aktif` dan `Nonaktif`. | [ ] |
| **UAT-M2-02** | Barang Masuk ke `tb_stok_gudang` | Input **Barang Masuk** baru sebanyak `5` unit. | Stok barang baru tercatat `5` di `tb_stok_gudang` (`id_gudang = 1`) dan log `barang_masuk` tercatat di `tb_mutasi_stok`. | [ ] |
| **UAT-M2-03** | Penjualan & Validasi Stok Minus | Coba jual barang melebihi stok tersedia (mis. `999` unit). Lalu jual `2` unit. | Penjualan `999` unit **ditolak**. Penjualan `2` unit berhasil dan stok di `tb_stok_gudang` berkurang menjadi `3` unit. | [ ] |
| **UAT-M2-04** | Hapus Barang Masuk yang Sudah Terjual | Coba hapus transaksi **Barang Masuk** dari `UAT-M2-02` (yang sebagian stoknya sudah terjual di `UAT-M2-03`). | Penghapusan **ditolak** dan transaksi di-rollback karena stok tidak boleh menjadi minus. | [ ] |
| **UAT-M2-05** | Hapus Penjualan (Pembalikan Stok) | Hapus transaksi **Penjualan** `2` unit dari `UAT-M2-03`. | Stok di `tb_stok_gudang` kembali menjadi `5` unit dan tercatat di `tb_mutasi_stok`. | [ ] |
| **UAT-M2-06** | Konsistensi Laporan Stok | Bandingkan angka stok barang pada **Stok Barang** (`?stok_barang`), **Laporan Stok** (`?lap_stok`), dan **Cetak Stok**. | Angka total stok tersisa sama di ketiga halaman (**I7**). | [ ] |
