-- M2 T2.1: Skema 4.2 Stok Multi-Gudang (idempoten untuk MySQL 8.4)
CREATE TABLE IF NOT EXISTS tb_gudang (
  id_gudang INT AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(20) NOT NULL UNIQUE,
  nama VARCHAR(100) NOT NULL,
  alamat VARCHAR(255) NULL,
  aktif TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO tb_gudang (kode, nama) VALUES ('GDG', 'Gudang Utama'), ('TOKO', 'Toko');

CREATE TABLE IF NOT EXISTS tb_stok_gudang (
  id_barang INT NOT NULL,
  id_gudang INT NOT NULL,
  stok INT NOT NULL DEFAULT 0,
  stok_minimum INT NULL,
  PRIMARY KEY (id_barang, id_gudang),
  CONSTRAINT fk_sg_b FOREIGN KEY (id_barang) REFERENCES tb_barang(id_barang),
  CONSTRAINT fk_sg_g FOREIGN KEY (id_gudang) REFERENCES tb_gudang(id_gudang),
  CONSTRAINT ck_sg CHECK (stok >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tb_mutasi_stok (
  id_mutasi BIGINT AUTO_INCREMENT PRIMARY KEY,
  tanggal DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  id_barang INT NOT NULL,
  id_gudang INT NOT NULL,
  jumlah INT NOT NULL,
  ref_tipe ENUM('opening','barang_masuk','penjualan','retur_vendor','retur_penjualan','servis',
                'transfer_keluar','transfer_masuk','garansi_ganti','koreksi') NOT NULL,
  ref_id INT NULL,
  keterangan VARCHAR(255) NULL,
  id_karyawan INT NULL,
  KEY idx_mut (id_barang, id_gudang),
  KEY idx_ref (ref_tipe, ref_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP PROCEDURE IF EXISTS sp_m2_alter;
DELIMITER $$
CREATE PROCEDURE sp_m2_alter()
BEGIN
  IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tb_barang' AND COLUMN_NAME = 'warna') THEN
    ALTER TABLE tb_barang
      ADD warna VARCHAR(30) NULL,
      ADD kapasitas VARCHAR(30) NULL,
      ADD pakai_imei TINYINT(1) NOT NULL DEFAULT 0,
      ADD masa_garansi_bulan TINYINT UNSIGNED NOT NULL DEFAULT 0;
  END IF;

  IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tb_penjualan' AND COLUMN_NAME = 'id_gudang') THEN
    ALTER TABLE tb_penjualan ADD id_gudang INT NOT NULL DEFAULT 1;
    ALTER TABLE tb_penjualan ADD CONSTRAINT fk_pj_g FOREIGN KEY (id_gudang) REFERENCES tb_gudang(id_gudang);
  END IF;

  IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tb_barang_masuk' AND COLUMN_NAME = 'id_gudang') THEN
    ALTER TABLE tb_barang_masuk ADD id_gudang INT NOT NULL DEFAULT 1;
    ALTER TABLE tb_barang_masuk ADD CONSTRAINT fk_bm_g FOREIGN KEY (id_gudang) REFERENCES tb_gudang(id_gudang);
  END IF;

  IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tb_return' AND COLUMN_NAME = 'id_gudang') THEN
    ALTER TABLE tb_return ADD id_gudang INT NOT NULL DEFAULT 1;
    ALTER TABLE tb_return ADD CONSTRAINT fk_rt_g FOREIGN KEY (id_gudang) REFERENCES tb_gudang(id_gudang);
  END IF;
END$$
DELIMITER ;
CALL sp_m2_alter();
DROP PROCEDURE IF EXISTS sp_m2_alter;

-- Migrasi saldo awal (opening) ke GDG (id_gudang = 1) per rumus A3, hanya jika belum ada mutasi opening
INSERT INTO tb_stok_gudang (id_barang, id_gudang, stok)
SELECT b.id_barang, 1, GREATEST(0, b.stok_barang - COALESCE(p.terjual, 0))
FROM tb_barang b
LEFT JOIN (SELECT id_barang, SUM(stok_dijual) AS terjual FROM tb_penjualan GROUP BY id_barang) p ON p.id_barang = b.id_barang
WHERE NOT EXISTS (SELECT 1 FROM tb_stok_gudang sg WHERE sg.id_barang = b.id_barang AND sg.id_gudang = 1);

INSERT INTO tb_mutasi_stok (id_barang, id_gudang, jumlah, ref_tipe, ref_id, keterangan)
SELECT sg.id_barang, 1, sg.stok, 'opening', sg.id_barang, 'Saldo awal migrasi M2 (rumus A3)'
FROM tb_stok_gudang sg
WHERE sg.id_gudang = 1 AND sg.stok > 0
  AND NOT EXISTS (SELECT 1 FROM tb_mutasi_stok m WHERE m.id_barang = sg.id_barang AND m.id_gudang = 1 AND m.ref_tipe = 'opening');
