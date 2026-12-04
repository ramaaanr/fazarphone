-- M6: Finalisasi vw_jurnal (seluruh cabang AR-01, AR-02, AR-04)
CREATE OR REPLACE VIEW vw_jurnal AS
-- 1. Saldo Awal
SELECT STR_TO_DATE((SELECT nilai FROM tb_pengaturan WHERE kunci='tanggal_saldo_awal'), '%Y-%m-%d') AS tanggal,
  _utf8mb4'SALDO-AWAL' COLLATE utf8mb4_unicode_ci AS bukti,
  _utf8mb4'saldo_awal' COLLATE utf8mb4_unicode_ci AS sumber_tipe, 0 AS sumber_id,
  _utf8mb4'Saldo Awal Kas' COLLATE utf8mb4_unicode_ci AS keterangan,
  _utf8mb4'1-1100' COLLATE utf8mb4_unicode_ci AS kode_akun,
  CAST((SELECT nilai FROM tb_pengaturan WHERE kunci='saldo_awal_kas') AS DECIMAL(15,2)) AS debit,
  CAST(0 AS DECIMAL(15,2)) AS kredit, _utf8mb4'saldo_awal' COLLATE utf8mb4_unicode_ci AS kategori_arus
WHERE CAST((SELECT nilai FROM tb_pengaturan WHERE kunci='saldo_awal_kas') AS DECIMAL(15,2)) > 0
UNION ALL
SELECT STR_TO_DATE((SELECT nilai FROM tb_pengaturan WHERE kunci='tanggal_saldo_awal'), '%Y-%m-%d'),
  _utf8mb4'SALDO-AWAL' COLLATE utf8mb4_unicode_ci, _utf8mb4'saldo_awal' COLLATE utf8mb4_unicode_ci, 0,
  _utf8mb4'Saldo Awal Persediaan' COLLATE utf8mb4_unicode_ci, _utf8mb4'1-1300' COLLATE utf8mb4_unicode_ci,
  CAST((SELECT nilai FROM tb_pengaturan WHERE kunci='saldo_awal_persediaan') AS DECIMAL(15,2)), CAST(0 AS DECIMAL(15,2)), NULL
WHERE CAST((SELECT nilai FROM tb_pengaturan WHERE kunci='saldo_awal_persediaan') AS DECIMAL(15,2)) > 0
UNION ALL
SELECT STR_TO_DATE((SELECT nilai FROM tb_pengaturan WHERE kunci='tanggal_saldo_awal'), '%Y-%m-%d'),
  _utf8mb4'SALDO-AWAL' COLLATE utf8mb4_unicode_ci, _utf8mb4'saldo_awal' COLLATE utf8mb4_unicode_ci, 0,
  _utf8mb4'Modal & Saldo Awal' COLLATE utf8mb4_unicode_ci, _utf8mb4'3-1000' COLLATE utf8mb4_unicode_ci,
  CAST(0 AS DECIMAL(15,2)),
  CAST((SELECT nilai FROM tb_pengaturan WHERE kunci='saldo_awal_kas') AS DECIMAL(15,2)) + CAST((SELECT nilai FROM tb_pengaturan WHERE kunci='saldo_awal_persediaan') AS DECIMAL(15,2)), NULL
WHERE (CAST((SELECT nilai FROM tb_pengaturan WHERE kunci='saldo_awal_kas') AS DECIMAL(15,2)) + CAST((SELECT nilai FROM tb_pengaturan WHERE kunci='saldo_awal_persediaan') AS DECIMAL(15,2))) > 0

-- 2. Penjualan & HPP
UNION ALL
SELECT p.tanggal, CONVERT(p.kode_transaksi USING utf8mb4) COLLATE utf8mb4_unicode_ci, _utf8mb4'penjualan' COLLATE utf8mb4_unicode_ci, p.id_penjualan,
  CONVERT(CONCAT('Penjualan ', p.kode_transaksi) USING utf8mb4) COLLATE utf8mb4_unicode_ci,
  IF(p.metode_bayar='tempo', _utf8mb4'1-1400', _utf8mb4'1-1100') COLLATE utf8mb4_unicode_ci,
  CAST(p.total_bayar AS DECIMAL(15,2)), CAST(0 AS DECIMAL(15,2)),
  IF(p.metode_bayar='tempo', NULL, _utf8mb4'penerimaan_pelanggan' COLLATE utf8mb4_unicode_ci)
