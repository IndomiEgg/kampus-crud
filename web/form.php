<?php
require __DIR__ . '/db.php';
wajib_admin();
$pdo = db();
$id = (int)($_GET['id'] ?? 0);
$data = ['nim'=>'','nama'=>'','email'=>'','jurusan'=>JURUSAN[0],'angkatan'=>date('Y'),'ipk'=>'3.00','jenis_kelamin'=>'L','kota'=>''];
$err = '';

if ($id) {
    $st = $pdo->prepare('SELECT * FROM mahasiswa WHERE id = ?');
    $st->execute([$id]);
    $data = $st->fetch() ?: die('Data tidak ditemukan.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    foreach (array_keys($data) as $k) if (isset($_POST[$k])) $data[$k] = trim($_POST[$k]);
    $ipk = (float)$data['ipk'];
    if (!preg_match('/^\d{6,12}$/', $data['nim']))           $err = 'NIM harus 6–12 digit angka.';
    elseif ($data['nama'] === '')                             $err = 'Nama wajib diisi.';
    elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $err = 'Format email tidak valid.';
    elseif (!in_array($data['jurusan'], JURUSAN, true))       $err = 'Pilih jurusan dari daftar.';
    elseif ($ipk < 0 || $ipk > 4)                             $err = 'IPK harus antara 0.00 dan 4.00.';
    elseif ($data['kota'] === '')                             $err = 'Kota wajib diisi.';

    if (!$err) {
        $v = [$data['nim'],$data['nama'],$data['email'],$data['jurusan'],(int)$data['angkatan'],$ipk,
              $data['jenis_kelamin'] === 'P' ? 'P' : 'L',$data['kota']];
        try {
            if ($id) {
                ukur('Ubah mahasiswa', 'tulis', fn() => $pdo->prepare('UPDATE mahasiswa SET nim=?,nama=?,email=?,jurusan=?,angkatan=?,ipk=?,jenis_kelamin=?,kota=? WHERE id=?')
                    ->execute([...$v, $id]), "id $id");
                flash('Data ' . $data['nama'] . " disimpan ({$GLOBALS['last_ms']} ms).");
            } else {
                ukur('Tambah mahasiswa', 'tulis', fn() => $pdo->prepare('INSERT INTO mahasiswa (nim,nama,email,jurusan,angkatan,ipk,jenis_kelamin,kota) VALUES (?,?,?,?,?,?,?,?)')
                    ->execute($v), $data['nim']);
                flash('Mahasiswa ' . $data['nama'] . " ditambahkan ({$GLOBALS['last_ms']} ms).");
            }
            header('Location: data.php'); exit;
        } catch (PDOException $ex) {
            $err = $ex->getCode() == 23000 ? 'NIM atau email sudah dipakai mahasiswa lain.' : 'Gagal menyimpan: ' . $ex->getMessage();
        }
    }
}

header_html($id ? 'Ubah' : 'Tambah', 'data');
?>
<section class="box">
<h1><?= $id ? 'Ubah data mahasiswa' : 'Tambah mahasiswa' ?></h1>
<?php if ($err): ?><p class="error"><?= e($err) ?></p><?php endif; ?>
<form method="post" class="form">
  <input type="hidden" name="csrf" value="<?= csrf() ?>">
  <label>NIM <input name="nim" value="<?= e($data['nim']) ?>" required inputmode="numeric"></label>
  <label>Nama lengkap <input name="nama" value="<?= e($data['nama']) ?>" required maxlength="100"></label>
  <label>Email <input type="email" name="email" value="<?= e($data['email']) ?>" required></label>
  <label>Jurusan <select name="jurusan">
    <?php foreach (JURUSAN as $j): ?><option <?= $j === $data['jurusan'] ? 'selected' : '' ?>><?= e($j) ?></option><?php endforeach; ?>
  </select></label>
  <div class="row">
    <label>Angkatan <input type="number" name="angkatan" min="2000" max="2100" value="<?= e($data['angkatan']) ?>"></label>
    <label>IPK <input type="number" name="ipk" step="0.01" min="0" max="4" value="<?= e($data['ipk']) ?>"></label>
    <label>Jenis kelamin <select name="jenis_kelamin">
      <option value="L" <?= $data['jenis_kelamin']==='L'?'selected':'' ?>>Laki-laki</option>
      <option value="P" <?= $data['jenis_kelamin']==='P'?'selected':'' ?>>Perempuan</option>
    </select></label>
  </div>
  <label>Kota <input name="kota" value="<?= e($data['kota']) ?>" required maxlength="50"></label>
  <div class="actions"><button class="btn alt"><?= $id ? 'Simpan perubahan' : 'Tambah mahasiswa' ?></button><a href="data.php">Batal</a></div>
</form>
</section>
<?php footer_html();
