# Piutang & Hutang — Perbaikan E2E

## Cakupan

- Penjualan dapat disimpan sebagai tunai atau tempo.
- Penjualan tempo wajib memilih pelanggan terdaftar dan tanggal jatuh tempo yang tidak mendahului tanggal transaksi.
- DP (jika ada) tercatat sebagai pembayaran pertama di `tb_pembayaran`.
- Pengadaan barang dapat disimpan sebagai tunai atau tempo dengan jatuh tempo vendor.
- Pembayaran cicilan menggunakan ID karyawan dari sesi login.
- Pembayaran mengunci baris sumber tagihan sebelum menghitung sisa, sehingga beberapa pembayaran untuk tagihan yang sama diserialisasi.
- Riwayat pembayaran ditampilkan di masing-masing tab. Hanya admin dapat membatalkan pembayaran manual; pembayaran yang terikat retur tidak dapat dibatalkan dari halaman ini.
- Transaksi penjualan/pengadaan yang sudah memiliki histori pembayaran tidak dapat dihapus. Penjualan yang memiliki pembayaran tidak dapat diedit.
- Form pembayaran dan transaksi kredit dilindungi token CSRF.

## Database

Perubahan ini memakai kolom dan tabel yang disediakan migrasi `006_m5_ar02.sql`:
`tb_penjualan.metode_bayar/jatuh_tempo`, `tb_barang_masuk.metode_bayar/jatuh_tempo`, dan `tb_pembayaran`.

Pastikan migrasi proyek telah dijalankan sesuai urutan. Tidak ada migrasi baru pada patch ini.

## Automated rules test

Dari root repository:

```bash
php tests/tagihan_rules_test.php
```

Tes ini memvalidasi aturan metode tunai/tempo, pelanggan, tanggal jatuh tempo, DP, dan nominal cicilan. Tes ini tidak memerlukan koneksi database.

## Manual E2E — Piutang

1. Login sebagai admin atau kasir.
2. Buka **Penjualan** dan buat transaksi untuk pelanggan terdaftar. Setelah memilih **Tempo / Kredit**, pastikan field tanggal jatuh tempo, DP/pembayaran awal, dan saldo awal piutang muncul. Isi tanggal jatuh tempo (misalnya 7 hari setelah tanggal transaksi) dan DP (misalnya Rp500.000). Saldo awal piutang harus otomatis tampil sebesar total transaksi dikurangi DP. Uji juga DP Rp0 agar seluruh total menjadi piutang.
3. Simpan transaksi. Buka **Transaksi → Piutang & Hutang → Piutang Usaha**. Pastikan total, DP dibayar, dan sisa sesuai.
4. Bayar sebagian, misalnya Rp250.000. Pastikan sisa berkurang dan riwayat menampilkan kasir yang benar.
5. Coba masukkan nominal lebih besar dari sisa tagihan. Server harus menolak dan saldo tidak berubah.
6. Lunasi sisanya. Status harus berubah menjadi **Lunas** dan nilai sisa menjadi nol.
7. Sebagai admin, batalkan pembayaran manual dari riwayat. Sisa harus bertambah kembali. Pembayaran yang terikat retur harus tidak menyediakan aksi batal.
8. Ulangi pembayaran untuk tagihan yang sama dari dua sesi browser. Total pembayaran tidak boleh melebihi nilai tagihan.
9. Coba edit atau hapus transaksi yang sudah memiliki DP/pembayaran. Server harus menolak untuk melindungi histori dan saldo.

## Manual E2E — Hutang

1. Login sebagai admin dan buka **Barang Masuk / Pengadaan Barang**.
2. Buat pengadaan dengan vendor, minimal satu item, pilih **Tempo / Hutang**, dan tentukan tanggal jatuh tempo.
3. Simpan dan buka **Piutang & Hutang → Hutang Usaha**. Pastikan pengadaan muncul dengan total dan sisa yang sama.
4. Catat cicilan lalu pelunasan. Pastikan jumlah dibayar, sisa, status, dan riwayat berubah.
5. Sebagai admin, batalkan pembayaran manual dan pastikan sisa dihitung ulang.
6. Coba hapus pengadaan yang sudah memiliki histori pembayaran. Server harus menolak.

## Akuntansi

Penjualan tempo masuk ke akun piutang (1-1400). Pembayaran piutang mendebit kas (1-1100) dan mengkredit piutang. Barang masuk tempo masuk ke akun hutang usaha (2-1000); pembayaran hutang mendebit hutang dan mengkredit kas. Retur yang mengurangi piutang tetap dicatat dengan referensi retur dan tidak dapat dihapus melalui riwayat pembayaran biasa.

## Batas validasi

Patch ini belum menjalankan transaksi browser terhadap database lokal. Verifikasi jurnal, saldo awal/akhir, dan skenario dua kasir tetap perlu dilakukan pada salinan database staging sebelum deploy.
