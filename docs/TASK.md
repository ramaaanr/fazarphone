# Fazar Phone — Spesifikasi Revisi FINAL (Edisi Ringkas / Lean)

> Dokumen spesifikasi untuk AI agent. **Dokumen ini menggantikan** `AR-01_otomatisasi_laporan_keuangan.md`, `AR-02_pelanggan_piutang_garansi_retur.md`, `fazarphone-inventory-revision-brief.md`, dan `fazarphone-service-management-agent-prompt.md` bila ada pertentangan. Dokumen-dokumen itu hanya dipakai sebagai konteks.
> Repo: `github.com/ramaaanr/fazarphone` · Requirement: Al Fath Riza Kholdani — AR-01, AR-02, AR-03, AR-04.
> **Prinsip edisi ini:** sesederhana mungkin asal setiap kalimat requirement dosen punya **fitur yang terlihat dan bisa didemokan**. Jangan menambah fitur di luar daftar (lihat bagian 11).

## 0. Requirement Dosen (kutipan)

| ID | Requirement |
|---|---|
| AR-01 | Semua transaksi penjualan, pembelian, retur, dan biaya operasional otomatis tercatat dalam laporan keuangan. Dilengkapi buku kas, jurnal otomatis, laporan laba rugi, dan arus kas yang dapat diakses kapan saja. Keluaran laporan harus dapat diuji. |
| AR-02 | Mencatat data pelanggan, mengelola hutang-piutang dengan pengingat jatuh tempo, memfasilitasi layanan garansi dan retur barang. |
| AR-03 | Setiap produk (HP dan aksesoris) dicatat detail termasuk IMEI/serial number, warna, kapasitas. Ada peringatan stok minimum, transfer antar-gudang, dan laporan stok real-time. |
| AR-04 | Layanan servis HP: pencatatan kerusakan, estimasi biaya, penggunaan sparepart, status perbaikan, hingga notifikasi barang siap diambil. |

## 1. Peta Requirement → Fitur Terlihat (acuan demo)

| Requirement | Menu / halaman yang dinilai dosen |
|---|---|
| "otomatis tercatat" + "jurnal otomatis" | **Keuangan → Jurnal Umum**: setiap transaksi baru langsung muncul sebagai jurnal debit/kredit |
| "buku kas" + "arus kas" | **Keuangan → Kas & Arus Kas** (satu halaman gabungan: ringkasan arus kas + tabel buku kas dengan saldo berjalan) |
| "laporan laba rugi" | **Keuangan → Laba Rugi** (Penjualan − Retur − HPP − Beban) |
| data pelanggan | **Master → Pelanggan** + halaman **Detail Pelanggan** |
| hutang-piutang + pengingat jatuh tempo | **Transaksi → Piutang & Hutang**, lonceng di topbar, widget dashboard, tombol WhatsApp |
| garansi | **Garansi → Cek Garansi** dan **Klaim Garansi** |
| retur barang | **Transaksi → Retur Penjualan** |
| IMEI/serial, warna, kapasitas | Form & daftar **Barang**, daftar **IMEI**, input IMEI saat barang masuk/jual |
| stok minimum | Widget dashboard **Stok di Bawah Minimum** + penanda di halaman stok |
| transfer antar-gudang | **Stok → Transfer Gudang** |
| laporan stok real-time | **Laporan → Laporan Stok** (per gudang, filter, daftar IMEI, kartu stok) |
| servis (kerusakan, estimasi, sparepart, status) | **Transaksi → Reparasi**: tiket servis dengan timeline status |
| notifikasi siap diambil | Tombol **Kirim WhatsApp** saat status *Siap Diambil* + status di portal pelanggan |

## 2. Konteks Teknis (terverifikasi)

- **PHP native (mysqli), tanpa framework, tanpa test.** MySQL 8.4 via Docker. Kode di `app/`; `index.php` router, `config/` (`function.php`, `page.php`, `sidebar.php`, `topbar.php`, …), `process/` handler, `views/{master,transaksi,laporan,pelanggan}/`. Role: `admin`, `kasir`; guard `hakAkses([...])`.
- `tb_barang`: `harga_beli`, `harga_jual` **varchar**, `stok_barang` int. **Setiap item Barang Masuk membuat baris BARU di `tb_barang`** (tiap baris ≈ satu SKU/batch dengan biaya sendiri).
- Stok saat ini **tidak konsisten**: penjualan memakai `stok_barang − SUM(penjualan)`; retur vendor dan servis menurunkan `stok_barang` langsung; halaman stok mungkin mengurangi pemakaian sparepart lagi (risiko hitung ganda).
- `tb_penjualan`: satu baris = satu transaksi (kode `TRX-xxxxx`), `total_bayar` varchar, selalu dianggap lunas. `tb_pengeluaran.keperluan` ENUM(`RESTOK`,`LOGISTIK`,`AKOMODASI`,`LAINNYA`,`SPAREPART`); Barang Masuk otomatis membuat baris `RESTOK`.
- `tb_return` = retur **ke vendor** saja. `tb_perbaikan`: `nama_sparepart`, `harga_sparepart`, `harga_perbaikan`, `merk_seri_hp`, `status_perbaikan` ENUM(`belum`,`selesai`).
- **Koreksi atas brief ChatGPT:** tabel `tb_sparepart_perbaikan` **tidak ada** di `app/db_fazarphone.sql` pada branch `main` (verifikasi ulang; jika tidak ada, buat `tb_perbaikan_sparepart` di bagian 4.4).
- Password karyawan & pelanggan disimpan plaintext — **di luar scope** edisi ini (dicatat di bagian 11).

## 3. Keputusan Desain (ringkas, dengan alasan)

