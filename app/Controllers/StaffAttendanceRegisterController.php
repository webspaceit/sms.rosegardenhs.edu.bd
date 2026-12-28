<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\BranchContext;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Guard;
use App\Core\Request;
use App\Core\Toast;
use App\Core\Url;
use App\Core\View;
use App\Core\TeacherAttendancePolicy;
use DateTimeImmutable;
use Throwable;

final class StaffAttendanceRegisterController
{
    private const STATUSES = ['present', 'absent', 'late', 'half_day', 'leave'];

    public function report(Request $request): void
    {
        Guard::requirePermission('staff-attendance.manage');
        $date = trim((string) $request->input('date', date('Y-m-d')));
        $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$parsedDate || $parsedDate->format('Y-m-d') !== $date || $date > date('Y-m-d')) $date = date('Y-m-d');

        $branch = BranchContext::id();
        $statement = Database::read()->prepare(
            'SELECT st.employee_id,st.name,st.designation,sa.check_in,sa.check_out,COALESCE(sa.status,\'absent\') AS status '
            . 'FROM staff st LEFT JOIN staff_attendances sa ON sa.staff_id=st.id AND sa.branch_id=st.branch_id AND sa.date=:date '
            . 'WHERE st.branch_id=:branch ORDER BY st.name,st.id'
        );
        $statement->execute(['date' => $date, 'branch' => $branch]);
        $settingsStatement = Database::read()->prepare('SELECT `key`,value FROM school_settings WHERE branch_id=:branch');
        $settingsStatement->execute(['branch' => $branch]);
        $schoolSettings = [];
        foreach ($settingsStatement->fetchAll() as $setting) $schoolSettings[(string) $setting['key']] = (string) $setting['value'];

