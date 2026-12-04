-- M4 T4.1: Skema 4.4 Servis (idempoten untuk MySQL 8.4)
CREATE TABLE IF NOT EXISTS tb_counter (
  nama VARCHAR(30) NOT NULL,
  tahun INT NOT NULL,
  nilai INT NOT NULL DEFAULT 0,
  PRIMARY KEY (nama, tahun)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP PROCEDURE IF EXISTS sp_m4_alter;
DELIMITER $$
CREATE PROCEDURE sp_m4_alter()
BEGIN
  IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tb_perbaikan' AND COLUMN_NAME = 'no_tiket') THEN
    ALTER TABLE tb_perbaikan
      ADD no_tiket VARCHAR(20) NULL,
      ADD imei VARCHAR(20) NULL,
      ADD serial_number VARCHAR(50) NULL,
      ADD keluhan TEXT NULL,
      ADD kondisi_fisik VARCHAR(255) NULL,
      ADD kelengkapan VARCHAR(255) NULL,
      ADD diagnosis TEXT NULL,
      ADD estimasi_jasa DECIMAL(12,2) NOT NULL DEFAULT 0,
      ADD keputusan_estimasi ENUM('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
      ADD tanggal_keputusan DATETIME NULL,
      ADD tanggal_diambil DATE NULL,
      ADD stok_terpotong TINYINT(1) NOT NULL DEFAULT 0,
      ADD id_klaim_garansi INT NULL,
      ADD UNIQUE KEY uq_tiket (no_tiket);

    ALTER TABLE tb_perbaikan MODIFY status_perbaikan
      ENUM('belum','selesai','diterima','diagnosis','menunggu_persetujuan','proses','siap_diambil','sudah_diambil','dibatalkan')
      COLLATE utf8mb4_unicode_ci DEFAULT 'diterima';

    UPDATE tb_perbaikan SET status_perbaikan = 'proses' WHERE status_perbaikan = 'belum';
    UPDATE tb_perbaikan SET status_perbaikan = 'sudah_diambil', tanggal_diambil = tanggal WHERE status_perbaikan = 'selesai' AND tanggal_diambil IS NULL;

    ALTER TABLE tb_perbaikan MODIFY status_perbaikan
      ENUM('diterima','diagnosis','menunggu_persetujuan','proses','siap_diambil','sudah_diambil','dibatalkan')
      COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'diterima';

    UPDATE tb_perbaikan SET no_tiket = CONCAT('SRV-', YEAR(tanggal), '-', LPAD(id_perbaikan, 6, '0')) WHERE no_tiket IS NULL;
    ALTER TABLE tb_perbaikan MODIFY no_tiket VARCHAR(20) NOT NULL;
  END IF;
END$$
DELIMITER ;
CALL sp_m4_alter();
DROP PROCEDURE IF EXISTS sp_m4_alter;

CREATE TABLE IF NOT EXISTS tb_perbaikan_sparepart (
  id INT AUTO_INCREMENT PRIMARY KEY,
  id_perbaikan INT NOT NULL,
  id_barang INT NULL,
  nama_sparepart VARCHAR(100) NOT NULL,
  jumlah INT NOT NULL,
  harga_satuan DECIMAL(12,2) NOT NULL DEFAULT 0,
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
  id_gudang INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_ps_p FOREIGN KEY (id_perbaikan) REFERENCES tb_perbaikan(id_perbaikan),
  CONSTRAINT ck_ps CHECK (jumlah > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tb_perbaikan_status_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  id_perbaikan INT NOT NULL,
  status VARCHAR(30) NOT NULL,
  id_karyawan INT NOT NULL,
  waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  catatan VARCHAR(255) NULL,
  KEY idx_log (id_perbaikan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
