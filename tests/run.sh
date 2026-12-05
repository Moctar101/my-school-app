#!/usr/bin/env bash
# كل الاختبارات بأمر واحد: tests/run.sh

#  0) فحص الترجمة: لا عربية مكتوبة مباشرة، ولا مفتاح ناقص (tests/i18n.php)
#  1) قاعدة فارغة + الاختبار الشامل عبر HTTP (tests/smoke.php)
#  2) بيانات مدرستين (154 تلميذاً) + اختبار الحسابات (tests/calc.php)
#  3) رفع الصور: الأبعاد والذاكرة (tests/upload.php)
#  4) العزل بين المدارس والصلاحيات والاشتراك (tests/isolation.php)
#  5) اختبارات المتصفح tests/e2e/*.js (تُتخطى إن لم يكن Playwright مثبتاً)
# يحتاج: MySQL/MariaDB + app/config/config.php + خادم PHP على BASE_URL (انظر README).
set -euo pipefail
cd "$(dirname "$0")/.."
BASE_URL="${BASE_URL:-http://127.0.0.1:8000}"

php tests/i18n.php
tests/reset.sh
php tests/fixtures/seed.php
php tests/fixtures/seed_terms.php
php tests/calc.php
php tests/upload.php
php tests/isolation.php "$BASE_URL"
if node -e "require('playwright')" 2>/dev/null; then
  for f in tests/e2e/*.js; do node "$f" "$BASE_URL"; done
else
  echo "(تخطي اختبارات المتصفح: Playwright غير مثبت)"
fi
echo "ALL TESTS PASSED"
