<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\BranchContext;
use App\Core\Database;

/**
 * Daily staff attendance, for everyone who is not a teacher.
 */
final class StaffAttendance
{
    public static function module(): array
    {
        return [
            'table' => 'staff_attendances',
            'route' => '/staff-attendances',
            'title' => 'Staff Attendance',
            'singular' => 'attendance record',
            'permission' => 'staff-attendance.manage',
            'managePermission' => 'staff-attendance.manage',
            'columns' => [
                ['name' => 'date', 'label' => 'Date'],
                ['name' => 'staff_code', 'label' => 'Employee ID'],
                ['name' => 'staff_name', 'label' => 'Staff'],
                ['name' => 'designation', 'label' => 'Designation'],
                ['name' => 'check_in', 'label' => 'Check in'],
                ['name' => 'check_out', 'label' => 'Check out'],
                ['name' => 'status', 'label' => 'Status', 'format' => 'badge'],
            ],
            'fields' => [
                ['name' => 'staff_id', 'label' => 'Staff member', 'type' => 'select', 'required' => true, 'options' => [Catalogue::class, 'staff']],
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
            'search' => ['st.name','st.employee_id','st.designation','u.name','sa.remarks'],
            'order' => 'sa.date DESC, COALESCE(st.name,u.name) ASC',
            'select' => 'sa.*,COALESCE(st.name,u.name) AS staff_name,COALESCE(st.employee_id,u.email) AS staff_code,st.designation',
            'from' => 'staff_attendances sa LEFT JOIN staff st ON st.id=sa.staff_id AND st.branch_id=sa.branch_id LEFT JOIN users u ON u.id=sa.user_id AND u.branch_id=sa.branch_id',
            'indexViewData' => static function (\App\Core\Request $request): array {
                $date = trim((string) $request->input('register_date', date('Y-m-d')));
                $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
                if (!$parsed || $parsed->format('Y-m-d') !== $date || $date > date('Y-m-d')) $date = date('Y-m-d');
                $statement = Database::read()->prepare(
                    'SELECT st.id,st.employee_id,st.name,st.designation,sa.status,sa.remarks,sa.check_in,sa.check_out'
                    . ' FROM staff st'
                    . ' LEFT JOIN staff_attendances sa ON sa.staff_id=st.id AND sa.branch_id=st.branch_id AND sa.date=:date'
                    . ' WHERE st.branch_id=:branch ORDER BY st.name,st.id'
                );
                $statement->execute(['date' => $date, 'branch' => BranchContext::id()]);
                return [
                    'staffRegister' => ['date' => $date, 'staff' => $statement->fetchAll()],
                    'staffAttendanceRules' => \App\Core\TeacherAttendancePolicy::load(BranchContext::id(), 'staff'),
                ];
            },
        ];
    }
}