| # | Keputusan | Alasan / trade-off |
|---|---|---|
| D1 | **Jurnal = SQL VIEW `vw_jurnal`** yang dihitung langsung dari tabel transaksi (jurnal virtual, bukan tabel tersimpan). | Tanpa hook ke 8 handler, tanpa risiko jurnal tidak sinkron, data lama otomatis tercakup, hapus/edit transaksi otomatis tercermin. **Kelemahan:** tidak ada audit trail/void dan koreksi transaksi lama mengubah laporan lama. Jalur peningkatan bila diminta: materialisasi VIEW ke tabel. |
| D2 | **Akun (COA) berupa konstanta PHP** (`config/akun.php`), bukan tabel/UI. | Cukup untuk 15 akun tetap; hemat UI akun, mapping, dan periode. |
| D3 | **Tanpa migrasi tipe uang.** Kolom varchar lama dibaca dengan `CAST(col AS DECIMAL(15,2))`; kolom baru memakai DECIMAL. | Menghindari ALTER berisiko. Wajib pra-cek data non-numerik (bagian 9, L00). |
| D4 | **Tanpa soft delete.** Hapus tetap hard delete; transaksi yang punya turunan (pembayaran, retur, klaim) **ditolak** dihapus dengan pesan jelas. | Jurnal virtual otomatis ikut hilang. Mengurangi perubahan di seluruh query baca. |
| D5 | **Persediaan & HPP:** pembelian stok = persediaan (bukan beban). HPP = `harga_beli` baris barang × qty terjual (dihitung di VIEW). | Karena tiap Barang Masuk = baris barang baru, `harga_beli` sudah biaya spesifik. |
| D6 | **Satu akun kas** (tanpa Bank/QRIS, tanpa metode bayar selain *tunai/tempo*). | Cukup untuk buku kas; mudah diperluas. |
| D7 | **Stok multi-gudang lewat satu fungsi `stok_ubah()`** + `tb_stok_gudang` (saldo) + `tb_mutasi_stok` (log). Kolom `tb_barang.stok_barang` **dibekukan** (legacy, tidak dibaca/ditulis lagi). | Satu sumber kebenaran; menyelesaikan akar ketidakkonsistenan. Wajib dikerjakan bila multi-gudang diminta. |
| D8 | **Tanpa pemisahan Produk/Varian.** Warna & kapasitas menjadi kolom di `tb_barang`. | Menghindari rewrite master data; tetap bisa dicari/difilter. Menyimpang dari brief ChatGPT secara sadar. |
| D9 | **Transfer gudang 1 langkah** (langsung pindah, status `selesai`/`dibatalkan`). Tanpa in-transit, reserved, opname. | Memenuhi "sistem transfer antar-gudang" dengan alur sederhana. |
| D10 | **Garansi diturunkan dari data** (`penjualan.tanggal + barang.masa_garansi_bulan`), tanpa tabel garansi; hanya **klaim** yang punya tabel. | Tidak ada data ganda; otomatis berlaku untuk penjualan baru. |
| D11 | **Piutang & hutang tanpa tabel tagihan**: cukup kolom `metode_bayar`/`jatuh_tempo` pada penjualan & barang masuk + satu tabel `tb_pembayaran`. | Sisa = total − Σ pembayaran. |
| D12 | **Pengingat tanpa infrastruktur:** lonceng + widget (dihitung saat halaman dimuat) + tombol `wa.me`. Tanpa cron/gateway. | Sesuai batasan sederhana. |

### Asumsi yang perlu konfirmasi owner sebelum implementasi

- A1: Jurnal virtual (D1) disetujui (alternatif: tabel jurnal tersimpan, +±10 jam).
- A2: Pendapatan servis diakui saat status **Sudah Diambil**. Data lama `selesai` dipetakan ke `sudah_diambil` (tanggal_diambil = `DATE(updated_at)`); owner meninjau yang terbaru.
- A3: Saldo awal stok per barang = `stok_barang − SUM(penjualan.stok_dijual)` (rumus yang dipakai validasi penjualan). Agent **wajib** membandingkan dengan rumus halaman stok/laporan dan melaporkan selisih sebelum cutover; owner mengonfirmasi lewat hitung fisik.
- A4: Dua gudang awal: `GDG` = "Gudang Utama" (menampung stok legacy) dan `TOKO` = "Toko" (kosong, untuk demo transfer). Owner mengganti nama sesuai kenyataan.
- A5: Nilai `saldo_awal_kas`, `saldo_awal_persediaan`, `tanggal_saldo_awal` diisi owner di Pengaturan Keuangan.
- A6: Retur penjualan maksimal 7 hari (setting). Klaim garansi hanya selama masa garansi. Poin dikurangi proporsional, minimal 0.
- A7: Masa garansi barang lama = 0 (tanpa garansi) sampai owner mengisinya; garansi servis default 30 hari (0 = nonaktif).
- A8: Pada Barang Masuk **tempo**, baris auto-pengeluaran `RESTOK` tetap dibuat saat pembelian (Laporan Pengeluaran tidak berubah); arus kas yang benar dibaca dari **Kas & Arus Kas**, bukan dari Laporan Pengeluaran.

## 4. Skema

Migrasi idempoten di `app/migrations/` (folder baru, bernomor). **Backup DB dulu.** Jalankan lewat `docker compose exec`.

### 4.1 Umum & Keuangan

```sql
CREATE TABLE IF NOT EXISTS tb_pengaturan (kunci VARCHAR(50) PRIMARY KEY, nilai VARCHAR(100) NOT NULL) ENGINE=InnoDB;
INSERT IGNORE INTO tb_pengaturan VALUES
 ('saldo_awal_kas','0'),('saldo_awal_persediaan','0'),('tanggal_saldo_awal','2026-01-01'),
 ('retur_maks_hari','7'),('garansi_servis_hari','30'),('pengingat_hari_sebelum','3'),('stok_minimum_default','5');

-- Tempo (piutang & hutang)
ALTER TABLE tb_penjualan    ADD metode_bayar ENUM('tunai','tempo') NOT NULL DEFAULT 'tunai', ADD jatuh_tempo DATE NULL;
ALTER TABLE tb_barang_masuk ADD metode_bayar ENUM('tunai','tempo') NOT NULL DEFAULT 'tunai', ADD jatuh_tempo DATE NULL;

CREATE TABLE IF NOT EXISTS tb_pembayaran (
  id_pembayaran INT AUTO_INCREMENT PRIMARY KEY,
  jenis ENUM('piutang','hutang') NOT NULL,
  id_sumber INT NOT NULL,                 -- id_penjualan (piutang) / id_barang_masuk (hutang)
  tanggal DATE NOT NULL,
  jumlah DECIMAL(15,2) NOT NULL,
  catatan VARCHAR(255) NULL,              -- mis. 'DP'
  ref_retur_id INT NULL,                  -- pembayaran akibat retur penjualan (tanpa kas)
  id_karyawan INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_pb (jenis, id_sumber),
  CONSTRAINT ck_pb CHECK (jumlah > 0)
) ENGINE=InnoDB;

ALTER TABLE tb_return ADD nilai_return DECIMAL(15,2) NOT NULL DEFAULT 0;  -- 0 = tanpa nilai uang
```

### 4.2 Stok multi-gudang, IMEI, transfer (AR-03)

