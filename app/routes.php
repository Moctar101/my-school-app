<?php
/**
 * جدول المسارات والصلاحيات.
 * أدوار المدرسة: 1 = مدير، 2 = مراقب، 3 = محاسب، 4 = أستاذ — ومالك المنصة: 9
 * الأستاذ لا يصل إلا إلى مسارات TEACHER (أي مسار آخر = 403).
 * أي مسار غير موجود هنا لا يمكن الوصول إليه.
 *
 * @var App\Core\Router $router
 */
declare(strict_types=1);

use App\Controllers as C;
use App\Core\Router;

const ADMIN = [1];
const STAFF = [1, 2];          // المدير + المراقب
const FINANCE = [1, 3];        // المدير + المحاسب
const TEACHER = [4];
const ALL = Router::ANY;
const OWNER = Router::OWNER;

// ---------------- عام ----------------
$router->get('/login', [C\AuthController::class, 'showLogin'], Router::PUBLIC);
$router->post('/login', [C\AuthController::class, 'login'], Router::PUBLIC);
$router->post('/lang', [C\AuthController::class, 'setLocale'], Router::PUBLIC);
$router->get('/s/{code}', [C\AuthController::class, 'schoolLink'], Router::PUBLIC);
$router->get('/register', [C\RegisterController::class, 'show'], Router::PUBLIC);
$router->post('/register', [C\RegisterController::class, 'store'], Router::PUBLIC);
$router->get('/setup', [C\SetupController::class, 'show'], Router::PUBLIC);
$router->post('/setup', [C\SetupController::class, 'store'], Router::PUBLIC);
$router->get('/logo', [C\MediaController::class, 'logo'], Router::PUBLIC);
$router->post('/logout', [C\AuthController::class, 'logout'], Router::EVERYONE);
$router->get('/profile', [C\ProfileController::class, 'show'], Router::EVERYONE);
$router->post('/profile/password', [C\ProfileController::class, 'password'], Router::EVERYONE);
$router->post('/profile/devices/{id}/revoke', [C\ProfileController::class, 'revokeDevice'], Router::EVERYONE);
$router->post('/profile/devices/revoke-all', [C\ProfileController::class, 'revokeAll'], Router::EVERYONE);

// روابط النسخة القديمة
foreach (['/admin', '/admin/dashboard', '/observer', '/observer/dashboard', '/dashboard'] as $old) {
    $router->get($old, [C\DashboardController::class, 'legacy'], ALL);
}
$router->get('/accountant', [C\PaymentController::class, 'legacy'], FINANCE);
$router->get('/accountant/payments', [C\PaymentController::class, 'legacy'], FINANCE);

// ---------------- المدرسة ----------------
$router->get('/', [C\DashboardController::class, 'index'], [1, 2, 3, 4]);   // الأستاذ يُوجَّه إلى مساحته
$router->get('/subscription', [C\SubscriptionController::class, 'show'], ALL);

// التلاميذ
$router->get('/students', [C\StudentController::class, 'index'], ALL);
$router->get('/students/create', [C\StudentController::class, 'create'], STAFF);
$router->post('/students', [C\StudentController::class, 'store'], STAFF);
$router->get('/students/export', [C\StudentController::class, 'export'], ADMIN);  // يحتوي الرقم الوطني وهاتف الولي: للمدير فقط
$router->get('/students/print', [C\StudentController::class, 'printList'], STAFF);
$router->get('/students/import', [C\ImportController::class, 'students'], STAFF);
$router->get('/students/import/template', [C\ImportController::class, 'studentsTemplate'], STAFF);
$router->post('/students/import', [C\ImportController::class, 'studentsUpload'], STAFF);
$router->post('/students/import/map', [C\ImportController::class, 'studentsMap'], STAFF);
$router->post('/students/import/run', [C\ImportController::class, 'studentsRun'], STAFF);
$router->get('/students/{id}', [C\StudentController::class, 'show'], ALL);
$router->get('/students/{id}/edit', [C\StudentController::class, 'edit'], STAFF);
$router->post('/students/{id}', [C\StudentController::class, 'update'], STAFF);
$router->post('/students/{id}/enroll', [C\StudentController::class, 'enroll'], STAFF);
$router->post('/students/{id}/archive', [C\StudentController::class, 'archive'], ADMIN);
$router->post('/students/{id}/restore', [C\StudentController::class, 'restore'], ADMIN);
$router->post('/students/{id}/delete', [C\StudentController::class, 'destroy'], ADMIN);
$router->get('/students/{id}/statement', [C\PaymentController::class, 'statement'], FINANCE);
$router->get('/students/{id}/photo', [C\MediaController::class, 'studentPhoto'], ALL);
$router->get('/api/students', [C\StudentController::class, 'apiSearch'], ALL);

