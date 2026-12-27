<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\BranchContext;
use App\Core\IdentifierPrefix;
use DateTimeImmutable;

/**
 * The teacher register.
 */
final class Teacher
{
    public static function module(): array
    {
        $searchColumns = ['t.name', 't.employee_id'];
        $hasExpertiseColumn = false;
        try {
            if (Database::read()->query("SHOW COLUMNS FROM teachers LIKE 'expertise_subject'")->fetch()) {
                $hasExpertiseColumn = true;
                $searchColumns[] = 't.expertise_subject';
            }
        } catch (\Throwable) {
            // Keep the teacher register usable while older server schemas are being migrated.
        }
        array_push($searchColumns, 'd.name', 'dept.name', 'sh.name');

        return [
            'table' => 'teachers',
            'route' => '/teachers',
            'title' => 'Teachers',
            'singular' => 'teacher',
            'createLabel' => 'Add New Teacher',
            'secondaryHeaderAction' => ['url' => '/teachers/import', 'label' => 'Import teachers'],
            'formFullWidth' => true,
            'formColumns' => 4,
            'detailRoute' => '/teachers/view',
            'perPage' => 25,
            'perPageOptions' => [10, 25, 50, 100],
            'perPagePosition' => 'bottom',
            'tableClass' => 'teacher-data-width',
            'compactActions' => true,
            'selectableRows' => true,
            'bulkDelete' => true,
            'bulkDeleteInput' => 'teacher_ids',
            'bulkDeleteConfirm' => 'Permanently delete the selected teacher records? This cannot be undone.',
            'bulkDeleteButtonLabel' => 'Delete selected teachers',
            'beforeSave' => static function (array $data, ?array $existing = null): array {
                $joiningDate = (string) ($data['joining_date'] ?? '');
                if ($joiningDate === '') {
                    $data['experience_years'] = 0;
                    return $data;
                }
                $joined = DateTimeImmutable::createFromFormat('!Y-m-d', $joiningDate);
                if ($joined !== false) {
                    $today = new DateTimeImmutable('today');
                    $data['experience_years'] = $joined > $today ? 0 : $joined->diff($today)->y;
                }
                return $data;
            },
            'afterSave' => static function (int $id, array $data): void {
                $signature = trim((string) ($data['teacher_signature'] ?? ''));
                $sync = Database::connection()->prepare(
                    'UPDATE classes SET class_teacher_signature=:signature WHERE class_teacher_id=:teacher AND branch_id=:branch'
                );
                $sync->execute([
                    'signature' => $signature !== '' ? $signature : null,
                    'teacher' => $id,
                    'branch' => BranchContext::id(),
                ]);
            },
            'permission' => 'teachers.view',
            'managePermission' => 'teachers.create',
            'from' => 'teachers t LEFT JOIN designations d ON d.id = t.designation_id AND d.branch_id = t.branch_id'
                . ' LEFT JOIN departments dept ON dept.id = t.department_id AND dept.branch_id = t.branch_id'
                . ' LEFT JOIN shifts sh ON sh.id = t.shift_id AND sh.branch_id = t.branch_id',
            'select' => 't.*, d.name AS designation_name, dept.name AS department_name, sh.name AS shift_name',
            'sortableColumns' => [
                'designation_name' => [
                    'asc' => "CASE LOWER(TRIM(d.name))"
                        . " WHEN 'principal' THEN 1"
                        . " WHEN 'head teacher' THEN 2 WHEN 'headmaster / headmistress' THEN 2 WHEN 'headmaster' THEN 2 WHEN 'headmistress' THEN 2"
                        . " WHEN 'vice-principal' THEN 3 WHEN 'vice principal' THEN 3"
                        . " WHEN 'assistant headmaster' THEN 4"
                        . " WHEN 'academic coordinator' THEN 5"
                        . " WHEN 'administrative officer' THEN 6"
                        . " WHEN 'senior teacher' THEN 7 WHEN 'lecturer' THEN 8"
                        . " WHEN 'assistant teacher' THEN 9 WHEN 'arabic teacher' THEN 10 WHEN 'junior teacher' THEN 11"
                        . " WHEN 'physical education teacher' THEN 12 WHEN 'co-curricular instructor' THEN 13"
                        . " WHEN 'part-time / guest teacher' THEN 14 ELSE 99 END ASC, d.name ASC",
                    'desc' => "CASE LOWER(TRIM(d.name))"
                        . " WHEN 'principal' THEN 1"
                        . " WHEN 'head teacher' THEN 2 WHEN 'headmaster / headmistress' THEN 2 WHEN 'headmaster' THEN 2 WHEN 'headmistress' THEN 2"
                        . " WHEN 'vice-principal' THEN 3 WHEN 'vice principal' THEN 3"
                        . " WHEN 'assistant headmaster' THEN 4"
                        . " WHEN 'academic coordinator' THEN 5"
                        . " WHEN 'administrative officer' THEN 6"
                        . " WHEN 'senior teacher' THEN 7 WHEN 'lecturer' THEN 8"
                        . " WHEN 'assistant teacher' THEN 9 WHEN 'arabic teacher' THEN 10 WHEN 'junior teacher' THEN 11"
                        . " WHEN 'physical education teacher' THEN 12 WHEN 'co-curricular instructor' THEN 13"
                        . " WHEN 'part-time / guest teacher' THEN 14 ELSE 99 END DESC, d.name ASC",
                ],
            ],
            'columns' => [
                ['name' => '__serial', 'label' => 'Sl.', 'format' => 'serial', 'nowrap' => true, 'compact' => true],
                ['name' => 'employee_id', 'label' => 'Employee ID', 'format' => 'muted', 'compact' => true],
                ['name' => 'name', 'label' => 'Name', 'nowrap' => true, 'compact' => true],
                ['name' => 'designation_name', 'label' => 'Designation', 'format' => 'badge', 'wrap' => true, 'wrapWidth' => 180],
                ['name' => 'department_name', 'label' => 'Department', 'format' => 'muted', 'wrap' => true, 'wrapWidth' => 90],
                ['name' => 'shift_name', 'label' => 'Shift', 'format' => 'badge', 'nowrap' => true],
                ['name' => 'phone', 'label' => 'Phone', 'format' => 'muted', 'nowrap' => true],
                ['name' => 'gender', 'label' => 'Gender', 'nowrap' => true],
                ['name' => 'date_of_birth', 'label' => 'DOB/Age', 'format' => 'date_age', 'wrap' => true],
                ['name' => 'blood_group', 'label' => 'B.Group', 'align' => 'center', 'nowrap' => true],
                ['name' => 'qualification', 'label' => 'Qual.', 'format' => 'muted', 'wrap' => true, 'wrapWidth' => 76],
                ['name' => 'joining_date', 'label' => 'Joined', 'dateFormat' => 'd-F-Y', 'wrap' => true, 'wrapWidth' => 90],
                ['name' => 'photo', 'label' => 'Photo', 'format' => 'image', 'avatarFallback' => true, 'nowrap' => true, 'align' => 'center', 'compact' => true],
            ],
            'fields' => array_values(array_filter([
                [
                    'name' => 'employee_id',
                    'label' => 'Employee ID',
                    'type' => 'text',
                    'required' => true,
                    'max' => 30,
                    'unique' => true,
                    'uniqueMessage' => 'That Employee ID is already assigned to another teacher.',
                    'autoGenerate' => static fn (): string => self::nextEmployeeId(),
                    'readOnlyOnEdit' => true,
                    'hint' => 'Generated automatically from the Teacher ID prefix in School Settings.',
                ],
                ['name' => 'name', 'label' => 'Full name', 'type' => 'text', 'required' => true, 'max' => 150],
                ['name' => 'nid', 'label' => 'National ID (NID)', 'type' => 'text', 'max' => 30, 'placeholder' => 'Enter NID number', 'hint' => 'Optional. Enter as text to preserve leading zeros.'],
                ['name' => 'designation_id', 'label' => 'Designation', 'type' => 'select', 'options' => static fn (): array => Catalogue::designations(), 'preserveExisting' => true],
                ['name' => 'department_id', 'label' => 'Department', 'type' => 'select', 'options' => static fn (): array => Catalogue::departments()],
                ['name' => 'shift_id', 'label' => 'Shift', 'type' => 'select', 'options' => static fn (): array => Catalogue::shifts(), 'hint' => 'Optional. Assign the teacher to a school shift for filtering and staff organization.'],
                ['name' => 'phone', 'label' => 'Phone', 'type' => 'tel', 'max' => 14],
                ['name' => 'email', 'label' => 'Email', 'type' => 'text', 'max' => 190],
                ['name' => 'expertise_subject', 'label' => 'Expertise subject(s)', 'type' => 'text', 'max' => 255, 'placeholder' => 'e.g. English, Mathematics'],
                ['name' => 'gender', 'label' => 'Gender', 'type' => 'select', 'options' => ['Male' => 'Male', 'Female' => 'Female', 'Other' => 'Other']],
                ['name' => 'date_of_birth', 'label' => 'Date of birth', 'type' => 'date', 'displayFormat' => 'd-F-Y'],
                ['name' => 'blood_group', 'label' => 'Blood Group', 'type' => 'select', 'options' => [
                    'A+' => 'A+',
                    'A-' => 'A-',
                    'B+' => 'B+',
                    'B-' => 'B-',
                    'AB+' => 'AB+',
                    'AB-' => 'AB-',
                    'O+' => 'O+',
                    'O-' => 'O-',
                ]],
                ['name' => 'qualification', 'label' => 'Qualification', 'type' => 'select', 'wide' => false, 'otherInput' => 'qualification_other', 'otherLabel' => 'Enter qualification', 'options' => [
                'S.S.C' => 'S.S.C',    
                'H.S.C' => 'H.S.C',
                    'B.A (Pass)' => 'B.A (Pass)',
                    'B.A' => 'B.A',
                    'B.S.S.' => 'B.S.S.',
                    'B.Sc' => 'B.Sc',
                    'B.B.S' => 'B.B.S',
                    'B.Com.' => 'B.Com.',
                    'B.Ed.' => 'B.Ed.',
                    'M.Ed.' => 'M.Ed.',
                    'M.A.' => 'M.A.',
                    'M.S.S.' => 'M.S.S.',
                    'M.Sc.' => 'M.Sc.',
                    'M.B.S.' => 'M.B.S.',
                    'M.Com' => 'M.Com',
                    'Other' => 'Other',
                ]],
                ['name' => 'experience_years', 'label' => 'Experience (years)', 'type' => 'text', 'default' => '0 years, 0 months, 0 days', 'readOnly' => true, 'deriveFromDate' => 'joining_date', 'hint' => 'Calculated automatically from the joining date through today.'],
                ['name' => 'joining_date', 'label' => 'Joining date', 'type' => 'date', 'displayFormat' => 'd-F-Y'],
                ['name' => 'photo', 'label' => 'Photo', 'type' => 'file', 'image' => true, 'resizeJpeg' => true, 'maxDimension' => 300, 'deletable' => true, 'deleteOldOnReplace' => true, 'directory' => 'teacher-photos', 'extensions' => ['jpg', 'jpeg', 'png', 'webp'], 'maxBytes' => 5242880, 'hint' => 'Max 300 × 300 px; saved as JPG.'],
                ['name' => 'teacher_signature', 'label' => 'Signature', 'type' => 'file', 'image' => true, 'deletable' => true, 'deleteOldOnReplace' => true, 'directory' => 'teacher-signatures', 'extensions' => ['jpg', 'jpeg', 'png', 'webp'], 'maxBytes' => 2097152, 'hint' => 'Optional. Upload a clear signature image (JPG, PNG, or WebP · maximum 2 MB).'],
                ['name' => 'address', 'label' => 'Address', 'type' => 'textarea', 'rows' => 2, 'wide' => false, 'widthClass' => 'xl:col-span-2'],
                ['name' => 'teacher_cv', 'label' => 'CV (PDF)', 'type' => 'file', 'deletable' => true, 'deleteOldOnReplace' => true, 'directory' => 'teacher-cvs', 'extensions' => ['pdf'], 'maxBytes' => 5242880, 'hint' => 'PDF only · maximum 5 MB.', 'widthClass' => 'xl:col-span-2'],
            ], static fn (array $field): bool => $hasExpertiseColumn || ($field['name'] ?? '') !== 'expertise_subject')),
            'search' => $searchColumns,
            'filters' => [
                ['name' => 'department_id', 'label' => 'Department', 'column' => 't.department_id', 'options' => static fn (): array => Catalogue::departments()],
                ['name' => 'designation_id', 'label' => 'Designation', 'column' => 't.designation_id', 'options' => static fn (): array => Catalogue::designations()],
                ['name' => 'shift_id', 'label' => 'Shift', 'column' => 't.shift_id', 'options' => static fn (): array => Catalogue::shifts()],
                ['name' => 'gender', 'label' => 'Gender', 'column' => 't.gender', 'options' => ['Male' => 'Male', 'Female' => 'Female', 'Other' => 'Other']],
            ],
            'order' => 't.id DESC',
        ];
    }

    private static function nextEmployeeId(): string
    {
        $prefix = IdentifierPrefix::get('teacher_id_prefix', 'TCH');
        $statement = Database::read()->query('SELECT employee_id FROM teachers');
        $highest = 0;
        foreach ($statement->fetchAll() as $row) {
            if (preg_match('/^' . preg_quote($prefix, '/') . '([0-9]+)$/i', str_replace('-', '', (string) $row['employee_id']), $matches) === 1) {
                $highest = max($highest, (int) $matches[1]);
            }
        }
        $exists = Database::read()->prepare('SELECT 1 FROM teachers WHERE employee_id=:employee_id LIMIT 1');
        do {
            $employeeId = $prefix . str_pad((string) (++$highest), 3, '0', STR_PAD_LEFT);
            $exists->execute(['employee_id' => $employeeId]);
        } while ($exists->fetchColumn() !== false);
        return $employeeId;
    }
}