```sql
CREATE TABLE IF NOT EXISTS tb_gudang (
  id_gudang INT AUTO_INCREMENT PRIMARY KEY, kode VARCHAR(20) NOT NULL UNIQUE,
  nama VARCHAR(100) NOT NULL, alamat VARCHAR(255) NULL, aktif TINYINT(1) NOT NULL DEFAULT 1) ENGINE=InnoDB;
INSERT IGNORE INTO tb_gudang (kode,nama) VALUES ('GDG','Gudang Utama'),('TOKO','Toko');

CREATE TABLE IF NOT EXISTS tb_stok_gudang (
  id_barang INT NOT NULL, id_gudang INT NOT NULL, stok INT NOT NULL DEFAULT 0,
  stok_minimum INT NULL,                  -- NULL = pakai stok_minimum_default
  PRIMARY KEY (id_barang, id_gudang),
  CONSTRAINT fk_sg_b FOREIGN KEY (id_barang) REFERENCES tb_barang(id_barang),
  CONSTRAINT fk_sg_g FOREIGN KEY (id_gudang) REFERENCES tb_gudang(id_gudang),
  CONSTRAINT ck_sg CHECK (stok >= 0)) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS tb_mutasi_stok (
  id_mutasi BIGINT AUTO_INCREMENT PRIMARY KEY,
  tanggal DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  id_barang INT NOT NULL, id_gudang INT NOT NULL,
  jumlah INT NOT NULL,                    -- + masuk / − keluar
  ref_tipe ENUM('opening','barang_masuk','penjualan','retur_vendor','retur_penjualan','servis',
                'transfer_keluar','transfer_masuk','garansi_ganti','koreksi') NOT NULL,
  ref_id INT NULL, keterangan VARCHAR(255) NULL, id_karyawan INT NULL,
  KEY idx_mut (id_barang, id_gudang), KEY idx_ref (ref_tipe, ref_id)) ENGINE=InnoDB;

ALTER TABLE tb_barang ADD warna VARCHAR(30) NULL, ADD kapasitas VARCHAR(30) NULL,
  ADD pakai_imei TINYINT(1) NOT NULL DEFAULT 0,          -- 1 = HP berserial
  ADD masa_garansi_bulan TINYINT UNSIGNED NOT NULL DEFAULT 0;
ALTER TABLE tb_penjualan    ADD id_gudang INT NOT NULL DEFAULT 1;
ALTER TABLE tb_barang_masuk ADD id_gudang INT NOT NULL DEFAULT 1;
ALTER TABLE tb_return       ADD id_gudang INT NOT NULL DEFAULT 1;
-- tambahkan FK id_gudang ke tb_gudang setelah seed (default 1 = GDG)

CREATE TABLE IF NOT EXISTS tb_unit_serial (
  id_unit INT AUTO_INCREMENT PRIMARY KEY, id_barang INT NOT NULL,
  imei VARCHAR(20) NULL, imei2 VARCHAR(20) NULL, serial_number VARCHAR(50) NULL,
  id_gudang INT NOT NULL,
  status ENUM('tersedia','terjual','diretur_vendor','rusak') NOT NULL DEFAULT 'tersedia',
  id_barang_masuk INT NULL, id_penjualan INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_imei (imei), UNIQUE KEY uq_imei2 (imei2), UNIQUE KEY uq_serial (serial_number),
  KEY idx_unit (id_barang, id_gudang, status),
  CONSTRAINT fk_us_b FOREIGN KEY (id_barang) REFERENCES tb_barang(id_barang),
  CONSTRAINT fk_us_g FOREIGN KEY (id_gudang) REFERENCES tb_gudang(id_gudang)) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS tb_transfer (
  id_transfer INT AUTO_INCREMENT PRIMARY KEY, kode VARCHAR(20) NOT NULL UNIQUE,   -- TRF-00001
  tanggal DATE NOT NULL, id_gudang_asal INT NOT NULL, id_gudang_tujuan INT NOT NULL,
  status ENUM('selesai','dibatalkan') NOT NULL DEFAULT 'selesai',
  catatan VARCHAR(255) NULL, id_karyawan INT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT ck_trf CHECK (id_gudang_asal <> id_gudang_tujuan)) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS tb_transfer_detail (
  id_detail INT AUTO_INCREMENT PRIMARY KEY, id_transfer INT NOT NULL, id_barang INT NOT NULL,
  jumlah INT NOT NULL, id_unit INT NULL,
  CONSTRAINT fk_td_t FOREIGN KEY (id_transfer) REFERENCES tb_transfer(id_transfer),
  CONSTRAINT ck_td CHECK (jumlah > 0)) ENGINE=InnoDB;
```

NULL pada kolom UNIQUE diizinkan berulang di MySQL. Pengecekan lintas kolom (IMEI 1 vs IMEI 2 vs serial unit lain) dilakukan di PHP (bagian 5).

### 4.3 Pelanggan, garansi, retur penjualan (AR-02)

```sql
-- Pra-cek duplikat setelah normalisasi no_telp (bagian 5) lalu:
ALTER TABLE tb_pelanggan ADD UNIQUE KEY uq_pelanggan_telp (no_telp);

CREATE TABLE IF NOT EXISTS tb_klaim_garansi (
  id_klaim INT AUTO_INCREMENT PRIMARY KEY, kode VARCHAR(20) NOT NULL UNIQUE,      -- KLM-00001
  id_penjualan INT NOT NULL, id_unit INT NULL, tanggal_klaim DATE NOT NULL, keluhan TEXT NOT NULL,
  status ENUM('diajukan','diproses','selesai','ditolak') NOT NULL DEFAULT 'diajukan',
  resolusi ENUM('servis','ganti_unit','refund','ditolak') NULL,
  id_barang_pengganti INT NULL, id_unit_pengganti INT NULL, catatan VARCHAR(255) NULL,
  id_karyawan INT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_kg_p FOREIGN KEY (id_penjualan) REFERENCES tb_penjualan(id_penjualan)) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS tb_retur_penjualan (
  id_retur_penjualan INT AUTO_INCREMENT PRIMARY KEY, kode VARCHAR(20) NOT NULL UNIQUE,   -- RTJ-00001
  id_penjualan INT NOT NULL, tanggal DATE NOT NULL, jumlah INT NOT NULL,
  alasan ENUM('cacat','tidak_sesuai','salah_beli','lainnya') NOT NULL, keterangan VARCHAR(255) NULL,
  layak_jual TINYINT(1) NOT NULL DEFAULT 0,
  nilai_retur DECIMAL(15,2) NOT NULL,
  potong_piutang DECIMAL(15,2) NOT NULL DEFAULT 0,        -- sisanya (nilai − potong) = refund kas
  poin_dikurangi INT NOT NULL DEFAULT 0,
  id_gudang INT NOT NULL, id_klaim_garansi INT NULL,
  id_karyawan INT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_rtj (id_penjualan),
  CONSTRAINT fk_rtj_p FOREIGN KEY (id_penjualan) REFERENCES tb_penjualan(id_penjualan),
  CONSTRAINT ck_rtj CHECK (jumlah > 0 AND nilai_retur >= 0)) ENGINE=InnoDB;
```

