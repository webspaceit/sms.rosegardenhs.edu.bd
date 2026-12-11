<?php
declare(strict_types=1);

namespace App\Models;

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
                ['name' => 'status', 'label' => 'Status', 'format' => 'badge'],
                ['name' => 'remarks', 'label' => 'Remarks', 'format' => 'muted'],
            ],
            'fields' => [
                ['name' => 'staff_id', 'label' => 'Staff member', 'type' => 'select', 'required' => true, 'options' => [Catalogue::class, 'staff']],
                ['name' => 'date', 'label' => 'Date', 'type' => 'date', 'required' => true],
                ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'required' => true, 'default' => 'present', 'options' => [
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
        ];
    }
}
