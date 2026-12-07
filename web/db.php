<?php
session_start();
date_default_timezone_set('Asia/Jakarta');

const JURUSAN = ['Teknik Informatika','Sistem Informasi','Teknik Elektro','Manajemen',
                 'Akuntansi','Hukum','Kedokteran','Ilmu Komunikasi'];
// Index yang boleh dimatikan/dinyalakan dari halaman admin => tabelnya
const INDEXES = ['uq_nim'=>'mahasiswa','uq_email'=>'mahasiswa','idx_nama'=>'mahasiswa',
                 'idx_jurusan_angkatan'=>'mahasiswa','idx_angkatan'=>'mahasiswa','idx_kota'=>'mahasiswa',
                 'idx_jurusan_ipk'=>'mahasiswa','idx_nilai_mhs'=>'nilai','idx_nilai_mk'=>'nilai'];
const BATAS_LAMBAT_MS = 300;

function cfg(?string $k = null) {
    static $c = null;
    if ($c === null) {
        $f = __DIR__ . '/config.php';
        if (!file_exists($f)) die('config.php belum ada. Salin config.example.php menjadi config.php.');
        $c = require $f;
    }
    return $k ? ($c[$k] ?? null) : $c;
}

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $c = cfg();
    try {
        $pdo = new PDO("mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset=utf8mb4",
            $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                                     PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    } catch (PDOException $e) {
        http_response_code(503);
        die('Gagal terhubung ke database: ' . e($e->getMessage()));
    }
    return $pdo;
}

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function angka($n, int $d = 0): string { return number_format((float)$n, $d, ',', '.'); }

function csrf(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function cek_csrf(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) die('Token tidak valid. Muat ulang halaman.');
}
function flash(?string $msg = null): ?string {
    if ($msg !== null) { $_SESSION['flash'] = $msg; return null; }
    $m = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $m;
}

function is_admin(): bool { return !empty($_SESSION['admin']); }
function wajib_admin(): void {
    if (!is_admin()) { flash('Masukkan PIN admin dulu untuk mengubah data.'); header('Location: index.php#admin'); exit; }
}

/** Jalankan $fn, ukur waktunya, simpan ke latency_log. Waktu terakhir ada di $GLOBALS['last_ms']. */
function ukur(string $fitur, string $aksi, callable $fn, string $ket = '', float $batas = BATAS_LAMBAT_MS) {
    $t = microtime(true); $err = null; $hasil = null;
    try { $hasil = $fn(); } catch (Throwable $x) { $err = $x; }
    $ms = (microtime(true) - $t) * 1000;
    $status = $err ? 'gagal' : ($ms > $batas ? 'lambat' : 'ok');
    try {
        db()->prepare('INSERT INTO latency_log (fitur, aksi, durasi_ms, status, keterangan) VALUES (?,?,?,?,?)')
            ->execute([$fitur, $aksi, round($ms, 2), $status, substr($err ? $err->getMessage() : $ket, 0, 255)]);
        if (mt_rand(1, 200) === 1) db()->exec('DELETE FROM latency_log WHERE created_at < NOW() - INTERVAL 30 DAY');
    } catch (Throwable $x) { /* log gagal tidak boleh menggagalkan fitur */ }
    $GLOBALS['last_ms'] = round($ms, 2);
    if ($err) throw $err;
    return $hasil;
}

function header_html(string $judul, string $aktif = ''): void {
    $nav = ['index' => ['index.php', 'Dashboard'], 'data' => ['data.php', 'Data mahasiswa'], 'log' => ['log.php', 'Log latency']]; ?>
<!doctype html><html lang="id"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf" content="<?= csrf() ?>">
<title><?= e($judul) ?> | Monitor Mahasiswa</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Archivo:wght@400;600;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/app.css"></head>
<body data-admin="<?= is_admin() ? '1' : '0' ?>">
<header class="top">
  <a href="index.php" class="brand">Monitor Mahasiswa</a>
  <nav class="nav"><?php foreach ($nav as $k => [$href, $label]): ?>
    <a href="<?= $href ?>" class="<?= $k === $aktif ? 'on' : '' ?>"><?= $label ?></a><?php endforeach; ?></nav>
  <?php if (is_admin()): ?>
    <a href="form.php" class="btn sm">Tambah mahasiswa</a>
    <form method="post" action="admin.php"><input type="hidden" name="csrf" value="<?= csrf() ?>">
      <input type="hidden" name="aksi" value="keluar"><button class="btn sm ghost">Keluar admin</button></form>
  <?php else: ?><a href="index.php#admin" class="btn sm ghost">Masuk admin</a><?php endif; ?>
</header>
<main>
<?php }

function footer_html(): void { ?>
</main>
<div id="toast" role="status" data-msg="<?= e(flash() ?? '') ?>"></div>
<script src="assets/app.js"></script>
</body></html>
<?php }
