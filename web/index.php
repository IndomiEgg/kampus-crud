<?php
require __DIR__ . '/db.php';
header_html('Dashboard', 'index');
$kartu = [['total', 'Total mahasiswa', '8 jurusan, 10 kota'], ['avg_ipk', 'Rata-rata IPK', 'skala 4,00'],
          ['mk', 'Mata kuliah', 'nilai tercatat'], ['angkatan_rentang', 'Rentang angkatan', 'tahun masuk'],
          ['log_n', 'Aksi tercatat (24 jam)', 'rata-rata waktu']];
?>
<section class="hero">
  <h1>Seberapa cepat database mahasiswa menjawab?</h1>
  <p>Setiap fitur di bawah diukur langsung ke MySQL tiap 5 detik. Matikan index-nya, lalu lihat waktunya melonjak.</p>
</section>

<section class="stats">
<?php foreach ($kartu as [$k, $label, $sub]): ?>
  <div class="stat"><span><?= $label ?></span><b data-stat="<?= $k ?>">–</b><small data-sub="<?= $k ?>"><?= $sub ?></small></div>
<?php endforeach; ?>
</section>

<section class="panel-row">
  <div class="box">
    <h2>Status fitur</h2>
    <p class="muted">Dicek otomatis tiap 5 detik, terakhir <b id="last">–</b></p>
    <div><span class="chip ok"><b id="c-normal">0</b> normal</span><span class="chip slow"><b id="c-lambat">0</b> lambat</span><span class="chip down"><b id="c-down">0</b> down</span></div>
    <button id="pause" class="btn ghost" type="button">Jeda</button>
  </div>
  <div class="box" id="admin">
    <h2>Kontrol admin</h2>
  <?php if (is_admin()): ?>
    <div class="btn-row">
      <button class="btn danger" data-api="index_all" data-val="off" data-confirm="Matikan semua index?">Matikan semua index</button>
      <button class="btn alt" data-api="index_all" data-val="on">Nyalakan semua index</button>
    </div>
    <h3>Tambah data</h3>
    <p class="muted">Jumlah mahasiswa sekarang <b data-stat-plain="total">–</b>. Maksimal 1.000.000, tiap mahasiswa otomatis mendapat 3 nilai.</p>
    <div class="btn-row">
      <button class="btn" data-api="bulk" data-val="1000">+1.000</button>
      <button class="btn" data-api="bulk" data-val="10000">+10.000</button>
      <button class="btn" data-api="bulk" data-val="100000" data-confirm="Tambah 100.000 mahasiswa? Bisa butuh beberapa detik.">+100.000</button>
      <button class="btn ghost" data-api="bulk" data-val="reset" data-confirm="Kembalikan jumlah data ke 100.000?">Reset ke 100.000</button>
    </div>
  <?php else: ?>
    <p class="muted">Masukkan PIN untuk mengubah data, mematikan index, dan menambah data massal.</p>
    <form method="post" action="admin.php" class="pin">
      <input type="hidden" name="csrf" value="<?= csrf() ?>">
      <input type="password" name="pin" inputmode="numeric" placeholder="PIN admin" required aria-label="PIN admin">
      <button class="btn alt">Masuk</button>
    </form>
  <?php endif; ?>
  </div>
</section>

<section class="box">
  <h2>Kecepatan tiap fitur</h2>
  <div class="scroll"><table>
    <thead><tr><th>Fitur</th><th>Index yang dibutuhkan</th><th>Status</th><th>Waktu</th><th>Rencana query (EXPLAIN)</th><?php if (is_admin()): ?><th>Aksi</th><?php endif; ?></tr></thead>
    <tbody id="monitor"><tr><td colspan="6" class="empty">Mengukur fitur…</td></tr></tbody>
  </table></div>
</section>

<section class="charts">
  <div class="box"><h2>Mahasiswa per jurusan</h2><div class="bars" id="ch-jurusan"></div></div>
  <div class="box"><h2>Mahasiswa per angkatan</h2><div class="bars" id="ch-angkatan"></div></div>
  <div class="box"><h2>5 kota terbanyak</h2><div class="bars" id="ch-kota"></div></div>
  <div class="box"><h2>Sebaran IPK</h2><div class="bars" id="ch-ipk"></div></div>
</section>
<?php footer_html();
