<?php
/** الإصدار 6: حذف تكرارات الغياب قبل القيد الفريد (يُستدعى من tests/migrate.php بعد الترقية). */
declare(strict_types=1);

$rows = $pdo->query('SELECT id, student_id, date, period, status, note FROM attendance_students ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
check(count($rows) === 4, 'بقيت 4 سجلات من 7 (حُذفت 3 مكررة)');
check(array_map('intval', array_column($rows, 'id')) === [3, 4, 5, 7], 'بقي أحدث سجل لكل (تلميذ، تاريخ، فترة): 3، 4، 5، 7');
check($rows[0]['status'] === 'late' && $rows[0]['note'] === 'آخر تسجيل', 'السجل المُبقى هو آخر ما سُجّل (متأخر)');
check($rows[3]['period'] === '', 'الفترة الفارغة القديمة (NULL) أصبحت نصاً فارغاً');
check((int) $pdo->query('SELECT COUNT(*) FROM attendance_duplicates_backup')->fetchColumn() === 3, 'المكرر المحذوف محفوظ في attendance_duplicates_backup');
check($has("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'attendance_students' AND INDEX_NAME = 'uq_att_student_period' AND NON_UNIQUE = 0"), 'القيد الفريد uq_att_student_period أُضيف');
try {
    $pdo->exec("INSERT INTO attendance_students (school_id, student_id, date, period, status) VALUES (1, 2, '2026-11-02', 'اليوم كاملاً', 'absent')");
    check(false, 'القاعدة ترفض تكراراً جديداً');
} catch (PDOException $e) {
    check(str_contains($e->getMessage(), 'Duplicate'), 'القاعدة ترفض تكراراً جديداً');
}
