-- M1 T1.2: SQL VIEW vw_jurnal (cabang awal)
CREATE OR REPLACE VIEW vw_jurnal AS
-- 1a. Saldo Awal Kas (Dr 1-1100)
SELECT
  STR_TO_DATE((SELECT nilai FROM tb_pengaturan WHERE kunci = 'tanggal_saldo_awal'), '%Y-%m-%d') AS tanggal,
  _utf8mb4'SALDO-AWAL' COLLATE utf8mb4_unicode_ci AS bukti,
  _utf8mb4'saldo_awal' COLLATE utf8mb4_unicode_ci AS sumber_tipe,
  0 AS sumber_id,
  _utf8mb4'Saldo Awal Kas' COLLATE utf8mb4_unicode_ci AS keterangan,
  _utf8mb4'1-1100' COLLATE utf8mb4_unicode_ci AS kode_akun,
  CAST((SELECT nilai FROM tb_pengaturan WHERE kunci = 'saldo_awal_kas') AS DECIMAL(15,2)) AS debit,
  CAST(0 AS DECIMAL(15,2)) AS kredit,
  _utf8mb4'saldo_awal' COLLATE utf8mb4_unicode_ci AS kategori_arus
WHERE CAST((SELECT nilai FROM tb_pengaturan WHERE kunci = 'saldo_awal_kas') AS DECIMAL(15,2)) > 0

UNION ALL
-- 1b. Saldo Awal Persediaan (Dr 1-1300)
SELECT
  STR_TO_DATE((SELECT nilai FROM tb_pengaturan WHERE kunci = 'tanggal_saldo_awal'), '%Y-%m-%d'),
  _utf8mb4'SALDO-AWAL' COLLATE utf8mb4_unicode_ci,
  _utf8mb4'saldo_awal' COLLATE utf8mb4_unicode_ci,
  0,
  _utf8mb4'Saldo Awal Persediaan' COLLATE utf8mb4_unicode_ci,
  _utf8mb4'1-1300' COLLATE utf8mb4_unicode_ci,
  CAST((SELECT nilai FROM tb_pengaturan WHERE kunci = 'saldo_awal_persediaan') AS DECIMAL(15,2)),
  CAST(0 AS DECIMAL(15,2)),
  NULL
WHERE CAST((SELECT nilai FROM tb_pengaturan WHERE kunci = 'saldo_awal_persediaan') AS DECIMAL(15,2)) > 0

UNION ALL
-- 1c. Modal & Saldo Awal (Cr 3-1000)
SELECT
  STR_TO_DATE((SELECT nilai FROM tb_pengaturan WHERE kunci = 'tanggal_saldo_awal'), '%Y-%m-%d'),
  _utf8mb4'SALDO-AWAL' COLLATE utf8mb4_unicode_ci,
  _utf8mb4'saldo_awal' COLLATE utf8mb4_unicode_ci,
  0,
  _utf8mb4'Modal & Saldo Awal' COLLATE utf8mb4_unicode_ci,
  _utf8mb4'3-1000' COLLATE utf8mb4_unicode_ci,
  CAST(0 AS DECIMAL(15,2)),
  CAST((SELECT nilai FROM tb_pengaturan WHERE kunci = 'saldo_awal_kas') AS DECIMAL(15,2))
    + CAST((SELECT nilai FROM tb_pengaturan WHERE kunci = 'saldo_awal_persediaan') AS DECIMAL(15,2)),
  NULL
WHERE (CAST((SELECT nilai FROM tb_pengaturan WHERE kunci = 'saldo_awal_kas') AS DECIMAL(15,2))
     + CAST((SELECT nilai FROM tb_pengaturan WHERE kunci = 'saldo_awal_persediaan') AS DECIMAL(15,2))) > 0

UNION ALL
-- 2a. Penjualan (Dr 1-1100)
SELECT
  p.tanggal,
  CONVERT(p.kode_transaksi USING utf8mb4) COLLATE utf8mb4_unicode_ci,
  _utf8mb4'penjualan' COLLATE utf8mb4_unicode_ci,
  p.id_penjualan,
  CONVERT(CONCAT('Penjualan ', p.kode_transaksi) USING utf8mb4) COLLATE utf8mb4_unicode_ci,
  _utf8mb4'1-1100' COLLATE utf8mb4_unicode_ci,
  CAST(p.total_bayar AS DECIMAL(15,2)),
  CAST(0 AS DECIMAL(15,2)),
  _utf8mb4'penerimaan_pelanggan' COLLATE utf8mb4_unicode_ci
