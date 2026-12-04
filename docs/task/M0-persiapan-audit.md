# M0 — Persiapan, Backup & Audit

- **Tujuan:** Memastikan data produksi bersih, risiko migrasi terpetakan, dan asumsi `A1–A8` disetujui sebelum mengubah kode atau skema.
- **Dependensi:** —
- **Referensi:** [TASK.md Bagian 2, 3, 8, 10](../TASK.md)

---

## T0.1 — Backup DB & Audit Kode Eksisting

- **Lingkup:**
  - Backup database saat ini sebelum migrasi apa pun.
  - Grep & catat semua pemakaian `stok_barang`, `status_perbaikan`, `tb_return`, dan `tb_pengeluaran`.
  - Verifikasi apakah `tb_sparepart_perbaikan` ada di `app/db_fazarphone.sql` pada branch `main`.
- **Definition of Done:**
  - [ ] File dump backup DB tersimpan dan bisa di-restore.
  - [ ] Daftar seluruh file & baris pemanggil `stok_barang`, `status_perbaikan`, `tb_return`, `tb_pengeluaran` terdokumentasi.
  - [ ] Status keberadaan `tb_sparepart_perbaikan` terkonfirmasi.

## T0.2 — Pra-cek Data Produksi

- **Lingkup:** Jalankan query pra-cek pada DB aktif:
  - Nilai uang non-numerik pada kolom varchar (`col NOT REGEXP '^[0-9]+(\\.[0-9]+)?$'`).
  - Duplikat `no_telp` pelanggan setelah normalisasi (`0` → `62`, hapus non-digit).
  - Barang tanpa `tb_bm_detail`.
  - Selisih rumus stok antara `stok_barang - SUM(penjualan.stok_dijual)` vs rumus di halaman stok/laporan (`A3`).
- **Definition of Done:**
  - [ ] Keempat query pra-cek dijalankan dan hasilnya dicatat.
  - [ ] Daftar data bermasalah (jika ada) siap ditindaklanjuti owner sebelum migrasi.

## T0.3 — Konfirmasi Asumsi (A1–A8)

- **Lingkup:** Minta konfirmasi owner atas asumsi `A1–A8` di [TASK.md Bagian 3](../TASK.md#asumsi-yang-perlu-konfirmasi-owner-sebelum-implementasi).
- **Definition of Done:**
  - [ ] Owner menyetujui desain jurnal virtual `vw_jurnal` (`A1`), mapping servis lama (`A2`), saldo awal stok & hitung fisik (`A3`), gudang `GDG`/`TOKO` (`A4`), nilai saldo awal (`A5`), aturan retur/garansi (`A6–A7`), dan pencatatan `RESTOK` tempo (`A8`).
