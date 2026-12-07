-- 02_seed_100k.sql : mengisi 100.000 data dummy mahasiswa (butuh MySQL 8+)
USE kampus_db;
SET SESSION cte_max_recursion_depth = 100001;

INSERT INTO mahasiswa (nim, nama, email, jurusan, angkatan, ipk, jenis_kelamin, kota)
WITH RECURSIVE seq(n) AS (
  SELECT 1 UNION ALL SELECT n + 1 FROM seq WHERE n < 100000
)
SELECT
  CONCAT(2018 + (n % 7), LPAD(n, 6, '0')),
  CONCAT(
    ELT(1 + (n % 20), 'Andi','Budi','Citra','Dewi','Eka','Fajar','Gita','Hendra','Indah','Joko',
                      'Kevin','Lestari','Maya','Nanda','Putri','Rizki','Sari','Taufik','Utami','Yoga'),
    ' ',
    ELT(1 + ((n DIV 20) % 20), 'Saputra','Siregar','Nasution','Lubis','Harahap','Wijaya','Pratama','Hasibuan','Simanjuntak','Ginting',
                               'Sembiring','Tarigan','Situmorang','Kurniawan','Santoso','Hidayat','Purba','Sinaga','Rahman','Putri')
  ),
  CONCAT('mhs', n, '@kampus.ac.id'),
  ELT(1 + (n % 8), 'Teknik Informatika','Sistem Informasi','Teknik Elektro','Manajemen',
                   'Akuntansi','Hukum','Kedokteran','Ilmu Komunikasi'),
  2018 + (n % 7),
  ROUND(2.00 + RAND(n) * 2.00, 2),
  IF(n % 2 = 0, 'L', 'P'),
  ELT(1 + (n % 10), 'Medan','Jakarta','Bandung','Surabaya','Yogyakarta',
                    'Pematangsiantar','Binjai','Padang','Pekanbaru','Palembang')
FROM seq;

SELECT COUNT(*) AS total_data FROM mahasiswa;