FROM tb_penjualan p

UNION ALL
-- 2b. Penjualan (Cr 4-1000)
SELECT
  p.tanggal,
  CONVERT(p.kode_transaksi USING utf8mb4) COLLATE utf8mb4_unicode_ci,
  _utf8mb4'penjualan' COLLATE utf8mb4_unicode_ci,
  p.id_penjualan,
  CONVERT(CONCAT('Penjualan ', p.kode_transaksi) USING utf8mb4) COLLATE utf8mb4_unicode_ci,
  _utf8mb4'4-1000' COLLATE utf8mb4_unicode_ci,
  CAST(0 AS DECIMAL(15,2)),
  CAST(p.total_bayar AS DECIMAL(15,2)),
  NULL
FROM tb_penjualan p

UNION ALL
-- 3a. HPP Penjualan (Dr 5-1000)
SELECT
  p.tanggal,
  CONVERT(p.kode_transaksi USING utf8mb4) COLLATE utf8mb4_unicode_ci,
  _utf8mb4'penjualan' COLLATE utf8mb4_unicode_ci,
  p.id_penjualan,
  CONVERT(CONCAT('HPP ', p.kode_transaksi) USING utf8mb4) COLLATE utf8mb4_unicode_ci,
  _utf8mb4'5-1000' COLLATE utf8mb4_unicode_ci,
  CAST(b.harga_beli AS DECIMAL(15,2)) * p.stok_dijual,
  CAST(0 AS DECIMAL(15,2)),
  NULL
FROM tb_penjualan p
JOIN tb_barang b ON b.id_barang = p.id_barang

UNION ALL
-- 3b. HPP Penjualan (Cr 1-1300)
SELECT
  p.tanggal,
  CONVERT(p.kode_transaksi USING utf8mb4) COLLATE utf8mb4_unicode_ci,
  _utf8mb4'penjualan' COLLATE utf8mb4_unicode_ci,
  p.id_penjualan,
  CONVERT(CONCAT('HPP ', p.kode_transaksi) USING utf8mb4) COLLATE utf8mb4_unicode_ci,
  _utf8mb4'1-1300' COLLATE utf8mb4_unicode_ci,
  CAST(0 AS DECIMAL(15,2)),
  CAST(b.harga_beli AS DECIMAL(15,2)) * p.stok_dijual,
  NULL
FROM tb_penjualan p
JOIN tb_barang b ON b.id_barang = p.id_barang

UNION ALL
-- 4a. Barang Masuk (Dr 1-1300)
SELECT
  bm.tanggal,
  CONVERT(bm.bm_kode USING utf8mb4) COLLATE utf8mb4_unicode_ci,
  _utf8mb4'barang_masuk' COLLATE utf8mb4_unicode_ci,
  bm.id_barang_masuk,
  CONVERT(CONCAT('Barang Masuk ', bm.bm_kode) USING utf8mb4) COLLATE utf8mb4_unicode_ci,
  _utf8mb4'1-1300' COLLATE utf8mb4_unicode_ci,
  CAST(bm.total_harga AS DECIMAL(15,2)),
  CAST(0 AS DECIMAL(15,2)),
  NULL
FROM tb_barang_masuk bm

UNION ALL
-- 4b. Barang Masuk (Cr 1-1100)
SELECT
  bm.tanggal,
  CONVERT(bm.bm_kode USING utf8mb4) COLLATE utf8mb4_unicode_ci,
  _utf8mb4'barang_masuk' COLLATE utf8mb4_unicode_ci,
  bm.id_barang_masuk,
  CONVERT(CONCAT('Barang Masuk ', bm.bm_kode) USING utf8mb4) COLLATE utf8mb4_unicode_ci,
  _utf8mb4'1-1100' COLLATE utf8mb4_unicode_ci,
  CAST(0 AS DECIMAL(15,2)),
  CAST(bm.total_harga AS DECIMAL(15,2)),
  _utf8mb4'pembayaran_vendor' COLLATE utf8mb4_unicode_ci
FROM tb_barang_masuk bm

