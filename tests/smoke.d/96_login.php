<?php
/**
 * 2-ب (1): دخول أسهل — رابط المدرسة /s/code، تذكّر الرمز، «تذكرني» 30 يوماً وإلغاؤه من «حسابي»،
 * وترقية القاعدة v11 (جدول remember_tokens) على قاعدة قديمة.
 */
declare(strict_types=1);

echo "== 2-ب (1): ترقية القاعدة v11\n";
$marker = dirname(__DIR__, 2) . '/storage/cache/schema_version';
q('DROP TABLE IF EXISTS remember_tokens');
file_put_contents($marker, '10');
$admin->get('/');
check((int) q("SELECT COUNT(*) c FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'remember_tokens'")[0]['c'] === 1
    && trim((string) file_get_contents($marker)) === schema_latest(), 'قاعدة v10 ⇒ أُنشئ remember_tokens وآخر إصدار');

echo "== 2-ب (1): رابط المدرسة\n";
$admin->get('/users');
check(str_contains($admin->last, '/s/najah') && str_contains($admin->last, 'wa.me/?text=') && str_contains($admin->last, 'data-action="copy"'), 'صفحة المستخدمين: الرابط مع نسخ وواتساب');
$g = new Client($base);
$g->get('/s/najah');
check(str_contains($g->last, 'value="najah"') && str_contains($g->last, 'مدرسة النجاح') && str_contains($g->last, 'logo?s=najah'), '/s/najah: الرمز مكتوب واسم المدرسة وشعارها');
check($g->cookie('school_code') === 'najah', 'الرابط يحفظ الرمز على الجهاز');
$g->get('/login');
check(str_contains($g->last, 'value="najah"') && str_contains($g->last, 'data-remember-code'), 'زيارة لاحقة لـ /login: الرمز محفوظ');
$g2 = new Client($base);
$g2->get('/s/nosuchschool', 302);
$g2->follow();
check(str_contains($g2->last, 'لا توجد مدرسة بالرمز'), 'رمز غير موجود ⇒ رسالة واضحة');
$g2->get('/s/Bad_Code', 404);
check(true, 'رمز بحروف غير مسموحة ⇒ 404');
$logo = $g->get('/logo?s=najah');
check(str_starts_with($logo, "\x89PNG") || str_starts_with($logo, "\xFF\xD8"), 'الشعار للزائر برمز المدرسة');

echo "== 2-ب (1): «تذكرني» 30 يوماً\n";
$ua = 'Mozilla/5.0 (Linux; Android 13; SM-A145F) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Mobile Safari/537.36';
$ph = new Client($base);
$ph->ua = $ua;
$ph->get('/login');
$ph->post('/login', ['school_code' => 'najah', 'username' => 'compta', 'password' => 'Hisab2026xx', 'remember' => '1']);
$rem = (string) $ph->cookie('remember');
$tok = q('SELECT * FROM remember_tokens WHERE user_id = (SELECT id FROM users WHERE school_id = ? AND username = ?)', [$schoolId, 'compta']);
check((bool) preg_match('/^[a-f0-9]{24}\.[a-f0-9]{64}$/', $rem) && count($tok) === 1, 'كعكة remember وسطر واحد في القاعدة');
[$sel, $val] = explode('.', $rem);
check($tok[0]['selector'] === $sel && $tok[0]['token_hash'] === hash('sha256', $val) && !str_contains(json_encode($tok), $val), 'القاعدة تحفظ البصمة فقط لا الرمز نفسه');
check($tok[0]['device'] === 'Android · Chrome' && substr($tok[0]['expires_at'], 0, 10) === date('Y-m-d', strtotime('+30 days')), 'وصف الجهاز وانتهاء بعد 30 يوماً');
$ph->dropCookie('SCHOOLSID'); // أُغلق المتصفح
$ph->get('/');
check(str_contains($ph->last, 'data-csrf') && !str_contains($ph->last, 'name="password"'), 'بعد إغلاق المتصفح: دخول تلقائي دون كلمة مرور');
check(q('SELECT last_used_at FROM remember_tokens WHERE selector = ?', [$sel])[0]['last_used_at'] !== null, 'سُجّل آخر استعمال');
// جلسة انتهت بالخمول ⇒ تُستعاد من «تذكرني» دون رسالة «انتهت الجلسة»
$ph->get('/profile');
check(str_contains($ph->last, 'Android · Chrome') && str_contains($ph->last, 'هذا الجهاز'), '«حسابي»: الجهاز ظاهر ومعلَّم «هذا الجهاز»');

// سرقة الكعكة إلى متصفح آخر لا تكفي (بصمة المتصفح)
$thief = new Client($base);
$thief->ua = 'Mozilla/5.0 (Windows NT 10.0) Firefox/121.0';
$thief->get('/login');
$jar = (new ReflectionProperty(Client::class, 'jar'))->getValue($thief);
file_put_contents($jar, "127.0.0.1\tFALSE\t/\tFALSE\t0\tremember\t$rem\n", FILE_APPEND);
$thief->get('/', 302);
check(str_contains((string) $thief->location, '/login') && q('SELECT COUNT(*) c FROM remember_tokens WHERE selector = ?', [$sel])[0]['c'] === 0, 'كعكة مسروقة في متصفح آخر ⇒ مرفوضة وأُلغي الرمز');

