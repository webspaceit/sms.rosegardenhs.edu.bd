<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\BranchContext;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Guard;
use App\Core\Request;
use App\Core\Toast;
use App\Core\Url;
use DateTimeImmutable;
use Throwable;

final class TeacherAttendanceRegisterController
{
    private const STATUSES = ['present', 'absent', 'late', 'half_day', 'leave'];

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
                if ($value !== '' && !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9](?::[0-5][0-9])?$/', $value)) {
                    Toast::flash('Enter valid check-in and check-out times.', 'error');
                    header('Location: ' . $redirect);
                    exit;
                }
                $times[$key] = $value !== '' ? $value : null;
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

            $save = $database->prepare('INSERT INTO teacher_attendances (teacher_id,date,status,remarks,branch_id,check_in,check_out) VALUES (:teacher,:date,:status,:remarks,:branch,:check_in,:check_out) ON DUPLICATE KEY UPDATE status=VALUES(status),remarks=VALUES(remarks),check_in=VALUES(check_in),check_out=VALUES(check_out),updated_at=CURRENT_TIMESTAMP');
            foreach ($validIds as $teacherId) {
                $entry = $entries[$teacherId];
                $save->execute(['teacher' => $teacherId, 'date' => $date, 'status' => $entry['status'], 'remarks' => $entry['remarks'] !== '' ? $entry['remarks'] : null, 'branch' => $branch, 'check_in' => $entry['check_in'], 'check_out' => $entry['check_out']]);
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
}