UNION ALL
-- 5a. Pengeluaran non-RESTOK (Dr Beban)
SELECT
  pg.tanggal,
  CONVERT(CONCAT('PG-', LPAD(pg.id_pengeluaran, 5, '0')) USING utf8mb4) COLLATE utf8mb4_unicode_ci,
  _utf8mb4'pengeluaran' COLLATE utf8mb4_unicode_ci,
  pg.id_pengeluaran,
  CONVERT(CONCAT(pg.keperluan, ': ', COALESCE(pg.deskripsi, '')) USING utf8mb4) COLLATE utf8mb4_unicode_ci,
  CASE pg.keperluan
    WHEN 'LOGISTIK' THEN _utf8mb4'6-1000'
    WHEN 'AKOMODASI' THEN _utf8mb4'6-2000'
    WHEN 'SPAREPART' THEN _utf8mb4'6-3000'
    ELSE _utf8mb4'6-9000'
  END COLLATE utf8mb4_unicode_ci,
  CAST(pg.total_pengeluaran AS DECIMAL(15,2)),
  CAST(0 AS DECIMAL(15,2)),
  NULL
FROM tb_pengeluaran pg
WHERE pg.keperluan <> 'RESTOK'

UNION ALL
-- 5b. Pengeluaran non-RESTOK (Cr 1-1100)
SELECT
  pg.tanggal,
  CONVERT(CONCAT('PG-', LPAD(pg.id_pengeluaran, 5, '0')) USING utf8mb4) COLLATE utf8mb4_unicode_ci,
  _utf8mb4'pengeluaran' COLLATE utf8mb4_unicode_ci,
  pg.id_pengeluaran,
  CONVERT(CONCAT(pg.keperluan, ': ', COALESCE(pg.deskripsi, '')) USING utf8mb4) COLLATE utf8mb4_unicode_ci,
  _utf8mb4'1-1100' COLLATE utf8mb4_unicode_ci,
  CAST(0 AS DECIMAL(15,2)),
  CAST(pg.total_pengeluaran AS DECIMAL(15,2)),
  _utf8mb4'pembayaran_beban' COLLATE utf8mb4_unicode_ci
FROM tb_pengeluaran pg
WHERE pg.keperluan <> 'RESTOK'

UNION ALL
-- 6a. Servis lama selesai (Dr 1-1100)
SELECT
  pr.tanggal,
  CONVERT(CONCAT('SRV-', LPAD(pr.id_perbaikan, 5, '0')) USING utf8mb4) COLLATE utf8mb4_unicode_ci,
  _utf8mb4'servis' COLLATE utf8mb4_unicode_ci,
  pr.id_perbaikan,
  CONVERT(CONCAT('Servis ', COALESCE(pr.merk_seri_hp, '')) USING utf8mb4) COLLATE utf8mb4_unicode_ci,
  _utf8mb4'1-1100' COLLATE utf8mb4_unicode_ci,
  CAST(COALESCE(pr.harga_perbaikan, 0) AS DECIMAL(15,2)) + CAST(COALESCE(pr.harga_sparepart, 0) AS DECIMAL(15,2)),
  CAST(0 AS DECIMAL(15,2)),
  _utf8mb4'penerimaan_pelanggan' COLLATE utf8mb4_unicode_ci
FROM tb_perbaikan pr
WHERE pr.status_perbaikan = 'selesai'

UNION ALL
-- 6b. Servis lama selesai (Cr 4-2000)
SELECT
  pr.tanggal,
  CONVERT(CONCAT('SRV-', LPAD(pr.id_perbaikan, 5, '0')) USING utf8mb4) COLLATE utf8mb4_unicode_ci,
  _utf8mb4'servis' COLLATE utf8mb4_unicode_ci,
  pr.id_perbaikan,
  CONVERT(CONCAT('Servis ', COALESCE(pr.merk_seri_hp, '')) USING utf8mb4) COLLATE utf8mb4_unicode_ci,
  _utf8mb4'4-2000' COLLATE utf8mb4_unicode_ci,
  CAST(0 AS DECIMAL(15,2)),
  CAST(COALESCE(pr.harga_perbaikan, 0) AS DECIMAL(15,2)) + CAST(COALESCE(pr.harga_sparepart, 0) AS DECIMAL(15,2)),
  NULL
FROM tb_perbaikan pr
WHERE pr.status_perbaikan = 'selesai';
