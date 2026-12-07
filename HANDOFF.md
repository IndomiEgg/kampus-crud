# HANDOFF — Kampus CRUD 100k

Dokumen ini untuk melanjutkan project bila sesi AI terputus. Baca seluruhnya sebelum mengubah apa pun.

## Tujuan project
Membangun sistem client–server: server Ubuntu (VirtualBox) menjalankan MySQL (port **3307**) berisi
**100.000 data mahasiswa yang di-index** dan web **CRUD sederhana** (PHP native + Apache). Laptop pengguna
menjadi client (browser + koneksi MySQL ke port 3307). Kode disimpan di GitHub lalu di-`git pull` di server.
Web dapat diakses dari internet melalui **ngrok** (gratis).

## Keputusan yang sudah final (jangan diubah tanpa persetujuan pengguna)
- Stack: **PHP native + Apache** (tanpa framework, tanpa Composer).
- Database: **MySQL 8**, port **3307**, database `kampus_db`, tabel `mahasiswa`, user `kampus_app`.
- Tunnel: **ngrok** (bukan Cloudflare).
- Tema data: **mahasiswa** (nim, nama, email, jurusan, angkatan, ipk, jenis_kelamin, kota).
- OS server: Ubuntu Server 24.04 LTS. Laptop client: Windows. Jaringan VM: Bridged Adapter (fallback NAT + port forwarding).
- Web di-deploy ke `/var/www/html/mahasiswa`. `config.php` hanya ada di server (di-.gitignore).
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
scripts/setup_server.sh     setup otomatis semua (install, port 3307, seed, index, user, deploy, ufw)
scripts/deploy.sh           git pull + rsync web/ (tanpa menimpa config.php)
scripts/install_ngrok.sh    install ngrok + simpan authtoken
PANDUAN.md                  tutorial lengkap Tahap 0–7 + troubleshooting
```

## Status
- [x] Semua file project dibuat (versi 1)
- [ ] VM Ubuntu dibuat dan dapat IP
- [ ] Repo di-push ke GitHub
- [ ] `setup_server.sh` dijalankan di server
- [ ] Verifikasi 100k data + EXPLAIN memakai index
- [ ] Web diakses dari laptop
- [ ] Koneksi MySQL laptop → server:3307
- [ ] ngrok berjalan dan web bisa dibuka dari internet

Perbarui checklist ini setiap ada kemajuan, dan catat masalah yang ditemui di bagian Log.

## Aturan teknis penting
- Pencarian memakai **prefix** (`LIKE 'x%'`) agar index terpakai. Jangan ganti ke `'%x%'`.
- Index dibuat **setelah** seeding (lebih cepat). Jangan pindahkan index ke `01_schema.sql`.
- PHP harus konek ke `127.0.0.1` (bukan `localhost`) agar port 3307 dipakai.
- Semua query pakai **prepared statement PDO**; output pakai `e()`; aksi ubah data wajib CSRF.
- Jangan buka port 3307 lewat ngrok; ngrok hanya untuk port 80.

## Log
- (isi tanggal + kejadian, contoh: "2026-12-08 setup_server sukses, IP VM 192.168.1.25")

## Cara melanjutkan dengan AI lain
Tempel isi `PROMPT.md` lalu lampirkan/tempel HANDOFF.md ini dan file yang bermasalah beserta pesan errornya.