FROM tb_penjualan p
UNION ALL
SELECT p.tanggal, CONVERT(p.kode_transaksi USING utf8mb4) COLLATE utf8mb4_unicode_ci, _utf8mb4'penjualan' COLLATE utf8mb4_unicode_ci, p.id_penjualan,
  CONVERT(CONCAT('Penjualan ', p.kode_transaksi) USING utf8mb4) COLLATE utf8mb4_unicode_ci,
  _utf8mb4'4-1000' COLLATE utf8mb4_unicode_ci, CAST(0 AS DECIMAL(15,2)), CAST(p.total_bayar AS DECIMAL(15,2)), NULL
FROM tb_penjualan p
UNION ALL
SELECT p.tanggal, CONVERT(p.kode_transaksi USING utf8mb4) COLLATE utf8mb4_unicode_ci, _utf8mb4'penjualan' COLLATE utf8mb4_unicode_ci, p.id_penjualan,
  CONVERT(CONCAT('HPP ', p.kode_transaksi) USING utf8mb4) COLLATE utf8mb4_unicode_ci,
  _utf8mb4'5-1000' COLLATE utf8mb4_unicode_ci, CAST(b.harga_beli AS DECIMAL(15,2)) * p.stok_dijual, CAST(0 AS DECIMAL(15,2)), NULL
FROM tb_penjualan p JOIN tb_barang b ON b.id_barang = p.id_barang
UNION ALL
SELECT p.tanggal, CONVERT(p.kode_transaksi USING utf8mb4) COLLATE utf8mb4_unicode_ci, _utf8mb4'penjualan' COLLATE utf8mb4_unicode_ci, p.id_penjualan,
  CONVERT(CONCAT('HPP ', p.kode_transaksi) USING utf8mb4) COLLATE utf8mb4_unicode_ci,
  _utf8mb4'1-1300' COLLATE utf8mb4_unicode_ci, CAST(0 AS DECIMAL(15,2)), CAST(b.harga_beli AS DECIMAL(15,2)) * p.stok_dijual, NULL
FROM tb_penjualan p JOIN tb_barang b ON b.id_barang = p.id_barang

-- 3. Barang Masuk
UNION ALL
SELECT bm.tanggal, CONVERT(bm.bm_kode USING utf8mb4) COLLATE utf8mb4_unicode_ci, _utf8mb4'barang_masuk' COLLATE utf8mb4_unicode_ci, bm.id_barang_masuk,
  CONVERT(CONCAT('Barang Masuk ', bm.bm_kode) USING utf8mb4) COLLATE utf8mb4_unicode_ci,
  _utf8mb4'1-1300' COLLATE utf8mb4_unicode_ci, CAST(bm.total_harga AS DECIMAL(15,2)), CAST(0 AS DECIMAL(15,2)), NULL
FROM tb_barang_masuk bm
UNION ALL
SELECT bm.tanggal, CONVERT(bm.bm_kode USING utf8mb4) COLLATE utf8mb4_unicode_ci, _utf8mb4'barang_masuk' COLLATE utf8mb4_unicode_ci, bm.id_barang_masuk,
  CONVERT(CONCAT('Barang Masuk ', bm.bm_kode) USING utf8mb4) COLLATE utf8mb4_unicode_ci,
  IF(bm.metode_bayar='tempo', _utf8mb4'2-1000', _utf8mb4'1-1100') COLLATE utf8mb4_unicode_ci,
  CAST(0 AS DECIMAL(15,2)), CAST(bm.total_harga AS DECIMAL(15,2)),
  IF(bm.metode_bayar='tempo', NULL, _utf8mb4'pembayaran_vendor' COLLATE utf8mb4_unicode_ci)
FROM tb_barang_masuk bm

-- 4. Pengeluaran non-RESTOK
UNION ALL
SELECT pg.tanggal, CONVERT(CONCAT('PG-', LPAD(pg.id_pengeluaran, 5, '0')) USING utf8mb4) COLLATE utf8mb4_unicode_ci, _utf8mb4'pengeluaran' COLLATE utf8mb4_unicode_ci, pg.id_pengeluaran,
  CONVERT(CONCAT(pg.keperluan, ': ', COALESCE(pg.deskripsi, '')) USING utf8mb4) COLLATE utf8mb4_unicode_ci,
  CASE pg.keperluan WHEN 'LOGISTIK' THEN _utf8mb4'6-1000' WHEN 'AKOMODASI' THEN _utf8mb4'6-2000' WHEN 'SPAREPART' THEN _utf8mb4'6-3000' ELSE _utf8mb4'6-9000' END COLLATE utf8mb4_unicode_ci,
  CAST(pg.total_pengeluaran AS DECIMAL(15,2)), CAST(0 AS DECIMAL(15,2)), NULL
