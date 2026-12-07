<?php
session_start();

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $file = __DIR__ . '/config.php';
    if (!file_exists($file)) die('config.php belum ada. Salin config.example.php menjadi config.php.');
    $c = require $file;
    $dsn = "mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset=utf8mb4";
    try {
        $pdo = new PDO($dsn, $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    } catch (PDOException $e) {
        die('Gagal terhubung ke database: ' . htmlspecialchars($e->getMessage()));
    }
    return $pdo;
}

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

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

const JURUSAN = ['Teknik Informatika','Sistem Informasi','Teknik Elektro','Manajemen',
                 'Akuntansi','Hukum','Kedokteran','Ilmu Komunikasi'];

function header_html(string $judul): void { ?>
<!doctype html><html lang="id"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul) ?> · Data Mahasiswa</title>
<link rel="stylesheet" href="style.css"></head><body>
<header class="top"><a href="index.php" class="brand">Data Mahasiswa</a>
<a href="form.php" class="btn">Tambah mahasiswa</a></header><main>
<?php if ($m = flash()): ?><p class="flash"><?= e($m) ?></p><?php endif;
}
function footer_html(): void { echo '</main></body></html>'; }
