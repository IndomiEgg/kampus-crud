#!/usr/bin/env bash
# Upgrade server versi 1 -> versi 2 (monitor latency, nilai, PIN admin, UI baru).
# Jalankan dari folder repo setelah git pull:  sudo bash scripts/upgrade_v2.sh
set -euo pipefail
if [ "$EUID" -ne 0 ]; then echo "Jalankan dengan sudo."; exit 1; fi
REPO_DIR="$(cd "$(dirname "$0")/.." && pwd)"
WEB_DIR="/var/www/html/mahasiswa"

apt-get install -y php-cli >/dev/null
echo "==> [1/3] Migrasi database"
if mysql -N -e "SHOW TABLES FROM kampus_db LIKE 'nilai'" | grep -q nilai; then
  echo "    Tabel nilai sudah ada, migrasi dilewati."
else
  echo "    Membuat mata_kuliah, ±300.000 nilai, latency_log, dan index baru (bisa 30-90 detik)..."
  mysql < "$REPO_DIR/database/05_v2_nilai_monitoring.sql"
fi

echo "==> [2/3] PIN admin"
read -rsp "Buat PIN admin (minimal 4 karakter): " PIN; echo
[ ${#PIN} -lt 4 ] && { echo "PIN terlalu pendek."; exit 1; }
php -r '$f=$argv[1]; $c=require $f; $c["admin_pin_hash"]=password_hash($argv[2], PASSWORD_DEFAULT);
file_put_contents($f, "<?php\nreturn " . var_export($c, true) . ";\n");' "$WEB_DIR/config.php" "$PIN"

echo "==> [3/3] Deploy web versi 2"
rsync -a --delete --exclude config.php "$REPO_DIR/web/" "$WEB_DIR/"
chown -R www-data:www-data "$WEB_DIR"; chmod 640 "$WEB_DIR/config.php"
systemctl reload apache2
echo "SELESAI. Buka http://$(hostname -I | awk '{print $1}')/mahasiswa/ lalu masuk admin dengan PIN tadi."
