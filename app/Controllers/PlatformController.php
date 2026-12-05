<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csv;
use App\Core\DB;
use App\Core\Paginator;
use App\Core\Session;
use App\Core\Settings;
use App\Core\Tenant;
use App\Core\Upload;
use App\Core\Validator;
use App\Models\Curriculum;

/** لوحة تحكم مالك المنصة */
final class PlatformController extends Controller
{
    private function state(array $s): string
    {
        return Tenant::state($s);
    }

    // =====================================================================
    // الرئيسية
    // =====================================================================
    public function dashboard(): void
    {
        $schools = DB::all('SELECT * FROM schools ORDER BY id DESC');
        $byState = ['active' => 0, 'readonly' => 0, 'pending' => 0, 'suspended' => 0, 'expired' => 0];
        $expiring = [];
        foreach ($schools as $s) {
            $st = $this->state($s);
            $byState[$st] = ($byState[$st] ?? 0) + 1;
            $left = Tenant::daysLeft($s);
            if ($st === 'active' && $left !== null && $left <= 14) {
                $s['days_left'] = $left;
                $expiring[] = $s;
            }
        }
        $yearStart = date('Y-01-01');
        // تسجيلات المدارس آخر 12 شهراً
        $signups = [];
        for ($i = 11; $i >= 0; $i--) {
            $signups[date('Y-m', strtotime("first day of -$i month"))] = 0;
        }
        foreach ($schools as $s) {
            $k = substr((string) $s['created_at'], 0, 7);
            if (isset($signups[$k])) {
                $signups[$k]++;
            }
        }
        $chart = ['labels' => array_map(static fn($k) => month_name((int) substr($k, 5, 2)), array_keys($signups)),
            'series' => [['name' => __('nouveaux_etablissements'), 'values' => array_values($signups)]]];

        $this->view('platform/dashboard', [
            'pageTitle' => __('tableau_de_bord_plateforme'),
            'byState'   => $byState,
            'total'     => count($schools),
            // طلبات قديمة قيد المراجعة + مدارس سُجّلت آخر 14 يوماً (تُفعَّل تلقائياً ويمكن إيقافها من هنا)
            'pending'   => array_values(array_filter($schools, fn($s) => $s['status'] === 'pending'
                || ($s['created_at'] ?? '') >= date('Y-m-d', strtotime('-14 days')))),
            'expiring'  => $expiring,
            'students'  => (int) DB::value('SELECT COUNT(*) FROM students WHERE archived_at IS NULL'),
            'users'     => (int) DB::value('SELECT COUNT(*) FROM users WHERE school_id IS NOT NULL AND is_active = 1'),
            'revenueYear' => (float) DB::value('SELECT COALESCE(SUM(amount),0) FROM subscriptions WHERE paid_at >= ?', [$yearStart]),
            'revenueMonth' => (float) DB::value('SELECT COALESCE(SUM(amount),0) FROM subscriptions WHERE paid_at >= ?', [date('Y-m-01')]),
            'errors24h' => $this->countErrors(1),
            'failed24h' => (int) DB::value('SELECT COUNT(*) FROM login_attempts WHERE success = 0 AND attempted_at >= ?', [date('Y-m-d H:i:s', time() - 86400)]),
            'activeToday' => (int) DB::value('SELECT COUNT(DISTINCT school_id) FROM users WHERE last_login_at >= ? AND school_id IS NOT NULL', [date('Y-m-d 00:00:00')]),
            'chart'     => $chart,
            'maintenance' => Settings::platform('maintenance') === '1',
        ]);
    }