### 4.4 Servis (AR-04)

```sql
CREATE TABLE IF NOT EXISTS tb_counter (nama VARCHAR(30) NOT NULL, tahun INT NOT NULL, nilai INT NOT NULL DEFAULT 0, PRIMARY KEY (nama, tahun)) ENGINE=InnoDB;

ALTER TABLE tb_perbaikan
  ADD no_tiket VARCHAR(20) NULL, ADD imei VARCHAR(20) NULL, ADD serial_number VARCHAR(50) NULL,
  ADD keluhan TEXT NULL, ADD kondisi_fisik VARCHAR(255) NULL, ADD kelengkapan VARCHAR(255) NULL,
  ADD diagnosis TEXT NULL, ADD estimasi_jasa DECIMAL(12,2) NOT NULL DEFAULT 0,
  ADD keputusan_estimasi ENUM('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  ADD tanggal_keputusan DATETIME NULL, ADD tanggal_diambil DATE NULL,
  ADD stok_terpotong TINYINT(1) NOT NULL DEFAULT 0, ADD id_klaim_garansi INT NULL,
  ADD UNIQUE KEY uq_tiket (no_tiket);

-- Migrasi status (dua langkah): (1) MODIFY ENUM berisi nilai lama + baru, (2) UPDATE pemetaan, (3) MODIFY ENUM hanya nilai baru.
--   belum   -> proses
--   selesai -> sudah_diambil (tanggal_diambil = DATE(updated_at))   [asumsi A2]
-- ENUM baru:
--   'diterima','diagnosis','menunggu_persetujuan','proses','siap_diambil','sudah_diambil','dibatalkan'
-- Backfill no_tiket data lama: 'SRV-<tahun>-<id 6 digit>' lalu jadikan NOT NULL.

CREATE TABLE IF NOT EXISTS tb_perbaikan_sparepart (
  id INT AUTO_INCREMENT PRIMARY KEY, id_perbaikan INT NOT NULL,
  id_barang INT NULL,                                     -- NULL = sparepart dari luar toko (tanpa stok)
  nama_sparepart VARCHAR(100) NOT NULL, jumlah INT NOT NULL,
  harga_satuan DECIMAL(12,2) NOT NULL DEFAULT 0, subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
  id_gudang INT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_ps_p FOREIGN KEY (id_perbaikan) REFERENCES tb_perbaikan(id_perbaikan),
  CONSTRAINT ck_ps CHECK (jumlah > 0)) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS tb_perbaikan_status_log (
  id INT AUTO_INCREMENT PRIMARY KEY, id_perbaikan INT NOT NULL, status VARCHAR(30) NOT NULL,
  id_karyawan INT NOT NULL, waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP, catatan VARCHAR(255) NULL,
  KEY idx_log (id_perbaikan)) ENGINE=InnoDB;
```

Data lama: biarkan kolom `nama_sparepart`/`harga_sparepart` apa adanya; pindahkan ke `tb_perbaikan_sparepart` hanya bila `nama_sparepart` terisi (satu baris, `id_barang` NULL, `jumlah` 1).

## 5. Komponen Kode Baru (semua prepared statement; melempar `Exception`; transaksi DB milik pemanggil)

**`config/akun.php`** — konstanta COA:

| Kode | Nama | | Kode | Nama |
|---|---|---|---|---|
| 1-1100 | Kas | | 4-2000 | Pendapatan Servis |
| 1-1300 | Persediaan | | 5-1000 | HPP Penjualan |
| 1-1400 | Piutang Usaha | | 5-2000 | HPP Servis |
| 2-1000 | Hutang Usaha | | 5-3000 | Beban Garansi |
| 3-1000 | Modal & Saldo Awal | | 6-1000 | Beban Logistik |
| 4-1000 | Penjualan | | 6-2000 | Beban Akomodasi |
| 4-1100 | Retur Penjualan (pengurang) | | 6-3000 / 6-9000 | Beban Sparepart / Beban Lainnya |

**`config/stok.php`**

```php
function stok_ubah(mysqli $con, int $id_barang, int $id_gudang, int $delta, string $ref_tipe, ?int $ref_id, string $ket, ?int $id_karyawan): void;
// UPDATE/INSERT tb_stok_gudang secara atomik; tolak bila hasil < 0; tulis tb_mutasi_stok. Satu-satunya jalur ubah stok.
function stok_tersedia(mysqli $con, int $id_barang, int $id_gudang): int;
function stok_total(mysqli $con, int $id_barang): int;
function stok_di_bawah_minimum(mysqli $con): array;   // id_barang, id_gudang, stok, minimum
```

**`config/imei.php`**: `imei_valid(string): bool` (15 digit + checksum Luhn); `imei_cek_unik(mysqli, array $nilai, ?int $kecuali_unit): void` — periksa `imei`, `imei2`, `serial_number` terhadap **semua** kolom ketiganya pada unit lain; simpan sebagai string.

**`config/function.php` (tambahan):** `normalisasi_telp(string): string` (hapus non-digit; awalan `0` → `62`) — dipakai di form pelanggan, **login pelanggan**, pencarian, dan migrasi data; `wa_link($no, $pesan)` → `https://wa.me/<62…>?text=<urlencode>`; `nomor_berikut($con,$nama,$tahun)` untuk tiket (lihat L31): di dalam transaksi, `INSERT INTO tb_counter … ON DUPLICATE KEY UPDATE nilai = nilai + 1` lalu `SELECT nilai` (baris terkunci sampai commit).

**`config/tagihan.php`**: `sisa_piutang($con,$id_penjualan)`, `sisa_hutang($con,$id_bm)` (= total CAST − Σ `tb_pembayaran`), `bayar($con,$jenis,$id_sumber,$tanggal,$jumlah,$catatan,$id_karyawan,$ref_retur=null)` (tolak bila jumlah > sisa), `daftar_jatuh_tempo($con,$jenis)` → kelompok *terlambat / hari ini / ≤ N hari*, `aging($con,$jenis,$tanggal)` → bucket 0–7, 8–30, >30 hari lewat jatuh tempo.

**Aturan stok per transaksi** (semua lewat `stok_ubah`, dan **membalik** mutasi saat transaksi dihapus/diubah):

