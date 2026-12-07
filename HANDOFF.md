# HANDOFF — Kampus CRUD 100k

Dokumen ini untuk melanjutkan project bila sesi AI terputus. Baca seluruhnya sebelum mengubah apa pun.

## Tujuan project
Sistem client–server: server Ubuntu (VirtualBox) menjalankan MySQL (port **3307**) berisi
**100.000 data mahasiswa yang di-index** dan web **CRUD sederhana** (PHP native + Apache). Laptop pengguna
menjadi client (browser + koneksi MySQL ke port 3307). Kode disimpan di GitHub lalu di-`git pull` di server.
Web dapat diakses dari internet melalui **ngrok** (gratis).

**Status saat ini: VERSI 1 SELESAI DAN BERJALAN.** Tahap berikutnya: menambah fitur baru (lihat bawah).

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
web/config.example.php      template koneksi (host 127.0.0.1, port 3307)
web/db.php                  koneksi PDO, helper e(), csrf, flash, layout header/footer, daftar JURUSAN
web/index.php               list + cari awalan nama/NIM + filter jurusan/angkatan + pagination 20/halaman + waktu query
web/form.php                tambah (tanpa ?id) dan ubah (?id=) dengan validasi
web/delete.php              hapus via POST + CSRF
web/style.css               tampilan sederhana, mendukung dark mode
scripts/setup_server.sh     setup otomatis semua (install, port 3307, seed, index, user, deploy, redirect, ufw)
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
- [ ] Fitur tambahan (lihat bagian berikut)

## Fitur berikutnya
_(isi daftar fitur yang ingin ditambahkan pengguna di sini sebelum mulai mengerjakan)_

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
- Semua query pakai **prepared statement PDO**; output pakai `e()`; aksi ubah data wajib POST + CSRF.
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

## Cara melanjutkan dengan AI lain
Tempel isi `PROMPT.md`, lampirkan HANDOFF.md ini, sebutkan fitur yang ingin dibuat, dan lampirkan file yang akan diubah.
