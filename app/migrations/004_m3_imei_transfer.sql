-- M3 T3.1 & T3.4: Skema tb_unit_serial, tb_transfer, tb_transfer_detail (idempoten)
CREATE TABLE IF NOT EXISTS tb_unit_serial (
  id_unit INT AUTO_INCREMENT PRIMARY KEY,
  id_barang INT NOT NULL,
  imei VARCHAR(20) NULL,
  imei2 VARCHAR(20) NULL,
  serial_number VARCHAR(50) NULL,
  id_gudang INT NOT NULL,
  status ENUM('tersedia','terjual','diretur_vendor','rusak') NOT NULL DEFAULT 'tersedia',
  id_barang_masuk INT NULL,
  id_penjualan INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_imei (imei),
  UNIQUE KEY uq_imei2 (imei2),
  UNIQUE KEY uq_serial (serial_number),
  KEY idx_unit (id_barang, id_gudang, status),
  CONSTRAINT fk_us_b FOREIGN KEY (id_barang) REFERENCES tb_barang(id_barang),
  CONSTRAINT fk_us_g FOREIGN KEY (id_gudang) REFERENCES tb_gudang(id_gudang)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tb_transfer (
  id_transfer INT AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(20) NOT NULL UNIQUE,
  tanggal DATE NOT NULL,
  id_gudang_asal INT NOT NULL,
  id_gudang_tujuan INT NOT NULL,
  status ENUM('selesai','dibatalkan') NOT NULL DEFAULT 'selesai',
  catatan VARCHAR(255) NULL,
  id_karyawan INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT ck_trf CHECK (id_gudang_asal <> id_gudang_tujuan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tb_transfer_detail (
  id_detail INT AUTO_INCREMENT PRIMARY KEY,
  id_transfer INT NOT NULL,
  id_barang INT NOT NULL,
  jumlah INT NOT NULL,
  id_unit INT NULL,
  CONSTRAINT fk_td_t FOREIGN KEY (id_transfer) REFERENCES tb_transfer(id_transfer),
  CONSTRAINT ck_td CHECK (jumlah > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
