# Kampus CRUD — 100k Data Mahasiswa (Client–Server)

Web monitoring + CRUD (PHP native + Apache, UI neo-brutalism) untuk 100.000 data mahasiswa yang di-index,
lengkap dengan tabel mata kuliah & ±300.000 nilai, log latency setiap fitur, dan kontrol index untuk admin (PIN).
Server: Ubuntu di VirtualBox. Database: MySQL port **3307**. Akses publik: **ngrok**.

| Folder | Isi |
|---|---|
| `database/` | `01_schema.sql` tabel, `02_seed_100k.sql` data dummy, `03_indexes.sql` index, `04_test_index.sql` bukti EXPLAIN |
| `web/` | `index.php` dashboard + monitor, `data.php` daftar/cari, `mahasiswa.php` riwayat nilai, `log.php` log latency, `form.php`/`delete.php` (admin), `api.php` JSON, `assets/` CSS+JS |
| `scripts/` | `setup_server.sh` (setup baru), `upgrade_v2.sh` (upgrade dari v1), `deploy.sh` (update dari GitHub), `install_ngrok.sh` |

Mulai dari **PANDUAN.md** (langkah demi langkah). Kalau melanjutkan dengan AI lain, baca **HANDOFF.md**.

Ringkas di server:
```bash
git clone https://github.com/USERNAME/kampus-crud.git && cd kampus-crud
sudo bash scripts/setup_server.sh
sudo bash scripts/install_ngrok.sh
ngrok http 80
```
