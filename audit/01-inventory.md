# 01 — خريطة التطبيق

> قاعدة التدقيق: فرع `audit`، مبني على الإصدار 4 المحلي (commit `3034667`). **فرع main على GitHub لم يصله الإصدار 4 بعد** (فشل الرفع بخطأ 403)، وفيه فقط هيكل React الفارغ.

## البنية

| المجلد | المحتوى |
|---|---|
| `index.php` | نقطة الدخول الوحيدة (Front Controller) |
| `app/Core/` | 20 صنفاً: Router، Auth، Tenant، DB، Csrf، Session، Security، Upload، Migrator، Audit، Logger، Csv… |
| `app/Controllers/` | 21 متحكماً |
| `app/Models/` | Fee، Payment، Result، Curriculum، Student، ClassRoom… |
| `app/Views/` | 60 قالباً PHP (عربية فقط) |
| `app/Upgrade/` | صفحة `/upgrade` المستقلة (ترقية + نسخ احتياطي) |
| `assets/` | Bootstrap RTL، الأيقونات، `app.css`، `app.js` |
| `database/` | `schema.sql` + `upgrade.sql` + `migrations/004_mauritania.sql` |
| `storage/` | cache، logs، uploads (محمي بـ `.htaccess`) |
| `tests/` | خادم محلي + اختبار شامل (44 فحصاً) |

الحجم: 112 ملف PHP في `app/`، نحو 10,560 سطراً.

## نقاط الدخول
- `index.php:13` — استثناء وحيد: `/upgrade` يحمّل `app/Upgrade/page.php` مباشرة.
- كل ما عداه يمر عبر `index.php` ← `app/bootstrap.php` ← `app/routes.php`.
- `.htaccess:20` يمنع الوصول إلى `app|storage|database|docs|tests|vendor`، و`.htaccess:34` يمنع `.sql|.log|.md|.bak|.zip…`.

## الأدوار (`app/routes.php:13-17`)

| الدور | الرقم | الوصول |
|---|---|---|
| مدير | 1 | كل صفحات المدرسة |
| مراقب | 2 | التلاميذ، الأقسام، الغياب، النتائج، الموظفون (بلا مالية) |
| محاسب | 3 | الرسوم، المصاريف، الرواتب، التقرير المالي |
| مالك المنصة | 9 | `/platform/*` + الدخول لأي مدرسة كمدير (دعم فني) |

❗ **لا يوجد دور «أستاذ» ولا «ولي أمر».**

## المسارات (115 مساراً في `app/routes.php`)
- عامة: `/login`، `/register`، `/setup`، `/logo`
- التلاميذ (12): القائمة، الإضافة، الملف، التعديل، الصورة، كشف الحساب، البحث AJAX
- الأقسام والسنوات والمواد (16)، الغياب (9)، النتائج (5)
- الرسوم (10)، المصاريف (6)، الرواتب (6)، الموظفون (5)
- الإدارة: المستخدمون، الإعدادات، سجل النشاط، التقرير المالي
- المالك (`/platform/*`): المدارس، الاشتراكات، المستخدمون، السجلات، الإعدادات

## قاعدة البيانات (`database/schema.sql`)
20 جدولاً، **بلا أي مفتاح أجنبي** (`schema.sql:6` `FOREIGN_KEY_CHECKS=0`). العلاقات منطقية في الكود فقط.

```mermaid
erDiagram
  schools ||--o{ users : school_id
  schools ||--o{ school_years : school_id
  school_years ||--o{ classes : school_year_id
  classes ||--o{ students : class_id
  schools ||--o{ subjects : school_id
  subjects ||--o{ subject_plans : subject_id
  students ||--o{ Results : student_id
  subjects ||--o{ Results : subject_id
  students ||--o{ attendance_students : student_id
  students ||--o{ payments : student_id
  schools ||--o{ employees : school_id
  employees ||--o{ salaries : employee_id
  employees ||--o{ staff_attendance : employee_id
  schools ||--o{ expenses : school_id
  schools ||--o{ subscriptions : school_id
  schools ||--o{ settings : school_id
  schools ||--o{ audit_log : school_id
  users ||--o{ login_attempts : username
```

الفهارس الأساسية موجودة (`school_id` في كل جدول، `uq_result`، `idx_payments_student_period`، `idx_att_date`). الملاحظات في `03-technical.md`.

## البيئة
- **PHP ≥ 8.0** (`declare(strict_types=1)`، `match`، `str_contains`). جُرِّب على PHP 8.3.6 وMariaDB 10.11.
- امتدادات: PDO MySQL، GD (للصور)، mbstring، JSON.
- **بلا Composer وبلا مكتبات PHP خارجية.**
- واجهة: Bootstrap 5.3.3 RTL، Bootstrap Icons 1.11.3 (محلية في `assets/vendor`)، خط IBM Plex Sans Arabic من Google Fonts.
- الإعداد: `app/config/config.php` (مُستثنى من git)، والنموذج في `config.sample.php`.
- الإعدادات لكل مدرسة في جدول `settings` (مفتاح/قيمة).

## بيانات الاختبار المستعملة في هذا التدقيق
`audit/tools/seed.php`:
- مدرستان: «النجاح» (79 تلميذاً) و«الفلاح» (75 تلميذاً).
- 6 أقسام مختبرة: 1AF، 6AF، 1AC، 4AF، 3AC، 1AL.
- **154 تلميذاً** (150 من البذرة و4 من الاختبار الآلي).
- 3,123 درجة، دفعات، وغيابات.
- حالات حدّية مزروعة: تلميذان متساويان تماماً في كل قسم، وتلميذ تنقصه مادة.