// الأقسام والسنوات والمواد
$router->get('/classes', [C\ClassController::class, 'index'], STAFF);
$router->post('/classes', [C\ClassController::class, 'store'], STAFF);
$router->post('/classes/{id}', [C\ClassController::class, 'update'], STAFF);
$router->post('/classes/{id}/delete', [C\ClassController::class, 'destroy'], ADMIN);
$router->post('/classes/{id}/move', [C\ClassController::class, 'move'], ADMIN);
$router->post('/years', [C\ClassController::class, 'storeYear'], ADMIN);
$router->post('/years/{id}', [C\ClassController::class, 'updateYear'], ADMIN);
$router->post('/years/{id}/current', [C\ClassController::class, 'setCurrentYear'], ADMIN);
$router->post('/years/{id}/delete', [C\ClassController::class, 'destroyYear'], ADMIN);
$router->get('/subjects', [C\SubjectController::class, 'index'], STAFF);
$router->post('/subjects', [C\SubjectController::class, 'store'], ADMIN);
$router->post('/subjects/template', [C\SubjectController::class, 'applyTemplate'], ADMIN);
$router->post('/subjects/plan', [C\SubjectController::class, 'addPlan'], ADMIN);
$router->post('/subjects/plan/{id}', [C\SubjectController::class, 'updatePlan'], ADMIN);
$router->post('/subjects/plan/{id}/delete', [C\SubjectController::class, 'destroyPlan'], ADMIN);
$router->post('/subjects/{id}', [C\SubjectController::class, 'update'], ADMIN);
$router->post('/subjects/{id}/delete', [C\SubjectController::class, 'destroy'], ADMIN);

// الغياب
$router->get('/attendance', [C\AttendanceController::class, 'index'], STAFF);
$router->get('/attendance/roll', [C\AttendanceController::class, 'roll'], STAFF);
$router->post('/attendance/roll', [C\AttendanceController::class, 'saveRoll'], STAFF);
$router->get('/attendance/report', [C\AttendanceController::class, 'report'], STAFF);
$router->get('/attendance/notice/{id}', [C\AttendanceController::class, 'notice'], STAFF);
$router->get('/attendance/staff', [C\AttendanceController::class, 'staff'], STAFF);
$router->post('/attendance/staff', [C\AttendanceController::class, 'saveStaff'], STAFF);
$router->get('/attendance/export', [C\AttendanceController::class, 'export'], STAFF);
$router->post('/attendance/{id}/delete', [C\AttendanceController::class, 'destroy'], STAFF);

// النتائج
$router->get('/results', [C\ResultController::class, 'index'], STAFF);
$router->get('/results/annual', [C\ResultController::class, 'annual'], STAFF);
$router->get('/results/entry', [C\ResultController::class, 'entry'], STAFF);
$router->post('/results/entry', [C\ResultController::class, 'saveEntry'], STAFF);
$router->get('/results/log', [C\ResultController::class, 'log'], ADMIN);
$router->get('/results/transcript/{id}', [C\ResultController::class, 'transcript'], STAFF);
$router->get('/results/transcripts', [C\ResultController::class, 'classTranscripts'], STAFF);

// الرسوم
$router->get('/payments', [C\PaymentController::class, 'index'], FINANCE);
$router->get('/payments/journal', [C\PaymentController::class, 'journal'], FINANCE);
$router->get('/payments/unpaid', [C\PaymentController::class, 'unpaid'], FINANCE);
$router->get('/payments/create', [C\PaymentController::class, 'create'], FINANCE);
$router->post('/payments', [C\PaymentController::class, 'store'], FINANCE);
$router->get('/payments/receipt', [C\PaymentController::class, 'receipt'], FINANCE);
$router->get('/payments/{id}/edit', [C\PaymentController::class, 'edit'], FINANCE);
$router->post('/payments/{id}', [C\PaymentController::class, 'update'], FINANCE);
$router->post('/payments/{id}/delete', [C\PaymentController::class, 'destroy'], FINANCE);
$router->get('/api/students/{id}/paid', [C\PaymentController::class, 'apiPaid'], FINANCE);

