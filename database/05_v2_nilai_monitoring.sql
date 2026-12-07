-- 05_v2_nilai_monitoring.sql : upgrade versi 2
-- Tabel mata_kuliah (40), nilai (3 per mahasiswa = ±300k), latency_log, dan index baru.
-- Tabel mahasiswa & datanya TIDAK diubah. Jalankan sekali saja (scripts/upgrade_v2.sh sudah mengecek).
USE kampus_db;

CREATE TABLE IF NOT EXISTS mata_kuliah (
  id   SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  kode VARCHAR(10) NOT NULL,
  nama VARCHAR(80) NOT NULL,
  sks  TINYINT UNSIGNED NOT NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_kode_mk (kode)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS nilai (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  mahasiswa_id INT UNSIGNED NOT NULL,
  mk_id        SMALLINT UNSIGNED NOT NULL,
  semester     TINYINT UNSIGNED NOT NULL,
  nilai_angka  DECIMAL(5,2) NOT NULL,
  nilai_huruf  CHAR(1) NOT NULL,
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS latency_log (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  fitur       VARCHAR(60) NOT NULL,
  aksi        VARCHAR(10) NOT NULL,
  durasi_ms   DECIMAL(10,2) NOT NULL,
  status      ENUM('ok','lambat','gagal') NOT NULL,
  keterangan  VARCHAR(255) NOT NULL DEFAULT '',
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  INDEX idx_log_waktu (created_at),
  INDEX idx_log_fitur_waktu (fitur, created_at)
) ENGINE=InnoDB;

INSERT INTO mata_kuliah (kode, nama, sks)
WITH RECURSIVE s(i) AS (SELECT 1 UNION ALL SELECT i + 1 FROM s WHERE i < 40)
SELECT CONCAT('MK', LPAD(i, 3, '0')),
  CONCAT(ELT(1 + ((i - 1) % 20), 'Algoritma Pemrograman','Basis Data','Struktur Data','Jaringan Komputer',
    'Sistem Operasi','Kalkulus','Statistika','Pemrograman Web','Kecerdasan Buatan','Rekayasa Perangkat Lunak',
    'Manajemen Proyek','Akuntansi Dasar','Pengantar Hukum','Komunikasi Massa','Anatomi','Ekonomi Mikro',
    'Bahasa Inggris','Pancasila','Kewirausahaan','Metodologi Penelitian'), IF(i > 20, ' II', ' I')),
  2 + (i % 3)
FROM s;

-- 3 nilai per mahasiswa (deterministik, mata kuliah tidak dobel per mahasiswa)
INSERT INTO nilai (mahasiswa_id, mk_id, semester, nilai_angka, nilai_huruf)
SELECT mid, mk, sem, na,
  CASE WHEN na >= 85 THEN 'A' WHEN na >= 70 THEN 'B' WHEN na >= 55 THEN 'C' WHEN na >= 40 THEN 'D' ELSE 'E' END
FROM (
  SELECT m.id AS mid, 1 + ((m.id * 7 + t.k * 13) % 40) AS mk, 1 + ((m.id + t.k) % 8) AS sem,
         ROUND(30 + ((m.id * 37 + t.k * 101) % 7001) / 100, 2) AS na
  FROM mahasiswa m CROSS JOIN (SELECT 1 AS k UNION ALL SELECT 2 UNION ALL SELECT 3) t
) x;

-- Index dibuat setelah data masuk
ALTER TABLE nilai
  ADD INDEX idx_nilai_mhs (mahasiswa_id, semester),   -- riwayat nilai 1 mahasiswa (JOIN)
  ADD INDEX idx_nilai_mk (mk_id, nilai_angka);        -- rata-rata & top nilai per mata kuliah
ALTER TABLE mahasiswa
  ADD INDEX idx_jurusan_ipk (jurusan, ipk);           -- top IPK per jurusan

SELECT (SELECT COUNT(*) FROM mata_kuliah) AS mata_kuliah, (SELECT COUNT(*) FROM nilai) AS nilai;
