#!/usr/bin/env bash
# إعادة قاعدة الاختبار إلى حالة فارغة ثم تشغيل الاختبار الشامل.
# الاتصال بـ MySQL: DB_NAME / DB_HOST / DB_USER / DB_PASS (افتراضياً: school عبر socket بمستخدم النظام).
set -euo pipefail
cd "$(dirname "$0")/.."
DB="${DB_NAME:-school}"
ARGS=()
[ -n "${DB_HOST:-}" ] && ARGS+=(-h "$DB_HOST" --protocol=TCP)
[ -n "${DB_USER:-}" ] && ARGS+=(-u "$DB_USER")
[ -n "${DB_PASS:-}" ] && ARGS+=("-p$DB_PASS")
mysql "${ARGS[@]}" -e "DROP DATABASE IF EXISTS \`$DB\`; CREATE DATABASE \`$DB\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql "${ARGS[@]}" "$DB" < database/schema.sql
rm -f storage/cache/schema_version
php tests/smoke.php "${BASE_URL:-http://127.0.0.1:8000}" "${SETUP_KEY:-test-setup-key-123456}"
