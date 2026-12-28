<?php
declare(strict_types=1);

namespace App\Models;

final class StaffLeaveRequest
{
    public static function module(): array
    {
        return [
            'table' => 'staff_leave_requests',
            'route' => '/staff-leave-requests',
            'title' => 'Staff leave requests',
            'singular' => 'staff leave request',
            'permission' => 'staff-attendance.manage',
            'managePermission' => 'staff-attendance.manage',
            'columns' => [
                ['name' => 'staff_name', 'label' => 'Staff'],
                ['name' => 'type', 'label' => 'Type', 'format' => 'badge'],
                ['name' => 'start_date', 'label' => 'From'],
                ['name' => 'end_date', 'label' => 'To'],
                ['name' => 'status', 'label' => 'Status', 'format' => 'badge'],
                ['name' => 'reason', 'label' => 'Reason'],
            ],
            'fields' => [
                ['name' => 'staff_id', 'label' => 'Staff member', 'type' => 'select', 'required' => true, 'options' => [Catalogue::class, 'staff']],
                ['name' => 'type', 'label' => 'Type', 'type' => 'select', 'default' => 'casual', 'required' => true, 'options' => [
                    'sick' => 'Sick', 'casual' => 'Casual', 'annual' => 'Annual', 'maternity' => 'Maternity', 'unpaid' => 'Unpaid',
                ]],
                ['name' => 'start_date', 'label' => 'From', 'type' => 'date', 'required' => true],
                ['name' => 'end_date', 'label' => 'To', 'type' => 'date', 'required' => true],
                ['name' => 'reason', 'label' => 'Reason', 'type' => 'text', 'max' => 255],
                ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'default' => 'pending', 'required' => true, 'options' => [
                    'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected',
                ]],
                ['name' => 'admin_remarks', 'label' => 'Administrator remarks', 'type' => 'text', 'max' => 255],
            ],
            'beforeSave' => static function (array $data): array {
                if (($data['end_date'] ?? '') < ($data['start_date'] ?? '')) {
                    throw new \RuntimeException('Leave end date must be on or after the start date.');
                }
                return $data;
            },
            'search' => ['st.name', 'st.employee_id', 'l.reason'],
            'order' => 'l.start_date DESC, st.name ASC',
            'select' => 'l.*, st.name AS staff_name',
            'from' => 'staff_leave_requests l JOIN staff st ON st.id=l.staff_id AND st.branch_id=l.branch_id',
        ];
    }
}