    // =====================================================================
    // المدارس
    // =====================================================================
    public function schools(): void
    {
        $q = mb_substr((string) $this->query('q', ''), 0, 80);
        $state = (string) $this->query('state', '');
        $rows = DB::all(
            "SELECT s.*,
                (SELECT COUNT(*) FROM students st WHERE st.school_id = s.id AND st.archived_at IS NULL) AS students,
                (SELECT COUNT(*) FROM users u WHERE u.school_id = s.id) AS users_count,
                (SELECT MAX(u.last_login_at) FROM users u WHERE u.school_id = s.id) AS last_login
             FROM schools s " . ($q !== '' ? "WHERE s.name LIKE ? ESCAPE '!' OR s.city LIKE ? ESCAPE '!' OR s.phone LIKE ? ESCAPE '!'" : '') . '
             ORDER BY s.id DESC',
            $q !== '' ? [DB::like($q), DB::like($q), DB::like($q)] : []
        );
        foreach ($rows as &$r) {
            $r['state'] = $this->state($r);
            $r['days_left'] = Tenant::daysLeft($r);
        }
        unset($r);
        if ($state !== '') {
            // «منتهية» تشمل أيضاً من هي في مهلة القراءة فقط
            $rows = array_values(array_filter($rows, static fn($r) => $r['state'] === $state || ($state === 'expired' && $r['state'] === 'readonly')));
        }
        if ($this->query('export') === '1') {
            Csv::download('schools', [__('n'), __('etablissement'), __('ville'), __('telephone'), __('type'), __('statut'), __('valide_jusqu_au'), __('eleves'), __('date_d_inscription')],
                array_map(static fn($r) => [$r['id'], $r['name'], $r['city'], $r['phone'], Curriculum::stages()[$r['stage']] ?? $r['stage'],
                    $r['state'], Tenant::validUntil($r) ?? __('exonere'), $r['students'], $r['created_at']], $rows));
        }
        $this->view('platform/schools', ['pageTitle' => __('etablissements'), 'rows' => $rows, 'q' => $q, 'state' => $state]);
    }

    private function school(int $id): array
    {
        return DB::one('SELECT * FROM schools WHERE id = ?', [$id]) ?? $this->notFound(__('etablissement_introuvable'));
    }

    public function showSchool(int $id): void
    {
        $s = $this->school($id);
        $count = static fn(string $t, string $extra = '') => (int) DB::value("SELECT COUNT(*) FROM $t WHERE school_id = ? $extra", [$id]);
        $this->view('platform/school', [
            'pageTitle' => $s['name'],
            's' => $s, 'state' => $this->state($s), 'daysLeft' => Tenant::daysLeft($s), 'until' => Tenant::validUntil($s),
            'stats' => [
                __('eleves') => $count('students', 'AND archived_at IS NULL'), __('classes') => $count('classes'),
                __('personnel') => $count('employees'), __('table.payments') => $count('payments'), __('notes') => $count('results'),
                __('stats.absence_records') => $count('attendance_students'),
            ],
            'users' => DB::all('SELECT id, username, full_name, role_id, is_active, is_tester, last_login_at FROM users WHERE school_id = ? ORDER BY role_id', [$id]),
            'subs' => DB::all('SELECT sb.*, u.full_name AS by_name FROM subscriptions sb LEFT JOIN users u ON u.id = sb.created_by WHERE sb.school_id = ? ORDER BY sb.id DESC', [$id]),
            'activity' => DB::all('SELECT a.*, u.full_name FROM audit_log a LEFT JOIN users u ON u.id = a.user_id WHERE a.school_id = ? ORDER BY a.id DESC LIMIT 15', [$id]),
            'trialDays' => (int) Settings::platform('trial_days', 14),
            'demoPassword' => (int) $s['is_demo'] ? \App\Models\Demo::password() : null,
        ]);
    }

    /** إنشاء مدرسة العرض (أو فتح الموجودة) */
    public function createDemo(): void
    {
        $existed = \App\Models\Demo::find() !== null;
        @set_time_limit(60);
        $id = \App\Models\Demo::create();
        if (!$existed) {
            Audit::log('create', 'school', $id, ['demo' => true], $id);
        }
        $this->flash('success', $existed ? __('l_etablissement_de_demonstration_existe') : __('etablissement_de_demonstration_cree_6_cl'));
        $this->redirect('/platform/schools/' . $id);
    }

    /** إعادة مدرسة العرض إلى حالتها الأولى */
    public function resetDemo(int $id): void
    {
        $s = $this->school($id);
        if (!(int) $s['is_demo']) {
            $this->flash('danger', __('la_reinitialisation_n_est_possible_que'));
            $this->redirect('/platform/schools/' . $id);
        }
        @set_time_limit(60);
        \App\Models\Demo::reset($id);
        Audit::log('update', 'school', $id, ['demo_reset' => true], $id);
        $this->flash('success', __('l_etablissement_de_demonstration_a_ete'));
        $this->redirect('/platform/schools/' . $id);
    }

