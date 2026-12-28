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

final class TeacherAttendanceRegisterController
{
    private const STATUSES = ['present', 'absent', 'late', 'half_day', 'leave'];

    public function report(Request $request): void
    {
        Guard::requirePermission('attendance.manage');
        $date = trim((string) $request->input('date', date('Y-m-d')));
        $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$parsedDate || $parsedDate->format('Y-m-d') !== $date || $date > date('Y-m-d')) $date = date('Y-m-d');

        $branch = BranchContext::id();
        $statement = Database::read()->prepare(
            'SELECT t.employee_id,t.name,d.name AS designation,ta.check_in,ta.check_out,COALESCE(ta.status,\'absent\') AS status '
            . 'FROM teachers t LEFT JOIN designations d ON d.id=t.designation_id AND d.branch_id=t.branch_id '
            . 'LEFT JOIN teacher_attendances ta ON ta.teacher_id=t.id AND ta.branch_id=t.branch_id AND ta.date=:date '
            . 'WHERE t.branch_id=:branch ORDER BY t.name,t.id'
        );
        $statement->execute(['date' => $date, 'branch' => $branch]);
        $settingsStatement = Database::read()->prepare('SELECT `key`,value FROM school_settings WHERE branch_id=:branch');
        $settingsStatement->execute(['branch' => $branch]);
        $schoolSettings = [];
        foreach ($settingsStatement->fetchAll() as $setting) $schoolSettings[(string) $setting['key']] = (string) $setting['value'];