// جهاز ثانٍ + إلغاء جهاز واحد من «حسابي»
$ph2 = new Client($base);
$ph2->ua = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Version/17.0 Mobile/15E148 Safari/604.1';
$ph2->get('/login');
$ph2->post('/login', ['school_code' => 'najah', 'username' => 'compta', 'password' => 'Hisab2026xx', 'remember' => '1']);
$ph->post('/login', ['school_code' => 'najah', 'username' => 'compta', 'password' => 'Hisab2026xx', 'remember' => '1'], 302);
$ph->get('/profile');
check(substr_count($ph->last, '/revoke"') === 2 && str_contains($ph->last, 'iPhone · Safari') && str_contains($ph->last, 'revoke-all'), 'جهازان ظاهران مع «إلغاء على كل الأجهزة»');
$idIphone = (int) q("SELECT id FROM remember_tokens WHERE device = 'iPhone · Safari'")[0]['id'];
$ph->post('/profile/devices/' . $idIphone . '/revoke', []);
check(str_contains($ph->follow(), 'أُلغي'), 'إلغاء جهاز iPhone');
$ph2->dropCookie('SCHOOLSID');
$ph2->get('/', 302);
check(str_contains((string) $ph2->location, '/login'), 'iPhone بعد الإلغاء ⇒ يُطلب الدخول');
// لا يستطيع مستخدم إلغاء جهاز غيره
$adminTok = q('SELECT id FROM remember_tokens LIMIT 1')[0]['id'];
$surv->post('/profile/devices/' . $adminTok . '/revoke', [], 404);
check(true, 'إلغاء جهاز مستخدم آخر ⇒ 404');

// تغيير كلمة المرور يلغي الأجهزة الأخرى ويُبقي هذا الجهاز
$ph2->get('/login');
$ph2->post('/login', ['school_code' => 'najah', 'username' => 'compta', 'password' => 'Hisab2026xx', 'remember' => '1']);
$ph->get('/profile');
$ph->post('/profile/password', ['current_password' => 'Hisab2026xx', 'password' => 'Hisab2027yy', 'password_confirmation' => 'Hisab2027yy']);
$left = q("SELECT device FROM remember_tokens WHERE user_id = (SELECT id FROM users WHERE school_id = ? AND username = 'compta')", [$schoolId]);
check(count($left) === 1 && $left[0]['device'] === 'Android · Chrome', 'تغيير كلمة المرور: أُلغيت الأجهزة الأخرى وبقي هذا');
$ph->get('/profile');
$ph->post('/profile/password', ['current_password' => 'Hisab2027yy', 'password' => 'Hisab2026xx', 'password_confirmation' => 'Hisab2026xx']);

// الخروج يلغي «تذكرني» على هذا الجهاز
$ph->get('/profile');
$ph->post('/logout', []);
check($ph->cookie('remember') === null && q("SELECT COUNT(*) c FROM remember_tokens WHERE device = 'Android · Chrome'")[0]['c'] === 0, 'الخروج: حُذفت الكعكة والسطر');
$ph->dropCookie('SCHOOLSID');
$ph->get('/', 302);
check(str_contains((string) $ph->location, '/login'), 'بعد الخروج لا دخول تلقائي');

// تعطيل الحساب من المدير يلغي «تذكرني»
$ph->get('/login');
$ph->post('/login', ['school_code' => 'najah', 'username' => 'compta', 'password' => 'Hisab2026xx', 'remember' => '1']);
check(q("SELECT COUNT(*) c FROM remember_tokens WHERE device = 'Android · Chrome'")[0]['c'] === 1, 'تذكرني من جديد');
$accId = (int) q("SELECT id FROM users WHERE school_id = ? AND username = 'compta'", [$schoolId])[0]['id'];
q('UPDATE users SET is_active = 0 WHERE id = ?', [$accId]);
$ph->dropCookie('SCHOOLSID');
$ph->get('/', 302);
check(q('SELECT COUNT(*) c FROM remember_tokens WHERE user_id = ?', [$accId])[0]['c'] === 0, 'حساب معطّل ⇒ رفض «تذكرني» وحذفه');
q('UPDATE users SET is_active = 1 WHERE id = ?', [$accId]);

// المالك لا يُتاح له «تذكرني»
$o2 = new Client($base);
$o2->get('/login');
$o2->post('/login', ['school_code' => '', 'username' => 'owner', 'password' => 'Platf0rm2026', 'remember' => '1']);
check($o2->cookie('remember') === null, 'مالك المنصة: لا «تذكرني»');
// دخول عادي دون الخيار لا يترك كعكة
$n = new Client($base);
$n->get('/login');
$n->post('/login', ['school_code' => 'najah', 'username' => 'surv', 'password' => 'Raqib2026xx']);
check($n->cookie('remember') === null, 'دون اختيار «تذكرني»: لا كعكة');
