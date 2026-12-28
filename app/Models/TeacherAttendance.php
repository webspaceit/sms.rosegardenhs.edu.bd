<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\BranchContext;
use App\Core\Database;

/**
 * Daily teacher attendance.
 */
final class TeacherAttendance
{
    public static function module(): array
    {
        return [
            'table' => 'teacher_attendances',
            'route' => '/teacher-attendances',
            'title' => 'Teacher Attendance',
            'singular' => 'attendance record',
            'hideCreate' => true,
            'hideIndexRecords' => true,
            'indexDescription' => 'Use the daily register to record attendance. The summary below shows each teacher’s monthly totals.',
            'permission' => 'attendance.manage',
            'managePermission' => 'attendance.manage',
            'columns' => [
                ['name' => 'date', 'label' => 'Date'],
                ['name' => 'employee_id', 'label' => 'Employee ID'],
                ['name' => 'teacher_name', 'label' => 'Teacher'],
                ['name' => 'check_in', 'label' => 'Check in', 'dateFormat' => 'g:i:s A'],
                ['name' => 'check_out', 'label' => 'Check out', 'dateFormat' => 'g:i:s A'],
                ['name' => 'status', 'label' => 'Status', 'format' => 'badge'],
            ],
            'fields' => [
                ['name' => 'teacher_id', 'label' => 'Teacher', 'type' => 'select', 'required' => true, 'options' => [Catalogue::class, 'teachers']],
                ['name' => 'date', 'label' => 'Date', 'type' => 'date', 'required' => true],
                ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'required' => true, 'default' => 'absent', 'options' => [
                    'present' => 'Present',
                    'absent' => 'Absent',
                    'late' => 'Late',
                    'half_day' => 'Half day',
                    'leave' => 'Leave',
                ]],
                ['name' => 'remarks', 'label' => 'Remarks', 'type' => 'text', 'max' => 255],
            ],
            'search' => ['t.employee_id', 't.name', 'ta.remarks'],
            'order' => 'ta.date DESC, t.name ASC',
            'select' => 'ta.*, t.employee_id AS employee_id, t.name AS teacher_name',
            'from' => 'teacher_attendances ta JOIN teachers t ON t.id = ta.teacher_id',
            'indexViewData' => static function (\App\Core\Request $request): array {
                $date = trim((string) $request->input('register_date', date('Y-m-d')));
                $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
                if (!$parsed || $parsed->format('Y-m-d') !== $date) $date = date('Y-m-d');
                $statement = Database::read()->prepare(
                    'SELECT t.id,t.employee_id,t.name,t.photo,d.name AS designation,ta.status,ta.remarks,ta.check_in,ta.check_out'
                    . ' FROM teachers t'
                    . ' LEFT JOIN designations d ON d.id=t.designation_id AND d.branch_id=t.branch_id'
                    . ' LEFT JOIN teacher_attendances ta ON ta.teacher_id=t.id AND ta.branch_id=t.branch_id AND ta.date=:date'
                    . ' WHERE t.branch_id=:branch ORDER BY t.name,t.id'
                );
                $statement->execute(['date' => $date, 'branch' => BranchContext::id()]);
                $month = trim((string) $request->input('summary_month', date('Y-m')));
                if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) $month = date('Y-m');
                $summaryStatement = Database::read()->prepare(
                    "SELECT t.id,t.employee_id,t.name,COUNT(ta.id) AS days_recorded,"
                    . "COALESCE(SUM(ta.status='present'),0) AS present_days,"
                    . "COALESCE(SUM(ta.status='late'),0) AS late_days,"
                    . "COALESCE(SUM(ta.status='half_day'),0) AS half_day_days,"
                    . "COALESCE(SUM(ta.status='absent'),0) AS absent_days,"
                    . "COALESCE(SUM(ta.status='leave'),0) AS leave_days,"
                    . "CASE WHEN COUNT(ta.id)=0 THEN 0 ELSE ROUND(100 * SUM(ta.status IN ('present','late','half_day')) / COUNT(ta.id),1) END AS attendance_rate "
                    . 'FROM teachers t LEFT JOIN teacher_attendances ta ON ta.teacher_id=t.id AND ta.branch_id=t.branch_id AND DATE_FORMAT(ta.date,\'%Y-%m\')=:summary_month '
                    . 'WHERE t.branch_id=:summary_branch GROUP BY t.id,t.employee_id,t.name ORDER BY t.name,t.id'
                );
                $summaryStatement->execute(['summary_month' => $month, 'summary_branch' => BranchContext::id()]);
                $attendanceRules = \App\Core\TeacherAttendancePolicy::load(BranchContext::id());
                return [
                    'teacherRegister' => ['date' => $date, 'teachers' => $statement->fetchAll()],
                    'teacherSummary' => ['month' => $month, 'teachers' => $summaryStatement->fetchAll()],
                    'teacherAttendanceRules' => $attendanceRules,
                ];
            },
        ];
    }
}