        View::render('attendance/teacher-report', [
            'layout' => 'none',
            'title' => 'Teacher attendance report',
            'user' => Auth::user(),
            'date' => $date,
            'records' => $statement->fetchAll(),
            'rules' => TeacherAttendancePolicy::load($branch),
            'schoolSettings' => $schoolSettings,
        ]);
    }

    public function history(Request $request): void
    {
        Guard::requirePermission('attendance.manage');
        $search = mb_substr(trim((string) $request->input('q', '')), 0, 100);
        $page = max(1, (int) $request->input('page', 1));
        $limit = 50;
        $offset = ($page - 1) * $limit;
        $where = ' WHERE t.branch_id = :branch AND ta.branch_id = :attendance_branch';
        $params = ['branch' => BranchContext::id(), 'attendance_branch' => BranchContext::id()];
        if ($search !== '') {
            $where .= ' AND (t.name LIKE :name OR t.employee_id LIKE :employee OR ta.remarks LIKE :remarks)';
            foreach (['name', 'employee', 'remarks'] as $key) $params[$key] = '%' . $search . '%';
        }
        $from = ' FROM teacher_attendances ta JOIN teachers t ON t.id = ta.teacher_id' . $where;
        $db = Database::read();
        $count = $db->prepare('SELECT COUNT(*)' . $from);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / $limit));
        $page = min($page, $pages);
        $offset = ($page - 1) * $limit;
        $query = $db->prepare('SELECT ta.date, ta.status, ta.check_in, ta.check_out, ta.remarks, t.name, t.employee_id' . $from . ' ORDER BY ta.date DESC, t.name, ta.id DESC LIMIT ' . $limit . ' OFFSET ' . $offset);
        $query->execute($params);
        View::render('attendance/teacher-history', [
            'title' => 'Teacher attendance logs',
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
        Guard::requirePermission('attendance.manage');
        $date = trim((string) $request->input('date', ''));
        $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $redirect = Url::to('/teacher-attendances?register_date=' . rawurlencode($date));
        if (!Csrf::verify($request)) {
            http_response_code(419);
            Toast::flash('Your session expired. Please try again.', 'error');
            header('Location: ' . Url::to('/teacher-attendances'), true, 419);
            exit;
        }
        if (!$parsedDate || $parsedDate->format('Y-m-d') !== $date || $date > date('Y-m-d')) {
            Toast::flash('Choose a valid attendance date that is not in the future.', 'error');
            header('Location: ' . Url::to('/teacher-attendances'));
            exit;
        }

        $rawStatuses = $request->input('statuses', []);
        $rawRemarks = $request->input('remarks', []);
        $rawCheckIn = $request->input('check_in', []);
        $rawCheckOut = $request->input('check_out', []);
        $manualStatuses = $request->input('manual_status', []);
        if (!is_array($manualStatuses)) $manualStatuses = [];
        if (!is_array($rawCheckIn)) $rawCheckIn = [];
        if (!is_array($rawCheckOut)) $rawCheckOut = [];
        if (!is_array($rawStatuses)) $rawStatuses = [];
        if (!is_array($rawRemarks)) $rawRemarks = [];
        $entries = [];
        foreach ($rawStatuses as $teacherId => $status) {
            if (!is_scalar($teacherId) || filter_var((string) $teacherId, FILTER_VALIDATE_INT) === false) continue;
            $teacherId = (int) $teacherId;
            if ($teacherId < 1 || !is_string($status) || !in_array($status, self::STATUSES, true)) continue;
            $remark = $rawRemarks[$teacherId] ?? '';
            $remark = is_scalar($remark) ? trim((string) $remark) : '';
            $times = [];
            foreach (['check_in' => $rawCheckIn, 'check_out' => $rawCheckOut] as $key => $values) {
                $value = $values[$teacherId] ?? '';
                $value = is_string($value) ? trim($value) : '';
                $normalized = $value === '' ? null : self::normalizeTime($value);
                if ($value !== '' && $normalized === null) {
                    Toast::flash('Enter valid check-in and check-out times (12-hour format with AM/PM, e.g. 06:45:07 PM).', 'error');
                    header('Location: ' . $redirect);
                    exit;
                }
                $times[$key] = $normalized;
            }
            $entries[$teacherId] = ['status' => $status, 'remarks' => mb_substr($remark, 0, 255)] + $times;
        }
        if ($entries === []) {
            Toast::flash('Mark attendance for at least one teacher before saving.', 'error');
            header('Location: ' . $redirect);
            exit;
        }

        $database = Database::connection();
        $branch = BranchContext::id();
        $placeholders = [];
        $parameters = ['branch' => $branch];
        foreach (array_keys($entries) as $index => $teacherId) {
            $key = 'teacher_' . $index;
            $placeholders[] = ':' . $key;
            $parameters[$key] = $teacherId;
        }
        $database->beginTransaction();
        try {
            $teachers = $database->prepare('SELECT id FROM teachers WHERE branch_id=:branch AND id IN (' . implode(',', $placeholders) . ') FOR UPDATE');
            $teachers->execute($parameters);
            $validIds = array_map('intval', $teachers->fetchAll(\PDO::FETCH_COLUMN));
            if ($validIds === []) throw new \RuntimeException('No selected teachers were found in the current campus.');

            $rules = TeacherAttendancePolicy::load($branch);
            $leaveQuery = $database->prepare(
                "SELECT DISTINCT l.teacher_id FROM leave_requests l JOIN teachers t ON t.id=l.teacher_id"
                . " WHERE t.branch_id=:branch AND l.status='approved' AND l.start_date<=:start_date AND l.end_date>=:end_date"
            );
            $leaveQuery->execute(['branch' => $branch, 'start_date' => $date, 'end_date' => $date]);
            $approvedLeaves = array_fill_keys(array_map('intval', $leaveQuery->fetchAll(\PDO::FETCH_COLUMN)), true);

            $save = $database->prepare('INSERT INTO teacher_attendances (teacher_id,date,status,remarks,branch_id,check_in,check_out) VALUES (:teacher,:date,:status,:remarks,:branch,:check_in,:check_out) ON DUPLICATE KEY UPDATE status=VALUES(status),remarks=IF(:replace_remarks=1,VALUES(remarks),remarks),check_in=IF(VALUES(check_in) IS NULL,check_in,VALUES(check_in)),check_out=IF(VALUES(check_out) IS NULL,check_out,VALUES(check_out)),updated_at=CURRENT_TIMESTAMP');
            foreach ($validIds as $teacherId) {
                $entry = $entries[$teacherId];
                if (($manualStatuses[$teacherId] ?? '') !== '1') {
                    $entry['status'] = TeacherAttendancePolicy::status($rules, $entry['check_in'], $entry['check_out'], isset($approvedLeaves[$teacherId]), $entry['status']);
                }
                $save->execute(['teacher' => $teacherId, 'date' => $date, 'status' => $entry['status'], 'remarks' => $entry['remarks'] !== '' ? $entry['remarks'] : null, 'branch' => $branch, 'check_in' => $entry['check_in'], 'check_out' => $entry['check_out'], 'replace_remarks' => array_key_exists($teacherId, $rawRemarks) ? 1 : 0]);
            }
            $database->commit();
            Toast::flash(count($validIds) . ' teacher attendance record' . (count($validIds) === 1 ? '' : 's') . ' saved.');
        } catch (Throwable $error) {
            if ($database->inTransaction()) $database->rollBack();
            error_log((string) $error);
            Toast::flash($error instanceof \RuntimeException ? $error->getMessage() : 'Teacher attendance could not be saved. No changes were made.', 'error');
        }

        header('Location: ' . $redirect);
        exit;
    }

    /**
     * Accepts 12-hour times with AM/PM (e.g. "06:45:07 PM", "6:45 pm", "12:05 AM")
     * and legacy 24-hour values ("18:45:07"), returning a 24-hour H:i:s string.
     */
    private static function normalizeTime(string $value): ?string
    {
        if (preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9](?::[0-5][0-9])?$/', $value)) {
            return strlen($value) === 5 ? $value . ':00' : $value;
        }
        if (!preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?\s*([AP]M)$/i', $value, $matches)) {
            return null;
        }
        $hour12 = (int) $matches[1];
        $minute = (int) $matches[2];
        $second = isset($matches[3]) ? (int) $matches[3] : 0;
        if ($hour12 < 1 || $hour12 > 12 || $minute > 59 || $second > 59) {
            return null;
        }
        $period = strtoupper($matches[4]);
        $hour24 = ($hour12 % 12) + ($period === 'PM' ? 12 : 0);
        return sprintf('%02d:%02d:%02d', $hour24, $minute, $second);
    }
}
