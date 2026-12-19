#!/usr/bin/env bash
# Instal Kas Mendem di Debian/Ubuntu/STB (termasuk terminal CasaOS).
# Satu perintah:
#   curl -fsSL https://raw.githubusercontent.com/cyber0404/kas-mendem/main/install.sh | sudo bash
set -euo pipefail

REPO="https://github.com/cyber0404/kas-mendem.git"
DIR="${INSTALL_DIR:-/var/www/html/kas-mendem}"
DB_NAME="${DB_NAME:-kas_mendem}"
DB_USER="${DB_USER:-kas_mendem}"

if [ "$(id -u)" -ne 0 ]; then
  echo "Jalankan dengan sudo: curl -fsSL https://raw.githubusercontent.com/cyber0404/kas-mendem/main/install.sh | sudo bash"
  exit 1
fi
command -v apt-get >/dev/null || { echo "Skrip ini untuk Debian/Ubuntu."; exit 1; }
case "$DB_NAME$DB_USER" in *[!A-Za-z0-9_]*) echo "DB_NAME/DB_USER hanya boleh huruf, angka, dan _."; exit 1;; esac

export DEBIAN_FRONTEND=noninteractive
echo "[1/5] Memasang Apache, PHP, dan MariaDB..."
apt-get update
apt-get install -y apache2 mariadb-server php libapache2-mod-php php-mysql php-gd php-mbstring php-curl git curl ca-certificates openssl
systemctl enable --now mariadb apache2 2>/dev/null || { service mariadb start || true; service apache2 start || true; }

echo "[2/5] Mengambil kode Kas Mendem ke $DIR ..."
if [ -d "$DIR/.git" ]; then
  git -C "$DIR" pull --ff-only
elif [ -e "$DIR" ] && [ -n "$(ls -A "$DIR" 2>/dev/null)" ]; then
  echo "Folder $DIR sudah berisi file lain. Pindahkan dulu, lalu ulangi."
  exit 1
else
  git clone --depth 1 "$REPO" "$DIR"
fi

echo "[3/5] Menyiapkan database dan config.php..."
mkdir -p "$DIR/uploads/slideshow" "$DIR/uploads/sponsor"
if [ ! -f "$DIR/config.php" ]; then
  DB_PASS="$(openssl rand -hex 16)"
  mysql -e "CREATE DATABASE IF NOT EXISTS \`$DB_NAME\`; CREATE USER IF NOT EXISTS '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS'; ALTER USER '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS'; GRANT ALL PRIVILEGES ON \`$DB_NAME\`.* TO '$DB_USER'@'localhost'; FLUSH PRIVILEGES;"
  cp "$DIR/config.example.php" "$DIR/config.php"
sed -i "s/kas-warga-db/localhost/; s/db_kas_warga/$DB_NAME/; s/admin_desa/$DB_USER/; s/GANTI_PASSWORD_DATABASE/$DB_PASS/" "$DIR/config.php"
else
  echo "config.php lama dipertahankan (database dan password tidak diubah)."
  mysql -e "CREATE DATABASE IF NOT EXISTS \`$DB_NAME\`;"
mysql "$DB_NAME" < "$DIR/skema.sql"
fi

echo "[4/5] Mengatur izin folder uploads..."
chown -R www-data:www-data "$DIR/uploads"
chmod 775 "$DIR/uploads" "$DIR/uploads/slideshow" "$DIR/uploads/sponsor"
chown root:www-data "$DIR/config.php"
chmod 640 "$DIR/config.php"

echo "[5/5] Menyalakan Apache..."
a2enmod rewrite >/dev/null 2>&1 || true
systemctl restart apache2 2>/dev/null || service apache2 restart

IP="$(hostname -I 2>/dev/null | awk '{print $1}')"
echo ""
echo "Selesai. Buka: http://${IP:-localhost}/$(basename "$DIR")/"
echo "Login sebagai kadus, segera ganti password, lalu lengkapi menu Pengaturan."
echo "Jangan unggah config.php ke GitHub. Backup database dan folder uploads secara berkala."
