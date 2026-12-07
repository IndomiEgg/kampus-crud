<?php
require __DIR__ . '/db.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php'); exit; }
cek_csrf();
$st = db()->prepare('DELETE FROM mahasiswa WHERE id = ?');
$st->execute([(int)($_POST['id'] ?? 0)]);
flash($st->rowCount() ? 'Data mahasiswa dihapus.' : 'Data tidak ditemukan.');
header('Location: index.php');
