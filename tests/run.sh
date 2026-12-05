#!/usr/bin/env bash
# كل الاختبارات بأمر واحد: tests/run.sh
#  0) الترقية التلقائية من مخطط الإصدار 4 مع بيانات وتكرارات (tests/migrate.php)
#  1) قاعدة فارغة + الاختبار الشامل عبر HTTP (tests/smoke.php)
#  2) بيانات مدرستين (154 تلميذاً) + اختبار الحسابات (tests/calc.php)
#  3) رفع الصور: الأبعاد والذاكرة (tests/upload.php)
#  4) العزل بين المدارس والصلاحيات والاشتراك (tests/isolation.php)
# يحتاج: MySQL/MariaDB + app/config/config.php + خادم PHP على BASE_URL (انظر README).
set -euo pipefail
cd "$(dirname "$0")/.."
BASE_URL="${BASE_URL:-http://127.0.0.1:8000}"
php tests/migrate.php          # الترقية التلقائية من الإصدار 4 (يمسح القاعدة؛ reset.sh يعيد بناءها)
tests/reset.sh
php tests/fixtures/seed.php
php tests/fixtures/seed_terms.php
php tests/calc.php
php tests/upload.php
php tests/isolation.php "$BASE_URL"
echo "ALL TESTS PASSED"