// المصاريف والرواتب
$router->get('/expenses', [C\ExpenseController::class, 'index'], FINANCE);
$router->post('/expenses', [C\ExpenseController::class, 'store'], FINANCE);
$router->post('/expenses/categories', [C\ExpenseController::class, 'addCategory'], FINANCE);
$router->post('/expenses/categories/{id}/delete', [C\ExpenseController::class, 'deleteCategory'], FINANCE);
$router->get('/expenses/export', [C\ExpenseController::class, 'export'], FINANCE);
$router->post('/expenses/{id}', [C\ExpenseController::class, 'update'], FINANCE);
$router->post('/expenses/{id}/delete', [C\ExpenseController::class, 'destroy'], FINANCE);
$router->get('/expenses/{id}/receipt', [C\ExpenseController::class, 'receipt'], FINANCE);
$router->get('/salaries', [C\SalaryController::class, 'index'], FINANCE);
$router->post('/salaries', [C\SalaryController::class, 'store'], FINANCE);
$router->get('/salaries/export', [C\SalaryController::class, 'export'], FINANCE);
$router->post('/salaries/{id}', [C\SalaryController::class, 'update'], FINANCE);
$router->post('/salaries/{id}/delete', [C\SalaryController::class, 'destroy'], FINANCE);
$router->get('/salaries/{id}/receipt', [C\SalaryController::class, 'receipt'], FINANCE);

// الموظفون
$router->get('/employees', [C\EmployeeController::class, 'index'], STAFF);
$router->post('/employees', [C\EmployeeController::class, 'store'], STAFF);
$router->get('/employees/export', [C\EmployeeController::class, 'export'], ADMIN);
$router->get('/employees/import', [C\ImportController::class, 'employees'], ADMIN);   // يحتوي الرواتب: للمدير فقط
$router->get('/employees/import/template', [C\ImportController::class, 'employeesTemplate'], ADMIN);
$router->post('/employees/import', [C\ImportController::class, 'employeesUpload'], ADMIN);
$router->post('/employees/import/run', [C\ImportController::class, 'employeesRun'], ADMIN);
$router->post('/employees/{id}', [C\EmployeeController::class, 'update'], STAFF);
$router->post('/employees/{id}/delete', [C\EmployeeController::class, 'destroy'], ADMIN);

// التقارير والإدارة
$router->get('/reports/finance', [C\ReportController::class, 'finance'], FINANCE);
$router->get('/users', [C\UserController::class, 'index'], ADMIN);
$router->post('/users', [C\UserController::class, 'store'], ADMIN);
$router->post('/users/{id}', [C\UserController::class, 'update'], ADMIN);
$router->post('/users/{id}/delete', [C\UserController::class, 'destroy'], ADMIN);
$router->get('/settings', [C\SettingsController::class, 'index'], ADMIN);
$router->post('/settings', [C\SettingsController::class, 'update'], ADMIN);
$router->get('/audit', [C\AuditController::class, 'index'], ADMIN);
$router->get('/backup', [C\BackupController::class, 'index'], ADMIN);
$router->get('/backup/download', [C\BackupController::class, 'download'], ADMIN);

// الأساتذة: الإسناد وقفل النقاط (المدير)
$router->get('/teachers', [C\AssignmentController::class, 'index'], ADMIN);

// جدول الحصص
$router->get('/timetable', [C\TimetableController::class, 'index'], STAFF);
$router->post('/timetable/save', [C\TimetableController::class, 'save'], STAFF);
$router->get('/timetable/setup', [C\TimetableController::class, 'setup'], STAFF);
$router->post('/timetable/setup', [C\TimetableController::class, 'saveSetup'], STAFF);
$router->get('/timetable/hours', [C\TimetableController::class, 'hours'], STAFF);
$router->post('/timetable/hours', [C\TimetableController::class, 'saveHours'], STAFF);
$router->get('/timetable/availability', [C\TimetableController::class, 'availability'], STAFF);
$router->post('/timetable/availability', [C\TimetableController::class, 'saveAvailability'], STAFF);
$router->get('/timetable/generate', [C\TimetableController::class, 'generate'], STAFF);
$router->post('/timetable/generate', [C\TimetableController::class, 'saveGenerated'], STAFF);
$router->get('/timetable/print', [C\TimetableController::class, 'print'], STAFF);