        View::render('attendance/teacher-report', [
            'layout' => 'none',
            'title' => 'Staff attendance report',
            'user' => Auth::user(),
            'personLabel' => 'Staff',
            'nameHeader' => 'Staff Name',
            'date' => $date,
            'records' => $statement->fetchAll(),
            'rules' => TeacherAttendancePolicy::load($branch, 'staff'),
            'schoolSettings' => $schoolSettings,
        ]);
    }

    public function history(Request $request): void
    {
        Guard::requirePermission('staff-attendance.manage');
        $search = mb_substr(trim((string) $request->input('q', '')), 0, 100);
        $page = max(1, (int) $request->input('page', 1));
        $limit = 50;
        $where = ' WHERE (st.branch_id=:staff_branch OR (st.id IS NULL AND u.branch_id=:user_branch)) AND sa.branch_id=:attendance_branch';
        $params = ['staff_branch' => BranchContext::id(), 'user_branch' => BranchContext::id(), 'attendance_branch' => BranchContext::id()];
        if ($search !== '') {
            $where .= ' AND (COALESCE(st.name,u.name) LIKE :name OR COALESCE(st.employee_id,u.email) LIKE :employee OR sa.remarks LIKE :remarks)';
            foreach (['name', 'employee', 'remarks'] as $key) $params[$key] = '%' . $search . '%';
        }
        $from = ' FROM staff_attendances sa LEFT JOIN staff st ON st.id=sa.staff_id AND st.branch_id=sa.branch_id LEFT JOIN users u ON u.id=sa.user_id AND u.branch_id=sa.branch_id' . $where;
        $db = Database::read();
        $count = $db->prepare('SELECT COUNT(*)' . $from);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / $limit));
        $page = min($page, $pages);
        $offset = ($page - 1) * $limit;
        $query = $db->prepare('SELECT sa.date,sa.status,sa.check_in,sa.check_out,sa.remarks,COALESCE(st.name,u.name) AS person_name,COALESCE(st.employee_id,u.email) AS person_code' . $from . ' ORDER BY sa.date DESC, person_name, sa.id DESC LIMIT ' . $limit . ' OFFSET ' . $offset);
        $query->execute($params);
        View::render('attendance/staff-history', [
            'title' => 'Staff attendance logs',
            'user' => Auth::user(),
            'records' => $query->fetchAll(),
            'search' => $search,
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
        ]);
    }

    public function save(Request $request): void
    {
        Guard::requirePermission('staff-attendance.manage');
        $date = trim((string) $request->input('date', ''));
        $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $redirect = Url::to('/staff-attendances?register_date=' . rawurlencode($date));
        if (!Csrf::verify($request)) {
            http_response_code(419);
            Toast::flash('Your session expired. Please try again.', 'error');
            header('Location: ' . Url::to('/staff-attendances'), true, 419);
            exit;
        }
        if (!$parsedDate || $parsedDate->format('Y-m-d') !== $date || $date > date('Y-m-d')) {
            Toast::flash('Choose a valid attendance date that is not in the future.', 'error');
            header('Location: ' . Url::to('/staff-attendances'));
            exit;
        }

        $rawStatuses = $request->input('statuses', []);
        $rawRemarks = $request->input('remarks', []);
        $checkIns = $request->input('check_in', []);
        $checkOuts = $request->input('check_out', []);
        $manual = $request->input('manual_status', []);
        if (!is_array($checkIns)) $checkIns = [];
        if (!is_array($checkOuts)) $checkOuts = [];
        if (!is_array($manual)) $manual = [];
        if (!is_array($rawStatuses)) $rawStatuses = [];
        if (!is_array($rawRemarks)) $rawRemarks = [];
        $entries = [];
        foreach ($rawStatuses as $staffId => $status) {
            if (!is_scalar($staffId) || filter_var((string) $staffId, FILTER_VALIDATE_INT) === false) continue;
            $staffId = (int) $staffId;
            if ($staffId < 1 || !is_string($status) || !in_array($status, self::STATUSES, true)) continue;
            $remark = $rawRemarks[$staffId] ?? '';
            $remark = is_scalar($remark) ? trim((string) $remark) : '';
            $times = [];
            foreach (['check_in' => $checkIns, 'check_out' => $checkOuts] as $key => $values) {
                $value = $values[$staffId] ?? '';
                $value = is_string($value) ? trim($value) : '';
                if ($value !== '' && !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9](?::[0-5][0-9])?$/', $value)) {
                    Toast::flash('Enter valid staff check-in and check-out times.', 'error');
                    header('Location: ' . $redirect);
                    exit;
                }
                $times[$key] = $value !== '' ? $value : null;
            }
            $entries[$staffId] = ['status' => $status, 'remarks' => mb_substr($remark, 0, 255)] + $times;
        }
        if ($entries === []) {
            Toast::flash('Mark attendance for at least one staff member before saving.', 'error');
            header('Location: ' . $redirect);
            exit;
        }

        $database = Database::connection();
        $branch = BranchContext::id();
        $placeholders = [];
        $parameters = ['branch' => $branch];
        foreach (array_keys($entries) as $index => $staffId) {
            $key = 'staff_' . $index;
            $placeholders[] = ':' . $key;
            $parameters[$key] = $staffId;
        }
        $database->beginTransaction();
        try {
            $staffQuery = $database->prepare('SELECT id FROM staff WHERE branch_id=:branch AND id IN (' . implode(',', $placeholders) . ') FOR UPDATE');
            $staffQuery->execute($parameters);
            $validIds = array_map('intval', $staffQuery->fetchAll(\PDO::FETCH_COLUMN));
            if ($validIds === []) throw new \RuntimeException('No selected staff were found in the current campus.');

            $rules = TeacherAttendancePolicy::load($branch, 'staff');
            $leaveQuery = $database->prepare("SELECT DISTINCT staff_id FROM staff_leave_requests WHERE branch_id=:branch AND status='approved' AND start_date<=:start_date AND end_date>=:end_date");
            $leaveQuery->execute(['branch' => $branch, 'start_date' => $date, 'end_date' => $date]);
            $approvedLeaves = array_fill_keys(array_map('intval', $leaveQuery->fetchAll(\PDO::FETCH_COLUMN)), true);
            $save = $database->prepare('INSERT INTO staff_attendances (staff_id,date,status,remarks,branch_id,check_in,check_out) VALUES (:staff,:date,:status,:remarks,:branch,:check_in,:check_out) ON DUPLICATE KEY UPDATE status=VALUES(status),remarks=IF(:replace_remarks=1,VALUES(remarks),remarks),check_in=IF(VALUES(check_in) IS NULL,check_in,VALUES(check_in)),check_out=IF(VALUES(check_out) IS NULL,check_out,VALUES(check_out)),updated_at=CURRENT_TIMESTAMP');
            foreach ($validIds as $staffId) {
                $entry = $entries[$staffId];
                if (($manual[$staffId] ?? '') !== '1') {
                    $entry['status'] = TeacherAttendancePolicy::status($rules, $entry['check_in'], $entry['check_out'], isset($approvedLeaves[$staffId]), $entry['status']);
                }
                $save->execute(['staff' => $staffId, 'date' => $date, 'status' => $entry['status'], 'remarks' => $entry['remarks'] !== '' ? $entry['remarks'] : null, 'branch' => $branch, 'check_in' => $entry['check_in'], 'check_out' => $entry['check_out'], 'replace_remarks' => array_key_exists($staffId, $rawRemarks) ? 1 : 0]);
            }
            $database->commit();
            Toast::flash(count($validIds) . ' staff attendance record' . (count($validIds) === 1 ? '' : 's') . ' saved.');
        } catch (Throwable $error) {
            if ($database->inTransaction()) $database->rollBack();
            error_log((string) $error);
            Toast::flash($error instanceof \RuntimeException ? $error->getMessage() : 'Staff attendance could not be saved. No changes were made.', 'error');
        }

        header('Location: ' . $redirect);
        exit;
    }
}
