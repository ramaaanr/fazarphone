-- M5: Skema 4.1 & 4.3 (idempoten untuk MySQL 8.4)
DROP PROCEDURE IF EXISTS sp_m5_alter;
DELIMITER $$
CREATE PROCEDURE sp_m5_alter()
BEGIN
  IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tb_penjualan' AND COLUMN_NAME = 'metode_bayar') THEN
    ALTER TABLE tb_penjualan
      ADD metode_bayar ENUM('tunai','tempo') NOT NULL DEFAULT 'tunai',
      ADD jatuh_tempo DATE NULL;
  END IF;

  IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tb_barang_masuk' AND COLUMN_NAME = 'metode_bayar') THEN
    ALTER TABLE tb_barang_masuk
      ADD metode_bayar ENUM('tunai','tempo') NOT NULL DEFAULT 'tunai',
      ADD jatuh_tempo DATE NULL;
  END IF;

  IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tb_return' AND COLUMN_NAME = 'nilai_return') THEN
    ALTER TABLE tb_return ADD nilai_return DECIMAL(15,2) NOT NULL DEFAULT 0;
  END IF;

  UPDATE tb_pelanggan
  SET no_telp = CASE
    WHEN REGEXP_REPLACE(no_telp, '[^0-9]', '') LIKE '0%' THEN CONCAT('62', SUBSTRING(REGEXP_REPLACE(no_telp, '[^0-9]', ''), 2))
    ELSE REGEXP_REPLACE(no_telp, '[^0-9]', '')
  END
  WHERE no_telp IS NOT NULL AND no_telp <> '';

  IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tb_pelanggan' AND INDEX_NAME = 'uq_pelanggan_telp') THEN
    ALTER TABLE tb_pelanggan ADD UNIQUE KEY uq_pelanggan_telp (no_telp);
  END IF;
END$$
DELIMITER ;
CALL sp_m5_alter();
DROP PROCEDURE IF EXISTS sp_m5_alter;

CREATE TABLE IF NOT EXISTS tb_pembayaran (
  id_pembayaran INT AUTO_INCREMENT PRIMARY KEY,
  jenis ENUM('piutang','hutang') NOT NULL,
  id_sumber INT NOT NULL,
  tanggal DATE NOT NULL,
  jumlah DECIMAL(15,2) NOT NULL,
  catatan VARCHAR(255) NULL,
  ref_retur_id INT NULL,
  id_karyawan INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_pb (jenis, id_sumber),
  CONSTRAINT ck_pb CHECK (jumlah > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tb_klaim_garansi (
  id_klaim INT AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(20) NOT NULL UNIQUE,
  id_penjualan INT NOT NULL,
  id_unit INT NULL,
  tanggal_klaim DATE NOT NULL,
  keluhan TEXT NOT NULL,
  status ENUM('diajukan','diproses','selesai','ditolak') NOT NULL DEFAULT 'diajukan',
  resolusi ENUM('servis','ganti_unit','refund','ditolak') NULL,
  id_barang_pengganti INT NULL,
  id_unit_pengganti INT NULL,
  catatan VARCHAR(255) NULL,
  id_karyawan INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_kg_p FOREIGN KEY (id_penjualan) REFERENCES tb_penjualan(id_penjualan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tb_retur_penjualan (
  id_retur_penjualan INT AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(20) NOT NULL UNIQUE,
  id_penjualan INT NOT NULL,
  tanggal DATE NOT NULL,
  jumlah INT NOT NULL,
  alasan ENUM('cacat','tidak_sesuai','salah_beli','lainnya') NOT NULL,
  keterangan VARCHAR(255) NULL,
  layak_jual TINYINT(1) NOT NULL DEFAULT 0,
  nilai_retur DECIMAL(15,2) NOT NULL,
  potong_piutang DECIMAL(15,2) NOT NULL DEFAULT 0,
  poin_dikurangi INT NOT NULL DEFAULT 0,
  id_gudang INT NOT NULL,
  id_klaim_garansi INT NULL,
  id_karyawan INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_rtj (id_penjualan),
  CONSTRAINT fk_rtj_p FOREIGN KEY (id_penjualan) REFERENCES tb_penjualan(id_penjualan),
  CONSTRAINT ck_rtj CHECK (jumlah > 0 AND nilai_retur >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
