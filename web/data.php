<?php
require __DIR__ . '/db.php';
$pdo = db();
$q = trim($_GET['q'] ?? ''); $jurusan = $_GET['jurusan'] ?? ''; $angkatan = (int)($_GET['angkatan'] ?? 0);
$page = max(1, (int)($_GET['page'] ?? 1)); $per = 20;

$where = []; $p = [];
if ($q !== '') {  // prefix search agar index uq_nim / idx_nama terpakai
    if (ctype_digit($q)) { $where[] = 'nim LIKE ?';  $p[] = $q . '%'; }
    else                 { $where[] = 'nama LIKE ?'; $p[] = $q . '%'; }
}
if (in_array($jurusan, JURUSAN, true)) { $where[] = 'jurusan = ?';  $p[] = $jurusan; }
if ($angkatan)                          { $where[] = 'angkatan = ?'; $p[] = $angkatan; }
$w = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$fitur = $q !== '' ? (ctype_digit($q) ? 'Cari dari NIM' : 'Cari awalan nama') : ($where ? 'Filter jurusan/angkatan' : 'Daftar mahasiswa');

[$total, $rows, $page, $pages] = ukur($fitur, 'baca', function () use ($pdo, $w, $p, $per, $page) {
    $st = $pdo->prepare("SELECT COUNT(*) FROM mahasiswa $w"); $st->execute($p);
    $total = (int)$st->fetchColumn();
    $pages = max(1, (int)ceil($total / $per)); $page = min($page, $pages); $off = ($page - 1) * $per;
    $st = $pdo->prepare("SELECT id, nim, nama, jurusan, angkatan, ipk, kota FROM mahasiswa $w ORDER BY id DESC LIMIT $per OFFSET $off");
    $st->execute($p);
    return [$total, $st->fetchAll(), $page, $pages];
}, $q !== '' ? "kata kunci: $q" : '');
$ms = $GLOBALS['last_ms'];
$link = fn(int $n) => 'data.php?' . http_build_query(array_merge($_GET, ['page' => $n]));

header_html('Data mahasiswa', 'data');
?>
<section class="box">
  <h1>Data mahasiswa</h1>
  <form class="filter" method="get">
    <input name="q" value="<?= e($q) ?>" placeholder="Cari awalan nama atau NIM" aria-label="Cari">
    <select name="jurusan" aria-label="Jurusan"><option value="">Semua jurusan</option>
      <?php foreach (JURUSAN as $j): ?><option <?= $j === $jurusan ? 'selected' : '' ?>><?= e($j) ?></option><?php endforeach; ?></select>
    <select name="angkatan" aria-label="Angkatan"><option value="0">Semua angkatan</option>
      <?php for ($a = 2018; $a <= 2024; $a++): ?><option <?= $a === $angkatan ? 'selected' : '' ?>><?= $a ?></option><?php endfor; ?></select>
    <button class="btn alt">Cari</button>
  </form>
  <p class="meta"><b><?= angka($total) ?></b> data ditemukan dalam <span class="ms"><?= $ms ?> ms</span></p>

  <div class="scroll"><table>
  <thead><tr><th>NIM</th><th>Nama</th><th>Jurusan</th><th>Angkatan</th><th>IPK</th><th>Kota</th><?php if (is_admin()): ?><th>Aksi</th><?php endif; ?></tr></thead>
  <tbody>
  <?php if (!$rows): ?><tr><td colspan="7" class="empty">Tidak ada data yang cocok. Ubah kata kunci atau filter.</td></tr><?php endif; ?>
  <?php foreach ($rows as $r): ?>
  <tr>
    <td><?= e($r['nim']) ?></td><td><a href="mahasiswa.php?id=<?= $r['id'] ?>"><?= e($r['nama']) ?></a></td>
    <td><?= e($r['jurusan']) ?></td><td><?= e($r['angkatan']) ?></td><td><?= e($r['ipk']) ?></td><td><?= e($r['kota']) ?></td>
    <?php if (is_admin()): ?><td class="aksi">
      <a class="btn sm ghost" href="form.php?id=<?= $r['id'] ?>">Ubah</a>
      <form method="post" action="delete.php" onsubmit="return confirm('Hapus <?= e($r['nama']) ?> beserta nilainya?')">
        <input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="csrf" value="<?= csrf() ?>">
        <button class="btn sm danger">Hapus</button></form>
    </td><?php endif; ?>
  </tr>
  <?php endforeach; ?>
  </tbody></table></div>

  <nav class="pager">
    <?php if ($page > 1): ?><a class="btn sm ghost" href="<?= e($link(1)) ?>">Pertama</a><a class="btn sm ghost" href="<?= e($link($page - 1)) ?>">Sebelumnya</a><?php endif; ?>
    <span>Halaman <?= $page ?> dari <?= angka($pages) ?></span>
    <?php if ($page < $pages): ?><a class="btn sm ghost" href="<?= e($link($page + 1)) ?>">Berikutnya</a><a class="btn sm ghost" href="<?= e($link($pages)) ?>">Terakhir</a><?php endif; ?>
  </nav>
</section>
<?php footer_html();
