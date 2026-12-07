#!/usr/bin/env bash
# Install ngrok dan simpan authtoken:  sudo bash scripts/install_ngrok.sh
set -euo pipefail
curl -sSL https://ngrok-agent.s3.amazonaws.com/ngrok.asc | tee /etc/apt/trusted.gpg.d/ngrok.asc >/dev/null
echo "deb https://ngrok-agent.s3.amazonaws.com buster main" | tee /etc/apt/sources.list.d/ngrok.list >/dev/null
apt-get update && apt-get install -y ngrok
read -rp "Tempel authtoken dari https://dashboard.ngrok.com/get-started/your-authtoken : " TOKEN
sudo -u "${SUDO_USER:-$USER}" ngrok config add-authtoken "$TOKEN"
echo "Selesai. Jalankan (tanpa sudo):  ngrok http 80"