| Event | Mutasi |
|---|---|
| Barang masuk (baris barang baru, qty, gudang tujuan) | + qty (`barang_masuk`); `tb_barang.stok_barang` diisi 0 |
| Penjualan (gudang asal) | − qty (`penjualan`); validasi stok_tersedia |
| Retur vendor | − qty (`retur_vendor`) |
| Servis: sparepart berkode `id_barang` | − qty saat status → `siap_diambil`, **tepat sekali** (`stok_terpotong=1`); dibatalkan setelah terpotong ⇒ + qty (`servis`) |
| Retur penjualan layak jual | + qty (`retur_penjualan`) |
| Transfer | − qty gudang asal (`transfer_keluar`), + qty gudang tujuan (`transfer_masuk`) dalam satu transaksi |
| Klaim garansi → ganti unit | − 1 barang pengganti (`garansi_ganti`) |

Hapus transaksi sumber yang sudah memotong stok: balikkan mutasi; **tolak** bila pembalikan membuat stok gudang < 0.

## 6. `vw_jurnal` — Jurnal Otomatis (virtual)

Kolom: `tanggal`, `bukti`, `sumber_tipe`, `sumber_id`, `keterangan`, `kode_akun`, `debit`, `kredit`, `kategori_arus` (hanya baris Kas: `penerimaan_pelanggan`, `pembayaran_vendor`, `pembayaran_beban`, `refund_pelanggan`, `saldo_awal`). Dibuat `UNION ALL` per cabang di bawah; uang lama dibaca `CAST(kolom AS DECIMAL(15,2))`. Waspadai *Illegal mix of collations* (beberapa tabel tanpa `COLLATE` eksplisit): beri `COLLATE utf8mb4_unicode_ci` pada literal/kolom bila perlu.

| Cabang | Tanggal | Debit / Kredit |
|---|---|---|
| Saldo awal | `tanggal_saldo_awal` | Dr 1-1100 `saldo_awal_kas` + Dr 1-1300 `saldo_awal_persediaan` / Cr 3-1000 total |
| Penjualan | `tb_penjualan.tanggal` | Dr (`tunai`→1-1100 · `tempo`→1-1400) `total_bayar` / Cr 4-1000 |
| HPP penjualan | idem | Dr 5-1000 / Cr 1-1300 sebesar `harga_beli × stok_dijual` |
| Barang masuk | tanggal BM | Dr 1-1300 `total_harga` / Cr (`tunai`→1-1100 · `tempo`→2-1000) |
| Pengeluaran `LOGISTIK`/`AKOMODASI`/`SPAREPART`/`LAINNYA` | tanggal | Dr 6-1000 / 6-2000 / 6-3000 / 6-9000 / Cr 1-1100. **`RESTOK` dikecualikan** (sudah tercakup cabang Barang Masuk). |
| Pembayaran piutang | tanggal bayar | Dr 1-1100 / Cr 1-1400 (baris dengan `ref_retur_id` **dikecualikan**) |
| Pembayaran hutang | tanggal bayar | Dr 2-1000 / Cr 1-1100 |
| Servis diambil (`status='sudah_diambil'`, tanpa `id_klaim_garansi`) | `tanggal_diambil` | Dr 1-1100 / Cr 4-2000 sebesar `harga_perbaikan + harga_sparepart` |
| HPP servis | idem | Dr 5-2000 / Cr 1-1300 sebesar Σ `harga_beli × jumlah` sparepart ber-`id_barang`. Bila servis berasal dari klaim garansi: Dr **5-3000** (dan pendapatan Rp0) |
| Retur vendor | `tanggal_return` | Dr 1-1100 / Cr 1-1300 sebesar `nilai_return` (hanya bila > 0) |
| Retur penjualan | `tanggal` | Dr 4-1100 `nilai_retur` / Cr 1-1400 `potong_piutang` + Cr 1-1100 (`nilai_retur − potong_piutang`) |
| HPP retur (layak jual) | idem | Dr 1-1300 / Cr 5-1000 sebesar HPP penjualan × `jumlah / stok_dijual` |
| Klaim → ganti unit (`selesai`) | `tanggal_klaim` | Dr 5-3000 / Cr 1-1300 sebesar `harga_beli` barang pengganti |

Contoh cabang (pola yang sama dipakai untuk lainnya):

```sql
CREATE OR REPLACE VIEW vw_jurnal AS
SELECT p.tanggal, p.kode_transaksi AS bukti, 'penjualan' AS sumber_tipe, p.id_penjualan AS sumber_id,
       CONCAT('Penjualan ', p.kode_transaksi) AS keterangan,
       IF(p.metode_bayar='tempo','1-1400','1-1100') AS kode_akun,
       CAST(p.total_bayar AS DECIMAL(15,2)) AS debit, CAST(0 AS DECIMAL(15,2)) AS kredit,
       IF(p.metode_bayar='tempo', NULL, 'penerimaan_pelanggan') AS kategori_arus
FROM tb_penjualan p
UNION ALL
SELECT p.tanggal, p.kode_transaksi, 'penjualan', p.id_penjualan, CONCAT('Penjualan ', p.kode_transaksi),
       '4-1000', 0, CAST(p.total_bayar AS DECIMAL(15,2)), NULL
FROM tb_penjualan p
UNION ALL
SELECT p.tanggal, p.kode_transaksi, 'penjualan', p.id_penjualan, CONCAT('HPP ', p.kode_transaksi),
       '5-1000', CAST(b.harga_beli AS DECIMAL(15,2)) * p.stok_dijual, 0, NULL
FROM tb_penjualan p JOIN tb_barang b ON b.id_barang = p.id_barang
UNION ALL
SELECT p.tanggal, p.kode_transaksi, 'penjualan', p.id_penjualan, CONCAT('HPP ', p.kode_transaksi),
       '1-1300', 0, CAST(b.harga_beli AS DECIMAL(15,2)) * p.stok_dijual, NULL
FROM tb_penjualan p JOIN tb_barang b ON b.id_barang = p.id_barang
-- ... lanjutkan cabang lain sesuai tabel
;
```

## 7. Fitur & Halaman

### 7.1 Keuangan (AR-01) — menu baru **Keuangan** (admin)

