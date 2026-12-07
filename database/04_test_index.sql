-- 04_test_index.sql : membuktikan query memakai index
-- Lihat kolom "key" dan "rows" pada hasil EXPLAIN.
USE kampus_db;

EXPLAIN SELECT * FROM mahasiswa WHERE nim = '2019000001';
EXPLAIN SELECT * FROM mahasiswa WHERE nama LIKE 'Andi%' LIMIT 20;
EXPLAIN SELECT * FROM mahasiswa WHERE jurusan = 'Teknik Informatika' AND angkatan = 2022;
EXPLAIN SELECT COUNT(*) FROM mahasiswa WHERE kota = 'Medan';

-- Perbandingan: LIKE '%andi%' (wildcard di depan) TIDAK bisa memakai index -> full scan
EXPLAIN SELECT * FROM mahasiswa WHERE nama LIKE '%andi%' LIMIT 20;
