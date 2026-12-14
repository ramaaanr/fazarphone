-- M7: append-only audit trail for service ticket operations.
CREATE TABLE IF NOT EXISTS tb_perbaikan_activity_log (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_perbaikan INT NOT NULL,
  id_karyawan INT NOT NULL,
  aksi VARCHAR(50) NOT NULL,
  detail TEXT NULL,
  waktu TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_servis_activity_ticket_time (id_perbaikan, waktu),
  KEY idx_servis_activity_actor (id_karyawan),
  CONSTRAINT fk_servis_activity_ticket
    FOREIGN KEY (id_perbaikan) REFERENCES tb_perbaikan(id_perbaikan)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_servis_activity_actor
    FOREIGN KEY (id_karyawan) REFERENCES tb_karyawan(id_karyawan)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
