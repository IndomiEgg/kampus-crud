-- 01_schema.sql : membuat database dan tabel (TANPA index tambahan dulu)
CREATE DATABASE IF NOT EXISTS kampus_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kampus_db;

DROP TABLE IF EXISTS mahasiswa;
CREATE TABLE mahasiswa (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nim           VARCHAR(12)  NOT NULL,
  nama          VARCHAR(100) NOT NULL,
  email         VARCHAR(120) NOT NULL,
  jurusan       VARCHAR(50)  NOT NULL,
  angkatan      SMALLINT UNSIGNED NOT NULL,
  ipk           DECIMAL(3,2) NOT NULL,
  jenis_kelamin ENUM('L','P') NOT NULL,
  kota          VARCHAR(50)  NOT NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB;
