<?php
require __DIR__ . '/db.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: data.php'); exit; }
wajib_admin(); cek_csrf();
$id = (int)($_POST['id'] ?? 0); $pdo = db();
$hapus = ukur('Hapus mahasiswa', 'tulis', function () use ($pdo, $id) {
    $pdo->beginTransaction();
    $pdo->prepare('DELETE FROM nilai WHERE mahasiswa_id = ?')->execute([$id]);
    $st = $pdo->prepare('DELETE FROM mahasiswa WHERE id = ?'); $st->execute([$id]);
    $pdo->commit();
    return $st->rowCount();
}, "id $id");
flash($hapus ? "Data mahasiswa dihapus ({$GLOBALS['last_ms']} ms)." : 'Data tidak ditemukan.');
header('Location: data.php');
