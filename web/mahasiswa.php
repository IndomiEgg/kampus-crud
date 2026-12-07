<?php
require __DIR__ . '/db.php';
$pdo = db(); $id = (int)($_GET['id'] ?? 0);
[$m, $nilai] = ukur('Riwayat nilai mahasiswa', 'baca', function () use ($pdo, $id) {
    $s = $pdo->prepare('SELECT * FROM mahasiswa WHERE id = ?'); $s->execute([$id]);
    $n = $pdo->prepare('SELECT mk.kode, mk.nama, mk.sks, n.semester, n.nilai_angka, n.nilai_huruf
        FROM nilai n JOIN mata_kuliah mk ON mk.id = n.mk_id WHERE n.mahasiswa_id = ? ORDER BY n.semester, mk.kode');
    $n->execute([$id]);
    return [$s->fetch(), $n->fetchAll()];
}, "id $id");
$ms = $GLOBALS['last_ms'];
header_html($m ? $m['nama'] : 'Tidak ditemukan', 'data');
if (!$m): ?>
  <section class="box"><h1>Mahasiswa tidak ditemukan</h1><p>Data mungkin sudah dihapus. <a href="data.php">Kembali ke daftar</a></p></section>
<?php footer_html(); exit; endif; ?>
<section class="hero">
  <h1><?= e($m['nama']) ?></h1>
  <p>NIM <?= e($m['nim']) ?>, <?= e($m['jurusan']) ?> angkatan <?= e($m['angkatan']) ?>, asal <?= e($m['kota']) ?>. IPK <b><?= e($m['ipk']) ?></b>.</p>
  <?php if (is_admin()): ?><p><a class="btn sm alt" href="form.php?id=<?= $m['id'] ?>">Ubah data</a></p><?php endif; ?>
</section>
<section class="box">
  <h2>Riwayat nilai</h2>
  <p class="meta">JOIN nilai + mata kuliah selesai dalam <span class="ms"><?= $ms ?> ms</span></p>
  <div class="scroll"><table>
    <thead><tr><th>Semester</th><th>Kode</th><th>Mata kuliah</th><th>SKS</th><th>Nilai</th><th>Huruf</th></tr></thead>
    <tbody>
    <?php if (!$nilai): ?><tr><td colspan="6" class="empty">Belum ada nilai untuk mahasiswa ini.</td></tr><?php endif; ?>
    <?php foreach ($nilai as $n): ?>
      <tr><td><?= e($n['semester']) ?></td><td><?= e($n['kode']) ?></td><td><?= e($n['nama']) ?></td>
          <td><?= e($n['sks']) ?></td><td class="num"><?= e($n['nilai_angka']) ?></td><td><span class="huruf h<?= e($n['nilai_huruf']) ?>"><?= e($n['nilai_huruf']) ?></span></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
  <p><a href="data.php">Kembali ke daftar</a></p>
</section>
<?php footer_html();
