# HANDOFF — Kampus CRUD 100k

Dokumen ini untuk melanjutkan project bila sesi AI terputus. Baca seluruhnya sebelum mengubah apa pun.

## Tujuan project
Sistem client–server: server Ubuntu (VirtualBox) menjalankan MySQL (port **3307**) berisi
**100.000 data mahasiswa yang di-index** dan web **CRUD sederhana** (PHP native + Apache). Laptop pengguna
menjadi client (browser + koneksi MySQL ke port 3307). Kode disimpan di GitHub lalu di-`git pull` di server.
Web dapat diakses dari internet melalui **ngrok** (gratis).

**Status saat ini: VERSI 1 BERJALAN DI SERVER. VERSI 2 SUDAH DIBUAT (kode di repo/zip), BELUM DI-UPGRADE & DIUJI DI SERVER.** Langkah upgrade: PANDUAN.md Tahap 8.

## Lingkungan nyata
| Item | Nilai |
|---|---|
| Repo GitHub | https://github.com/IndomiEgg/kampus-crud (branch `main`) |
| Folder di laptop (Windows) | `D:\Coolyeah\Semester 5\Managment Database Client Server\kampus-crud` |
| VM | Ubuntu Server 24.04, hostname `ubuntu-client`, user `indomiegg`, Bridged Adapter |
| IP VM | `10.88.73.215` (bisa berubah setelah restart; cek `hostname -I`) |
| Repo di server | `~/kampus-crud` |
| Web | `/var/www/html/mahasiswa` → `http://10.88.73.215/mahasiswa/`; `/` redirect ke `/mahasiswa/` |
| MySQL | port 3307, `bind-address 0.0.0.0` via `/etc/mysql/mysql.conf.d/zz-kampus.cnf` |
| DB / user | `kampus_db` / `kampus_app` (password hanya di server, `config.php`) |
| Firewall (ufw) | allow 22, 80, 3307 |
| ngrok | berjalan di sesi tmux `ngrok` (`tmux attach -t ngrok`), perintah `ngrok http 80` |
| Akses laptop | `ssh indomiegg@10.88.73.215` dari PowerShell |

## Keputusan final (jangan diubah tanpa persetujuan pengguna)
- Stack: **PHP native + Apache** (tanpa framework, tanpa Composer).
- Database: **MySQL 8**, port **3307**, database `kampus_db`, tabel `mahasiswa`, user `kampus_app`.
- Tunnel: **ngrok** (bukan Cloudflare). Hanya port 80 yang dibuka lewat ngrok, port 3307 tidak.
- Tema data: **mahasiswa** (nim, nama, email, jurusan, angkatan, ipk, jenis_kelamin, kota).
- `config.php` hanya ada di server (di-.gitignore). Line ending dipaksa **LF** via `.gitattributes`.
- Bahasa dokumentasi dan UI: **Bahasa Indonesia**.

## Struktur file
```
database/01_schema.sql      tabel mahasiswa (PK saja)
database/02_seed_100k.sql   100k baris via recursive CTE (deterministik)
database/03_indexes.sql     uq_nim, uq_email, idx_nama, idx_jurusan_angkatan, idx_angkatan, idx_kota
database/04_test_index.sql  EXPLAIN untuk membuktikan index
database/05_v2_nilai_monitoring.sql  v2: mata_kuliah, nilai ±300k, latency_log, idx_nilai_mhs, idx_nilai_mk, idx_jurusan_ipk
web/config.example.php      template koneksi (host 127.0.0.1, port 3307); config.php server juga berisi admin_pin_hash
web/db.php                  PDO, konstanta JURUSAN/INDEXES, ukur() pencatat latency, csrf, flash, is_admin(), layout + nav
web/monitor.php             daftar_cek, jalankan_cek (+EXPLAIN), status_index, hitung_stats, cache, atur_index, data_massal
web/api.php                 JSON: GET ?a=monitor (publik); POST ?a=index|index_all|bulk (admin + CSRF)
web/index.php               dashboard: kartu statistik, status fitur, kontrol admin/PIN, tabel monitor, 4 grafik
web/data.php                daftar + cari awalan nama/NIM + filter + pagination (tombol ubah/hapus hanya admin)
web/mahasiswa.php           detail + riwayat nilai (JOIN)
web/log.php                 log latency publik: filter, grafik 40 aksi terakhir, ringkasan 24 jam, riwayat
web/admin.php               login/logout PIN
web/form.php, delete.php    tambah/ubah/hapus (admin saja, tercatat di log)
web/assets/app.css, app.js  tema neo-brutalism + animasi + auto-refresh monitor
scripts/setup_server.sh     setup otomatis semua (install, port 3307, seed, index, user, deploy, redirect, ufw)
scripts/upgrade_v2.sh       upgrade server v1 → v2 (migrasi sekali, set PIN, deploy)
scripts/deploy.sh           git pull + rsync web/ (tanpa menimpa config.php)
scripts/install_ngrok.sh    install ngrok + simpan authtoken
PANDUAN.md                  tutorial Tahap 0–7 + troubleshooting
PROMPT.md                   prompt siap tempel untuk AI lain
```

