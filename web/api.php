<?php
require __DIR__ . '/db.php';
require __DIR__ . '/monitor.php';
header('Content-Type: application/json; charset=utf-8');
function kirim(array $d, int $code = 200): void { http_response_code($code); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }

$a = $_GET['a'] ?? '';
try {
    if ($a === 'monitor') kirim(['cek' => cache('cek', 5, 'jalankan_cek'), 'stats' => cache('stats', 30, 'hitung_stats')]);

    // Semua aksi di bawah ini khusus admin
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') kirim(['error' => 'Aksi tidak dikenal.'], 404);
    if (!is_admin()) kirim(['error' => 'Masukkan PIN admin dulu.'], 403);
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) kirim(['error' => 'Token tidak valid. Muat ulang halaman.'], 400);
    $val = $_POST['val'] ?? '';

    if ($a === 'index') {
        $ix = $_POST['index'] ?? '';
        if (!isset(INDEXES[$ix])) kirim(['error' => 'Index tidak dikenal.'], 400);
        atur_index([$ix], $val === 'on'); bersihkan_cache();
        kirim(['pesan' => "Index $ix " . ($val === 'on' ? 'dinyalakan.' : 'dimatikan.')]);
    }
    if ($a === 'index_all') {
        atur_index(array_keys(INDEXES), $val === 'on'); bersihkan_cache();
        kirim(['pesan' => $val === 'on' ? 'Semua index dinyalakan.' : 'Semua index dimatikan. Coba lihat kolom Waktu.']);
    }
    if ($a === 'bulk') {
        set_time_limit(600);
        $pesan = data_massal($val); bersihkan_cache();
        kirim(['pesan' => $pesan . ' (' . angka($GLOBALS['last_ms'] ?? 0, 0) . ' ms)']);
    }
    kirim(['error' => 'Aksi tidak dikenal.'], 404);
} catch (Throwable $e) {
    kirim(['error' => 'Gagal: ' . $e->getMessage()], 500);
}
