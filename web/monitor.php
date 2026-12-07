<?php
// Daftar pengujian monitor, kontrol index, statistik, dan tambah data massal.
const NAMA_DEPAN = ['Andi','Budi','Citra','Dewi','Eka','Fajar','Gita','Hendra','Indah','Joko',
                    'Kevin','Lestari','Maya','Nanda','Putri','Rizki','Sari','Taufik','Utami','Yoga'];

function daftar_cek(): array {
    $mx  = max(1, (int)db()->query('SELECT MAX(id) FROM mahasiswa')->fetchColumn());
    $r   = mt_rand(1, 100000);
    $jur = JURUSAN[array_rand(JURUSAN)];
    $mk  = mt_rand(1, 40);
    $kota = ['Medan','Jakarta','Bandung','Surabaya','Yogyakarta','Padang'][mt_rand(0, 5)];
    return [
      ['id'=>'koneksi','nama'=>'Koneksi database','ket'=>'Website bisa terhubung ke MySQL','index'=>null,'batas'=>50,
       'sql'=>'SELECT 1','p'=>[]],
      ['id'=>'ringkasan','nama'=>'Ringkasan dashboard','ket'=>'Total mahasiswa & rata-rata IPK (memang membaca semua data)','index'=>null,'batas'=>1500,
       'sql'=>'SELECT COUNT(*), AVG(ipk) FROM mahasiswa','p'=>[]],
      ['id'=>'nim','nama'=>'Cari dari NIM','ket'=>'Cari 1 mahasiswa, mis. 2019000001','index'=>'uq_nim','batas'=>50,
       'sql'=>'SELECT * FROM mahasiswa WHERE nim = ?','p'=>[(2018 + $r % 7) . str_pad($r, 6, '0', STR_PAD_LEFT)]],
      ['id'=>'nama','nama'=>'Cari awalan nama','ket'=>'20 mahasiswa dengan nama berawalan tertentu','index'=>'idx_nama','batas'=>50,
       'sql'=>'SELECT id, nim, nama FROM mahasiswa WHERE nama LIKE ? LIMIT 20','p'=>[NAMA_DEPAN[array_rand(NAMA_DEPAN)] . '%']],
      ['id'=>'jurang','nama'=>'Filter jurusan + angkatan','ket'=>'Jumlah mahasiswa 1 jurusan di 1 angkatan','index'=>'idx_jurusan_angkatan','batas'=>100,
       'sql'=>'SELECT COUNT(*) FROM mahasiswa WHERE jurusan = ? AND angkatan = ?','p'=>[$jur, mt_rand(2018, 2024)]],
      ['id'=>'angkatan','nama'=>'Statistik per angkatan','ket'=>'Jumlah mahasiswa tiap angkatan','index'=>'idx_angkatan','batas'=>500,
       'sql'=>'SELECT angkatan, COUNT(*) FROM mahasiswa GROUP BY angkatan','p'=>[]],
      ['id'=>'kota','nama'=>'Filter kota','ket'=>'Jumlah mahasiswa dari 1 kota','index'=>'idx_kota','batas'=>100,
       'sql'=>'SELECT COUNT(*) FROM mahasiswa WHERE kota = ?','p'=>[$kota]],
      ['id'=>'terbaru','nama'=>'Daftar terbaru','ket'=>'20 mahasiswa terbaru (halaman Data)','index'=>'PRIMARY','batas'=>50,
       'sql'=>'SELECT id, nim, nama FROM mahasiswa ORDER BY id DESC LIMIT 20','p'=>[]],
      ['id'=>'email','nama'=>'Cek email terpakai','ket'=>'Validasi saat tambah/ubah data','index'=>'uq_email','batas'=>50,
       'sql'=>'SELECT id FROM mahasiswa WHERE email = ?','p'=>["mhs$r@kampus.ac.id"]],
      ['id'=>'topipk','nama'=>'Top 10 IPK per jurusan','ket'=>'Ranking IPK di 1 jurusan','index'=>'idx_jurusan_ipk','batas'=>100,
       'sql'=>'SELECT nim, nama, ipk FROM mahasiswa WHERE jurusan = ? ORDER BY ipk DESC LIMIT 10','p'=>[$jur]],
      ['id'=>'riwayat','nama'=>'Riwayat nilai mahasiswa','ket'=>'JOIN nilai + mata kuliah untuk 1 mahasiswa','index'=>'idx_nilai_mhs','batas'=>50,
       'sql'=>'SELECT mk.kode, mk.nama, n.semester, n.nilai_huruf FROM nilai n JOIN mata_kuliah mk ON mk.id = n.mk_id WHERE n.mahasiswa_id = ? ORDER BY n.semester','p'=>[mt_rand(1, $mx)]],
      ['id'=>'ratamk','nama'=>'Rata-rata nilai mata kuliah','ket'=>'Jumlah peserta & rata-rata 1 mata kuliah','index'=>'idx_nilai_mk','batas'=>100,
       'sql'=>'SELECT COUNT(*), AVG(nilai_angka) FROM nilai WHERE mk_id = ?','p'=>[$mk]],
      ['id'=>'topmk','nama'=>'Top 10 nilai mata kuliah','ket'=>'JOIN nilai + mahasiswa, nilai tertinggi 1 mata kuliah','index'=>'idx_nilai_mk','batas'=>100,
       'sql'=>'SELECT m.nim, m.nama, n.nilai_angka FROM nilai n JOIN mahasiswa m ON m.id = n.mahasiswa_id WHERE n.mk_id = ? ORDER BY n.nilai_angka DESC LIMIT 10','p'=>[$mk]],
    ];
}