## Status
- [x] Semua file project dibuat (versi 1)
- [x] VM Ubuntu dibuat, IP 10.88.73.215, SSH dari laptop berjalan
- [x] Repo di-push ke GitHub (IndomiEgg/kampus-crud)
- [x] `setup_server.sh` dijalankan (dengan perbaikan manual, lihat Log)
- [x] Verifikasi: `COUNT(*)` = 100000, index terpasang
- [x] Web diakses dari laptop
- [x] MySQL listen `0.0.0.0:3307`
- [x] ngrok berjalan, web bisa dibuka dari internet, `/` redirect ke `/mahasiswa/`
- [x] Versi 2: keputusan final & kode dibuat
- [ ] Versi 2: di-push ke GitHub
- [ ] Versi 2: `upgrade_v2.sh` dijalankan di server
- [ ] Versi 2: diuji (monitor, matikan index, tambah massal, log publik via ngrok)

## Versi 2 — keputusan final & isi
- Data uji: tabel `mahasiswa` (tetap) + **`mata_kuliah` (40)** + **`nilai` (3 per mahasiswa, ±300k)** untuk uji JOIN.
- Admin masuk dengan **PIN** (hash di `config.php` key `admin_pin_hash`; 5x salah → kunci 5 menit per sesi).
- Publik: lihat dashboard/monitor/log, daftar & cari, detail + riwayat nilai. **Tidak bisa ubah/hapus.**
- Admin: tambah/ubah/hapus, matikan/nyalakan index (per index & semua), tambah massal +1k/+10k/+100k (maks 1.000.000), reset ke 100.000.
- UI **neo-brutalism**: kuning stabilo `#E6FF2E`, biru elektrik `#2633FF`, hitam; font Archivo; border 3px + bayangan keras.
  Animasi: angka naik (count-up), batang grafik tumbuh, tombol "ditekan", titik status berdenyut, baris berkedip saat waktu berubah,
  toast memantul, tombol bergoyang saat memproses. Semua dimatikan bila `prefers-reduced-motion`.
- Matikan index = `ALTER INDEX ... INVISIBLE` (instan, tanpa rebuild; unique tetap menjaga data).
- Cache server: hasil monitor 5 detik, statistik 30 detik (file di temp dir PHP, dengan flock).
- `latency_log` mencatat aksi pengguna (cari/daftar/detail/tambah/ubah/hapus/aksi admin), bukan cek otomatis monitor. Retensi 30 hari.
- Batas "lambat" aksi pengguna: 300 ms (`BATAS_LAMBAT_MS`); tiap cek monitor punya batas sendiri di `monitor.php`.

13 cek monitor (`web/monitor.php` → `daftar_cek()`):
koneksi, ringkasan (tanpa index), cari NIM (uq_nim), awalan nama (idx_nama), jurusan+angkatan (idx_jurusan_angkatan),
statistik angkatan (idx_angkatan), kota (idx_kota), 20 terbaru (PRIMARY, tidak bisa dimatikan), cek email (uq_email),
top IPK per jurusan (idx_jurusan_ipk), riwayat nilai JOIN (idx_nilai_mhs), rata-rata MK (idx_nilai_mk), top nilai MK JOIN (idx_nilai_mk).

