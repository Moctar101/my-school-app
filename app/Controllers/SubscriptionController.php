<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\DB;
use App\Core\Settings;
use App\Core\Tenant;

/** صفحة اشتراك المدرسة (متاحة حتى عند انتهاء الاشتراك) */
final class SubscriptionController extends Controller
{
    public function show(): void
    {
        $school = Tenant::school() ?? $this->notFound();
        $this->view('subscription/show', [
            'pageTitle' => __('abonnement'),
            'school'    => $school,
            'state'     => Tenant::state($school),
            'daysLeft'  => Tenant::daysLeft($school),
            'until'     => Tenant::validUntil($school),
            'history'   => DB::all('SELECT * FROM subscriptions WHERE school_id = ? ORDER BY id DESC', [(int) $school['id']]),
            'price'     => Settings::platform('price_text', ''),
            'phone'     => Settings::platform('platform_phone', ''),
            'whatsapp'  => Settings::platform('platform_whatsapp', ''),
            'lockDate'  => Tenant::lockDate($school),
        ], in_array(Tenant::state($school), ['active', 'readonly'], true) ? 'app' : 'auth');
    }
}
