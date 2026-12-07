# Prompt untuk melanjutkan ke AI lain

Salin teks di bawah ini, lalu lampirkan HANDOFF.md (dan file/error yang relevan).

---

Saya sedang mengerjakan project "Kampus CRUD 100k". Detail lengkap, keputusan final, struktur file,
dan status ada di HANDOFF.md yang saya lampirkan. Ringkasnya:

- Server: Ubuntu Server 24.04 di VirtualBox (Bridged Adapter). Client: laptop Windows saya.
- Database: MySQL 8 port 3307, database `kampus_db`, tabel `mahasiswa` berisi 100.000 data dummy dengan index
  (uq_nim, uq_email, idx_nama, idx_jurusan_angkatan, idx_angkatan, idx_kota).
- Web: PHP native + Apache, CRUD sederhana di /var/www/html/mahasiswa (index.php, form.php, delete.php).
- Kode di GitHub, server mengambil dengan `git pull` (scripts/deploy.sh).
- Akses publik lewat ngrok (`ngrok http 80`).

Aturan:
1. Ikuti keputusan di HANDOFF.md; jangan ganti stack, port, atau nama database/tabel.
2. Jelaskan dalam Bahasa Indonesia, langkah demi langkah, dengan perintah yang bisa langsung saya copy-paste
   dan sebutkan dijalankan di laptop (PowerShell) atau di server (bash).
3. Kalau mengubah file, berikan isi file lengkap atau perubahan yang jelas, lalu perbarui bagian Status dan Log di HANDOFF.md.

Posisi saya sekarang: versi 1 sudah berjalan penuh (lihat Status di HANDOFF.md). [ubah bila perlu]
Masalah / yang ingin dikerjakan: [tulis error lengkap atau tujuan berikutnya]
