#!/usr/bin/env bash
# Setup lengkap server Ubuntu: Apache + PHP + MySQL (port 3307) + database 100k + web.
# Jalankan dari folder repo:  sudo bash scripts/setup_server.sh
set -euo pipefail

if [ "$EUID" -ne 0 ]; then echo "Jalankan dengan sudo."; exit 1; fi
REPO_DIR="$(cd "$(dirname "$0")/.." && pwd)"
WEB_DIR="/var/www/html/mahasiswa"
DB_USER="kampus_app"

read -rsp "Buat password untuk user MySQL '$DB_USER': " DB_PASS; echo
[ -z "$DB_PASS" ] && { echo "Password tidak boleh kosong."; exit 1; }
read -rsp "Buat PIN admin web (minimal 4 karakter): " PIN; echo
[ ${#PIN} -lt 4 ] && { echo "PIN terlalu pendek."; exit 1; }

echo "==> [1/6] Install paket"
apt-get update
DEBIAN_FRONTEND=noninteractive apt-get install -y apache2 php libapache2-mod-php php-cli php-mysql mysql-server git rsync openssh-server

# Nama file diawali "zz-" agar dibaca SETELAH mysqld.cnf (bawaan bind-address 127.0.0.1)
echo "==> [2/6] Ubah port MySQL ke 3307 dan izinkan koneksi dari jaringan"
cat > /etc/mysql/mysql.conf.d/zz-kampus.cnf <<CNF
[mysqld]
port = 3307
bind-address = 0.0.0.0
CNF
systemctl restart mysql
mysql -e "SHOW VARIABLES LIKE 'port';"

echo "==> [3/6] Buat database, tabel, dan isi 100.000 data (sekitar 10-60 detik)"
mysql < "$REPO_DIR/database/01_schema.sql"
mysql < "$REPO_DIR/database/02_seed_100k.sql"

echo "==> [4/6] Buat index"
mysql < "$REPO_DIR/database/03_indexes.sql"
mysql < "$REPO_DIR/database/05_v2_nilai_monitoring.sql"   # mata kuliah, nilai, log latency

echo "==> [5/6] Buat user MySQL (lokal untuk web + remote untuk laptop client)"
mysql <<SQL
CREATE USER IF NOT EXISTS '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
CREATE USER IF NOT EXISTS '$DB_USER'@'127.0.0.1' IDENTIFIED BY '$DB_PASS';
CREATE USER IF NOT EXISTS '$DB_USER'@'%' IDENTIFIED BY '$DB_PASS';
ALTER USER '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
ALTER USER '$DB_USER'@'127.0.0.1' IDENTIFIED BY '$DB_PASS';
ALTER USER '$DB_USER'@'%' IDENTIFIED BY '$DB_PASS';
GRANT ALL PRIVILEGES ON kampus_db.* TO '$DB_USER'@'localhost';
GRANT ALL PRIVILEGES ON kampus_db.* TO '$DB_USER'@'127.0.0.1';
GRANT ALL PRIVILEGES ON kampus_db.* TO '$DB_USER'@'%';
FLUSH PRIVILEGES;
SQL

echo "==> [6/6] Deploy web ke $WEB_DIR"
mkdir -p "$WEB_DIR"
rsync -a --delete --exclude config.php "$REPO_DIR/web/" "$WEB_DIR/"
DB_PASS_ESC=$(printf '%s' "$DB_PASS" | sed "s/\\\\/\\\\\\\\/g; s/'/\\\\'/g")
sed "s|'GANTI_PASSWORD'|'$DB_PASS_ESC'|" "$REPO_DIR/web/config.example.php" > "$WEB_DIR/config.php"
php -r '$f=$argv[1]; $c=require $f; $c["admin_pin_hash"]=password_hash($argv[2], PASSWORD_DEFAULT);
file_put_contents($f, "<?php\nreturn " . var_export($c, true) . ";\n");' "$WEB_DIR/config.php" "$PIN"
chown -R www-data:www-data "$WEB_DIR"
chmod 640 "$WEB_DIR/config.php"
# Alamat utama (/) diarahkan ke /mahasiswa/
rm -f /var/www/html/index.html
echo '<?php header("Location: /mahasiswa/");' > /var/www/html/index.php
systemctl restart apache2

if command -v ufw >/dev/null; then
  ufw allow 22/tcp >/dev/null; ufw allow 80/tcp >/dev/null; ufw allow 3307/tcp >/dev/null
  ufw --force enable >/dev/null
fi

IP=$(hostname -I | awk '{print $1}')
echo
echo "SELESAI."
echo "  Web dari laptop : http://$IP/mahasiswa/"
echo "  MySQL dari laptop: host $IP  port 3307  user $DB_USER  database kampus_db"
