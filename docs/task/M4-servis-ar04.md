# M4 — Layanan Servis (AR-04)

- **Tujuan:** Memperluas modul Reparasi yang ada dengan tiket bernomor atomik, diagnosis & estimasi berpersetujuan, multi-sparepart, timeline status, dan tombol WhatsApp.
- **Dependensi:** M2 (khusus `T4.4` butuh `stok_ubah()`)
- **Referensi:** [TASK.md Bagian 4.4, 5, 7.4](../TASK.md)

---

## T4.1 — Skema 4.4 & Migrasi Data Lama

- **Lingkup:**
  - Migrasi `tb_counter`, kolom baru `tb_perbaikan`, `tb_perbaikan_sparepart`, dan `tb_perbaikan_status_log`.
  - Migrasi status 2 langkah (`belum` → `proses`, `selesai` → `sudah_diambil` dengan `tanggal_diambil = DATE(updated_at)` sesuai `A2`), backfill `no_tiket` (`SRV-<tahun>-<6 digit>`), dan pindahkan `nama_sparepart` lama (jika terisi) ke `tb_perbaikan_sparepart`.
- **Definition of Done:**
  - [x] Migrasi 4.4 idempoten dan aman pada data servis eksisting.
  - [x] Semua tiket lama memiliki `no_tiket` unik `NOT NULL` dan status baru yang valid.

## T4.2 — Nomor Tiket Atomik & Form Penerimaan

- **Lingkup:**
  - Tambah `nomor_berikut($con, $nama, $tahun)` di `config/function.php` menggunakan `tb_counter` (`INSERT ... ON DUPLICATE KEY UPDATE` dalam transaksi).
  - Perluas form penerimaan Reparasi: merek/model, IMEI/serial (opsional, validasi jika diisi), keluhan/kerusakan, kondisi fisik, kelengkapan; tambah pencarian berdasarkan `no_tiket`.
- **Definition of Done:**
  - [x] Pendaftaran tiket baru menghasilkan `SRV-<tahun>-000001` dst. tanpa duplikasi saat bersamaan.
  - [x] Pencarian berdasarkan `no_tiket` menampilkan tiket yang tepat.

## T4.3 — Diagnosis, Estimasi, Persetujuan & Timeline Status

- **Lingkup:**
  - Input `diagnosis` dan `estimasi_jasa`; total estimasi = `estimasi_jasa + Σ subtotal sparepart`.
  - Tombol **Setuju / Tolak** oleh kasir (mencatat `tanggal_keputusan`).
  - Validasi transisi status (`Diterima → Diagnosis → Menunggu Persetujuan → Proses → Siap Diambil → Sudah Diambil`, serta `Dibatalkan`): tolak transisi tidak valid dan tolak masuk `proses` sebelum `disetujui`.
  - Perubahan total estimasi setelah `disetujui` otomatis mengembalikan `keputusan_estimasi` ke `menunggu_persetujuan`.
  - Catat setiap perubahan status ke `tb_perbaikan_status_log` dan tampilkan sebagai timeline.
- **Definition of Done:**
  - [x] Transisi melompat (mis. `Diterima` → `Sudah Diambil`) atau `proses` sebelum disetujui ditolak.
  - [x] Ubah estimasi pasca-persetujuan mereset status persetujuan.
  - [x] Timeline status tampil kronologis di detail tiket.

## T4.4 — Multi-Sparepart, Potong Stok & `vw_jurnal` Servis

- **Lingkup:**
  - Baris sparepart dinamis pada tiket (dari inventori via `id_barang` atau "sparepart luar" tanpa stok), hitung `subtotal` dan update `tb_perbaikan.harga_sparepart`.
  - Potong stok sparepart ber-`id_barang` via `stok_ubah()` **tepat sekali** saat status → `siap_diambil` (`stok_terpotong = 1`); jika dibatalkan setelah terpotong, kembalikan stok.
  - Tambah cabang `vw_jurnal` untuk servis `sudah_diambil` (pendapatan `4-2000` & HPP `5-2000`, serta `5-3000` jika dari klaim garansi).
- **Definition of Done:**
  - [x] Mengubah status berulang ke `siap_diambil` tidak memotong stok dua kali.
  - [x] Gagal potong stok membatalkan transisi status (rollback penuh).
  - [x] Pembatalan setelah `stok_terpotong=1` mengembalikan stok ke gudang asal.
  - [x] `Siap Diambil` tidak mengakui pendapatan; pendapatan & HPP baru tercatat di `vw_jurnal` saat `Sudah Diambil`.

## T4.5 — Notifikasi WhatsApp, Struk, Laporan & Portal

- **Lingkup:**
  - Tambah `wa_link($no, $pesan)` di `config/function.php`; tampilkan tombol **Kirim WhatsApp** saat status `siap_diambil` dengan pesan berisi `no_tiket`.
  - Update `struk_perbaikan.php` dan laporan servis (+ cetak) agar menampilkan `no_tiket` dan status baru.
  - Portal pelanggan menampilkan daftar tiket miliknya beserta timeline status.
- **Definition of Done:**
  - [x] Tombol WhatsApp mengarah ke `https://wa.me/62...` dengan teks memuat `no_tiket`.
  - [x] Struk dan laporan servis menampilkan `no_tiket` & status baru tanpa error.
  - [x] Pelanggan di portal hanya melihat tiket miliknya sendiri.