    public function updateSchool(int $id): void
    {
        $this->school($id);
        [$d, $err] = Validator::make($_POST, [
            'name' => 'required|string|max:150', 'name_fr' => 'nullable|string|max:150', 'city' => 'nullable|string|max:80',
            'phone' => 'nullable|string|max:40', 'email' => 'nullable|string|max:120', 'stage' => 'required|in:primary,secondary,both',
            'notes' => 'nullable|string|max:2000', 'code' => 'required|school_code',
        ]);
        if (!$err && (int) DB::value('SELECT COUNT(*) FROM schools WHERE code = ? AND id <> ?', [$d['code'], $id]) > 0) {
            $err['code'] = __('ce_code_est_deja_utilise_par');
        }
        if ($err) {
            $this->flash('danger', implode("\n", $err));
            $this->redirect('/platform/schools/' . $id);
        }
        DB::run('UPDATE schools SET code = ?, name = ?, name_fr = ?, city = ?, phone = ?, email = ?, stage = ?, notes = ? WHERE id = ?',
            [$d['code'], $d['name'], $d['name_fr'], $d['city'], $d['phone'], $d['email'], $d['stage'], $d['notes'], $id]);
        Settings::set('school_name', (string) $d['name'], $id);
        Audit::log('update', 'school', $id, ['name' => $d['name']], $id);
        $this->flash('success', __('donnees_de_l_etablissement_enregistrees'));
        $this->redirect('/platform/schools/' . $id);
    }

    public function activate(int $id): void
    {
        $s = $this->school($id);
        $trial = $s['trial_ends'] ?: date('Y-m-d', strtotime('+' . (int) Settings::platform('trial_days', 14) . ' days'));
        DB::run("UPDATE schools SET status = 'active', activated_at = COALESCE(activated_at, ?), trial_ends = ? WHERE id = ?", [date('Y-m-d H:i:s'), $trial, $id]);
        Audit::log('activate', 'school', $id, ['trial_ends' => $trial], $id);
        $this->flash('success', __('etablissement_active') . $s['name'] . __('periode_d_essai_jusqu_au') . $trial . '.');
        $this->back('/platform/schools/' . $id);
    }

    public function suspend(int $id): void
    {
        $s = $this->school($id);
        DB::run("UPDATE schools SET status = 'suspended' WHERE id = ?", [$id]);
        Audit::log('suspend', 'school', $id, ['reason' => mb_substr((string) ($_POST['reason'] ?? ''), 0, 200)], $id);
        $this->flash('success', __('etablissement_suspendu') . $s['name'] . __('ses_donnees_sont_conservees_et_il'));
        $this->back('/platform/schools/' . $id);
    }

    public function toggleExempt(int $id): void
    {
        $s = $this->school($id);
        $new = (int) $s['is_exempt'] === 1 ? 0 : 1;
        DB::run('UPDATE schools SET is_exempt = ? WHERE id = ?', [$new, $id]);
        Audit::log('subscription', 'school', $id, ['exempt' => $new], $id);
        $this->flash('success', $new ? __('l_etablissement_est_exonere_d_abonnement') : __('exoneration_annulee'));
        $this->redirect('/platform/schools/' . $id);
    }