FROM tb_pengeluaran pg WHERE pg.keperluan <> 'RESTOK'
UNION ALL
SELECT pg.tanggal, CONVERT(CONCAT('PG-', LPAD(pg.id_pengeluaran, 5, '0')) USING utf8mb4) COLLATE utf8mb4_unicode_ci, _utf8mb4'pengeluaran' COLLATE utf8mb4_unicode_ci, pg.id_pengeluaran,
  CONVERT(CONCAT(pg.keperluan, ': ', COALESCE(pg.deskripsi, '')) USING utf8mb4) COLLATE utf8mb4_unicode_ci,
  _utf8mb4'1-1100' COLLATE utf8mb4_unicode_ci, CAST(0 AS DECIMAL(15,2)), CAST(pg.total_pengeluaran AS DECIMAL(15,2)), _utf8mb4'pembayaran_beban' COLLATE utf8mb4_unicode_ci
FROM tb_pengeluaran pg WHERE pg.keperluan <> 'RESTOK'

-- 5. Servis sudah_diambil
UNION ALL
SELECT COALESCE(pr.tanggal_diambil, pr.tanggal), CONVERT(pr.no_tiket USING utf8mb4) COLLATE utf8mb4_unicode_ci, _utf8mb4'servis' COLLATE utf8mb4_unicode_ci, pr.id_perbaikan,
  CONVERT(CONCAT('Servis ', pr.no_tiket) USING utf8mb4) COLLATE utf8mb4_unicode_ci,
  _utf8mb4'1-1100' COLLATE utf8mb4_unicode_ci,
  CAST(COALESCE(pr.harga_perbaikan,0) AS DECIMAL(15,2)) + CAST(COALESCE(pr.harga_sparepart,0) AS DECIMAL(15,2)), CAST(0 AS DECIMAL(15,2)),
  _utf8mb4'penerimaan_pelanggan' COLLATE utf8mb4_unicode_ci
FROM tb_perbaikan pr WHERE pr.status_perbaikan = 'sudah_diambil' AND pr.id_klaim_garansi IS NULL
UNION ALL
SELECT COALESCE(pr.tanggal_diambil, pr.tanggal), CONVERT(pr.no_tiket USING utf8mb4) COLLATE utf8mb4_unicode_ci, _utf8mb4'servis' COLLATE utf8mb4_unicode_ci, pr.id_perbaikan,
  CONVERT(CONCAT('Servis ', pr.no_tiket) USING utf8mb4) COLLATE utf8mb4_unicode_ci,
  _utf8mb4'4-2000' COLLATE utf8mb4_unicode_ci,
  CAST(0 AS DECIMAL(15,2)), CAST(COALESCE(pr.harga_perbaikan,0) AS DECIMAL(15,2)) + CAST(COALESCE(pr.harga_sparepart,0) AS DECIMAL(15,2)), NULL
FROM tb_perbaikan pr WHERE pr.status_perbaikan = 'sudah_diambil' AND pr.id_klaim_garansi IS NULL

-- 6. Pembayaran Piutang & Hutang
UNION ALL
SELECT pb.tanggal, CONVERT(CONCAT('PB-', LPAD(pb.id_pembayaran, 5, '0')) USING utf8mb4) COLLATE utf8mb4_unicode_ci, _utf8mb4'pembayaran' COLLATE utf8mb4_unicode_ci, pb.id_pembayaran,
  CONVERT(COALESCE(pb.catatan, 'Pembayaran Piutang') USING utf8mb4) COLLATE utf8mb4_unicode_ci,
  _utf8mb4'1-1100' COLLATE utf8mb4_unicode_ci, pb.jumlah, CAST(0 AS DECIMAL(15,2)), _utf8mb4'penerimaan_pelanggan' COLLATE utf8mb4_unicode_ci
