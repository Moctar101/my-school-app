<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\DB;
use App\Core\Session;

final class ProfileController extends Controller
{
    public function show(): void
    {
        $u = Auth::user();
        $logins = DB::all(
            "SELECT ip, created_at, action FROM audit_log WHERE user_id = ? AND action IN ('login','login_failed')
             ORDER BY id DESC LIMIT 8",
            [$u['id']]
        );
        $devices = DB::all('SELECT id, selector, device, created_at, last_used_at, expires_at FROM remember_tokens
                            WHERE user_id = ? AND expires_at > ? ORDER BY COALESCE(last_used_at, created_at) DESC', [$u['id'], date('Y-m-d H:i:s')]);
        $this->view('profile/show', ['pageTitle' => __('mon_compte'), 'logins' => $logins, 'devices' => $devices, 'current' => Auth::currentDevice()]);
    }

    /** إلغاء «تذكرني» على جهاز واحد */
    public function revokeDevice(int $id): void
    {
        $uid = (int) Auth::id();
        $sel = (string) DB::value('SELECT selector FROM remember_tokens WHERE id = ? AND user_id = ?', [$id, $uid]);
        if ($sel === '') {
            $this->notFound();
        }
        if ($sel === Auth::currentDevice()) {
            Auth::forgetDevice();
        } else {
            DB::run('DELETE FROM remember_tokens WHERE id = ? AND user_id = ?', [$id, $uid]);
        }
        Audit::log('remember_revoke', 'user', $uid);
        $this->flash('success', __('se_souvenir_de_moi_annule_sur'));
        $this->redirect('/profile');
    }

    /** إلغاء «تذكرني» على كل الأجهزة (ومنها هذا) */
    public function revokeAll(): void
    {
        $uid = (int) Auth::id();
        Auth::forgetDevice();
        $n = Auth::forgetUser($uid);
        Audit::log('remember_revoke', 'user', $uid, ['all' => true]);
        $this->flash('success', __('se_souvenir_de_moi_annule_sur_2') . ($n ? ' (' . $n . ')' : '') . '.');
        $this->redirect('/profile');
    }

    public function password(): void
    {
        $u = Auth::user();
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirmation'] ?? '');
        $hash = (string) DB::value('SELECT password_hash FROM users WHERE id = ?', [$u['id']]);

        if (!password_verify($current, $hash)) {
            $this->flash('danger', __('mot_de_passe_actuel_incorrect'));
            $this->redirect('/profile');
        }
        if ($problem = Auth::passwordProblem($new, $u['username'])) {
            $this->flash('danger', $problem);
            $this->redirect('/profile');
        }
        if ($new !== $confirm) {
            $this->flash('danger', __('la_confirmation_du_mot_de_passe'));
            $this->redirect('/profile');
        }
        DB::update('users', ['password_hash' => password_hash($new, PASSWORD_DEFAULT)], $u['id']);
        Audit::log('password_change', 'user', $u['id']);
        Auth::forgetUser($u['id'], Auth::currentDevice()); // الأجهزة الأخرى تطلب كلمة المرور الجديدة
        Session::regenerate();
        Csrf::rotate();
        $this->flash('success', __('mot_de_passe_modifie'));
        $this->redirect('/profile');
    }
}
