# Panduan Cara Kerja Modul Reparasi / Servis (Fazar Phone)

## 1. Alur Status Tiket Servis

Setiap tiket servis memiliki nomor unik atomik (`SRV-YYYY-000001`) dan mengikuti alur status berikut:

```text
Diterima → Diagnosis → Menunggu Persetujuan → Proses → Siap Diambil → Sudah Diambil
   │           │                 │               │           │
   └───────────┴─────────────────┴───────────────┴───────────┴──→ Dibatalkan
```

- **Transisi melompat ditolak** (mis. dari `Diterima` langsung ke `Sudah Diambil`).
- **Tidak bisa masuk `Proses`** sebelum estimasi **Disetujui** (`keputusan_estimasi = 'disetujui'`).
- Setiap perubahan status dicatat ke `tb_perbaikan_status_log` dan tampil sebagai **timeline** di `?servis_detail&id=...` serta portal pelanggan.

---

## 2. Langkah Penggunaan di Aplikasi

1. **Penerimaan (`?perbaikan`):**
   - Tambah data perbaikan baru → status awal otomatis **`Diterima`** dan `no_tiket` otomatis dibuat.
   - Klik tombol **Progress** pada baris tiket untuk membuka halaman detail (`?servis_detail&id=...`).

2. **Diagnosis & Estimasi (`?servis_detail&id=...`):**
   - Isi **Diagnosis** dan **Estimasi Jasa (Rp)** → klik **Simpan Diagnosis & Estimasi**.
   - Tambah **Sparepart** (pilih dari inventori toko atau ketik manual sebagai *Sparepart Luar*).
   - Total Estimasi otomatis = `Estimasi Jasa + Σ Subtotal Sparepart`.
   - Ubah status ke `diagnosis` → `menunggu_persetujuan`.

3. **Persetujuan Pelanggan:**
   - Klik **Setuju** (atau **Tolak**) untuk mencatat keputusan pelanggan.
   - Jika estimasi jasa atau sparepart diubah setelah `disetujui`, status persetujuan otomatis kembali ke `menunggu`.

4. **Pengerjaan & Pemotongan Stok (`Proses → Siap Diambil`):**
   - Setelah `disetujui`, ubah status ke **`Proses`**.
   - Saat selesai dikerjakan, ubah status ke **`Siap Diambil`**.
   - Pada titik ini, stok sparepart yang berasal dari inventori (`id_barang IS NOT NULL`) dipotong **tepat sekali** (`stok_terpotong = 1`).
   - Jika tiket **Dibatalkan** setelah `stok_terpotong = 1`, stok sparepart otomatis dikembalikan ke gudang.

5. **Notifikasi WhatsApp & Pengambilan (`Siap Diambil → Sudah Diambil`):**
   - Saat status `Siap Diambil`, tombol **Kirim WhatsApp** muncul (mengarah ke `wa.me` dengan nomor pelanggan ternormalisasi dan nomor tiket).
   - Saat pelanggan mengambil perangkat, ubah status ke **`Sudah Diambil`** (`tanggal_diambil` tercatat).

---

## 3. Dampak ke Laporan Keuangan (`vw_jurnal`)

- Status `Siap Diambil` **belum** mengakui pendapatan.
- Pendapatan Servis (`4-2000`) dan Kas (`1-1100`) baru tercatat di **Jurnal Umum** & **Laba Rugi** saat status menjadi **`Sudah Diambil`**.
- Jika servis berasal dari **Klaim Garansi**, pendapatan = Rp0 dan biaya sparepart masuk ke **Beban Garansi (`5-3000`)**.