1. **Jurnal Umum** — dari `vw_jurnal`; filter tanggal & sumber; dikelompokkan per `bukti`; tiap bukti memperlihatkan baris Dr/Kr; ada total debit = total kredit; tombol cetak.
2. **Kas & Arus Kas (gabungan)** — bagian atas: *Saldo Awal → Kas Masuk (penerimaan pelanggan) → Kas Keluar (pembayaran vendor, beban, refund) → Saldo Akhir* per `kategori_arus`. Bagian bawah: tabel buku kas (Tanggal | Bukti | Keterangan | Masuk | Keluar | Saldo berjalan, mulai dari saldo sebelum tanggal awal). Saldo akhir ringkasan **harus sama** dengan saldo baris terakhir tabel.
3. **Laba Rugi** (menggantikan `lap_keuntungan` — pertahankan route/menunya): Penjualan − Retur Penjualan = Penjualan Bersih; + Pendapatan Servis; − HPP Penjualan − HPP Servis − Beban Garansi = Laba Kotor; − Beban per kategori = **Laba Bersih**.
4. **Pengaturan Keuangan** — `saldo_awal_kas`, `saldo_awal_persediaan`, `tanggal_saldo_awal`.
5. Kartu keuntungan di `views/home.php` dihitung dari `vw_jurnal`. Opsi `RESTOK` **dihapus dari form Pengeluaran**.
6. Semua query filter tanggal memakai prepared statement; cetak mengikuti `process/cetak_*.php`.

### 7.2 Pelanggan, Piutang/Hutang, Garansi, Retur (AR-02)

1. **Pelanggan:** normalisasi + UNIQUE `no_telp`; halaman **Detail Pelanggan** satu layar berisi ringkasan (total belanja, poin, sisa piutang) dan daftar transaksi, servis, tagihan, garansi, retur.
2. **Penjualan:** metode bayar `tunai`/`tempo`; bila tempo muncul **DP** dan **jatuh tempo** (wajib pelanggan terdaftar). DP disimpan sebagai pembayaran pertama (`catatan='DP'`). Struk memuat masa garansi.
3. **Barang Masuk:** metode `tunai`/`tempo` + jatuh tempo; field **masa garansi (bulan)** per item.
4. **Piutang & Hutang** (satu halaman, dua tab): daftar (Total | Dibayar | Sisa | Jatuh tempo | Status: belum jatuh tempo / hari ini / terlambat / lunas), form bayar/cicil, hapus pembayaran, tombol **Ingatkan via WhatsApp** (piutang), bagian **umur piutang** (0–7, 8–30, >30 hari).
5. **Pengingat:** lonceng di `config/topbar.php` (badge; dropdown 5 teratas) + widget dashboard *Terlambat / Hari ini / ≤ `pengingat_hari_sebelum` hari* untuk piutang dan hutang.
6. **Cek Garansi:** cari kode transaksi / no. telp / IMEI → status *aktif / berakhir / dibatalkan* + sisa hari (diturunkan dari data, bagian D10). **Klaim Garansi:** buat klaim (hanya bila aktif), ubah status, pilih resolusi: *servis* (membuat tiket servis tertaut, biaya Rp0), *ganti unit*, *refund* (membuka form Retur Penjualan terisi), *ditolak*.
7. **Retur Penjualan:** pilih transaksi → qty (≤ terjual − sudah diretur), alasan, layak jual, nilai (default proporsional, boleh diturunkan). Jika penjualan tempo masih punya sisa piutang: `potong_piutang = MIN(nilai, sisa)` (dicatat sebagai `tb_pembayaran` dengan `ref_retur_id`, tanpa kas); sisanya refund tunai. Layak jual ⇒ stok bertambah; poin dikurangi proporsional (min 0); retur penuh ⇒ garansi `dibatalkan`. Batas `retur_maks_hari` (kecuali dari klaim garansi). Untuk HP berserial, pilih IMEI yang diretur (layak ⇒ `tersedia` di `id_gudang`; tidak layak ⇒ `rusak`).
8. **Portal pelanggan:** satu halaman **Tagihan & Garansi Saya** (hanya milik `$_SESSION` pelanggan) + banner tagihan di `home_pelanggan.php`.

### 7.3 Inventori (AR-03)

1. **Master Gudang** (CRUD sederhana). Form & daftar **Barang**: tambah *warna, kapasitas, pakai IMEI, masa garansi, stok minimum per gudang*; filter/cari berdasarkan warna & kapasitas.
2. **Barang Masuk:** pilih **gudang tujuan**; untuk barang `pakai_imei=1` wajib isi IMEI sejumlah qty (textarea, satu per baris; opsional IMEI 2 & serial) — validasi Luhn dan keunikan; unit dibuat berstatus `tersedia`.
3. **Penjualan:** pilih **gudang**; untuk HP berserial pilih IMEI `tersedia` di gudang itu (jumlah IMEI = qty); unit → `terjual`. Satu unit tidak bisa terjual dua kali.
4. **Retur vendor** (HP): pilih IMEI → `diretur_vendor`.
5. **Transfer Gudang** (1 langkah): asal ≠ tujuan, barang, qty / IMEI, simpan ⇒ stok langsung pindah dan unit berganti gudang; daftar transfer, detail & cetak; **batalkan** membalik (ditolak bila stok tujuan sudah terpakai).
6. **Stok minimum:** widget dashboard *Stok di Bawah Minimum* (nama barang, gudang, stok, minimum) + penanda di halaman stok. Minimum efektif = `tb_stok_gudang.stok_minimum` atau default.
7. **Laporan Stok (real-time = angka terbaru setelah transaksi berhasil, tanpa push):** tab *Per Gudang* (filter gudang, jenis, warna, kapasitas, di bawah minimum), tab *Daftar IMEI* (IMEI/serial, barang, gudang, status), tab *Kartu Stok* (`tb_mutasi_stok` per barang & gudang dengan saldo berjalan), cetak. Halaman `stok_barang.php`, `lap_stok.php`, `cetak_stok.php`, dashboard memakai **sumber yang sama** (`tb_stok_gudang`).

### 7.4 Servis (AR-04) — memperluas modul Reparasi yang ada (tanpa modul baru)

