-- 03_indexes.sql : membuat index (dijalankan SETELAH data masuk agar insert cepat)
USE kampus_db;

ALTER TABLE mahasiswa
  ADD UNIQUE INDEX uq_nim (nim),                         -- cari / validasi NIM
  ADD UNIQUE INDEX uq_email (email),                     -- validasi email unik
  ADD INDEX idx_nama (nama),                             -- cari nama (LIKE 'abc%')
  ADD INDEX idx_jurusan_angkatan (jurusan, angkatan),    -- filter jurusan + angkatan
  ADD INDEX idx_angkatan (angkatan),                     -- filter angkatan saja
  ADD INDEX idx_kota (kota);                             -- filter kota

SHOW INDEX FROM mahasiswa;