FROM tb_pembayaran pb WHERE pb.jenis = 'piutang' AND pb.ref_retur_id IS NULL
UNION ALL
SELECT pb.tanggal, CONVERT(CONCAT('PB-', LPAD(pb.id_pembayaran, 5, '0')) USING utf8mb4) COLLATE utf8mb4_unicode_ci, _utf8mb4'pembayaran' COLLATE utf8mb4_unicode_ci, pb.id_pembayaran,
  CONVERT(COALESCE(pb.catatan, 'Pembayaran Piutang') USING utf8mb4) COLLATE utf8mb4_unicode_ci,
  _utf8mb4'1-1400' COLLATE utf8mb4_unicode_ci, CAST(0 AS DECIMAL(15,2)), pb.jumlah, NULL
FROM tb_pembayaran pb WHERE pb.jenis = 'piutang' AND pb.ref_retur_id IS NULL
UNION ALL
SELECT pb.tanggal, CONVERT(CONCAT('PB-', LPAD(pb.id_pembayaran, 5, '0')) USING utf8mb4) COLLATE utf8mb4_unicode_ci, _utf8mb4'pembayaran' COLLATE utf8mb4_unicode_ci, pb.id_pembayaran,
  CONVERT(COALESCE(pb.catatan, 'Pembayaran Hutang') USING utf8mb4) COLLATE utf8mb4_unicode_ci,
  _utf8mb4'2-1000' COLLATE utf8mb4_unicode_ci, pb.jumlah, CAST(0 AS DECIMAL(15,2)), NULL
FROM tb_pembayaran pb WHERE pb.jenis = 'hutang'
UNION ALL
SELECT pb.tanggal, CONVERT(CONCAT('PB-', LPAD(pb.id_pembayaran, 5, '0')) USING utf8mb4) COLLATE utf8mb4_unicode_ci, _utf8mb4'pembayaran' COLLATE utf8mb4_unicode_ci, pb.id_pembayaran,
  CONVERT(COALESCE(pb.catatan, 'Pembayaran Hutang') USING utf8mb4) COLLATE utf8mb4_unicode_ci,
  _utf8mb4'1-1100' COLLATE utf8mb4_unicode_ci, CAST(0 AS DECIMAL(15,2)), pb.jumlah, _utf8mb4'pembayaran_vendor' COLLATE utf8mb4_unicode_ci
FROM tb_pembayaran pb WHERE pb.jenis = 'hutang'

-- 7. Retur Penjualan
UNION ALL
SELECT r.tanggal, CONVERT(r.kode USING utf8mb4) COLLATE utf8mb4_unicode_ci, _utf8mb4'retur_penjualan' COLLATE utf8mb4_unicode_ci, r.id_retur_penjualan,
  CONVERT(CONCAT('Retur ', r.kode) USING utf8mb4) COLLATE utf8mb4_unicode_ci,
  _utf8mb4'4-1100' COLLATE utf8mb4_unicode_ci, r.nilai_retur, CAST(0 AS DECIMAL(15,2)), NULL
FROM tb_retur_penjualan r
UNION ALL
SELECT r.tanggal, CONVERT(r.kode USING utf8mb4) COLLATE utf8mb4_unicode_ci, _utf8mb4'retur_penjualan' COLLATE utf8mb4_unicode_ci, r.id_retur_penjualan,
  CONVERT(CONCAT('Potong Piutang ', r.kode) USING utf8mb4) COLLATE utf8mb4_unicode_ci,
  _utf8mb4'1-1400' COLLATE utf8mb4_unicode_ci, CAST(0 AS DECIMAL(15,2)), r.potong_piutang, NULL
FROM tb_retur_penjualan r WHERE r.potong_piutang > 0
UNION ALL
SELECT r.tanggal, CONVERT(r.kode USING utf8mb4) COLLATE utf8mb4_unicode_ci, _utf8mb4'retur_penjualan' COLLATE utf8mb4_unicode_ci, r.id_retur_penjualan,
  CONVERT(CONCAT('Refund ', r.kode) USING utf8mb4) COLLATE utf8mb4_unicode_ci,
  _utf8mb4'1-1100' COLLATE utf8mb4_unicode_ci, CAST(0 AS DECIMAL(15,2)), (r.nilai_retur - r.potong_piutang), _utf8mb4'refund_pelanggan' COLLATE utf8mb4_unicode_ci
FROM tb_retur_penjualan r WHERE (r.nilai_retur - r.potong_piutang) > 0;
