#!/usr/bin/env bash
# يُشغَّل عند كل تشغيل للـ Codespace: يشغّل قاعدة البيانات والموقع على المنفذ 8000.
cd "$(dirname "$0")/../maqalat" || exit 1
sudo service mariadb start >/dev/null 2>&1 || true
if [ -n "$CODESPACE_NAME" ]; then
  # الرابط العام للـ Codespace، لتكون روابط رمز QR والمشاركة صحيحة
  export APP_BASE_URL="https://${CODESPACE_NAME}-8000.${GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN:-app.github.dev}"
fi
pkill -f "php -S 0.0.0.0:8000" 2>/dev/null || true
setsid nohup php -d upload_max_filesize=12M -d post_max_size=64M -d max_file_uploads=20 -d memory_limit=256M \
  -S 0.0.0.0:8000 index.php > /tmp/maqalat-server.log 2>&1 < /dev/null &
echo "الموقع يعمل على المنفذ 8000 ${APP_BASE_URL:+— $APP_BASE_URL}"