$router->post('/teachers/assign', [C\AssignmentController::class, 'save'], ADMIN);
$router->post('/teachers/locks', [C\AssignmentController::class, 'locks'], ADMIN);
$router->post('/teachers/assignments/{id}/unlock', [C\AssignmentController::class, 'unlock'], ADMIN);

// مساحة الأستاذ
$router->get('/teacher', [C\TeacherController::class, 'home'], TEACHER);
$router->get('/teacher/timetable', [C\TimetableController::class, 'mine'], TEACHER);
$router->get('/teacher/attendance', [C\TeacherController::class, 'attendance'], TEACHER);
$router->post('/teacher/attendance', [C\TeacherController::class, 'saveAttendance'], TEACHER);
$router->get('/teacher/grades', [C\TeacherController::class, 'grades'], TEACHER);
$router->post('/teacher/grades', [C\TeacherController::class, 'saveGrades'], TEACHER);

// ---------------- لوحة مالك المنصة ----------------
$router->get('/platform', [C\PlatformController::class, 'dashboard'], OWNER);
$router->get('/platform/schools', [C\PlatformController::class, 'schools'], OWNER);
$router->get('/platform/schools/{id}', [C\PlatformController::class, 'showSchool'], OWNER);
$router->post('/platform/schools/{id}', [C\PlatformController::class, 'updateSchool'], OWNER);
$router->post('/platform/schools/{id}/activate', [C\PlatformController::class, 'activate'], OWNER);
$router->post('/platform/schools/{id}/suspend', [C\PlatformController::class, 'suspend'], OWNER);
$router->post('/platform/schools/{id}/exempt', [C\PlatformController::class, 'toggleExempt'], OWNER);
$router->post('/platform/schools/{id}/subscription', [C\PlatformController::class, 'addSubscription'], OWNER);
$router->post('/platform/schools/{id}/enter', [C\PlatformController::class, 'impersonate'], OWNER);
$router->post('/platform/schools/{id}/delete', [C\PlatformController::class, 'deleteSchool'], OWNER);
$router->post('/platform/demo', [C\PlatformController::class, 'createDemo'], OWNER);
$router->post('/platform/schools/{id}/backup', [C\BackupController::class, 'upload'], OWNER);
$router->get('/platform/schools/{id}/restore', [C\BackupController::class, 'preview'], OWNER);
$router->post('/platform/schools/{id}/restore', [C\BackupController::class, 'confirm'], OWNER);
$router->post('/platform/schools/{id}/demo-reset', [C\PlatformController::class, 'resetDemo'], OWNER);
$router->post('/platform/subscriptions/{id}/delete', [C\PlatformController::class, 'deleteSubscription'], OWNER);
$router->post('/platform/leave', [C\PlatformController::class, 'leave'], OWNER);
$router->get('/platform/subscriptions', [C\PlatformController::class, 'subscriptions'], OWNER);
$router->get('/platform/users', [C\PlatformController::class, 'users'], OWNER);
$router->post('/platform/users', [C\PlatformController::class, 'addOwner'], OWNER);
$router->post('/platform/users/{id}/reset', [C\PlatformController::class, 'resetPassword'], OWNER);
$router->post('/platform/users/{id}/toggle', [C\PlatformController::class, 'toggleUser'], OWNER);
$router->get('/platform/settings', [C\PlatformController::class, 'settings'], OWNER);
$router->post('/platform/settings', [C\PlatformController::class, 'saveSettings'], OWNER);
$router->get('/platform/logs', [C\PlatformController::class, 'logs'], OWNER);
$router->get('/platform/system', [C\SystemController::class, 'index'], OWNER);
$router->post('/platform/logs/clear', [C\PlatformController::class, 'clearLogs'], OWNER);
$router->get('/platform/audit', [C\PlatformController::class, 'audit'], OWNER);