1. **Tiket & penerimaan:** `no_tiket` unik `SRV-<tahun>-<6 digit>` (aman dari race, bagian 5); form memuat merek/model, IMEI/serial (opsional, validasi), **keluhan/kerusakan**, kondisi fisik, kelengkapan. Pencarian berdasarkan nomor tiket.
2. **Diagnosis & estimasi:** kolom diagnosis, `estimasi_jasa`, **total estimasi otomatis** (= jasa + Σ sparepart). Tombol **Setuju / Tolak** oleh kasir (mencatat waktu); status tidak boleh masuk `proses` sebelum `disetujui`. Jika total estimasi berubah setelah disetujui ⇒ otomatis kembali `menunggu_persetujuan`.
3. **Sparepart:** baris dinamis (barang dari inventori via `id_barang` atau "sparepart luar" tanpa stok), qty, harga satuan, subtotal; `harga_sparepart` pada tiket = Σ subtotal. Stok dipotong **sekali** saat → `siap_diambil` (bagian 5); gagal ⇒ rollback penuh.
4. **Status:** `Diterima → Diagnosis → Menunggu Persetujuan → Proses → Siap Diambil → Sudah Diambil`, plus `Dibatalkan`. Perpindahan yang tidak masuk akal ditolak (mis. `Diterima` → `Sudah Diambil`). Tiap perubahan dicatat di `tb_perbaikan_status_log` (status, petugas, waktu) dan ditampilkan sebagai **timeline** di detail tiket & portal pelanggan. `Siap Diambil` ≠ `Sudah Diambil`; `Sudah Diambil` mencatat `tanggal_diambil` dan petugas.
5. **Notifikasi:** pada status `Siap Diambil` tampil tombol **Kirim WhatsApp** (wa.me, nomor ternormalisasi, pesan menyebut nomor tiket). Tanpa API/otomatis.
6. **Struk & laporan:** `struk_perbaikan.php` dan laporan servis (+ cetak) menampilkan nomor tiket & status baru. Portal pelanggan hanya menampilkan tiket miliknya.
7. **Garansi servis:** tiket `sudah_diambil` berlaku garansi `garansi_servis_hari` hari (turunan, tampil di Cek Garansi).

## 8. Daftar Task & Estimasi

| ID | Task | Bergantung | Jam |
|---|---|---|---|
| L00 | Backup DB; pra-cek: nilai uang non-numerik (`col NOT REGEXP '^[0-9]+(\.[0-9]+)?$'`), duplikat `no_telp` pasca-normalisasi, barang tanpa `tb_bm_detail`, selisih rumus stok (A3) | — | 1–1,5 |
| **M1 — Keuangan (AR-01), tampil lebih dulu** | | | |
| L01 | `tb_pengaturan`, `config/akun.php`, halaman Pengaturan Keuangan | L00 | 1–1,5 |
| L02 | `vw_jurnal` cabang awal (saldo awal, penjualan+HPP, barang masuk, pengeluaran non-RESTOK, servis lama) | L01 | 3–4 |
| L03 | Jurnal Umum | L02 | 1,5–2 |
| L04 | Kas & Arus Kas (gabungan) | L02 | 3–4 |
| L05 | Laba Rugi + kartu dashboard; hapus opsi RESTOK dari form Pengeluaran | L02 | 3–4 |
| **M2 — Fondasi stok multi-gudang (AR-03)** | | | |
| L10 | Skema 4.2 + seed gudang + migrasi saldo awal (opening) per A3 + laporan selisih | L00 | 2–3 |
| L11 | `config/stok.php` (`stok_ubah` dll.) + uji manual | L10 | 2–3 |
| L12 | Refactor semua jalur stok ke `stok_ubah` (penjualan, barang masuk, retur vendor, servis, master barang) + `stok_barang.php`, `lap_stok.php`, `cetak_stok.php`, dashboard; pembalikan saat hapus/ubah | L11 | 6–8 |
| L13 | Master Gudang; field warna/kapasitas/pakai IMEI/stok minimum di form & daftar barang; filter | L10 | 3–4 |
| **M3 — IMEI, transfer, minimum, laporan (AR-03)** | | | |
| L20 | `tb_unit_serial`, `imei.php` (Luhn, keunikan lintas kolom) | L10 | 2–3 |
| L21 | IMEI di Barang Masuk, Penjualan, Retur vendor | L12, L20 | 4–6 |
| L22 | Transfer Gudang (form, daftar, detail, cetak, batalkan) | L12, L20 | 4–6 |
| L23 | Stok minimum: widget dashboard + penanda | L12 | 1,5–2 |
| L24 | Laporan Stok (per gudang, daftar IMEI, kartu stok, cetak) | L12, L20 | 4–5 |
| **M4 — Servis (AR-04)** | | | |
| L30 | Skema 4.4 + migrasi status lama (A2) + backfill tiket | L00 | 2–3 |
| L31 | Nomor tiket atomik + form penerimaan perangkat | L30 | 3–4 |
| L32 | Diagnosis, estimasi, persetujuan, alur status + log + timeline | L31 | 4–5 |
| L33 | Multi-sparepart, potong stok sekali, pembatalan; cabang `vw_jurnal` servis | L12, L32 | 4,5–5,5 |
| L34 | Tombol WhatsApp, struk, portal, laporan servis | L32 | 3–4 |
| **M5 — Pelanggan, hutang-piutang, garansi, retur (AR-02)** | | | |
| L40 | `normalisasi_telp` + UNIQUE no_telp + Detail Pelanggan | L00 | 3–4 |
| L41 | Tempo & pembayaran (penjualan, barang masuk, `tb_pembayaran`), halaman Piutang & Hutang, cabang VIEW | L02 | 7–9 |
| L42 | Pengingat: lonceng, widget, WhatsApp, umur piutang | L41 | 3–4 |
| L43 | Garansi: Cek Garansi, Klaim Garansi (+ resolusi), garansi servis | L12, L33 | 4–6 |
| L44 | Retur Penjualan (stok, poin, potong piutang), cabang VIEW | L12, L41 | 4–6 |
| L45 | Portal: Tagihan & Garansi Saya | L41, L43 | 1,5–2 |
| **M6 — Penutup** | | | |
| L50 | Finalisasi laporan keuangan (semua cabang VIEW) & verifikasi invariant | semua | 1,5–2 |
| L51 | Data uji (≥ 10 data per form), skenario bagian 9, rapikan UI | semua | 3–4 |

**Total ±85–115 jam** (≈ 11–14 hari kerja 8 jam). Urutan dianjurkan: **M1 → M2 → M3 → M4 → M5 → M6**. M1 dikerjakan awal karena independen dan langsung terlihat; M2 sebelum M3–M5 karena `stok_ubah` menjadi dasar servis, retur, dan transfer. Cabang `vw_jurnal` ditambah di tiap milestone yang menambah jenis transaksi.

### Prioritas bila waktu mepet (urutan pemangkasan)

1. Portal "Tagihan & Garansi Saya" (L45) dan umur piutang (bagian L42).
2. Garansi servis & resolusi *ganti unit* (L43).
3. Cetak transfer dan tab Kartu Stok (L22, L24).
4. IMEI pada Retur vendor (L21).

Jangan dipangkas karena langsung menjawab requirement dosen: Jurnal Umum, Kas & Arus Kas, Laba Rugi, Piutang & Hutang + pengingat, Cek Garansi + Klaim, Retur Penjualan, IMEI/warna/kapasitas, stok minimum, Transfer, Laporan Stok, tiket servis dengan estimasi/sparepart/status/WhatsApp.

