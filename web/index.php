<?php
require __DIR__ . '/db.php';
$pdo = db();

$q        = trim($_GET['q'] ?? '');
$jurusan  = $_GET['jurusan'] ?? '';
$angkatan = (int)($_GET['angkatan'] ?? 0);
$page     = max(1, (int)($_GET['page'] ?? 1));
$per      = 20;

$where = []; $p = [];
if ($q !== '') {
    // Prefix search ("abc%") agar index uq_nim / idx_nama terpakai
    if (ctype_digit($q)) { $where[] = 'nim LIKE ?';  $p[] = $q . '%'; }
    else                 { $where[] = 'nama LIKE ?'; $p[] = $q . '%'; }
}
if (in_array($jurusan, JURUSAN, true)) { $where[] = 'jurusan = ?';  $p[] = $jurusan; }
if ($angkatan)                          { $where[] = 'angkatan = ?'; $p[] = $angkatan; }
$w = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$t0 = microtime(true);
$st = $pdo->prepare("SELECT COUNT(*) FROM mahasiswa $w");
$st->execute($p);
$total = (int)$st->fetchColumn();
$pages = max(1, (int)ceil($total / $per));
$page  = min($page, $pages);
$off   = ($page - 1) * $per;

$st = $pdo->prepare("SELECT id,nim,nama,jurusan,angkatan,ipk,kota FROM mahasiswa $w ORDER BY id DESC LIMIT $per OFFSET $off");
$st->execute($p);
$rows = $st->fetchAll();
$ms = round((microtime(true) - $t0) * 1000, 2);

function link_page(int $n): string {
    return 'index.php?' . http_build_query(array_merge($_GET, ['page' => $n]));
}

header_html('Daftar');
?>
<form class="filter" method="get">
  <input name="q" value="<?= e($q) ?>" placeholder="Cari awalan nama atau NIM">
  <select name="jurusan"><option value="">Semua jurusan</option>
    <?php foreach (JURUSAN as $j): ?><option <?= $j === $jurusan ? 'selected' : '' ?>><?= e($j) ?></option><?php endforeach; ?>
  </select>
  <select name="angkatan"><option value="0">Semua angkatan</option>
    <?php for ($a = 2018; $a <= 2024; $a++): ?><option <?= $a === $angkatan ? 'selected' : '' ?>><?= $a ?></option><?php endfor; ?>
  </select>
  <button>Cari</button>
</form>

<p class="meta"><?= number_format($total, 0, ',', '.') ?> data ditemukan dalam <?= $ms ?> ms</p>

<div class="scroll"><table>
<thead><tr><th>NIM</th><th>Nama</th><th>Jurusan</th><th>Angkatan</th><th>IPK</th><th>Kota</th><th></th></tr></thead>
<tbody>
<?php if (!$rows): ?><tr><td colspan="7" class="empty">Tidak ada data yang cocok. Ubah kata kunci atau filter.</td></tr><?php endif; ?>
<?php foreach ($rows as $r): ?>
<tr>
  <td><?= e($r['nim']) ?></td><td><?= e($r['nama']) ?></td><td><?= e($r['jurusan']) ?></td>
  <td><?= e($r['angkatan']) ?></td><td><?= e($r['ipk']) ?></td><td><?= e($r['kota']) ?></td>
  <td class="aksi">
    <a href="form.php?id=<?= $r['id'] ?>">Ubah</a>
    <form method="post" action="delete.php" onsubmit="return confirm('Hapus <?= e($r['nama']) ?>?')">
      <input type="hidden" name="id" value="<?= $r['id'] ?>">
      <input type="hidden" name="csrf" value="<?= csrf() ?>">
      <button class="link-danger">Hapus</button>
    </form>
  </td>
</tr>
<?php endforeach; ?>
</tbody></table></div>

<nav class="pager">
  <?php if ($page > 1): ?><a href="<?= e(link_page(1)) ?>">Pertama</a><a href="<?= e(link_page($page - 1)) ?>">Sebelumnya</a><?php endif; ?>
  <span>Halaman <?= $page ?> dari <?= number_format($pages, 0, ',', '.') ?></span>
  <?php if ($page < $pages): ?><a href="<?= e(link_page($page + 1)) ?>">Berikutnya</a><a href="<?= e(link_page($pages)) ?>">Terakhir</a><?php endif; ?>
</nav>
<?php footer_html();
