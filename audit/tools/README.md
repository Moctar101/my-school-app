# أدوات التدقيق

| الأداة | الاستعمال |
|---|---|
| `snap.js` | لقطات قبل/بعد على 360 و1366 |
| `touch.js` | قياس أهداف اللمس (< 44px) وأصغر خط |
| `shots.js` · `perf.php` · `tenant_scan.php` | أدوات تقرير التدقيق |

نُقلت اختبارات التدقيق إلى `tests/` لتصبح دائمة (المرحلة 1، المهمة 11):

- `calc_test.php` ← `tests/calc.php`
- `idor_test.php` ← `tests/isolation.php`
- `seed*.php` ← `tests/fixtures/`

وتُشغَّل كلها بـ `tests/run.sh`. أما `calc_result.txt` و`idor_result.txt` فهي نتائج وقت التدقيق كما كانت.
