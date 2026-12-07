# Kampus CRUD — 100k Data Mahasiswa (Client–Server)

Web CRUD sederhana (PHP native + Apache) untuk tabel `mahasiswa` berisi 100.000 baris yang sudah di-index.
Server: Ubuntu di VirtualBox. Database: MySQL port **3307**. Akses publik: **ngrok**.

| Folder | Isi |
|---|---|
| `database/` | `01_schema.sql` tabel, `02_seed_100k.sql` data dummy, `03_indexes.sql` index, `04_test_index.sql` bukti EXPLAIN |
| `web/` | `index.php` (list, cari, filter, pagination), `form.php` (tambah/ubah), `delete.php` (hapus) |
| `scripts/` | `setup_server.sh` (setup otomatis), `deploy.sh` (update dari GitHub), `install_ngrok.sh` |

Mulai dari **PANDUAN.md** (langkah demi langkah). Kalau melanjutkan dengan AI lain, baca **HANDOFF.md**.

Ringkas di server:
```bash
git clone https://github.com/USERNAME/kampus-crud.git && cd kampus-crud
sudo bash scripts/setup_server.sh
sudo bash scripts/install_ngrok.sh
ngrok http 80
```
