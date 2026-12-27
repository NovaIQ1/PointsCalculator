#!/usr/bin/env bash
# يُشغَّل مرة واحدة عند إنشاء الـ Codespace: يثبّت PHP و MariaDB.
set -e
export DEBIAN_FRONTEND=noninteractive
sudo apt-get update -y
sudo apt-get install -y --no-install-recommends \
  mariadb-server php8.3-cli php8.3-mysql php8.3-gd php8.3-mbstring php8.3-zip php8.3-xml php8.3-curl
sudo service mariadb start
# مثل XAMPP: المستخدم root بدون كلمة مرور، حتى يعمل config.php كما هو.
# هذا للمعاينة فقط داخل Codespace خاص، وليس لخادم حقيقي.
sudo mysql -e "ALTER USER 'root'@'localhost' IDENTIFIED VIA unix_socket OR mysql_native_password USING PASSWORD(''); FLUSH PRIVILEGES;"
