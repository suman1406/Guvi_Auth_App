#!/usr/bin/env bash
set -euo pipefail

APP_NAME="guvi-auth"
APP_SOURCE_DIR="${APP_SOURCE_DIR:-/tmp/guvi/project}"
APP_TARGET_DIR="/var/www/html/${APP_NAME}"
MYSQL_DATABASE="guvi_auth"
MYSQL_USERNAME="guvi_app"
MYSQL_PASSWORD="$(openssl rand -base64 24 | tr -d '=+/' | cut -c1-24)"
MONGODB_DATABASE="guvi_profiles"
REDIS_DATABASE="0"
SESSION_TOKEN_TTL="3600"

if [[ ! -d "${APP_SOURCE_DIR}" ]]; then
    echo "Application source directory not found: ${APP_SOURCE_DIR}"
    echo "Upload the repository to /tmp/guvi or run with APP_SOURCE_DIR=/path/to/project."
    exit 1
fi

export DEBIAN_FRONTEND=noninteractive

apt-get update
apt-get install -y ca-certificates curl gnupg lsb-release unzip apache2 mysql-server redis-server \
    php php-cli php-common php-mysql php-redis php-mongodb libapache2-mod-php

systemctl enable apache2 mysql redis-server
systemctl start apache2 mysql redis-server

if ! command -v mongod >/dev/null 2>&1; then
    install -d -m 0755 /etc/apt/keyrings
    curl -fsSL https://pgp.mongodb.com/server-7.0.asc | gpg --dearmor -o /etc/apt/keyrings/mongodb-server-7.0.gpg
    echo "deb [ arch=amd64,arm64 signed-by=/etc/apt/keyrings/mongodb-server-7.0.gpg ] https://repo.mongodb.org/apt/ubuntu $(lsb_release -cs)/mongodb-org/7.0 multiverse" > /etc/apt/sources.list.d/mongodb-org-7.0.list
    apt-get update
    apt-get install -y mongodb-org
fi

systemctl enable mongod
systemctl start mongod

rm -rf "${APP_TARGET_DIR}"
mkdir -p "${APP_TARGET_DIR}"
cp -R "${APP_SOURCE_DIR}/." "${APP_TARGET_DIR}/"
chown -R www-data:www-data "${APP_TARGET_DIR}"
find "${APP_TARGET_DIR}" -type d -exec chmod 755 {} \;
find "${APP_TARGET_DIR}" -type f -exec chmod 644 {} \;

mysql --protocol=socket <<SQL
CREATE DATABASE IF NOT EXISTS ${MYSQL_DATABASE} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${MYSQL_USERNAME}'@'localhost' IDENTIFIED BY '${MYSQL_PASSWORD}';
GRANT ALL PRIVILEGES ON ${MYSQL_DATABASE}.* TO '${MYSQL_USERNAME}'@'localhost';
FLUSH PRIVILEGES;
SQL

mysql --protocol=socket "${MYSQL_DATABASE}" < "${APP_TARGET_DIR}/database/mysql_schema.sql"

mongosh --quiet <<JS
use ${MONGODB_DATABASE}
db.user_profiles.createIndex({ user_id: 1 }, { unique: true, name: "user_profiles_user_id_unique" })
JS

cat > "${APP_TARGET_DIR}/.env" <<ENV
APP_ENV=production
APP_BASE_URL=http://localhost/${APP_NAME}

MYSQL_HOST=127.0.0.1
MYSQL_PORT=3306
MYSQL_DATABASE=${MYSQL_DATABASE}
MYSQL_USERNAME=${MYSQL_USERNAME}
MYSQL_PASSWORD=${MYSQL_PASSWORD}
MYSQL_CHARSET=utf8mb4

MONGODB_URI=mongodb://127.0.0.1:27017
MONGODB_DATABASE=${MONGODB_DATABASE}
MONGODB_PROFILE_COLLECTION=user_profiles

REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_PASSWORD=
REDIS_DATABASE=${REDIS_DATABASE}
SESSION_TOKEN_TTL=${SESSION_TOKEN_TTL}
ENV

chown www-data:www-data "${APP_TARGET_DIR}/.env"
chmod 640 "${APP_TARGET_DIR}/.env"

a2enmod rewrite >/dev/null
systemctl reload apache2

PUBLIC_IPV4="$(curl -fsS http://169.254.169.254/latest/meta-data/public-ipv4 || true)"

echo "Deployment complete."
echo "Application URL: http://${PUBLIC_IPV4:-your-ec2-public-ip}/${APP_NAME}/index.html"
echo "MySQL database: ${MYSQL_DATABASE}"
echo "MySQL username: ${MYSQL_USERNAME}"
echo "Generated MySQL password is stored only in ${APP_TARGET_DIR}/.env"
