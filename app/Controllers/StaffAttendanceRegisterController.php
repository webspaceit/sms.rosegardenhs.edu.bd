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

final class StaffAttendanceRegisterController
{
    private const STATUSES = ['present', 'absent', 'late', 'half_day', 'leave'];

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
        if (!is_array($rawStatuses)) $rawStatuses = [];
        if (!is_array($rawRemarks)) $rawRemarks = [];
        $entries = [];
        foreach ($rawStatuses as $staffId => $status) {
            if (!is_scalar($staffId) || filter_var((string) $staffId, FILTER_VALIDATE_INT) === false) continue;
            $staffId = (int) $staffId;
            if ($staffId < 1 || !is_string($status) || !in_array($status, self::STATUSES, true)) continue;
            $remark = $rawRemarks[$staffId] ?? '';
            $remark = is_scalar($remark) ? trim((string) $remark) : '';
            $entries[$staffId] = ['status' => $status, 'remarks' => mb_substr($remark, 0, 255)];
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

            $save = $database->prepare('INSERT INTO staff_attendances (staff_id,date,status,remarks,branch_id) VALUES (:staff,:date,:status,:remarks,:branch) ON DUPLICATE KEY UPDATE status=VALUES(status),remarks=VALUES(remarks),updated_at=CURRENT_TIMESTAMP');
            foreach ($validIds as $staffId) {
                $entry = $entries[$staffId];
                $save->execute(['staff' => $staffId, 'date' => $date, 'status' => $entry['status'], 'remarks' => $entry['remarks'] !== '' ? $entry['remarks'] : null, 'branch' => $branch]);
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
