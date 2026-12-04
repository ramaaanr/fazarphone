-- M1 T1.1: Tabel pengaturan sistem & keuangan (idempoten)
CREATE TABLE IF NOT EXISTS tb_pengaturan (
  kunci VARCHAR(50) PRIMARY KEY,
  nilai VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO tb_pengaturan (kunci, nilai) VALUES
  ('saldo_awal_kas', '0'),
  ('saldo_awal_persediaan', '0'),
  ('tanggal_saldo_awal', '2026-01-01'),
  ('retur_maks_hari', '7'),
  ('garansi_servis_hari', '30'),
  ('pengingat_hari_sebelum', '3'),
  ('stok_minimum_default', '5');
