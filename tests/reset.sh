#!/usr/bin/env bash
# إعادة قاعدة الاختبار إلى حالة فارغة ثم تشغيل الاختبار الشامل
set -euo pipefail
cd "$(dirname "$0")/.."
DB="${DB_NAME:-school}"
mysql -e "DROP DATABASE IF EXISTS \`$DB\`; CREATE DATABASE \`$DB\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql "$DB" < database/schema.sql
rm -f storage/cache/schema_version
php tests/smoke.php "${BASE_URL:-http://127.0.0.1:8000}" "${SETUP_KEY:-test-setup-key-123456}"
