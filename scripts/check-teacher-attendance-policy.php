<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/Core/TeacherAttendancePolicy.php';
use App\Core\TeacherAttendancePolicy as Policy;

$rules = Policy::DEFAULTS;
$cases = [
    ['09:00:00', '16:00:00', false, 'absent', 'present'],
    ['09:10:00', null, false, 'absent', 'present'],
    ['09:11:00', '16:00:00', false, 'absent', 'late'],
    ['09:00:00', '12:00:00', false, 'absent', 'half_day'],
    [null, null, true, 'absent', 'leave'],
    [null, null, false, 'absent', 'absent'],
];
if (!Policy::valid($rules)) throw new RuntimeException('Default rules are invalid.');
foreach ($cases as [$in, $out, $leave, $fallback, $expected]) {
    if (Policy::status($rules, $in, $out, $leave, $fallback) !== $expected) {
        throw new RuntimeException('Unexpected status for ' . json_encode([$in, $out, $leave]));
    }
}
$rules['teacher_attendance_auto'] = '0';
if (Policy::status($rules, '10:00', null, false, 'absent') !== 'absent') {
    throw new RuntimeException('Disabled rules must preserve the selected status.');
}
echo "Teacher attendance policy checks passed.\n";