## 9. Kriteria Penerimaan & Skenario Uji

**Skenario keuangan** (saldo awal Kas 20.000.000; persediaan awal 0; data bersih): (1) 02/12 Barang masuk tunai 10.000.000 · (2) 03/12 jual HP tunai 3.000.000 (HPP 2.500.000) · (3) 04/12 pengeluaran LOGISTIK 200.000 · (4) 05/12 servis diambil, tagihan 250.000 (HPP sparepart 60.000).

- Laba Rugi: pendapatan 3.250.000 · HPP 2.560.000 · laba kotor 690.000 · beban 200.000 · **laba bersih 490.000**.
- Kas & Arus Kas: saldo 20.000.000 → 10.000.000 → 13.000.000 → 12.800.000 → **13.050.000**; arus: penerimaan pelanggan 3.250.000, pembayaran vendor (10.000.000), beban (200.000), saldo akhir 13.050.000 = baris terakhir tabel.
- Saldo Persediaan 7.440.000. Total debit = total kredit di Jurnal Umum.

**Skenario fitur:**

1. Penjualan tempo 3.000.000, DP 1.000.000, jatuh tempo +14 hari ⇒ piutang sisa 2.000.000 (saldo 1-1400 = 2.000.000). Bayar 1.500.000 pada sisa 1.000.000 **ditolak**. Lonceng muncul H-3; setelah lewat tanggal ⇒ "terlambat". Lunas ⇒ saldo 1-1400 = 0.
2. Barang masuk tempo 5.000.000 ⇒ hutang 5.000.000; bayar 1.000.000 ⇒ sisa 4.000.000 (saldo 2-1000 = sisa).
3. Cek Garansi: HP `masa_garansi_bulan=12` terjual 03/12/2026 ⇒ aktif sampai 03/12/2027; klaim di luar masa **ditolak**; klaim → servis garansi menghasilkan pendapatan Rp0 dan HPP sparepart masuk Beban Garansi.
4. Retur penjualan hari ke-3, layak jual, refund tunai 3.000.000 ⇒ stok +1, poin dikurangi, Laba Rugi: Retur Penjualan 3.000.000 dan HPP dikembalikan 2.500.000. Retur hari ke-8 **ditolak**.
5. IMEI: menerima 2 HP ⇒ 2 unit berbeda; IMEI duplikat (juga IMEI 1 vs IMEI 2) dan IMEI tidak lolos Luhn **ditolak**; menjual HP wajib memilih IMEI; unit terjual tidak bisa dijual/ditransfer lagi.
6. Dua gudang: stok SKU yang sama berbeda per gudang; penjualan mengurangi gudang asal saja; transfer 1 unit memindahkan saldo & lokasi IMEI; total lintas gudang tetap; transfer melebihi stok **ditolak**; stok < minimum memunculkan widget.
7. Servis: tiket baru `SRV-<tahun>-000001` (dua pendaftaran bersamaan tidak menghasilkan nomor sama); tidak bisa → `proses` sebelum estimasi disetujui; ubah estimasi setelah disetujui ⇒ kembali menunggu persetujuan; 2 sparepart ber-qty berbeda mengurangi stok **sekali** saat `siap_diambil` (ubah status berulang tidak mengurangi lagi); pembatalan setelah terpotong mengembalikan stok; tombol WhatsApp berisi no. tiket; `Siap Diambil` ≠ `Sudah Diambil`.
8. Pelanggan login memakai `0812…` maupun `+62812…` sama-sama berhasil dan hanya melihat tiket/tagihan/garansinya.

**Invariant yang dicek (halaman/skrip uji sederhana):**

- I1: total debit = total kredit di `vw_jurnal`.
- I2: saldo akhir ringkasan Arus Kas = saldo baris terakhir Buku Kas.
- I3: saldo 1-1300 (Persediaan) = Σ `stok × harga_beli` seluruh barang (bila penyusutan/koreksi lain tidak ada).
- I4: saldo 1-1400 = Σ sisa piutang; saldo 2-1000 = Σ sisa hutang.
- I5: untuk tiap barang: Σ `tb_stok_gudang.stok` = Σ `tb_mutasi_stok.jumlah`; Σ unit IMEI `tersedia` = stok barang `pakai_imei=1`.
- I6: tidak ada kode yang masih menulis/membaca `tb_barang.stok_barang` (cek dengan `grep`).
- I7: Laporan Penjualan, Pengeluaran, Return vendor, dan Perbaikan tetap berfungsi; angka stok sama di halaman stok, laporan, dan dashboard.

## 10. Aturan Kerja untuk Agent

- **Mulai dengan MODE PLAN**: audit repo (terutama semua pemakaian `stok_barang`, `status_perbaikan`, `tb_return`, `tb_pengeluaran`), keluarkan rencana file/migrasi/risiko, lalu **tunggu persetujuan** sebelum mengubah apa pun. Kerjakan per milestone (M1…M6); satu milestone selesai dan teruji sebelum lanjut.
- PHP native + mysqli; **tanpa framework/composer/layanan baru**. Kode baru memakai **prepared statement**, tidak menyalin pola interpolasi `$_POST` ke SQL; operasi tulis dalam transaksi DB; gagal ⇒ rollback penuh; lempar `Exception` dan tampilkan pesan lewat mekanisme sesi yang sudah ada. Hindari `or die(mysqli_error())` pada kode baru.
- Jangan menghapus kolom/tabel lama; jangan membuat IMEI/serial fiktif untuk data lama (input IMEI legacy dilakukan owner lewat hitung fisik).
- Teks UI Bahasa Indonesia; ikuti template header/footer/sidebar/topbar yang ada. Jangan commit `.env`. Uji lokal dengan `docker compose up -d --build`; migrasi harus bisa dijalankan pada database **berisi data**.
- Setelah tiap task: ringkas file yang berubah, query verifikasi, hasil invariant terkait. Tanyakan owner bila ada konflik dengan dokumen ini (terutama A1–A8).

## 11. Di Luar Scope (jangan dikerjakan)

Soft delete & jurnal pembalik/void, tabel akun & UI COA, Buku Besar, Neraca Saldo, tutup periode, backfill jurnal tersimpan, Bank/QRIS, hashing password, pemisahan Produk/Varian, reserved & in-transit, stok opname, cron/WhatsApp API/email, limit & blokir piutang, upload foto/video servis, tanda tangan digital, chat teknisi, jadwal teknisi, payment gateway. *Catatan terpisah:* password plaintext dan endpoint uji (`process/test_password.php`, `process/test_vendor_barang.php`) sebaiknya ditinjau di luar proyek revisi ini.
