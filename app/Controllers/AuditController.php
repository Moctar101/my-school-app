<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\DB;
use App\Core\Paginator;

final class AuditController extends Controller
{
    public function index(): void
    {
        $action = array_key_exists((string) $this->query('action'), Audit::labels()) ? $this->query('action') : '';
        $userId = $this->queryInt('user_id');
        $w = ['a.school_id = ?'];
        $p = [sid()];
        if ($action) {
            $w[] = 'a.action = ?';
            $p[] = $action;
        }
        if ($userId) {
            $w[] = 'a.user_id = ?';
            $p[] = $userId;
        }
        $where = implode(' AND ', $w);
        $pg = new Paginator((int) DB::value("SELECT COUNT(*) FROM audit_log a WHERE $where", $p), 40);
        $this->view('audit/index', [
            'pageTitle' => __('journal_d_activite'),
            'rows' => DB::all(
                "SELECT a.*, u.full_name, u.username FROM audit_log a LEFT JOIN users u ON u.id = a.user_id
                 WHERE $where ORDER BY a.id DESC LIMIT ? OFFSET ?",
                [...$p, $pg->perPage, $pg->offset()]
            ),
            'pg' => $pg, 'action' => $action, 'userId' => $userId,
            'users' => DB::all('SELECT id, full_name, username FROM users WHERE school_id = ? ORDER BY full_name', [sid()]),
            'failed24h' => (int) DB::value("SELECT COUNT(*) FROM audit_log WHERE school_id = ? AND action = 'login_failed' AND created_at >= ?", [sid(), date('Y-m-d H:i:s', time() - 86400)]),
        ]);
    }
}
