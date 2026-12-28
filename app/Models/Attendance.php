<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\BranchContext;
use App\Core\TeacherAttendancePolicy;

/**
 * Daily student attendance.
 */
final class Attendance
{
    public static function module(): array
    {
        return [
            'table' => 'attendances',
            'route' => '/student-attendances',
            'title' => 'Student Attendance',
            'singular' => 'attendance record',
            'indexDescription' => 'Device check-in and check-out times sync here. Late status is based on the configured school start time and grace period.',
            'searchPlaceholder' => 'Search name, ID, or roll',
            'secondaryHeaderAction' => ['label' => 'Attendance terminal', 'url' => '/settings/hikvision'],
            'headerAction' => ['label' => 'PDF report', 'url' => '/student-attendances/report'],
            'indexViewData' => static function (...$arguments): array {
                $rules = TeacherAttendancePolicy::load(BranchContext::id());
                $start = \DateTimeImmutable::createFromFormat('!H:i', (string) ($rules['teacher_attendance_start'] ?? '09:00')) ?: new \DateTimeImmutable('today 09:00');
                $cutoff = ((int) $start->format('G') * 3600) + ((int) $start->format('i') * 60)
                    + ((int) ($rules['teacher_attendance_grace'] ?? 10) * 60);
                return ['studentLateCutoffSeconds' => $cutoff];
            },
            'permission' => 'attendance.manage',
            'managePermission' => 'attendance.manage',
            'columns' => [
                ['name' => 'date', 'label' => 'Date'],
                ['name' => 'student_id', 'label' => 'Student ID', 'compact' => true, 'nowrap' => true],
                ['name' => 'student_name', 'label' => 'Student'],
                ['name' => 'class_name', 'label' => 'Class'],
                ['name' => 'status', 'label' => 'Status', 'format' => 'badge'],
                ['name' => 'check_in', 'label' => 'Device check-in', 'dateFormat' => 'g:i A', 'compact' => true, 'nowrap' => true],
                ['name' => 'check_out', 'label' => 'Device check-out', 'dateFormat' => 'g:i A', 'compact' => true, 'nowrap' => true],
                ['name' => 'late_duration', 'label' => 'Late', 'format' => 'late_duration', 'compact' => true, 'nowrap' => true],
                ['name' => 'remarks', 'label' => 'Source / remarks', 'format' => 'muted'],
            ],
            'fields' => [
                ['name' => 'student_id', 'label' => 'Student', 'type' => 'select', 'required' => true, 'options' => [Catalogue::class, 'students']],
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
            'search' => ['s.name', 's.student_id', 'a.remarks'],
            'filters' => [[
                'name' => 'attendance_date',
                'label' => 'Attendance date',
                'type' => 'date',
                'column' => 'a.date',
                'allLabel' => 'All dates',
            ], [
                'name' => 'class_id',
                'label' => 'Class',
                'column' => 's.class_id',
                'allLabel' => 'All classes',
                'options' => [Catalogue::class, 'classes'],
            ], [
                'name' => 'section_id',
                'label' => 'Section',
                'column' => 's.section_id',
                'allLabel' => 'All sections',
                'options' => [Catalogue::class, 'sections'],
                'optionClassIds' => [Catalogue::class, 'sectionClassIds'],
                'dependsOn' => 'class_id',
            ], [
                'name' => 'shift',
                'label' => 'Shift',
                'column' => 's.shift',
                'allLabel' => 'All shifts',
                'options' => ['Morning' => 'Morning', 'Day' => 'Day'],
            ], [
                'name' => 'status',
                'label' => 'Status',
                'column' => 'a.status',
                'allLabel' => 'All statuses',
                'options' => [
                    'present' => 'Present',
                    'late' => 'Late',
                    'absent' => 'Absent',
                    'half_day' => 'Half day',
                    'leave' => 'Leave',
                ],
            ]],
            'order' => 'a.date DESC, s.roll_no ASC',
            'select' => 'a.*, s.student_id, s.name AS student_name, c.name AS class_name',
            'from' => 'attendances a JOIN students s ON s.id = a.student_id JOIN classes c ON c.id = s.class_id',
        ];
    }
}
