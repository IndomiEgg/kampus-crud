# Panduan Langkah demi Langkah

Gambaran arsitektur:

```
[Laptop (client)] --GitHub push--> [GitHub] --git pull--> [Ubuntu Server di VirtualBox]
       |                                                      Apache + PHP (port 80)
       |-- browser  http://IP-VM/mahasiswa ------------------>|
       |-- MySQL Workbench/DBeaver  IP-VM:3307 -------------->| MySQL (port 3307, kampus_db)
[Internet] -- https://xxxx.ngrok-free.app --> ngrok --------->| port 80
```

---

## Tahap 0 — Persiapan di laptop
1. Install **VirtualBox**, **Git for Windows** (https://git-scm.com), dan opsional **MySQL Workbench** atau **DBeaver**.
2. Download ISO **Ubuntu Server 24.04 LTS** dari https://ubuntu.com/download/server.
3. Buat akun **GitHub** dan akun **ngrok** (https://dashboard.ngrok.com/signup).

## Tahap 1 — Buat VM Ubuntu Server
1. VirtualBox → **New** → nama `ubuntu-server`, pilih ISO Ubuntu, RAM min **2048 MB**, CPU **2**, disk **20 GB**.
2. Sebelum dinyalakan: **Settings → Network → Adapter 1 → Attached to: Bridged Adapter**, lalu pilih adapter WiFi/LAN laptop yang sedang dipakai.
   Dengan Bridged, VM mendapat IP sendiri di jaringan yang sama dengan laptop.
3. Nyalakan VM, install Ubuntu seperti biasa. Saat ada pilihan **Install OpenSSH server**, centang.
4. Setelah login, cek IP:
   ```bash
   ip a
   ```
   Catat IP pada `enp0s3` (contoh `192.168.1.25`). Selanjutnya disebut **IP-VM**.
5. Dari laptop (PowerShell / CMD), tes koneksi lalu masuk SSH agar bisa copy-paste perintah:
   ```powershell
   ping 192.168.1.25
   ssh namauser@192.168.1.25
   ```

> Kalau jaringan kampus/kantor memblokir Bridged (VM tidak dapat IP), lihat bagian Troubleshooting di bawah.

## Tahap 2 — Push project ke GitHub (di laptop)
1. Extract zip ini, misalnya ke `D:\kampus-crud`.
2. Di GitHub buat repo baru bernama `kampus-crud` (kosong, tanpa README). Public paling mudah untuk di-clone dari server.
3. Di PowerShell:
   ```powershell
   cd D:\kampus-crud
   git init
   git add .
   git commit -m "Initial commit: CRUD mahasiswa 100k + index"
   git branch -M main
   git remote add origin https://github.com/USERNAME/kampus-crud.git
   git push -u origin main
   ```
   Kalau diminta login, pakai browser login GitHub atau Personal Access Token (bukan password akun).

## Tahap 3 — Clone dan setup di server
Di terminal VM (atau via SSH):
```bash
sudo apt update && sudo apt install -y git
git clone https://github.com/USERNAME/kampus-crud.git
cd kampus-crud
sudo bash scripts/setup_server.sh
```
Script akan meminta password untuk user MySQL `kampus_app` (ingat password ini). Isi script:
1. Install Apache, PHP, MySQL, git, rsync.
2. Membuat `/etc/mysql/mysql.conf.d/zz-kampus.cnf` → MySQL pindah ke **port 3307** dan menerima koneksi dari jaringan. Nama file diawali `zz-` agar dibaca setelah `mysqld.cnf` bawaan Ubuntu (kalau tidak, `bind-address` tertimpa jadi `127.0.0.1`).
3. Membuat database `kampus_db` dan tabel `mahasiswa`, lalu mengisi **100.000 data**.
4. Menambahkan index (setelah data masuk, agar insert lebih cepat).
5. Membuat user `kampus_app` untuk web (lokal) dan untuk laptop (remote).
6. Menyalin folder `web/` ke `/var/www/html/mahasiswa`, membuat `config.php`, membuka firewall port 22, 80, 3307, dan mengarahkan alamat utama `/` ke `/mahasiswa/`.

Di akhir akan tampil alamat web dan detail koneksi MySQL.

## Tahap 4 — Verifikasi database dan index
```bash
mysql -u kampus_app -p -h 127.0.0.1 -P 3307 kampus_db
```
Di dalam MySQL:
```sql
SELECT COUNT(*) FROM mahasiswa;          -- harus 100000
SHOW INDEX FROM mahasiswa;               -- muncul PRIMARY, uq_nim, uq_email, idx_nama, idx_jurusan_angkatan, idx_angkatan, idx_kota
SOURCE ~/kampus-crud/database/04_test_index.sql;
```
Cara membaca `EXPLAIN`: kolom **key** berisi nama index yang dipakai, kolom **rows** adalah perkiraan baris yang diperiksa.
Query dengan index hanya memeriksa sedikit baris; query `LIKE '%andi%'` (wildcard di depan) memeriksa ~100.000 baris karena tidak bisa memakai index.

Untuk membandingkan sebelum dan sesudah index (opsional):
```sql
ALTER TABLE mahasiswa DROP INDEX idx_nama;
EXPLAIN SELECT * FROM mahasiswa WHERE nama LIKE 'Andi%';   -- key NULL, rows ~100000
ALTER TABLE mahasiswa ADD INDEX idx_nama (nama);
EXPLAIN SELECT * FROM mahasiswa WHERE nama LIKE 'Andi%';   -- key idx_nama
```

## Tahap 5 — Akses dari laptop (client)
1. **Web:** buka browser di laptop → `http://IP-VM/mahasiswa/`.
   Coba: cari `Andi`, cari NIM `2019`, filter jurusan + angkatan, tambah, ubah, hapus data.
   Di atas tabel tampil waktu query dalam ms.
2. **Database (port 3307):** di MySQL Workbench / DBeaver buat koneksi baru:
   Host `IP-VM`, Port `3307`, User `kampus_app`, Password (yang dibuat di Tahap 3), Database `kampus_db`.
   Atau lewat CLI jika MySQL client terinstall di laptop:
   ```powershell
   mysql -h 192.168.1.25 -P 3307 -u kampus_app -p kampus_db
   ```

## Tahap 6 — Akses dari internet dengan ngrok
1. Login ke https://dashboard.ngrok.com, salin **authtoken** di menu *Your Authtoken*.
2. Di server:
   ```bash
   sudo bash scripts/install_ngrok.sh     # tempel authtoken saat diminta
   ngrok http 80
   ```
3. ngrok menampilkan alamat seperti `https://xxxx.ngrok-free.app`. Buka `https://xxxx.ngrok-free.app/mahasiswa/` dari HP/jaringan mana pun.
   Akun gratis menampilkan halaman peringatan ngrok sekali di awal — klik *Visit Site*.
4. Alamat ini aktif selama perintah `ngrok http 80` berjalan. Agar tetap jalan setelah SSH ditutup, jalankan di dalam `tmux`:
   ```bash
   sudo apt install -y tmux
   tmux new -s ngrok      # lalu jalankan: ngrok http 80
   # lepas dengan Ctrl+B lalu D; masuk lagi: tmux attach -t ngrok
   ```
   Akun gratis ngrok juga memberi satu domain statis gratis (cek menu *Domains* di dashboard) agar URL tidak berubah-ubah.

> Yang dibuka ke internet hanya web (port 80). Port MySQL 3307 cukup diakses dari jaringan lokal, jangan dibuka lewat ngrok.

## Tahap 7 — Alur update (edit di laptop → jalan di server)
Di laptop:
```powershell
git add .
git commit -m "Ubah tampilan tabel"
git push
```
Di server:
```bash
cd ~/kampus-crud
sudo bash scripts/deploy.sh
```
`deploy.sh` melakukan `git pull` lalu menyalin `web/` ke Apache tanpa menimpa `config.php`.

## Tahap 8 — Upgrade ke versi 2 (monitor latency + UI baru)
Untuk server yang sudah menjalankan versi 1. Data mahasiswa yang ada **tidak dihapus**.

1. Di laptop: salin isi zip baru ke folder project (Replace), lalu
   ```powershell
   git add .
   git commit -m "Versi 2: monitor latency, nilai, PIN admin, UI neo-brutalism"
   git push
   ```
2. Di server:
   ```bash
   cd ~/kampus-crud && git pull
   sudo bash scripts/upgrade_v2.sh
   ```
   Script membuat tabel `mata_kuliah` (40), `nilai` (±300.000, 3 per mahasiswa), `latency_log`, index baru
   (`idx_nilai_mhs`, `idx_nilai_mk`, `idx_jurusan_ipk`), meminta **PIN admin**, lalu men-deploy web baru.
3. Buka `http://IP-VM/mahasiswa/` (atau URL ngrok).

Yang bisa dicoba:
- **Publik (tanpa PIN):** dashboard & monitor 13 fitur (auto-refresh 5 detik, tombol Jeda), daftar & cari mahasiswa,
  detail + riwayat nilai, halaman Log latency. Tidak ada tombol ubah/hapus.
- **Admin (masukkan PIN di kotak Kontrol admin):** tambah/ubah/hapus, tombol *Matikan index* per fitur atau semua,
  tambah data massal (+1.000 / +10.000 / +100.000, maksimal 1.000.000, reset ke 100.000).
- Uji yang menarik: matikan `idx_nilai_mhs` → waktu "Riwayat nilai mahasiswa" melonjak dan EXPLAIN berubah dari
  `type: ref, ±3 baris` menjadi `type: ALL, ±300.000 baris`. Nyalakan lagi → kembali cepat.

Catatan:
- Mematikan index memakai fitur **INVISIBLE index** MySQL 8: instan dan tidak membangun ulang index.
  Index unik (`uq_nim`, `uq_email`) tetap mencegah data dobel walau dimatikan.
- Hasil monitor di-cache 5 detik dan statistik 30 detik, jadi banyak pengunjung publik tidak membebani database.
- Lupa PIN: jalankan lagi `sudo bash scripts/upgrade_v2.sh` (migrasi dilewati, hanya PIN yang diganti).
- Tambah +100.000 menambah juga 300.000 nilai; di VM 2 GB bisa butuh 10–60 detik.

---

## Troubleshooting
| Masalah | Solusi |
|---|---|
| VM tidak dapat IP dengan Bridged (jaringan kampus/hotspot tertentu) | Ganti ke **NAT**, lalu Settings → Network → Advanced → **Port Forwarding**: Host 8080 → Guest 80, Host 3307 → Guest 3307, Host 2222 → Guest 22. Akses web via `http://localhost:8080/mahasiswa/`, MySQL via `127.0.0.1:3307`, SSH via `ssh -p 2222 user@127.0.0.1`. |
| IP VM berubah setelah restart | Cek lagi dengan `ip a`, atau atur IP statis/DHCP reservation di router. |
| Web menampilkan "Gagal terhubung ke database" | `sudo systemctl status mysql`; pastikan port 3307: `sudo ss -tlnp \| grep 3307`; cek isi `/var/www/html/mahasiswa/config.php`. |
| Halaman PHP terdownload / tampil kode mentah | `sudo apt install libapache2-mod-php php-mysql && sudo systemctl restart apache2` |
| MySQL listen di `127.0.0.1:3307`, bukan `0.0.0.0:3307` | File config harus bernama `zz-kampus.cnf` (bukan `99-...`). `sudo mv` lalu `sudo systemctl restart mysql`. |
| `ufw: Could not find a profile matching 'OpenSSH'` | OpenSSH server belum terinstall. `sudo apt install -y openssh-server`, lalu `sudo ufw allow 22/tcp`. |
| ngrok membuka halaman "Apache2 Ubuntu Default Page" | Tambahkan `/mahasiswa/` di URL, atau buat redirect: `sudo rm /var/www/html/index.html` lalu buat `/var/www/html/index.php` berisi redirect. |
| Laptop tidak bisa konek ke 3307 | Pastikan `sudo ufw status` mengizinkan 3307, cek file `zz-kampus.cnf`, dan `sudo systemctl restart mysql`. Firewall Windows biasanya tidak memblokir koneksi keluar. |
| Lupa password `kampus_app` | Jalankan ulang `sudo bash scripts/setup_server.sh` (database akan dibuat ulang dari awal), atau ubah manual dengan `ALTER USER` lalu edit `config.php`. |
| `git push` ditolak | Pakai Personal Access Token GitHub (Settings → Developer settings → Tokens) sebagai password. |
| Monitor menampilkan "gagal memuat" | Buka `http://IP-VM/mahasiswa/api.php?a=monitor` untuk melihat pesan error; biasanya migrasi v2 belum dijalankan. |
| Tombol admin menjawab "Token tidak valid" | Muat ulang halaman (sesi kedaluwarsa). |
| Error `cte_max_recursion_depth` saat seed | Butuh MySQL 8+. Ubuntu 22.04/24.04 sudah MySQL 8. |
