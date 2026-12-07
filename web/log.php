<?php
require __DIR__ . '/db.php';
$pdo = db();
$fitur = $_GET['fitur'] ?? ''; $status = $_GET['status'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1)); $per = 50;

$where = []; $p = [];
if ($fitur !== '') { $where[] = 'fitur = ?'; $p[] = $fitur; }
if (in_array($status, ['ok', 'lambat', 'gagal'], true)) { $where[] = 'status = ?'; $p[] = $status; }
$w = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$daftarFitur = $pdo->query('SELECT DISTINCT fitur FROM latency_log ORDER BY fitur')->fetchAll(PDO::FETCH_COLUMN);
$ringkas = $pdo->query("SELECT fitur, COUNT(*) n, AVG(durasi_ms) rata, MAX(durasi_ms) maks,
    SUM(status = 'lambat') lambat, SUM(status = 'gagal') gagal FROM latency_log
    WHERE created_at >= NOW() - INTERVAL 1 DAY GROUP BY fitur ORDER BY rata DESC")->fetchAll();
$st = $pdo->prepare("SELECT COUNT(*) FROM latency_log $w"); $st->execute($p);
$total = (int)$st->fetchColumn(); $pages = max(1, (int)ceil($total / $per)); $page = min($page, $pages);
$st = $pdo->prepare("SELECT * FROM latency_log $w ORDER BY id DESC LIMIT $per OFFSET " . (($page - 1) * $per)); $st->execute($p);
$rows = $st->fetchAll();
$spark = array_reverse(array_slice($rows, 0, 40));
$maks = max(array_merge([1], array_map(fn($r) => (float)$r['durasi_ms'], $spark)));
$link = fn(int $n) => 'log.php?' . http_build_query(array_merge($_GET, ['page' => $n]));

header_html('Log latency', 'log');
?>
<section class="box">
  <h1>Log latency</h1>
  <p class="muted">Setiap aksi di website (cari, tambah, ubah, hapus, aksi admin) dicatat waktunya. Data disimpan 30 hari.</p>
  <form class="filter" method="get">
    <select name="fitur" aria-label="Fitur"><option value="">Semua fitur</option>
      <?php foreach ($daftarFitur as $f): ?><option <?= $f === $fitur ? 'selected' : '' ?>><?= e($f) ?></option><?php endforeach; ?></select>
    <select name="status" aria-label="Status"><option value="">Semua status</option>
      <?php foreach (['ok' => 'Normal', 'lambat' => 'Lambat', 'gagal' => 'Gagal'] as $k => $v): ?><option value="<?= $k ?>" <?= $k === $status ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select>
    <button class="btn alt">Tampilkan</button>
  </form>
</section>

<section class="box">
  <h2>40 aksi terakhir<?= $fitur ? ': ' . e($fitur) : '' ?></h2>
  <?php if ($spark): ?>
  <div class="spark"><?php foreach ($spark as $r): ?><i class="<?= e($r['status']) ?>" style="--h:<?= round($r['durasi_ms'] / $maks * 100, 1) ?>%" title="<?= e($r['fitur']) ?>: <?= e($r['durasi_ms']) ?> ms"></i><?php endforeach; ?></div>
  <p class="muted">Batang tertinggi = <?= angka($maks, 2) ?> ms. Biru normal, oranye lambat, merah gagal.</p>
  <?php else: ?><p class="empty">Belum ada aksi tercatat. Coba cari data di halaman Data mahasiswa.</p><?php endif; ?>
</section>

<section class="box">
  <h2>Ringkasan 24 jam terakhir</h2>
  <div class="scroll"><table>
    <thead><tr><th>Fitur</th><th>Jumlah</th><th>Rata-rata</th><th>Terlama</th><th>Lambat</th><th>Gagal</th></tr></thead>
    <tbody><?php if (!$ringkas): ?><tr><td colspan="6" class="empty">Belum ada data 24 jam terakhir.</td></tr><?php endif; ?>
    <?php foreach ($ringkas as $r): ?>
      <tr><td><a href="log.php?fitur=<?= urlencode($r['fitur']) ?>"><?= e($r['fitur']) ?></a></td><td><?= angka($r['n']) ?></td>
      <td class="num"><?= angka($r['rata'], 2) ?> ms</td><td class="num"><?= angka($r['maks'], 2) ?> ms</td>
      <td><?= angka($r['lambat']) ?></td><td><?= angka($r['gagal']) ?></td></tr>
    <?php endforeach; ?></tbody></table></div>
</section>

<section class="box">
  <h2>Riwayat aksi</h2>
  <div class="scroll"><table>
    <thead><tr><th>Waktu</th><th>Fitur</th><th>Jenis</th><th>Durasi</th><th>Status</th><th>Keterangan</th></tr></thead>
    <tbody><?php if (!$rows): ?><tr><td colspan="6" class="empty">Tidak ada log yang cocok dengan filter.</td></tr><?php endif; ?>
    <?php foreach ($rows as $r): ?>
      <tr><td><?= e(date('d/m H.i.s', strtotime($r['created_at']))) ?></td><td><?= e($r['fitur']) ?></td><td><?= e($r['aksi']) ?></td>
      <td class="num"><?= e($r['durasi_ms']) ?> ms</td>
      <td><span class="st <?= $r['status'] === 'ok' ? 'normal' : ($r['status'] === 'lambat' ? 'lambat' : 'down') ?>"><?= ['ok' => 'Normal', 'lambat' => 'Lambat', 'gagal' => 'Gagal'][$r['status']] ?></span></td>
      <td><small><?= e($r['keterangan']) ?></small></td></tr>
    <?php endforeach; ?></tbody></table></div>
  <nav class="pager">
    <?php if ($page > 1): ?><a class="btn sm ghost" href="<?= e($link($page - 1)) ?>">Sebelumnya</a><?php endif; ?>
    <span>Halaman <?= $page ?> dari <?= angka($pages) ?></span>
    <?php if ($page < $pages): ?><a class="btn sm ghost" href="<?= e($link($page + 1)) ?>">Berikutnya</a><?php endif; ?>
  </nav>
</section>
<?php footer_html();