function status_index(): array {
    $rows = db()->query("SELECT INDEX_NAME, MAX(IS_VISIBLE) FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('mahasiswa','nilai') GROUP BY INDEX_NAME")->fetchAll(PDO::FETCH_KEY_PAIR);
    return array_map(fn($v) => $v === 'YES', $rows);
}

function jalankan_cek(): array {
    $pdo = db(); $vis = status_index(); $out = [];
    foreach (daftar_cek() as $c) {
        $t = microtime(true); $ex = null; $err = null;
        try {
            $q = $pdo->prepare($c['sql']); $q->execute($c['p']); $q->fetchAll();
            $ms = (microtime(true) - $t) * 1000;
            $status = $ms > $c['batas'] ? 'lambat' : 'normal';
            if ($c['id'] !== 'koneksi') {
                $e = $pdo->prepare('EXPLAIN ' . $c['sql']); $e->execute($c['p']);
                $rows = $e->fetchAll();
                usort($rows, fn($a, $b) => (int)$b['rows'] <=> (int)$a['rows']); // baris paling berat
                $ex = ['type' => $rows[0]['type'], 'key' => $rows[0]['key'], 'rows' => (int)$rows[0]['rows']];
            }
        } catch (Throwable $x) {
            $ms = (microtime(true) - $t) * 1000; $status = 'down'; $err = $x->getMessage();
        }
        $ix = $c['index'];
        $out[] = ['id' => $c['id'], 'nama' => $c['nama'], 'ket' => $c['ket'], 'index' => $ix,
                  'toggle' => $ix && isset(INDEXES[$ix]), 'index_aktif' => $ix ? ($vis[$ix] ?? false) : null,
                  'status' => $status, 'ms' => round($ms, 2), 'explain' => $ex, 'error' => $err];
    }
    return ['waktu' => date('H.i.s'), 'daftar' => $out];
}

