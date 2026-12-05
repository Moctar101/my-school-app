<?php
/** عناصر القائمة حسب الدور. يُستخدم في الشريط الجانبي */
$staff = [1, 2];
$finance = [1, 3];
if (App\Core\Auth::isOwner() && !App\Core\Tenant::impersonating()) {
    return [
        ['group' => null, 'items' => [
            ['/platform', 'bi-speedometer2', __('tableau_de_bord_plateforme'), [9]],
        ]],
        ['group' => __('administration'), 'items' => [
            ['/platform/schools', 'bi-buildings', __('etablissements'), [9]],
            ['/platform/subscriptions', 'bi-credit-card', __('abonnements'), [9]],
            ['/platform/users', 'bi-people', __('utilisateurs'), [9]],
        ]],
        ['group' => __('systeme'), 'items' => [
            ['/platform/settings', 'bi-sliders', __('parametres_de_la_plateforme'), [9]],
            ['/platform/logs', 'bi-bug', __('erreurs_et_journaux'), [9]],
            ['/platform/system', 'bi-cpu', __('diagnostic_du_serveur'), [9]],
            ['/platform/audit', 'bi-activity', __('journal_d_activite_global'), [9]],
        ]],
    ];
}
if ((int) (user()['role_id'] ?? 0) === 4) {
    return [
        ['group' => null, 'items' => [
            ['/teacher', 'bi-house-door', __('mon_espace'), [4]],
            ['/teacher/attendance', 'bi-calendar2-check', __('absences_de_la_seance'), [4]],
            ['/teacher/grades', 'bi-pencil-square', __('notes'), [4]],
            ['/teacher/timetable', 'bi-calendar-week', __('tt.my'), [4]],
            ['/profile', 'bi-person-gear', __('mon_compte'), [4]],
        ]],
    ];
}
return [
    ['group' => null, 'items' => [
        ['/', 'bi-house-door', __('accueil'), [1, 2, 3]],
    ]],
    ['group' => __('scolarite'), 'items' => [
        ['/students', 'bi-people', __('eleves'), [1, 2, 3]],
        ['/classes', 'bi-grid-3x3-gap', __('classes_et_annees'), $staff],
        ['/subjects', 'bi-journal-bookmark', __('matieres_et_coefficients'), $staff],
        ['/timetable', 'bi-calendar-week', __('tt.title'), $staff],
    ]],
    ['group' => __('absences'), 'items' => [
        ['/attendance/roll', 'bi-calendar2-check', __('saisie_des_absences_des_eleves'), $staff],
        ['/attendance/staff', 'bi-person-check', __('presence_du_personnel'), $staff],
        ['/attendance/report', 'bi-calendar3', __('rapport_mensuel'), $staff],
        ['/attendance', 'bi-calendar2-x', __('registre_des_absences'), $staff],
    ]],
    ['group' => __('resultats'), 'items' => [
        ['/results/entry', 'bi-pencil-square', __('saisie_des_notes'), $staff],
        ['/results', 'bi-award', __('releves_de_resultats'), $staff],
        ['/results/annual', 'bi-trophy', __('resultats_annuels'), $staff],
    ]],
    ['group' => __('finances'), 'items' => [
        ['/payments', 'bi-cash-coin', __('frais_mensuels'), $finance],
        ['/payments/unpaid', 'bi-hourglass-split', __('retards_de_paiement'), $finance],
        ['/payments/journal', 'bi-receipt', __('historique_des_paiements'), $finance],
        ['/expenses', 'bi-wallet2', __('depenses'), $finance],
        ['/salaries', 'bi-cash-stack', __('salaires'), $finance],
        ['/reports/finance', 'bi-graph-up', __('rapport_financier'), $finance],
    ]],
    ['group' => __('administration'), 'items' => [
        ['/employees', 'bi-person-badge', __('personnel'), $staff],
        ['/teachers', 'bi-easel', __('enseignants_et_affectations'), [1]],
        ['/users', 'bi-shield-lock', __('utilisateurs'), [1]],
        ['/settings', 'bi-gear', __('parametres'), [1]],
        ['/subscription', 'bi-credit-card', __('abonnement'), [1]],
        ['/audit', 'bi-activity', __('journal_d_activite'), [1]],
        ['/backup', 'bi-cloud-download', __('sauvegarde'), [1]],
    ]],
];
