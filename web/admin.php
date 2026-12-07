<?php
require __DIR__ . '/db.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php'); exit; }
cek_csrf();

if (($_POST['aksi'] ?? '') === 'keluar') {
    unset($_SESSION['admin']); flash('Mode admin dimatikan.');
    header('Location: index.php'); exit;
}
if (($_SESSION['pin_kunci'] ?? 0) > time()) {
    flash('Terlalu banyak PIN salah. Coba lagi dalam 5 menit.');
} elseif (!cfg('admin_pin_hash')) {
    flash('PIN admin belum dibuat. Jalankan: sudo bash scripts/upgrade_v2.sh');
} elseif (password_verify($_POST['pin'] ?? '', cfg('admin_pin_hash'))) {
    session_regenerate_id(true);
    $_SESSION['admin'] = true; $_SESSION['pin_salah'] = 0;
    flash('Mode admin aktif.');
} else {
    $_SESSION['pin_salah'] = ($_SESSION['pin_salah'] ?? 0) + 1;
    if ($_SESSION['pin_salah'] >= 5) { $_SESSION['pin_kunci'] = time() + 300; $_SESSION['pin_salah'] = 0; }
    flash('PIN salah.');
}
header('Location: index.php#admin');