function hitung_stats(): array {
    $pdo = db();
    $r = $pdo->query('SELECT COUNT(*) total, AVG(ipk) avg_ipk, MIN(angkatan) a1, MAX(angkatan) a2,
        SUM(ipk < 2.5) i1, SUM(ipk >= 2.5 AND ipk < 3) i2, SUM(ipk >= 3 AND ipk < 3.5) i3, SUM(ipk >= 3.5) i4 FROM mahasiswa')->fetch();
    $log = $pdo->query('SELECT COUNT(*) n, AVG(durasi_ms) rata FROM latency_log WHERE created_at >= NOW() - INTERVAL 1 DAY')->fetch();
    $kv = fn($sql) => array_map(fn($x) => [$x['k'], (int)$x['n']], $pdo->query($sql)->fetchAll());
    return [
        'total' => (int)$r['total'], 'avg_ipk' => round((float)$r['avg_ipk'], 2),
        'angkatan_rentang' => $r['a1'] . '–' . $r['a2'],
        'mk' => (int)$pdo->query('SELECT COUNT(*) FROM mata_kuliah')->fetchColumn(),
        'nilai' => (int)$pdo->query('SELECT COUNT(*) FROM nilai')->fetchColumn(),
        'log_n' => (int)$log['n'], 'log_rata' => round((float)$log['rata'], 2),
        'jurusan' => $kv('SELECT jurusan k, COUNT(*) n FROM mahasiswa GROUP BY jurusan ORDER BY n DESC'),
        'angkatan' => $kv('SELECT angkatan k, COUNT(*) n FROM mahasiswa GROUP BY angkatan ORDER BY angkatan'),
        'kota' => $kv('SELECT kota k, COUNT(*) n FROM mahasiswa GROUP BY kota ORDER BY n DESC LIMIT 5'),
        'ipk' => [['< 2,50', (int)$r['i1']], ['2,50–2,99', (int)$r['i2']], ['3,00–3,49', (int)$r['i3']], ['≥ 3,50', (int)$r['i4']]],
    ];
}

function cache(string $k, int $ttl, callable $fn) {
    $f = sys_get_temp_dir() . "/kampus_$k.json";
    $segar = fn() => is_file($f) && time() - filemtime($f) < $ttl;
    if ($segar()) return json_decode(file_get_contents($f), true);
    $lock = fopen("$f.lock", 'c'); flock($lock, LOCK_EX);   // cegah banyak pengunjung menghitung bersamaan
    clearstatcache(true, $f);
    if (!$segar()) file_put_contents($f, json_encode($fn()));
    flock($lock, LOCK_UN);
    return json_decode(file_get_contents($f), true);
}
function bersihkan_cache(): void { foreach (['cek', 'stats'] as $k) @unlink(sys_get_temp_dir() . "/kampus_$k.json"); }

/** INVISIBLE = optimizer mengabaikan index (instan, tanpa rebuild). Index unik tetap menjaga data tidak dobel. */
function atur_index(array $daftar, bool $nyala): void {
    ukur($nyala ? 'Nyalakan index' : 'Matikan index', 'admin', function () use ($daftar, $nyala) {
        foreach ($daftar as $ix) {
            db()->exec('ALTER TABLE ' . INDEXES[$ix] . " ALTER INDEX $ix " . ($nyala ? 'VISIBLE' : 'INVISIBLE'));
        }
    }, implode(', ', $daftar), 5000);
}

function data_massal(string $val): string {
    $pdo = db();
    $total = (int)$pdo->query('SELECT COUNT(*) FROM mahasiswa')->fetchColumn();
    if ($val === 'reset') {
        if ($total > 100000) {
            return ukur('Reset data ke 100.000', 'admin', function () use ($pdo) {
                $batas = (int)$pdo->query('SELECT id FROM mahasiswa ORDER BY id LIMIT 1 OFFSET 99999')->fetchColumn();
                $pdo->prepare('DELETE FROM nilai WHERE mahasiswa_id > ?')->execute([$batas]);
                $h = $pdo->prepare('DELETE FROM mahasiswa WHERE id > ?'); $h->execute([$batas]);
                return 'Data dikembalikan ke 100.000 mahasiswa (' . angka($h->rowCount()) . ' dihapus).';
            }, 'reset', 600000);
        }
        $n = 100000 - $total;
        if ($n <= 0) return 'Jumlah data sudah 100.000.';
    } else {
        $n = (int)$val;
        if (!in_array($n, [1000, 10000, 100000], true)) throw new InvalidArgumentException('Jumlah tidak valid.');
        $n = min($n, 1000000 - $total);
        if ($n <= 0) return 'Sudah mencapai batas 1.000.000 mahasiswa.';
    }
    return ukur('Tambah data massal', 'admin', function () use ($pdo, $n) {
        $base = (int)$pdo->query('SELECT COALESCE(MAX(id), 0) FROM mahasiswa')->fetchColumn();
        $nd = "'" . implode("','", NAMA_DEPAN) . "'";
        $nb = "'Saputra','Siregar','Nasution','Lubis','Harahap','Wijaya','Pratama','Hasibuan','Simanjuntak','Ginting','Sembiring','Tarigan','Situmorang','Kurniawan','Santoso','Hidayat','Purba','Sinaga','Rahman','Putri'";
        $jr = "'" . implode("','", JURUSAN) . "'";
        $pdo->exec('SET SESSION cte_max_recursion_depth = ' . ($n + 1));
        $pdo->exec("INSERT IGNORE INTO mahasiswa (nim, nama, email, jurusan, angkatan, ipk, jenis_kelamin, kota)
          WITH RECURSIVE s(i) AS (SELECT $base + 1 UNION ALL SELECT i + 1 FROM s WHERE i < $base + $n)
          SELECT CONCAT(2018 + (i % 7), LPAD(i, 7, '0')),
                 CONCAT(ELT(1 + (i % 20), $nd), ' ', ELT(1 + ((i DIV 20) % 20), $nb)),
                 CONCAT('mhs', i, '@kampus.ac.id'), ELT(1 + (i % 8), $jr), 2018 + (i % 7),
                 ROUND(2 + RAND() * 2, 2), IF(i % 2 = 0, 'L', 'P'),
                 ELT(1 + (i % 10), 'Medan','Jakarta','Bandung','Surabaya','Yogyakarta','Pematangsiantar','Binjai','Padang','Pekanbaru','Palembang')
          FROM s");
        $pdo->exec("INSERT INTO nilai (mahasiswa_id, mk_id, semester, nilai_angka, nilai_huruf)
          SELECT mid, mk, sem, na, CASE WHEN na >= 85 THEN 'A' WHEN na >= 70 THEN 'B' WHEN na >= 55 THEN 'C' WHEN na >= 40 THEN 'D' ELSE 'E' END
          FROM (SELECT m.id mid, 1 + ((m.id * 7 + t.k * 13) % 40) mk, 1 + ((m.id + t.k) % 8) sem,
                       ROUND(30 + ((m.id * 37 + t.k * 101) % 7001) / 100, 2) na
                FROM mahasiswa m CROSS JOIN (SELECT 1 k UNION ALL SELECT 2 UNION ALL SELECT 3) t WHERE m.id > $base) x");
        return 'Ditambahkan ' . angka($n) . ' mahasiswa dan ' . angka($n * 3) . ' nilai.';
    }, "+$n mahasiswa", 600000);
}