    /** تسجيل دفعة اشتراك وتمديد الصلاحية */
    public function addSubscription(int $id): void
    {
        $s = $this->school($id);
        [$d, $err] = Validator::make($_POST, [
            'amount' => 'required|numeric|min:0|max:100000000', 'paid_at' => 'required|date', 'until' => 'required|date',
            'method' => 'nullable|string|max:40', 'note' => 'nullable|string|max:255',
        ]);
        if (!$err && $d['until'] < today()) {
            $err['until'] = __('la_date_de_fin_est_dans');
        }
        if ($err) {
            $this->flash('danger', implode("\n", $err));
            $this->redirect('/platform/schools/' . $id);
        }
        $from = max(today(), (string) (Tenant::validUntil($s) ?? today()));
        DB::insert('subscriptions', ['school_id' => $id, 'amount' => $d['amount'], 'paid_at' => $d['paid_at'], 'period_from' => min($from, $d['until']),
            'period_to' => $d['until'], 'method' => $d['method'], 'note' => $d['note'], 'created_by' => Auth::id(), 'created_at' => date('Y-m-d H:i:s')]);
        DB::run("UPDATE schools SET paid_until = ?, status = CASE WHEN status = 'pending' THEN 'active' ELSE status END,
                 activated_at = COALESCE(activated_at, ?) WHERE id = ?", [$d['until'], date('Y-m-d H:i:s'), $id]);
        Audit::log('subscription', 'school', $id, ['amount' => $d['amount'], 'until' => $d['until']], $id);
        $this->flash('success', __('abonnement_enregistre_l_etablissement_es') . $d['until'] . '.');
        $this->redirect('/platform/schools/' . $id);
    }

    public function deleteSubscription(int $id): void
    {
        $sub = DB::one('SELECT * FROM subscriptions WHERE id = ?', [$id]) ?? $this->notFound();
        DB::run('DELETE FROM subscriptions WHERE id = ?', [$id]);
        $last = DB::value('SELECT MAX(period_to) FROM subscriptions WHERE school_id = ?', [(int) $sub['school_id']]);
        DB::run('UPDATE schools SET paid_until = ? WHERE id = ?', [$last ?: null, (int) $sub['school_id']]);
        Audit::log('delete', 'school', (int) $sub['school_id'], ['subscription' => $id, 'amount' => $sub['amount']], (int) $sub['school_id']);
        $this->flash('success', __('paiement_d_abonnement_supprime_et_date'));
        $this->redirect('/platform/schools/' . $sub['school_id']);
    }

    /** إعادة تعيين كلمة مرور مستخدم في مدرسة (تُعرض مرة واحدة) */
    public function resetPassword(int $userId): void
    {
        $u = DB::one('SELECT * FROM users WHERE id = ? AND role_id <> ?', [$userId, Auth::OWNER]) ?? $this->notFound();
        $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ';
        $pw = '';
        for ($i = 0; $i < 8; $i++) {
            $pw .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        $pw .= random_int(10, 99);
        DB::run('UPDATE users SET password_hash = ?, is_active = 1 WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $userId]);
        DB::run('DELETE FROM login_attempts WHERE username = ?', [$u['username']]);
        Audit::log('password_change', 'user', $userId, ['by_owner' => true], $u['school_id']);
        $this->flash('success', __('msg.new_password', ['user' => $u['username'], 'pw' => $pw]));
        $this->back('/platform/users');
    }

    public function toggleUser(int $userId): void
    {
        $u = DB::one('SELECT * FROM users WHERE id = ?', [$userId]) ?? $this->notFound();
        if ($userId === Auth::id()) {
            $this->flash('danger', __('vous_ne_pouvez_pas_desactiver_votre'));
            $this->back('/platform/users');
        }
        $field = ($_POST['field'] ?? '') === 'is_tester' ? 'is_tester' : 'is_active';
        $new = (int) $u[$field] === 1 ? 0 : 1;
        DB::run("UPDATE users SET $field = ? WHERE id = ?", [$new, $userId]);
        Audit::log('update', 'user', $userId, [$field => $new], $u['school_id']);
        $this->flash('success', __('mis_a_jour'));
        $this->back('/platform/users');
    }

    /** الدخول إلى مدرسة كمدير لها (للدعم الفني) — يُسجَّل في سجل المدرسة */
    public function impersonate(int $id): void
    {
        $s = $this->school($id);
        Session::regenerate();
        $_SESSION['impersonate'] = $id;
        Tenant::reset();
        Audit::log('impersonate', 'school', $id, ['school' => $s['name']], $id);
        $this->flash('info', __('vous_etes_maintenant_dans') . $s['name'] . __('avec_les_droits_de_directeur_toutes'));
        $this->redirect('/');
    }

    public function leave(): void
    {
        $id = (int) ($_SESSION['impersonate'] ?? 0);
        unset($_SESSION['impersonate']);
        Session::regenerate();
        Tenant::reset();
        $this->redirect($id ? '/platform/schools/' . $id : '/platform');
    }

    /** حذف مدرسة نهائياً (فقط إن لم تكن فيها بيانات تلاميذ) */
    public function deleteSchool(int $id): void
    {
        $s = $this->school($id);
        if (!(int) $s['is_demo'] && (int) DB::value('SELECT COUNT(*) FROM students WHERE school_id = ?', [$id]) > 0) {
            $this->flash('danger', __('l_etablissement_contient_des_eleves_susp'));
            $this->redirect('/platform/schools/' . $id);
        }
        if (($_POST['confirm_name'] ?? '') !== $s['name']) {
            $this->flash('danger', __('saisissez_le_nom_exact_de_l'));
            $this->redirect('/platform/schools/' . $id);
        }
        DB::transaction(static function () use ($id) {
            \App\Models\School::wipe($id);
            DB::run('DELETE FROM schools WHERE id = ?', [$id]);   // الاشتراكات تُحذف معها (ON DELETE CASCADE)
        });
        Audit::log('delete', 'school', $id, ['name' => $s['name']], null);
        $this->flash('success', __('etablissement_supprime') . $s['name'] . '».');
        $this->redirect('/platform/schools');
    }

    // =====================================================================
    // الاشتراكات
    // =====================================================================
    public function subscriptions(): void
    {
        $from = $this->queryDate('from') ?? date('Y-01-01');
        $to = $this->queryDate('to') ?? today();
        $rows = DB::all(
            'SELECT sb.*, s.name AS school_name, u.full_name AS by_name FROM subscriptions sb JOIN schools s ON s.id = sb.school_id
             LEFT JOIN users u ON u.id = sb.created_by WHERE sb.paid_at BETWEEN ? AND ? ORDER BY sb.paid_at DESC, sb.id DESC',
            [$from, $to]
        );
        if ($this->query('export') === '1') {
            Csv::download('subscriptions', [__('date'), __('etablissement'), __('montant'), __('du'), __('au'), __('mode'), __('remarque')],
                array_map(static fn($r) => [$r['paid_at'], $r['school_name'], $r['amount'], $r['period_from'], $r['period_to'], $r['method'], $r['note']], $rows));
        }
        $this->view('platform/subscriptions', ['pageTitle' => __('abonnements'), 'rows' => $rows, 'from' => $from, 'to' => $to,
            'total' => array_sum(array_map(static fn($r) => (float) $r['amount'], $rows))]);
    }

    // =====================================================================
    // المستخدمون
    // =====================================================================
    public function users(): void
    {
        $q = mb_substr((string) $this->query('q', ''), 0, 80);
        $w = '1=1';
        $p = [];
        if ($q !== '') {
            $w = "(u.username LIKE ? ESCAPE '!' OR u.full_name LIKE ? ESCAPE '!' OR s.name LIKE ? ESCAPE '!')";
            $p = [DB::like($q), DB::like($q), DB::like($q)];
        }
        if ($this->query('testers') === '1') {
            $w .= ' AND u.is_tester = 1';
        }
        $pg = new Paginator((int) DB::value("SELECT COUNT(*) FROM users u LEFT JOIN schools s ON s.id = u.school_id WHERE $w", $p), 40);
        $this->view('platform/users', [
            'pageTitle' => __('tous_les_utilisateurs'), 'q' => $q, 'pg' => $pg,
            'rows' => DB::all("SELECT u.id, u.username, u.full_name, u.role_id, u.is_active, u.is_tester, u.last_login_at, u.school_id, s.name AS school_name
                               FROM users u LEFT JOIN schools s ON s.id = u.school_id WHERE $w ORDER BY u.role_id = 9 DESC, u.id DESC LIMIT ? OFFSET ?",
                [...$p, $pg->perPage, $pg->offset()]),
        ]);
    }

    /** إضافة مالك/مشرف منصة آخر */
    public function addOwner(): void
    {
        [$d, $err] = Validator::make($_POST, ['username' => 'required|username', 'full_name' => 'required|string|max:150', 'password' => 'required|string']);
        if (!$err && (int) DB::value('SELECT COUNT(*) FROM users WHERE username = ?', [$d['username']]) > 0) {
            $err['username'] = __('nom_d_utilisateur_deja_utilise');
        }
        if (!$err && ($p = Auth::passwordProblem((string) $d['password'], (string) $d['username']))) {
            $err['password'] = $p;
        }
        if ($err) {
            $this->flash('danger', implode("\n", $err));
            $this->redirect('/platform/users');
        }
        $id = DB::insert('users', ['school_id' => null, 'username' => $d['username'], 'full_name' => $d['full_name'], 'role_id' => Auth::OWNER,
            'password_hash' => password_hash((string) $d['password'], PASSWORD_DEFAULT), 'is_active' => 1]);
        Audit::log('create', 'user', $id, ['owner' => true], null);
        $this->flash('success', __('compte_administrateur_de_la_plateforme_a'));
        $this->redirect('/platform/users');
    }

    // =====================================================================
    // إعدادات المنصة والصيانة
    // =====================================================================
    public function settings(): void
    {
        $this->view('platform/settings', ['pageTitle' => __('parametres_de_la_plateforme'), 's' => Settings::all(0)]);
    }

    public function saveSettings(): void
    {
        [$d, $err] = Validator::make($_POST, [
            'platform_name' => 'required|string|max:120', 'platform_phone' => 'nullable|string|max:40',
            'platform_whatsapp' => 'nullable|string|max:40', 'platform_email' => 'nullable|string|max:120',
            'trial_days' => 'required|int|min:0|max:365', 'price_text' => 'nullable|string|max:500',
            'maintenance_message' => 'nullable|string|max:500', 'announcement' => 'nullable|string|max:500',
        ]);
        [$logo, $logoErr] = Upload::image($_FILES['logo'] ?? [], 'branding', 400, 'png');
        if ($logoErr) {
            $err['logo'] = $logoErr;
        }
        if ($err) {
            $this->flash('danger', implode("\n", $err));
            $this->redirect('/platform/settings');
        }
        foreach ($d as $k => $v) {
            Settings::set($k, (string) ($v ?? ''), 0);
        }
        Settings::set('registration_open', !empty($_POST['registration_open']) ? '1' : '0', 0);
        Settings::set('maintenance', !empty($_POST['maintenance']) ? '1' : '0', 0);
        if ($logo) {
            Upload::remove('branding', (string) Settings::platform('logo_file', ''));
            Settings::set('logo_file', $logo, 0);
        }
        Audit::log('settings', 'platform', null, ['maintenance' => !empty($_POST['maintenance'])], null);
        $this->flash('success', __('parametres_de_la_plateforme_enregistres'));
        $this->redirect('/platform/settings');
    }

    // =====================================================================
    // الأخطاء والسجل
    // =====================================================================
    private function logFiles(): array
    {
        $files = glob(BASE_PATH . '/storage/logs/app-*.log') ?: [];
        rsort($files);
        return $files;
    }

    private function countErrors(int $days): int
    {
        $since = date('Y-m-d H:i:s', time() - 86400 * $days);
        $n = 0;
        foreach (array_slice($this->logFiles(), 0, 2) as $f) {
            foreach (file($f, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
                if (preg_match('/^\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\] #/', $line, $m) && $m[1] >= $since) {
                    $n++;
                }
            }
        }
        return $n;
    }

    public function logs(): void
    {
        $entries = [];
        foreach (array_slice($this->logFiles(), 0, 3) as $f) {
            $current = null;
            foreach (file($f, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
                if (preg_match('/^\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\] (#\w+ )?(.*)$/', $line, $m)) {
                    if ($current) {
                        $entries[] = $current;
                    }
                    $current = ['time' => $m[1], 'ref' => trim($m[2] ?? '', '# '), 'message' => $m[3], 'trace' => []];
                } elseif ($current && count($current['trace']) < 12) {
                    $current['trace'][] = $line;
                }
            }
            if ($current) {
                $entries[] = $current;
            }
        }
        usort($entries, static fn($a, $b) => strcmp($b['time'], $a['time']));
        $kind = (string) $this->query('kind', 'errors');
        if ($kind === 'errors') {
            $entries = array_values(array_filter($entries, static fn($e) => $e['ref'] !== ''));
        }
        $this->view('platform/logs', ['pageTitle' => __('erreurs_et_journaux'), 'entries' => array_slice($entries, 0, 200), 'kind' => $kind,
            'files' => array_map(static fn($f) => ['name' => basename($f), 'size' => filesize($f)], $this->logFiles())]);
    }

    public function clearLogs(): void
    {
        foreach ($this->logFiles() as $f) {
            @unlink($f);
        }
        Audit::log('delete', 'platform', null, ['logs' => 'cleared'], null);
        $this->flash('success', __('fichiers_journaux_effaces'));
        $this->redirect('/platform/logs');
    }

    public function audit(): void
    {
        $schoolId = $this->queryInt('school_id');
        $action = array_key_exists((string) $this->query('action'), Audit::labels()) ? $this->query('action') : '';
        $w = ['1=1'];
        $p = [];
        if ($schoolId) {
            $w[] = 'a.school_id = ?';
            $p[] = $schoolId;
        }
        if ($action) {
            $w[] = 'a.action = ?';
            $p[] = $action;
        }
        $where = implode(' AND ', $w);
        $pg = new Paginator((int) DB::value("SELECT COUNT(*) FROM audit_log a WHERE $where", $p), 50);
        $this->view('platform/audit', [
            'pageTitle' => __('journal_d_activite_global'), 'pg' => $pg, 'schoolId' => $schoolId, 'action' => $action,
            'schools' => DB::all('SELECT id, name FROM schools ORDER BY name'),
            'rows' => DB::all("SELECT a.*, u.full_name, u.username, s.name AS school_name FROM audit_log a
                               LEFT JOIN users u ON u.id = a.user_id LEFT JOIN schools s ON s.id = a.school_id
                               WHERE $where ORDER BY a.id DESC LIMIT ? OFFSET ?", [...$p, $pg->perPage, $pg->offset()]),
        ]);
    }
}
