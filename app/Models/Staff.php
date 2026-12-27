<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\IdentifierPrefix;
use DateTimeImmutable;

/** Employee records for non-teaching school staff. */
final class Staff
{
    public static function module(): array
    {
        return [
            'table' => 'staff',
            'route' => '/staff',
            'title' => 'Staff Details',
            'singular' => 'staff member',
            'createLabel' => 'Register Staff',
            'formFullWidth' => true,
            'formColumns' => 4,
            'perPage' => 25,
            'perPageOptions' => [10, 25, 50, 100],
            'perPagePosition' => 'bottom',
            'permission' => 'staff.view',
            'managePermission' => 'staff.manage',
            'from' => 'staff st LEFT JOIN departments dept ON dept.id=st.department_id AND dept.branch_id=st.branch_id LEFT JOIN shifts sh ON sh.id=st.shift_id AND sh.branch_id=st.branch_id',
            'select' => 'st.*,dept.name AS department_name,sh.name AS shift_name',
            'search' => ['st.name','st.employee_id','st.designation','st.phone','st.email','dept.name'],
            'filters' => [
                ['name' => 'department_id','label' => 'Department','column' => 'st.department_id','options' => static fn (): array => Catalogue::departments()],
                ['name' => 'shift_id','label' => 'Shift','column' => 'st.shift_id','options' => static fn (): array => Catalogue::shifts()],
                ['name' => 'gender','label' => 'Gender','column' => 'st.gender','options' => ['Male' => 'Male','Female' => 'Female','Other' => 'Other']],
            ],
            'order' => 'st.id DESC',
            'columns' => [
                ['name' => '__serial','label' => 'Sl.','format' => 'serial','compact' => true,'nowrap' => true],
                ['name' => 'employee_id','label' => 'Employee ID','format' => 'muted','compact' => true],
                ['name' => 'name','label' => 'Name','nowrap' => true],
                ['name' => 'designation','label' => 'Designation','format' => 'badge','wrap' => true,'wrapWidth' => 180],
                ['name' => 'department_name','label' => 'Department','format' => 'muted','wrap' => true],
                ['name' => 'shift_name','label' => 'Shift','format' => 'badge','nowrap' => true],
                ['name' => 'phone','label' => 'Phone','format' => 'muted','nowrap' => true],
                ['name' => 'gender','label' => 'Gender','nowrap' => true],
                ['name' => 'joining_date','label' => 'Joined','dateFormat' => 'd-F-Y','nowrap' => true],
                ['name' => 'photo','label' => 'Photo','format' => 'image','avatarFallback' => true,'align' => 'center','compact' => true],
            ],
            'fields' => [
                ['name' => 'employee_id','label' => 'Employee ID','type' => 'text','required' => true,'max' => 30,'unique' => true,'uniqueMessage' => 'That employee ID is already assigned.','autoGenerate' => static fn (): string => self::nextEmployeeId(),'readOnlyOnEdit' => true,'hint' => 'Generated automatically from the Staff ID prefix in School Settings.'],
                ['name' => 'name','label' => 'Full name','type' => 'text','required' => true,'max' => 150],
                ['name' => 'designation','label' => 'Designation','type' => 'select','required' => true,'options' => static fn (): array => Catalogue::staffDesignations()],
                ['name' => 'department_id','label' => 'Department','type' => 'select','options' => static fn (): array => Catalogue::departments()],
                ['name' => 'shift_id','label' => 'Shift','type' => 'select','options' => static fn (): array => Catalogue::shifts()],
                ['name' => 'phone','label' => 'Phone','type' => 'tel','max' => 20],
                ['name' => 'email','label' => 'Email','type' => 'text','max' => 190],
                ['name' => 'gender','label' => 'Gender','type' => 'select','options' => ['Male' => 'Male','Female' => 'Female','Other' => 'Other']],
                ['name' => 'date_of_birth','label' => 'Date of birth','type' => 'date','displayFormat' => 'd-F-Y'],
                ['name' => 'blood_group','label' => 'Blood group','type' => 'select','options' => ['A+' => 'A+','A-' => 'A-','B+' => 'B+','B-' => 'B-','AB+' => 'AB+','AB-' => 'AB-','O+' => 'O+','O-' => 'O-']],
                ['name' => 'qualification','label' => 'Qualification','type' => 'text','max' => 190],
                ['name' => 'experience_years','label' => 'Experience','type' => 'text','default' => '0 years, 0 months, 0 days','readOnly' => true,'deriveFromDate' => 'joining_date','hint' => 'Calculated from the joining date through today.'],
                ['name' => 'joining_date','label' => 'Joining date','type' => 'date','displayFormat' => 'd-F-Y'],
                ['name' => 'photo','label' => 'Photo','type' => 'file','image' => true,'resizeJpeg' => true,'maxDimension' => 300,'deletable' => true,'deleteOldOnReplace' => true,'directory' => 'staff-photos','extensions' => ['jpg','jpeg','png','webp'],'maxBytes' => 5242880,'hint' => 'Max 300 × 300 px; saved as JPG.'],
                ['name' => 'cv','label' => 'CV (PDF)','type' => 'file','deletable' => true,'deleteOldOnReplace' => true,'directory' => 'staff-cvs','extensions' => ['pdf'],'maxBytes' => 5242880,'hint' => 'PDF only · maximum 5 MB.','widthClass' => 'xl:col-span-2'],
                ['name' => 'address','label' => 'Address','type' => 'textarea','rows' => 2,'widthClass' => 'xl:col-span-2'],
            ],
            'beforeSave' => static function (array $data): array {
                $joiningDate = trim((string) ($data['joining_date'] ?? ''));
                $joined = $joiningDate !== '' ? DateTimeImmutable::createFromFormat('!Y-m-d', $joiningDate) : false;
                $today = new DateTimeImmutable('today');
                $data['experience_years'] = $joined !== false && $joined <= $today ? $joined->diff($today)->y : 0;
                return $data;
            },
        ];
    }

    private static function nextEmployeeId(): string
    {
        $prefix = IdentifierPrefix::get('staff_id_prefix', 'STF');
        $statement = Database::read()->query('SELECT employee_id FROM staff');
        $highest = 0;
        foreach ($statement->fetchAll() as $row) {
            if (preg_match('/^' . preg_quote($prefix, '/') . '([0-9]+)$/i', str_replace('-', '', (string) $row['employee_id']), $matches) === 1) {
                $highest = max($highest, (int) $matches[1]);
            }
        }
        $exists = Database::read()->prepare('SELECT 1 FROM staff WHERE employee_id=:employee_id LIMIT 1');
        do {
            $employeeId = $prefix . str_pad((string) (++$highest), 3, '0', STR_PAD_LEFT);
            $exists->execute(['employee_id' => $employeeId]);
        } while ($exists->fetchColumn() !== false);
        return $employeeId;
    }
}
