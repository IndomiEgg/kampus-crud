#!/usr/bin/env bash
# Update web setelah ada perubahan di GitHub:  sudo bash scripts/deploy.sh
set -euo pipefail
REPO_DIR="$(cd "$(dirname "$0")/.." && pwd)"
WEB_DIR="/var/www/html/mahasiswa"
cd "$REPO_DIR"
sudo -u "$(stat -c %U "$REPO_DIR")" git pull
rsync -a --delete --exclude config.php "$REPO_DIR/web/" "$WEB_DIR/"
chown -R www-data:www-data "$WEB_DIR"
echo "Web diperbarui dari commit: $(git log -1 --oneline)"