Tidak dibuat (bisa jadi fitur berikutnya): uji biaya tulis dengan DROP index sungguhan (invisible index tidak mengurangi biaya tulis),
grafik latency per fitur dari waktu ke waktu yang lebih detail, ekspor log ke CSV.

## Alur kerja untuk setiap perubahan
1. Edit file di laptop (folder di atas).
2. PowerShell laptop: `git add .` → `git commit -m "pesan"` → `git push`
3. Server (SSH): `cd ~/kampus-crud && sudo bash scripts/deploy.sh`
4. Kalau perubahan menyentuh struktur database, buat file SQL baru bernomor berikutnya
   (mis. `database/05_xxx.sql`) dan jalankan manual:
   `mysql -u kampus_app -p -h 127.0.0.1 -P 3307 kampus_db < database/05_xxx.sql`.
   Jangan menjalankan ulang `setup_server.sh` (akan menghapus & membuat ulang data).

## Aturan teknis penting
- Pencarian memakai **prefix** (`LIKE 'x%'`) agar index terpakai. Jangan ganti ke `'%x%'`.
- Index dibuat **setelah** seeding. Kolom baru yang sering difilter harus diberi index di file SQL migrasi.
- PHP konek ke `127.0.0.1` (bukan `localhost`) agar port 3307 dipakai.
- Semua query pakai **prepared statement PDO**; output pakai `e()`; aksi ubah data wajib POST + CSRF + `wajib_admin()`.
- Setiap fitur baru yang membaca/menulis DB dibungkus `ukur('Nama fitur', 'baca|tulis|admin', fn)` agar masuk log.
- Cek monitor baru ditambahkan di `daftar_cek()`; index baru yang boleh dimatikan didaftarkan di konstanta `INDEXES`.
- File config MySQL harus diawali `zz-` (dibaca setelah `mysqld.cnf`).
- Jangan tekan `Ctrl+C` di jendela tmux ngrok; keluar dengan `Ctrl+B` lalu `D`.

## Log
- 2026-12-07 Push awal ke GitHub sukses. Warning LF→CRLF muncul; ditambahkan `.gitattributes` (`eol=lf`).
- 2026-12-07 `setup_server.sh` berhenti di `ufw allow OpenSSH` (openssh-server belum terinstall).
  Diperbaiki manual: install openssh-server + `ufw allow 22/80/3307`. Script diubah ke `ufw allow 22/tcp`
  dan `openssh-server` ditambahkan ke daftar paket.
- 2026-12-07 MySQL hanya listen `127.0.0.1:3307` karena `99-kampus.cnf` dibaca sebelum `mysqld.cnf`.
  Diperbaiki dengan rename ke `zz-kampus.cnf` → sekarang `0.0.0.0:3307`. Script & PANDUAN ikut diubah.
- 2026-12-07 ngrok terpasang dan berjalan di tmux. URL utama sempat menampilkan halaman default Apache;
  `index.html` dihapus dan `/var/www/html/index.php` dibuat untuk redirect ke `/mahasiswa/`
  (sudah dimasukkan ke `setup_server.sh`).
- 2026-12-07 Semua tahap versi 1 selesai dan terverifikasi.
- 2026-12-07 Disarankan menambah adapter Host-Only (IP tetap 192.168.56.10, Adapter 1 NAT) agar SSH tidak berubah saat ganti jaringan — BELUM dikonfirmasi pengguna.
- 2026-12-07 Mulai perencanaan versi 2.
- 2026-12-07 Keputusan v2: tambah tabel mata_kuliah + nilai, admin via PIN, palet kuning stabilo + biru elektrik + hitam.
- 2026-12-07 Kode v2 selesai dibuat (belum diuji di server; sandbox pembuatnya tidak punya PHP/MySQL, jadi cek error saat upgrade).

## Cara melanjutkan dengan AI lain
Tempel isi `PROMPT.md`, lampirkan HANDOFF.md ini, sebutkan fitur yang ingin dibuat, dan lampirkan file yang akan diubah.
